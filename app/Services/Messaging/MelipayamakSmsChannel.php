<?php

namespace App\Services\Messaging;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * پیامک از طریق REST ملی‌پیامک: POST {base}/SendSMS (فرم: username, password, to, from, text).
 * پاسخ JSON: { Value, RetStatus, StrRetStatus }؛ Value در موفقیت شناسه‌ی ارسال (عدد بلند)
 * و در خطا کد کوتاه است.
 */
final class MelipayamakSmsChannel implements MessageChannel
{
    /** کدهای خطای مستندات ملی‌پیامک */
    private const ERRORS = [
        '0' => 'نام کاربری یا رمز عبور پنل پیامک اشتباه است.',
        '2' => 'اعتبار پنل پیامک کافی نیست.',
        '3' => 'محدودیت در حجم ارسال.',
        '5' => 'شماره‌ی فرستنده (SMS_FROM) معتبر نیست.',
        '7' => 'متن پیامک شامل کلمه‌ی فیلترشده است.',
        '9' => 'ارسال از خطوط عمومی با وب‌سرویس ممکن نیست؛ خط اختصاصی لازم است.',
        '14' => 'متن حاوی لینک است و پنل اجازه‌ی ارسال لینک ندارد. با پشتیبانی ملی‌پیامک هماهنگ کنید.',
        '15' => 'عبارت «لغو11» انتهای متن نیست (الزام قانونی).',
        '16' => 'شماره‌ی گیرنده‌ای یافت نشد.',
        '18' => 'شماره‌ی موبایل گیرنده نامعتبر است.',
        '35' => 'شماره در لیست سیاه مخابرات است.',
        '108' => 'آی‌پی سرور به‌خاطر تلاش ناموفق مسدود شده است.',
        '109' => 'آی‌پی این سرور در پنل ملی‌پیامک مجاز نشده است. آی‌پی را در تنظیمات API پنل اضافه کنید.',
        '110' => 'پنل فقط با «کلید API» کار می‌کند؛ به‌جای رمز عبور، کلید API را در SMS_PASSWORD بگذارید.',
    ];

    public function name(): string
    {
        return 'sms';
    }

    public function isAvailable(): bool
    {
        return filled(config('messaging.sms.username'))
            && filled(config('messaging.sms.password'))
            && filled(config('messaging.sms.from'));
    }

    public function send(string $phone, string $body): ChannelResult
    {
        if (! $this->isAvailable()) {
            return ChannelResult::failed('پیامک پیکربندی نشده است (SMS_USERNAME، SMS_PASSWORD و SMS_FROM را در .env بگذارید).');
        }

        try {
            $response = $this->request('SendSMS', [
                'to' => $phone,
                'from' => (string) config('messaging.sms.from'),
                'text' => $this->withUnsubscribe($body),
                'isFlash' => 'false',
            ]);
        } catch (ConnectionException) {
            return ChannelResult::failed('اتصال به ملی‌پیامک برقرار نشد. دوباره تلاش کنید.');
        }

        if (! $response->successful()) {
            return ChannelResult::failed(
                'ملی‌پیامک خطا برگرداند (HTTP '.$response->status().').',
                $response->status() === 429 || $response->serverError(),
            );
        }

        $value = trim((string) $response->json('Value'));

        // شناسه‌ی ارسال عدد بلند است؛ کد خطا کوتاه (حداکثر ۳ رقم)
        if ($response->json('RetStatus') === 1 && ctype_digit($value) && strlen($value) > 5) {
            return ChannelResult::sent($value);
        }

        // کد خطا در مستندات گاهی «110-» و گاهی «-110» نوشته می‌شود
        $code = trim($value, '-');

        return ChannelResult::failed(self::ERRORS[$code] ?? 'ارسال پیامک ناموفق بود'.($value !== '' ? " (کد {$value})" : '').'.');
    }

