<?php

namespace App\Services\Messaging;

use App\Models\Customer;
use App\Models\MessageLog;
use App\Models\MessageTemplate;
use App\Models\TargetSite;
use App\Models\User;

/**
 * ارسال یک پیام به یک مشتری از یک یا چند کانال، با ثبت لاگ برای هر کانال.
 * مشتری «تماس نگیرید» هرگز پیام نمی‌گیرد.
 */
final class MessageSender
{
    public function __construct(private readonly TemplateRenderer $renderer) {}

    /** @return array<string, MessageChannel> */
    public function channels(): array
    {
        return [
            'sms' => app(MelipayamakSmsChannel::class),
            'rubika' => app(RubikaChannel::class),
        ];
    }

    /**
     * @param  array<int, string>  $channelNames
     * @return array{blocked: bool, results: array<string, array{ok: bool, message: string}>}
     */
    public function send(
        Customer $customer,
        ?User $by,
        string $templateBody,
        array $channelNames,
        ?MessageTemplate $template = null,
        ?int $targetSiteId = null,
    ): array {
        if ($customer->do_not_contact) {
            return ['blocked' => true, 'results' => []];
        }

        $siteUrl = null;
        if ($targetSiteId !== null) {
            $siteUrl = TargetSite::query()->whereKey($targetSiteId)->value('url');
        }

        $body = $this->renderer->render($templateBody, $customer, $siteUrl);
        $channels = $this->channels();
        $results = [];

        foreach (array_values(array_unique($channelNames)) as $name) {
            $channel = $channels[$name] ?? null;

            if ($channel === null) {
                continue;
            }

            $log = MessageLog::create([
                'customer_id' => $customer->id,
                'user_id' => $by?->id,
                'template_id' => $template?->id,
                'target_site_id' => $targetSiteId,
                'channel' => $name,
                'body' => $body,
                'status' => MessageLog::STATUS_QUEUED,
            ]);

            $result = $channel->send($customer->phone, $body);

            $log->forceFill([
                'status' => $result->ok ? MessageLog::STATUS_SENT : MessageLog::STATUS_FAILED,
                'provider_ref' => $result->ref,
                'error' => $result->ok ? null : mb_substr($result->message, 0, 250),
            ])->save();

            $results[$name] = ['ok' => $result->ok, 'message' => $result->message];
        }

        if ($template?->purpose === MessageTemplate::PURPOSE_SITE_LINK
            && collect($results)->contains(fn (array $r) => $r['ok'])) {
            $customer->forceFill(['wants_link' => false])->save();
        }

        return ['blocked' => false, 'results' => $results];
    }

    /** @return array<int, string> */
    public function availableChannelNames(): array
    {
        return array_keys(array_filter($this->channels(), fn (MessageChannel $c) => $c->isAvailable()));
    }
}
