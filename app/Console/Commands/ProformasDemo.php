<?php

namespace App\Console\Commands;

use App\Models\Proforma;
use Database\Seeders\ProformaDemoSeeder;
use Illuminate\Console\Command;

class ProformasDemo extends Command
{
    protected $signature = 'proformas:demo {--clear : حذف فقط پیش‌فاکتورهای نمایشی}';

    protected $description = 'ساخت یا حذف داده‌های نمایشی پیش‌فاکتور';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('این فرمان در محیط production اجرا نمی‌شود.');

            return self::FAILURE;
        }

        if ($this->option('clear')) {
            Proforma::withTrashed()->where('source', Proforma::SOURCE_DEMO)->forceDelete();
            $this->info('پیش‌فاکتورهای نمایشی حذف شدند.');

            return self::SUCCESS;
        }

        app(ProformaDemoSeeder::class)->run();
        $this->info('داده‌های نمایشی پیش‌فاکتور آماده شدند.');

        return self::SUCCESS;
    }
}
