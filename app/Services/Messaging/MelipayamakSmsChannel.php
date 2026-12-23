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

    /** خطاهای اختصاصی الگوی BaseServiceNumber که مستند شده‌اند. */
    private const PATTERN_ERRORS = [
        '10' => 'متغیر الگوی پیامک نمی‌تواند لینک باشد.',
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

    /** @param  array<int, string>  $args */
    public function sendPattern(string $phone, string $bodyId, array $args): ChannelResult
    {
        $username = trim((string) config('messaging.sms.username'));
        $password = trim((string) config('messaging.sms.password'));
        if ($username === '' || $password === '') {
            return ChannelResult::failed('نام کاربری یا رمز عبور سرویس پیامک پیکربندی نشده است.');
        }

        if (trim($bodyId) === '') {
            return ChannelResult::failed('شناسهٔ الگوی پیامک پیکربندی نشده است.');
        }

        $base = trim((string) config('messaging.sms.pattern_url'));
        if ($base === '') {
            $base = 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber';
        }
        $base = rtrim($base, '/');
        if (! str_starts_with($base, 'https://')
            || str_contains($base, $username)
            || str_contains($base, $password)) {
            return ChannelResult::failed('نشانی امن سرویس الگوی ملی‌پیامک معتبر نیست.');
        }

        foreach ($args as $argument) {
            if (preg_match('/(?:https?:\/\/|www\.)/i', (string) $argument) === 1) {
                return ChannelResult::failed('ارسال لینک به‌عنوان متغیر الگوی پیامک مجاز نیست.');
            }
            if (str_contains((string) $argument, ';')) {
                return ChannelResult::failed('متغیر الگوی پیامک نمی‌تواند جداکنندهٔ آرگومان داشته باشد.');
            }
        }

        Log::info('Melipayamak pattern SMS request', [
            'body_id' => $bodyId,
            'to' => $this->maskPhone($phone),
            'args_count' => count($args),
        ]);

        try {
            $response = Http::withOptions(['verify' => true])
                ->acceptJson()
                ->asForm()
                ->timeout(min(5, max(1, (int) config('messaging.sms.timeout', 5))))
                ->post($base, [
                    'username' => $username,
                    'password' => $password,
                    'text' => implode(';', array_map('strval', array_values($args))),
                    'to' => $phone,
                    'bodyId' => $bodyId,
                ]);
        } catch (ConnectionException) {
            return ChannelResult::uncertain('پاسخ قطعی از ملی‌پیامک دریافت نشد؛ وضعیت ارسال نامشخص است و ارسال خودکار تکرار نمی‌شود.');
        } catch (Throwable) {
            // Exceptionهای HTTP ممکن است جزئیات درخواست یا credentials را در message داشته باشند.
            return ChannelResult::uncertain('پاسخ قطعی از ملی‌پیامک دریافت نشد؛ وضعیت ارسال نامشخص است و ارسال خودکار تکرار نمی‌شود.');
        }

        $value = $response->json('Value');
        $retStatus = $response->json('RetStatus');
        $rawStatusText = $response->json('StrRetStatus');
        $statusText = is_scalar($rawStatusText) ? trim((string) $rawStatusText) : '';

        if ($response->successful()
            && is_scalar($retStatus)
            && trim((string) $retStatus) === '1'
            && strcasecmp($statusText, 'Ok') === 0) {
            return ChannelResult::sent($this->safeProviderValue(
                $value,
                $username,
                $password,
                $phone,
                $args,
            ));
        }

        $rawCode = is_scalar($value) ? trim((string) $value) : '';
        if (trim($rawCode, '-') === '10') {
            return ChannelResult::failed(self::PATTERN_ERRORS['10']);
        }

        $safeCode = $this->safeProviderCode($rawCode, $username, $password, $phone, $args);
        if ($safeCode !== '') {
            return ChannelResult::failed('ارسال الگوی پیامک ناموفق بود (کد '.$safeCode.').');
        }

        if ((is_scalar($retStatus) && trim((string) $retStatus) !== '1')
            || ($statusText !== '' && strcasecmp($statusText, 'Ok') !== 0)) {
            return ChannelResult::failed('ارسال الگوی پیامک ناموفق بود.');
        }

        if (! $response->successful()) {
            return ChannelResult::failed(
                'ملی‌پیامک خطا برگرداند (HTTP '.$response->status().').',
                $response->status() === 429 || $response->serverError(),
            );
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

    /**
     * Only expose compact numeric provider codes, never free-form provider response text.
     *
     * @param  array<int, string>  $args
     */
    private function safeProviderCode(
        string $rawCode,
        string $username,
        string $password,
        string $phone,
        array $args,
    ): string {
        $candidate = trim($rawCode);
        if (preg_match('/^-?[0-9]{1,6}-?$/D', $candidate) !== 1) {
            return '';
        }

        $sensitiveValues = array_filter(
            [$username, $password, $phone, ...array_map('strval', $args)],
            fn (string $value) => $value !== '',
        );
        foreach ($sensitiveValues as $sensitiveValue) {
            if (str_contains($sensitiveValue, $candidate) || str_contains($candidate, $sensitiveValue)) {
                return '';
            }
        }

        return $candidate;
    }

    /**
     * Do not surface a provider reference if it could be an echoed credential or payload value.
     *
     * @param  array<int, string>  $args
     */
    private function safeProviderValue(
        mixed $value,
        string $username,
        string $password,
        string $phone,
        array $args,
    ): ?string {
        if (! is_scalar($value)) {
            return null;
        }

        $candidate = trim((string) $value);
        if ($candidate === '' || preg_match('/^[0-9]{1,20}$/D', $candidate) !== 1) {
            return null;
        }

        $sensitiveValues = array_filter(
            [$username, $password, $phone, ...array_map('strval', $args)],
            fn (string $sensitiveValue) => $sensitiveValue !== '',
        );
        foreach ($sensitiveValues as $sensitiveValue) {
            if (str_contains($sensitiveValue, $candidate) || str_contains($candidate, $sensitiveValue)) {
                return null;
            }
        }

        return $candidate;
    }

    private function maskPhone(string $phone): string
    {
        return strlen($phone) < 7 ? '***' : substr($phone, 0, 3).'****'.substr($phone, -4);
    }
}
