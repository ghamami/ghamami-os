<?php

namespace App\Services\Messaging;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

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
}
