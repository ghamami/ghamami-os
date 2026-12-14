<?php

namespace App\Services;

use App\Jobs\SendProformaNotificationJob;
use App\Models\MessageTemplate;
use App\Models\Proforma;
use App\Models\ProformaNotification;
use App\Services\Messaging\MelipayamakSmsChannel;
use App\Services\Messaging\ChannelResult;
use App\Services\PhoneNormalizer;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ProformaNotificationService
{
    private const MAX_ATTEMPTS = 3;

    public function queue(Proforma $proforma, string $type): ?ProformaNotification
    {
        $notification = ProformaNotification::query()->firstOrCreate(
            ['proforma_id' => $proforma->id, 'type' => $type],
            ['status' => ProformaNotification::STATUS_PENDING],
        );

        if (! $notification->wasRecentlyCreated) {
            return $notification;
        }

        $skip = $this->preflightSkip($proforma);
        if ($skip !== null) {
            $this->finish($notification, ProformaNotification::STATUS_SKIPPED, $skip, 'ارسال خودکار انجام نشد.');
            return $notification->fresh();
        }

        SendProformaNotificationJob::dispatch($notification->id)->afterCommit();

        return $notification;
    }

    /** Returns "retry" only after a definitive temporary provider response. */
    public function send(int $notificationId): ?string
    {
        $notification = $this->claim($notificationId);
        if (! $notification) {
            return null;
        }

        $proforma = Proforma::query()->find($notification->proforma_id);
        if (! $proforma) {
            $this->finish($notification, ProformaNotification::STATUS_SKIPPED, 'proforma_missing', 'پیش‌فاکتور در دسترس نیست.');
            return null;
        }

        if ($notification->type === 'proforma_registered'
            && $proforma->status === Proforma::STATUS_CANCELLED) {
            $this->finish($notification, ProformaNotification::STATUS_SKIPPED, 'proforma_cancelled', 'پیش‌فاکتور لغو شده است.');
            return null;
        }

        if ($notification->type === 'proforma_reminder'
            && ($proforma->status === Proforma::STATUS_CANCELLED
                || $proforma->delivery_preference !== 'unknown'
                || ! ProformaNotification::query()
                    ->where('proforma_id', $proforma->id)
                    ->where('type', 'proforma_registered')
                    ->where('status', ProformaNotification::STATUS_SENT)
                    ->exists())) {
            $this->finish($notification, ProformaNotification::STATUS_SKIPPED, 'reminder_not_eligible', 'پیش‌فاکتور دیگر واجد شرایط یادآوری نیست.');
            return null;
        }

        $skip = $this->preflightSkip($proforma);
        if ($skip !== null) {
            $this->finish($notification, ProformaNotification::STATUS_SKIPPED, $skip, 'ارسال خودکار انجام نشد.');
            return null;
        }

        if (! $this->withinDailyCap($notification)) {
            $this->finish($notification, ProformaNotification::STATUS_SKIPPED, 'daily_cap', 'سقف روزانه پیامک تکمیل شده است.');
            return null;
        }

        $template = MessageTemplate::query()->where('purpose', $notification->type)->first();
        if (! $template) {
            $this->finish($notification, ProformaNotification::STATUS_FAILED, 'template_missing', 'قالب پیامک پیدا نشد.');
            return null;
        }

        $link = null;
        if (in_array($notification->type, ['proforma_registered', 'proforma_reminder'], true)) {
            $link = app(ProformaDeliveryTokenService::class)->issue($proforma)['url'];
        }

        $body = strtr($template->body, [
            '{number}' => $proforma->number,
            '{status}' => $this->statusLabel($proforma),
            '{link}' => $link ?? '',
        ]);
        $body = trim(preg_replace('/[ \t]+/', ' ', $body) ?? $body);

        $recipients = $this->recipients($proforma);
        if ($recipients === []) {
            $code = (bool) config('proformas.sms_test_mode') ? 'test_mode' : 'invalid_number';
            $this->finish($notification, ProformaNotification::STATUS_SKIPPED, $code, 'شمارهٔ مقصد معتبری برای ارسال موجود نیست.');
            return null;
        }

        /** @var MelipayamakSmsChannel $channel */
        $channel = app(MelipayamakSmsChannel::class);
        $results = [];
        foreach ($recipients as $phone) {
            $results[] = $channel->send($phone, $body);
        }

        $successes = array_filter($results, fn (ChannelResult $result) => $result->ok);
        $failures = array_values(array_filter($results, fn (ChannelResult $result) => ! $result->ok));

        if ($successes !== []) {
            $refs = array_values(array_filter(array_map(fn (ChannelResult $result) => $result->ref, $successes)));
            $this->finish(
                $notification,
                ProformaNotification::STATUS_SENT,
                null,
                null,
                $refs === [] ? null : implode(',', array_slice($refs, 0, 3)),
            );
            return null;
        }

        $retryable = $notification->attempts < self::MAX_ATTEMPTS
            && $failures !== []
            && collect($failures)->every(fn (ChannelResult $result) => $result->retryable);
        $this->finish(
            $notification,
            ProformaNotification::STATUS_FAILED,
            'provider_error',
            collect($failures)->pluck('message')->filter()->implode(' '),
            retryable: $retryable,
        );

        return $retryable ? 'retry' : null;
    }

    public function runReminders(): int
    {
        if (! (bool) config('proformas.reminder_enabled') || ! (bool) config('proformas.sms_enabled')) {
            return 0;
        }

        $cutoff = now()->subHours((int) config('proformas.reminder_after_hours', 24));
        $count = 0;
        ProformaNotification::query()
            ->where('type', 'proforma_registered')
            ->where('status', ProformaNotification::STATUS_SENT)
            ->where('sent_at', '<=', $cutoff)
            ->whereHas('proforma', fn ($query) => $query
                ->whereNull('deleted_at')
                ->where('status', '!=', Proforma::STATUS_CANCELLED)
                ->where('delivery_preference', 'unknown'))
            ->orderBy('id')
            ->chunkById(100, function ($rows) use (&$count) {
                foreach ($rows as $row) {
                    $proforma = $row->proforma;
                    if ($proforma && $this->queue($proforma, 'proforma_reminder')?->wasRecentlyCreated) {
                        $count++;
                    }
                }
            });

        return $count;
    }

    private function claim(int $id): ?ProformaNotification
    {
        return DB::transaction(function () use ($id) {
            $row = ProformaNotification::query()->lockForUpdate()->find($id);
            if (! $row) {
                return null;
            }

            $claimable = $row->status === ProformaNotification::STATUS_PENDING
                || ($row->status === ProformaNotification::STATUS_FAILED
                    && $row->retryable
                    && $row->attempts < self::MAX_ATTEMPTS);
            if (! $claimable) {
                return null;
            }

            $row->forceFill([
                'status' => ProformaNotification::STATUS_SENDING,
                'claimed_at' => now(),
                'attempts' => $row->attempts + 1,
                'retryable' => false,
            ])->save();

            return $row->fresh();
        });
    }

    private function preflightSkip(Proforma $proforma): ?string
    {
        if ($proforma->source === Proforma::SOURCE_DEMO) {
            return 'demo';
        }
        if (! (bool) config('proformas.sms_enabled')) {
            return 'sms_disabled';
        }
        if ((bool) config('proformas.sms_test_mode') && $this->testNumbers() === []) {
            return 'test_mode';
        }
        return null;
    }

    /** @return array<int, string> */
    private function recipients(Proforma $proforma): array
    {
        if ((bool) config('proformas.sms_test_mode')) {
            return $this->testNumbers();
        }

        $phone = PhoneNormalizer::normalize($proforma->customer_mobile);
        return $phone === null ? [] : [$phone];
    }

    /** @return array<int, string> */
    private function testNumbers(): array
    {
        return collect(preg_split('/[,;\r\n]+/', (string) config('proformas.sms_test_numbers')) ?: [])
            ->map(fn ($number) => PhoneNormalizer::normalize($number))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function withinDailyCap(ProformaNotification $current): bool
    {
        $cap = (int) config('proformas.sms_daily_cap', 100);
        if ($cap === 0) {
            return true;
        }

        $today = now()->startOfDay();
        $sent = ProformaNotification::query()
            ->where('status', ProformaNotification::STATUS_SENT)
            ->where('sent_at', '>=', $today)
            ->count();
        $inFlight = ProformaNotification::query()
            ->where('status', ProformaNotification::STATUS_SENDING)
            ->where('id', '!=', $current->id)
            ->where('claimed_at', '>=', $today)
            ->count();

        return $sent + $inFlight < $cap;
    }

    private function finish(
        ProformaNotification $notification,
        string $status,
        ?string $errorCode,
        ?string $error,
        ?string $providerRef = null,
        bool $retryable = false,
    ): void {
        $before = ['status' => $notification->status, 'attempts' => $notification->attempts];
        $notification->forceFill([
            'status' => $status,
            'error_code' => $errorCode,
            'error' => $error,
            'provider_ref' => $providerRef,
            'retryable' => $retryable,
            'sent_at' => $status === ProformaNotification::STATUS_SENT ? now() : null,
        ])->save();

        if ($status !== ProformaNotification::STATUS_SKIPPED) {
            app(AuditLogger::class)->record(
                'proforma_notification_'.$status,
                'proforma',
                (int) $notification->proforma_id,
                before: $before,
                after: [
                    'type' => $notification->type,
                    'status' => $status,
                    'error_code' => $errorCode,
                    'retryable' => $retryable,
                ],
            );
        }
    }

    private function statusLabel(Proforma $proforma): string
    {
        return match ($proforma->status) {
            Proforma::STATUS_IN_WAREHOUSE => 'تحویل به انبار',
            Proforma::STATUS_SENT => 'ارسال‌شده',
            Proforma::STATUS_CANCELLED => 'لغوشده',
            default => 'در انتظار',
        };
    }
}
