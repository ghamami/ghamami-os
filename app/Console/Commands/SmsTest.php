<?php

namespace App\Console\Commands;

use App\Services\Messaging\MelipayamakSmsChannel;
use App\Services\PhoneNormalizer;
use Illuminate\Console\Command;

class SmsTest extends Command
{
    protected $signature = 'sms:test {phone : شماره‌ی موبایل خودتان}';

    protected $description = 'یک پیامک واقعی آزمایشی می‌فرستد (از اعتبار پنل کم می‌شود)';

    public function handle(MelipayamakSmsChannel $sms): int
    {
        $phone = PhoneNormalizer::normalize((string) $this->argument('phone'));

        if ($phone === null) {
            $this->error('شماره‌ی موبایل معتبر نیست.');

            return self::FAILURE;
        }

        $result = $sms->send($phone, 'تست اتصال پیگیر: '.config('messaging.shop_url'));

        if (! $result->ok) {
            $this->error('✗ '.$result->message);

            return self::FAILURE;
        }

        $this->info('✓ پیامک ارسال شد. شناسه: '.$result->ref);

        return self::SUCCESS;
    }
}
