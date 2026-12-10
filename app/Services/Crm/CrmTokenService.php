<?php

namespace App\Services\Crm;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * مدیریت توکن سی‌آرام.
 *
 * نکته‌ی حیاتی: ساخت توکن جدید، توکن قبلی را باطل می‌کند. پس توکن در کش
 * نگه داشته می‌شود و ساخت آن با قفل انجام می‌شود تا دو فرایند همزمان
 * (مثلاً سینک شبانه و دکمه‌ی «سینک الان») توکن همدیگر را نسوزانند.
 */
final class CrmTokenService
{
    private const CACHE_KEY = 'crm.access_token';

    private const LOCK_KEY = 'crm.token.lock';

    public function get(): string
    {
        $cached = Cache::get(self::CACHE_KEY);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        return Cache::lock(self::LOCK_KEY, 20)->block(15, function () {
            $cached = Cache::get(self::CACHE_KEY);

            return (is_string($cached) && $cached !== '') ? $cached : $this->fetch();
        });
    }

    /**
     * بعد از ۴۰۱: اگر کس دیگری در این فاصله توکن را عوض کرده همان را بده،
     * وگرنه توکن تازه بگیر.
     */
    public function refresh(string $failedToken): string
    {
        return Cache::lock(self::LOCK_KEY, 20)->block(15, function () use ($failedToken) {
            $current = Cache::get(self::CACHE_KEY);

            if (is_string($current) && $current !== '' && $current !== $failedToken) {
                return $current;
            }

            return $this->fetch();
        });
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function fetch(): string
    {
        $apiKey = config('crm.api_key');

        if (! is_string($apiKey) || trim($apiKey) === '') {
            throw new CrmApiException('CRM_API_KEY در فایل .env تنظیم نشده است.');
        }

        try {
            $response = Http::baseUrl((string) config('crm.base_url'))
                ->acceptJson()
                ->asJson()
                ->timeout((int) config('crm.timeout'))
                ->post((string) config('crm.endpoints.token'), ['apiKey' => $apiKey]);
        } catch (ConnectionException $e) {
            // پیام فنی (بدون کلید و توکن) تا علت واقعی دیده شود: timeout، DNS، SSL ...
            throw new CrmApiException('اتصال به سی‌آرام برقرار نشد (دریافت توکن): '.Str::limit($e->getMessage(), 220));
        }

        if (! $response->successful()) {
            throw new CrmApiException('دریافت توکن ناموفق بود (HTTP '.$response->status().'). کلید API را بررسی کنید.');
        }

        $token = $response->json('accessToken');

        if (! is_string($token) || $token === '') {
            throw new CrmApiException('پاسخ دریافت توکن معتبر نبود.');
        }

        $expiresIn = (int) ($response->json('expiresIn') ?? 86400);
        $ttl = max(60, $expiresIn - (int) config('crm.token_margin'));

        Cache::put(self::CACHE_KEY, $token, $ttl);

        return $token;
    }
}
