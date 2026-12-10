<?php

namespace App\Services\Crm;

use App\Models\Customer;
use App\Models\Grade;
use App\Models\Status;
use App\Models\SyncRun;
use App\Models\User;
use App\Services\PhoneNormalizer;
use App\Support\Fa;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

/**
 * سینک مشتری‌ها از سی‌آرام به پیگیر.
 *
 * قانون حیاتی: فقط فیلدهای سینک‌شده (نام، شماره، گرید) آپدیت می‌شوند.
 * وضعیت، کارشناس، تیک‌ها، یادداشت‌ها و … هرگز بازنویسی نمی‌شوند.
 */
final class CustomerSyncService
{
    private ?int $defaultStatusId = null;

    private int $invalidIds = 0;

    private int $invalidPhones = 0;

    public function __construct(private readonly CrmClient $client) {}

    /**
     * @throws SyncAlreadyRunningException اگر سینک دیگری در حال اجراست
     * @throws Throwable                   در صورت خطا (بعد از ثبت وضعیت failed)
     */
    public function run(?User $by = null, string $trigger = 'manual'): SyncRun
    {
        $lock = Cache::lock('crm.sync', 900);

        if (! $lock->get()) {
            throw new SyncAlreadyRunningException('یک همگام‌سازی دیگر در حال اجراست.');
        }

        $run = SyncRun::create([
            'trigger_type' => $trigger,
            'user_id' => $by?->id,
            'status' => SyncRun::STATUS_RUNNING,
            'started_at' => now(),
        ]);

        try {
            $this->defaultStatusId = Status::defaultId();
            $this->invalidIds = 0;
            $this->invalidPhones = 0;

            $this->syncGrades($run);
            $this->syncCustomers($run);

            $run->status = SyncRun::STATUS_SUCCESS;
            $run->finished_at = now();
            $run->save();
        } catch (Throwable $e) {
            $run->status = SyncRun::STATUS_FAILED;
            $run->finished_at = now();
            $run->error = Str::limit($e->getMessage(), 500);
            $run->save();

            throw $e;
        } finally {
            $lock->release();
        }

        return $run->refresh();
    }

    private function syncGrades(SyncRun $run): void
    {
        try {
            $rows = $this->client->grades();
        } catch (CrmApiException $e) {
            // گرید فقط برای نمایش است؛ خطایش جلوی سینک مشتری‌ها را نمی‌گیرد
            $run->notes = trim(($run->notes ?? '').' گریدها همگام نشد: '.$e->getMessage());

            return;
        }

        foreach ($rows as $row) {
            $id = is_array($row) ? ($row['id'] ?? null) : null;
            $title = is_array($row) ? trim((string) ($row['title'] ?? '')) : '';

            if (! is_numeric($id) || (int) $id <= 0 || $title === '') {
                continue;
            }

            Grade::updateOrCreate(['id' => (int) $id], ['title' => mb_substr($title, 0, 100)]);
            $run->grades_synced++;
        }

        $run->save();
    }

    private function syncCustomers(SyncRun $run): void
    {
        $pageSize = max(1, min(200, (int) config('crm.page_size')));
        $maxPages = (int) config('crm.max_pages');
        $delay = (int) config('crm.request_delay_ms');

        $completed = false;
        $previousSignature = null;

        for ($page = 1; $page <= $maxPages; $page++) {
            $rows = $this->client->customersPage($page, $pageSize);

            if ($rows === []) {
                $completed = true;
                break;
            }

            // اگر API صفحه‌بندی را نادیده بگیرد و هر بار همان لیست را بدهد، حلقه نمی‌چرخد
            $signature = md5(json_encode($rows, JSON_UNESCAPED_UNICODE) ?: '');
            if ($signature === $previousSignature) {
                $completed = true;
                break;
            }
            $previousSignature = $signature;

            $this->processPage($rows, $run);
            $run->save();

            if (count($rows) < $pageSize) {
                $completed = true;
                break;
            }

            if ($delay > 0) {
                usleep($delay * 1000);
            }
        }

        if (! $completed) {
            throw new CrmApiException('تعداد صفحه‌های سی‌آرام از سقف مجاز بیشتر شد.');
        }

        // اگر هیچ ردیفی پذیرفته نشد، علتش را در یادداشت بنویس تا عیب‌یابی ساده باشد
        if ($run->customers_created + $run->customers_updated === 0 && $run->skipped_invalid > 0) {
            $run->notes = trim(($run->notes ?? '')." هیچ مشتری‌ای پذیرفته نشد (شناسه‌ی نامعتبر: {$this->invalidIds}، شماره‌ی نامعتبر: {$this->invalidPhones}). ساختار پاسخ را با «php artisan crm:sample» بررسی کنید.");
        }

        // محافظ: اگر API بدون خطا لیست خالی داد، همه را «گم‌شده» نکن
        if ($run->customers_seen > 0) {
            $run->marked_missing = Customer::query()
                ->whereNotNull('external_id')
                ->where('missing_from_source', false)
                ->where(function ($q) use ($run) {
                    $q->whereNull('sync_run_id')->orWhere('sync_run_id', '!=', $run->id);
                })
                ->update(['missing_from_source' => true]);
        }
    }

