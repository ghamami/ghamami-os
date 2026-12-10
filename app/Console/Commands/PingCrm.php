<?php

namespace App\Console\Commands;

use App\Services\Crm\CrmClient;
use App\Services\Crm\CrmTokenService;
use Illuminate\Console\Command;
use Throwable;

class PingCrm extends Command
{
    protected $signature = 'crm:ping';

    protected $description = 'تست اتصال به API سی‌آرام (توکن، گریدها، یک مشتری) بدون ذخیره‌ی چیزی';

    public function handle(CrmTokenService $tokens, CrmClient $client): int
    {
        $this->line('آدرس: '.config('crm.base_url'));
        $this->line('کلید API: '.(filled(config('crm.api_key')) ? 'تنظیم شده' : 'تنظیم نشده'));

        try {
            $tokens->get();
            $this->info('✓ دریافت توکن موفق بود');

            $grades = $client->grades();
            $this->info('✓ گریدها: '.count($grades).' مورد');

            $customers = $client->customersPage(1, 1);
            $this->info('✓ مشتری‌ها: ساختار پاسخ درست است ('.count($customers).' نمونه)');
        } catch (Throwable $e) {
            $this->error('✗ '.$e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
