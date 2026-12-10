<?php

namespace App\Services\Messaging;

/**
 * روبیکا — فعلاً غیرفعال.
 *
 * روبیکا API رسمی برای «ارسال پیام به شماره‌ی موبایل» ندارد؛ ربات‌های رسمی فقط به کاربری پیام
 * می‌دهند که خودش ربات را شروع کرده، و کتابخانه‌های «سلف‌بات» با حساب شخصی وارد می‌شوند که
 * خلاف قوانین روبیکا و پرریسک است. وقتی مسیر رسمی مشخص شد، فقط همین کلاس پر می‌شود
 * (بقیه‌ی سیستم، لاگ و رابط کاربری بدون تغییر کار می‌کنند).
 */
final class RubikaChannel implements MessageChannel
{
    public function name(): string
    {
        return 'rubika';
    }

    public function isAvailable(): bool
    {
        return false;
    }

    public function send(string $phone, string $body): ChannelResult
    {
        return ChannelResult::failed('ارسال روبیکا هنوز متصل نشده است.');
    }
}
