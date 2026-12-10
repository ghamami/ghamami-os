<?php

namespace App\Services\Messaging;

interface MessageChannel
{
    /** sms | rubika */
    public function name(): string;

    /** آیا کانال پیکربندی و آماده‌ی ارسال است؟ */
    public function isAvailable(): bool;

    /** $phone با قالب استاندارد 09xxxxxxxxx است. */
    public function send(string $phone, string $body): ChannelResult;
}