    /** @param array<int, mixed> $rows */
    private function processPage(array $rows, SyncRun $run): void
    {
        $items = [];

        foreach ($rows as $row) {
            // نام فیلدها در پاسخ واقعی سی‌آرام با مستندات کمی فرق دارد (customerId به‌جای userId)؛
            // هر دو شکل پذیرفته می‌شود.
            $id = is_array($row) ? $this->pick($row, ['customerId', 'userId', 'id']) : null;

            if (! is_numeric($id) || (int) $id <= 0) {
                $run->skipped_invalid++;
                $this->invalidIds++;

                continue;
            }

            $grade = $this->pick($row, ['customerGradeId', 'customerGradeID', 'gradeId']);
            $code = $this->pick($row, ['accountingCode', 'accountingRef']);

            $items[] = [
                'external_id' => (int) $id,
                'first_name' => $this->name($row['firstName'] ?? null),
                'last_name' => $this->name($row['lastName'] ?? null),
                'phone' => PhoneNormalizer::normalize($row['phoneNumber'] ?? null),
                // گرید ۰ یعنی «بدون گرید»
                'grade_id' => is_numeric($grade) && (int) $grade > 0 ? (int) $grade : null,
                'accounting_ref' => is_scalar($code) && trim((string) $code) !== '' ? mb_substr(trim((string) $code), 0, 50) : null,
            ];
        }

        if ($items === []) {
            return;
        }

        $run->customers_seen += count($items);

        $byExternal = Customer::whereIn('external_id', array_column($items, 'external_id'))
            ->get()->keyBy('external_id');

        $phones = array_values(array_unique(array_filter(array_column($items, 'phone'))));
        $byPhone = $phones === []
            ? collect()
            : Customer::whereIn('phone', $phones)->get()->keyBy('phone');

        $now = now();

        foreach ($items as $item) {
            $existing = $byExternal->get($item['external_id']);
            $syncFields = [
                'first_name' => $item['first_name'],
                'last_name' => $item['last_name'],
                'grade_id' => $item['grade_id'],
                'accounting_ref' => $item['accounting_ref'],
            ];
            $marker = ['synced_at' => $now, 'sync_run_id' => $run->id, 'missing_from_source' => false];

            // ── ۱) مشتری از قبل با همین شناسه داریم ──
            if ($existing) {
                $existing->fill($syncFields);

                if ($item['phone'] !== null && $item['phone'] !== $existing->phone) {
                    $holder = $byPhone->get($item['phone']);

                    if ($holder && $holder->id !== $existing->id) {
                        $run->skipped_conflict++; // شماره‌ی جدید مال مشتری دیگری است؛ شماره‌ی قبلی می‌ماند
                    } else {
                        $byPhone->forget($existing->phone);
                        $existing->phone = $item['phone'];
                        $byPhone->put($item['phone'], $existing);
                    }
                }

                $changed = $existing->isDirty();
                $existing->forceFill($marker)->save();

                if ($changed) {
                    $run->customers_updated++;
                }

                continue;
            }

            // مشتری جدید بدون شماره‌ی معتبر قابل ساخت نیست
            if ($item['phone'] === null) {
                $run->skipped_invalid++;
                $this->invalidPhones++;

                continue;
            }

            $holder = $byPhone->get($item['phone']);

            // ── ۲) شماره از قبل هست ──
            if ($holder) {
                if ($holder->external_id === null) {
                    // مشتری دستی/ایمپورتی که حالا در سی‌آرام هم پیدا شد: وصلش کن
                    $holder->fill($syncFields);
                    $holder->forceFill($marker + ['external_id' => $item['external_id']])->save();
                    $byExternal->put($item['external_id'], $holder);
                    $run->customers_updated++;
                } else {
                    $run->skipped_conflict++; // شماره مال مشتری دیگری از سی‌آرام است
                }

                continue;
            }

            // ── ۳) مشتری کاملاً جدید ──
            $customer = Customer::create($syncFields + $marker + [
                'external_id' => $item['external_id'],
                'phone' => $item['phone'],
                'source' => Customer::SOURCE_CRM,
                'status_id' => $this->defaultStatusId,
            ]);

            $byExternal->put($item['external_id'], $customer);
            $byPhone->put($item['phone'], $customer);
            $run->customers_created++;
        }
    }

    /**
     * اولین کلیدِ موجود و غیرخالی از میان نام‌های ممکن.
     *
     * @param  array<string, mixed>  $row
     * @param  array<int, string>  $keys
     */
    private function pick(array $row, array $keys): mixed
    {
        foreach ($keys as $key) {
            if (isset($row[$key])) {
                return $row[$key];
            }
        }

        return null;
    }

    private function name(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $value = trim(Fa::normalize((string) $value));

        return $value === '' ? null : mb_substr($value, 0, 100);
    }
}
