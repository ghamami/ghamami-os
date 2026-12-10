<?php

namespace App\Console\Commands;

use App\Services\Messaging\MelipayamakSmsChannel;
use Illuminate\Console\Command;

class SmsCredit extends Command
{
    protected $signature = 'sms:credit';

    protected $description = 'تست اتصال به ملی‌پیامک و نمایش موجودی پنل (چیزی ارسال نمی‌شود)';

    public function handle(MelipayamakSmsChannel $sms): int
    {
        $this->line('آدرس: '.config('messaging.sms.base_url'));
        $this->line('نام کاربری: '.(filled(config('messaging.sms.username')) ? 'تنظیم شده' : 'تنظیم نشده'));
        $this->line('رمز/کلید API: '.(filled(config('messaging.sms.password')) ? 'تنظیم شده' : 'تنظیم نشده'));
        $this->line('خط فرستنده: '.(filled(config('messaging.sms.from')) ? config('messaging.sms.from') : 'تنظیم نشده'));

        $result = $sms->credit();

        if (! $result->ok) {
            $this->error('✗ '.$result->message);

            return self::FAILURE;
        }

        $this->info('✓ اتصال برقرار است. موجودی: '.$result->ref);

        return self::SUCCESS;
    }
}
