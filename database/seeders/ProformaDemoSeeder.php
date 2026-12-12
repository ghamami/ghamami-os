<?php

namespace Database\Seeders;

use App\Models\Proforma;
use Illuminate\Database\Seeder;

class ProformaDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        if (Proforma::withTrashed()->where('source', Proforma::SOURCE_DEMO)->exists()) {
            return;
        }

        $names = ['علی احمدی', 'سارا رضایی', 'محمد کریمی', 'مریم موسوی', 'رضا حسینی'];
        $now = now('UTC');

        for ($i = 0; $i < 30; $i++) {
            $status = match ($i % 4) {
                0 => Proforma::STATUS_PENDING,
                1 => Proforma::STATUS_IN_WAREHOUSE,
                2 => Proforma::STATUS_SENT,
                default => Proforma::STATUS_CANCELLED,
            };
            $age = match ($i % 5) {
                0 => 5,     // قیمت منقضی
                1 => 2.5,   // نزدیک به انقضا
                2 => 0.25,  // تازه
                3 => 30,    // قدیمی
                default => 1,
            };
            $registeredAt = $now->copy()->subMinutes((int) ($age * 60));

            $proforma = new Proforma;
            $proforma->forceFill([
                'fiscal_year' => 1405,
                'number' => 'DEMO-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'customer_name' => $names[$i % count($names)],
                'customer_mobile' => '0912'.str_pad((string) (1000000 + $i), 7, '0', STR_PAD_LEFT),
                'source' => Proforma::SOURCE_DEMO,
                'status' => $status,
                'total_before_discount' => $i % 7 === 0 ? null : random_int(10_000_000, 900_000_000),
                'registered_at' => $registeredAt,
                'due_at' => $registeredAt->copy()->addHours(6 + (($i % 3) * 24)),
                'cancellation_reason' => $status === Proforma::STATUS_CANCELLED ? 'نمونهٔ لغو برای نمایش' : null,
            ])->save();
        }
    }
}
