<?php

namespace App\Services\Messaging;

/** نتیجه‌ی ارسال از یک کانال. */
final class ChannelResult
{
    public function __construct(
        public readonly bool $ok,
        public readonly string $message = '',
        public readonly ?string $ref = null,
        public readonly bool $retryable = false,
        public readonly bool $uncertain = false,
    ) {}

    public static function sent(?string $ref = null): self
    {
        return new self(true, '', $ref);
    }

    public static function failed(string $message, bool $retryable = false): self
    {
        return new self(false, $message, null, $retryable);
    }

    public static function uncertain(string $message): self
    {
        return new self(false, $message, null, false, true);
    }
}
