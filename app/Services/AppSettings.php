<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * مدیریت تنظیمات قابل‌ویرایش در پنل مدیر و اعمال آن‌ها روی config در زمان اجرا.
 * کلیدهای حساس (.env مانند کلید API و رمز پیامک) هرگز اینجا ذخیره نمی‌شوند.
 */
final class AppSettings
{
    public const CACHE_KEY = 'pigir.app_settings';

    /**
     * نقشه‌ی کلید تنظیم → مسیر config و نوع داده.
     *
     * @return array<string, array{config: string, type: string}>
     */
    public static function definitions(): array
    {
        return [
            'claim_cap' => ['config' => 'pigir.claim_cap', 'type' => 'int'],
            'claim_batch_max' => ['config' => 'pigir.claim_batch_max', 'type' => 'int'],
            'idle_days' => ['config' => 'pigir.idle_days', 'type' => 'int'],
            'idle_notice_days' => ['config' => 'pigir.idle_notice_days', 'type' => 'int'],
            'shop_url' => ['config' => 'messaging.shop_url', 'type' => 'string'],
            'sms_unsubscribe_suffix' => ['config' => 'messaging.sms.unsubscribe_suffix', 'type' => 'string'],
            'messaging_batch_max' => ['config' => 'messaging.batch_max', 'type' => 'int'],
            'sms_price_per_part' => ['config' => 'messaging.sms.price_per_part', 'type' => 'int'],
            'sms_currency' => ['config' => 'messaging.sms.currency', 'type' => 'string'],
            'proformas.price_valid_hours' => ['config' => 'proformas.price_valid_hours', 'type' => 'int'],
            'proformas.due_soon_minutes' => ['config' => 'proformas.due_soon_minutes', 'type' => 'int'],
            'proformas.display_unit' => ['config' => 'proformas.display_unit', 'type' => 'string'],
            'proformas.sms_enabled' => ['config' => 'proformas.sms_enabled', 'type' => 'bool'],
            'proformas.sms_test_mode' => ['config' => 'proformas.sms_test_mode', 'type' => 'bool'],
            'proformas.sms_test_numbers' => ['config' => 'proformas.sms_test_numbers', 'type' => 'string'],
            'proformas.sms_daily_cap' => ['config' => 'proformas.sms_daily_cap', 'type' => 'int'],
            'proformas.public_base_url' => ['config' => 'proformas.public_base_url', 'type' => 'string'],
            'proformas.reminder_enabled' => ['config' => 'proformas.reminder_enabled', 'type' => 'bool'],
            'proformas.reminder_after_hours' => ['config' => 'proformas.reminder_after_hours', 'type' => 'int'],
        ];
    }

    /** مقادیر فعلی همه‌ی تنظیمات (با اولویت دیتابیس، وگرنه پیش‌فرض config). */
    public function all(): array
    {
        $stored = $this->stored();
        $result = [];

        foreach (self::definitions() as $key => $meta) {
            $raw = array_key_exists($key, $stored) ? $stored[$key] : config($meta['config']);
            $result[$key] = $this->cast($raw, $meta['type']);
        }

        return $result;
    }

    /**
     * ذخیره‌ی تنظیمات جدید، پاک‌کردن کش، اعمال فوری روی config و ثبت در activity_logs.
     *
     * @param  array<string, mixed>  $values
     * @return array<int, string> کلیدهایی که تغییر کردند
     */
    public function save(array $values, ?User $by = null): array
    {
        $defs = self::definitions();
        $before = $this->all();
        $changed = [];

        DB::transaction(function () use ($values, $defs, $before, $by, &$changed) {
            foreach ($defs as $key => $meta) {
                $missing = new \stdClass;
                $value = array_key_exists($key, $values) ? $values[$key] : data_get($values, $key, $missing);
                if ($value === $missing) {
                    continue;
                }

                $casted = $this->cast($value, $meta['type']);

                Setting::query()->updateOrCreate(
                    ['key' => $key],
                    ['value' => (string) $casted]
                );

                if ($before[$key] !== $casted) {
                    $changed[] = $key;
                }
            }

            if ($changed !== []) {
                ActivityLog::create([
                    'user_id' => $by?->id,
                    'customer_id' => null,
                    'action' => 'settings_updated',
                    'old_value' => null,
                    'new_value' => implode(',', $changed),
                ]);
            }
        });

        self::clearCache();
        $this->applyToConfig();

        return $changed;
    }

    /** اعمال مقادیر ذخیره‌شده روی config لاراول (در زمان بوت برنامه). */
    public function applyToConfig(): void
    {
        $stored = $this->stored();

        if ($stored === []) {
            return;
        }

        $overrides = [];

        foreach (self::definitions() as $key => $meta) {
            if (array_key_exists($key, $stored)) {
                $overrides[$meta['config']] = $this->cast($stored[$key], $meta['type']);
            }
        }

        if ($overrides !== []) {
            config($overrides);
        }
    }

    public static function clearCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            // در دستورات اولیه قبل از آماده بودن کش، خطا ایجاد نکند
        }
    }

    /** @return array<string, string|null> */
    private function stored(): array
    {
        try {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return Cache::remember(self::CACHE_KEY, 600, function () {
                return Setting::query()->pluck('value', 'key')->all();
            });
        } catch (Throwable) {
            return [];
        }
    }

    private function cast(mixed $value, string $type): bool|int|string
    {
        return match ($type) {
            'int' => (int) $value,
            'bool' => filter_var($value, FILTER_VALIDATE_BOOL),
            default => trim((string) ($value ?? '')),
        };
    }
}
