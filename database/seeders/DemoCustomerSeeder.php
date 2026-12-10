<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Grade;
use App\Models\Status;
use Illuminate\Database\Seeder;

/**
 * فقط برای دیدن ظاهر لیست بدون اتصال به API (اختیاری):
 *   php artisan db:seed --class=DemoCustomerSeeder
 * در محیط واقعی اجرا نمی‌شود.
 */
class DemoCustomerSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        foreach (['A+', 'A', 'B', 'C', 'D'] as $i => $title) {
            Grade::firstOrCreate(['id' => $i + 1], ['title' => $title]);
        }

        $first = ['علی', 'سارا', 'محمد', 'مریم', 'رضا', 'زهرا', 'حسین', 'فاطمه', 'امیر', 'نگار'];
        $last = ['احمدی', 'رضایی', 'کریمی', 'موسوی', 'حسینی', 'صادقی', 'نوری', 'جعفری'];
        $statusIds = Status::pluck('id')->all();

        for ($i = 0; $i < 40; $i++) {
            Customer::create([
                'first_name' => $first[array_rand($first)],
                'last_name' => $last[array_rand($last)],
                'phone' => '0912'.str_pad((string) random_int(0, 9999999), 7, '0', STR_PAD_LEFT),
                'grade_id' => random_int(1, 5),
                'source' => Customer::SOURCE_MANUAL,
                'status_id' => $statusIds ? $statusIds[array_rand($statusIds)] : null,
            ]);
        }
    }
}
