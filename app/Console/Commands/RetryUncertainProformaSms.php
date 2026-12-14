<?php

namespace App\Console\Commands;

use App\Services\ProformaNotificationService;
use Illuminate\Console\Command;

class RetryUncertainProformaSms extends Command
{
    protected $signature = 'proformas:sms-retry {notification : شناسهٔ notification در وضعیت uncertain}';

    protected $description = 'درخواست retry دستی برای پیامکی با وضعیت نامشخص';

    public function handle(ProformaNotificationService $notifications): int
    {
        if (! $notifications->requestManualRetry((int) $this->argument('notification'))) {
            $this->error('فقط notification با وضعیت uncertain قابل retry دستی است.');
            return self::FAILURE;
        }

        $this->info('درخواست retry دستی در صف قرار گرفت.');
        return self::SUCCESS;
    }
}
