<?php

namespace Database\Seeders;

use App\Models\Status;
use Illuminate\Database\Seeder;

/** وضعیت‌های اولیه‌ی مشتری؛ مدیر بعداً می‌تواند عوضشان کند. چندبار اجرا هم امن است. */
class StatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            // نام, رنگ, final, تماس موفق, پیش‌فرض
            ['جدید', '#6366f1', false, false, true],
            ['پاسخ نداد', '#9ca3af', false, false, false],
            ['مشغول بود', '#f59e0b', false, false, false],
            ['پیگیری', '#0ea5e9', false, true, false],
            ['علاقه‌مند', '#8b5cf6', false, true, false],
            ['منتظر تصمیم', '#f97316', false, true, false],
            ['خرید کرد', '#10b981', true, true, false],
            ['نامناسب', '#ef4444', true, false, false],
            ['شماره اشتباه', '#6b7280', true, false, false],
        ];

        foreach ($statuses as $i => [$name, $color, $final, $success, $default]) {
            Status::updateOrCreate(
                ['name' => $name],
                [
                    'color' => $color,
                    'sort_order' => $i + 1,
                    'is_final' => $final,
                    'counts_as_success' => $success,
                    'is_default' => $default,
                ]
            );
        }
    }
}
