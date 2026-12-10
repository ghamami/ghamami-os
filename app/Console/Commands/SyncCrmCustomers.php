<?php

namespace App\Console\Commands;

use App\Services\Crm\CustomerSyncService;
use App\Services\Crm\SyncAlreadyRunningException;
use Illuminate\Console\Command;
use Throwable;

class SyncCrmCustomers extends Command
{
    protected $signature = 'crm:sync {--trigger=cli : cli | schedule | manual}';

    protected $description = 'همگام‌سازی مشتری‌ها و گریدها از API سی‌آرام';

    public function handle(CustomerSyncService $sync): int
    {
        try {
            $run = $sync->run(null, (string) $this->option('trigger'));
        } catch (SyncAlreadyRunningException) {
            $this->warn('یک همگام‌سازی دیگر در حال اجراست؛ این بار رد شد.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('همگام‌سازی ناموفق بود: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('همگام‌سازی انجام شد.');
        $this->table(
            ['دیده‌شده', 'جدید', 'بروزرسانی', 'نامعتبر', 'تداخل', 'گم‌شده', 'گرید'],
            [[
                $run->customers_seen, $run->customers_created, $run->customers_updated,
                $run->skipped_invalid, $run->skipped_conflict, $run->marked_missing, $run->grades_synced,
            ]]
        );

        if ($run->notes) {
            $this->warn($run->notes);
        }

        return self::SUCCESS;
    }
}
