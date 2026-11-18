<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('pigir.seed_password');

        // جلوگیری از ساخته‌شدن ادمین با رمز پیش‌فرض روی سرور واقعی
        if (app()->isProduction() && $password === 'password') {
            throw new \RuntimeException('PIGIR_SEED_PASSWORD را در .env روی یک رمز قوی تنظیم کنید.');
        }

        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'مدیر سیستم',
                'password' => $password,
                'role' => User::ROLE_ADMIN,
                'monthly_target' => 0,
                'is_active' => true,
            ]
        );

        // کارشناسان نمونه فقط برای محیط توسعه‌اند
        if (app()->isProduction()) {
            return;
        }

        $agents = [
            ['agent1', 'سارا احمدی', 20],
            ['agent2', 'علی رضایی', 25],
            ['agent3', 'مریم کریمی', 20],
            ['agent4', 'حسین موسوی', 30],
            ['agent5', 'نگین صادقی', 15],
        ];

        foreach ($agents as [$username, $name, $target]) {
            User::updateOrCreate(
                ['username' => $username],
                [
                    'name' => $name,
                    'password' => $password,
                    'role' => User::ROLE_AGENT,
                    'monthly_target' => $target,
                    'is_active' => true,
                ]
            );
        }
    }
}
