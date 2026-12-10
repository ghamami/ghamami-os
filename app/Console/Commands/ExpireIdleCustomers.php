<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Status;
use App\Services\CustomerAssigner;
use Illuminate\Console\Command;

class ExpireIdleCustomers extends Command
{
    protected $signature = 'customers:expire-idle';

    protected $description = 'مشتری‌هایی که چند روز بدون تماس مانده‌اند را به استخر برمی‌گرداند (با PIGIR_IDLE_DAYS)';

    public function handle(CustomerAssigner $assigner): int
    {
        $days = (int) config('pigir.idle_days');

        if ($days <= 0) {
            $this->info('بازگشت خودکار به استخر خاموش است (PIGIR_IDLE_DAYS=0).');

            return self::SUCCESS;
        }

        $cutoff = now()->subDays($days);
        $final = Status::finalIds();
        $total = 0;

        Customer::query()
            ->whereNotNull('assigned_to')
            ->where(fn ($q) => $q->whereNull('status_id')->orWhereNotIn('status_id', $final))
            // پیگیری‌ای که هنوز نیامده یا تازه است، مشتری را «فعال» نگه می‌دارد
            ->where(fn ($q) => $q->whereNull('next_followup_at')->orWhere('next_followup_at', '<', $cutoff))
            ->where(fn ($q) => $q->whereNull('last_contacted_at')->orWhere('last_contacted_at', '<', $cutoff))
            ->where(fn ($q) => $q->whereNull('claimed_at')->orWhere('claimed_at', '<', $cutoff))
            ->orderBy('id')
            ->chunkById(200, function ($customers) use ($assigner, &$total) {
                $total += $assigner->release($customers->pluck('id')->all(), null, 'expired');
            });

        $this->info("{$total} مشتری به استخر برگشت.");

        return self::SUCCESS;
    }
}
