<?php

return [

    // رمز اولیه‌ی کاربران ساخته‌شده توسط Seeder
    'seed_password' => env('PIGIR_SEED_PASSWORD', 'password'),

    // سقف تعداد ردیف در ایمپورت فایل
    'import_max_rows' => (int) env('PIGIR_IMPORT_MAX_ROWS', 20000),

    // ایمپورت: حداکثر حجم فایل (کیلوبایت)
    'import_max_kb' => 5120,

    // سقف مشتری‌های «فعال» (وضعیت غیرنهایی) برای هر کارشناس هنگام برداشت از استخر
    'claim_cap' => (int) env('PIGIR_CLAIM_CAP', 30),

    // حداکثر تعداد مشتری در یک بار برداشت
    'claim_batch_max' => 50,

    // اگر مشتری این‌همه روز بدون تماس بماند به استخر برمی‌گردد؛ ۰ = خاموش
    'idle_days' => (int) env('PIGIR_IDLE_DAYS', 0),

    // اطلاع‌رسانی بازگشت مشتری به استخر تا چند روز در صفحه‌ی کارشناس دیده می‌شود
    'idle_notice_days' => 3,

];