    /**
     * ارسال با الگوی اشتراکی ملی‌پیامک. کلید فقط در URL درخواست قرار می‌گیرد و
     * در log/exception بازتاب داده نمی‌شود؛ اعتبارسنجی TLS صریحاً روشن است.
     *
     * @param  array<int, string>  $args
     */
    public function sendPattern(string $phone, string $bodyId, array $args): ChannelResult
    {
        $key = trim((string) config('messaging.sms.pattern_key'));
        if ($key === '') {
            return ChannelResult::failed('کلید الگوی ملی‌پیامک پیکربندی نشده است.');
        }

        $base = rtrim((string) config('messaging.sms.pattern_url'), '/');
        if (! str_starts_with($base, 'https://') || str_contains($base, $key)) {
            return ChannelResult::failed('نشانی امن سرویس الگوی ملی‌پیامک معتبر نیست.');
        }

        Log::info('Melipayamak pattern SMS request', [
            'api_key' => $this->maskSecret($key),
            'to' => $this->maskPhone($phone),
            'args_count' => count($args),
        ]);

        try {
            $response = Http::withOptions(['verify' => true])
                ->acceptJson()
                ->asJson()
                ->timeout(min(5, max(1, (int) config('messaging.sms.timeout', 5))))
                ->post($base.'/'.rawurlencode($key), [
                    'bodyId' => $bodyId,
                    'to' => $phone,
                    'args' => array_values($args),
                ]);
        } catch (ConnectionException) {
            return ChannelResult::uncertain('پاسخ قطعی از ملی‌پیامک دریافت نشد؛ وضعیت ارسال نامشخص است و ارسال خودکار تکرار نمی‌شود.');
        } catch (Throwable) {
            // Exceptionهای HTTP ممکن است URL درخواست (و کلید) را در message داشته باشند.
            return ChannelResult::uncertain('پاسخ قطعی از ملی‌پیامک دریافت نشد؛ وضعیت ارسال نامشخص است و ارسال خودکار تکرار نمی‌شود.');
        }

        $recId = $response->json('recId');
        if ($response->successful() && $this->validPositiveId($recId)) {
            return ChannelResult::sent((string) $recId);
        }

        $status = $response->json('status');
        if (is_scalar($status) && trim((string) $status) !== '') {
            $safeStatus = mb_substr(str_replace($key, $this->maskSecret($key), trim((string) $status)), 0, 200);
            return ChannelResult::failed('ملی‌پیامک: '.$safeStatus);
        }

        return ChannelResult::uncertain('پاسخ ملی‌پیامک قابل تشخیص نیست؛ وضعیت ارسال نامشخص است و ارسال خودکار تکرار نمی‌شود.');
    }

    /** موجودی پنل (برای تست اتصال، بدون ارسال). */
    public function credit(): ChannelResult
    {
        try {
            $response = $this->request('GetCredit');
        } catch (ConnectionException) {
            return ChannelResult::failed('اتصال به ملی‌پیامک برقرار نشد.');
        }

        if (! $response->successful()) {
            return ChannelResult::failed('ملی‌پیامک خطا برگرداند (HTTP '.$response->status().').');
        }

        $value = trim((string) $response->json('Value'));
        $code = trim($value, '-');

        // موجودی هم می‌تواند عدد کوچک باشد؛ پس فقط کدهای دسترسی را خطا حساب می‌کنیم
        if (in_array($code, ['108', '109', '110'], true)) {
            return ChannelResult::failed(self::ERRORS[$code]);
        }

        return ChannelResult::sent($value);
    }

    /** پایان پیام «لغو11» (الزام قانونی پیامک‌های تبلیغاتی) را در صورت نبودن اضافه می‌کند. */
    public function withUnsubscribe(string $body): string
    {
        $suffix = trim((string) config('messaging.sms.unsubscribe_suffix'));
        $body = rtrim($body);

        if ($suffix === '' || Str::endsWith($body, $suffix)) {
            return $body;
        }

        return $body."\n".$suffix;
    }

    /** @param array<string, string> $data */
    private function request(string $method, array $data = [])
    {
        return Http::asForm()
            ->acceptJson()
            ->timeout((int) config('messaging.sms.timeout'))
            ->post(rtrim((string) config('messaging.sms.base_url'), '/').'/'.$method, [
                'username' => (string) config('messaging.sms.username'),
                'password' => (string) config('messaging.sms.password'),
            ] + $data);
    }

    private function validPositiveId(mixed $value): bool
    {
        if (! is_int($value) && ! (is_string($value) && preg_match('/^[0-9]+$/D', $value))) {
            return false;
        }

        return (int) $value > 0;
    }

    private function maskSecret(string $secret): string
    {
        $length = strlen($secret);
        if ($length <= 4) {
            return str_repeat('*', $length);
        }

        return substr($secret, 0, 2).str_repeat('*', min(12, $length - 4)).substr($secret, -2);
    }

    private function maskPhone(string $phone): string
    {
        return strlen($phone) < 7 ? '***' : substr($phone, 0, 3).'****'.substr($phone, -4);
    }
}
