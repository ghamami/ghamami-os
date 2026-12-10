<?php

/*
 * اتصال به API سی‌آرام (فروشگاه). مقدار حساس فقط در .env بماند.
 */
return [

    'base_url' => env('CRM_BASE_URL', 'https://ghamami24.ir/api/shop/v1'),

    // کلید ساخته‌شده در پنل مدیریت فروشگاه (dsk_...). هرگز در کد قرار نگیرد.
    'api_key' => env('CRM_API_KEY'),

    'timeout' => (int) env('CRM_TIMEOUT', 20),

    // حداکثر مجاز در API: ۲۰۰
    'page_size' => (int) env('CRM_PAGE_SIZE', 200),

    // فاصله‌ی بین دو درخواست پیاپی (میلی‌ثانیه)، برای فشار نیاوردن به سرور سی‌آرام
    'request_delay_ms' => (int) env('CRM_REQUEST_DELAY_MS', 150),

    // سقف صفحه‌ها برای جلوگیری از حلقه‌ی بی‌پایان
    'max_pages' => 500,

    // توکن ۲۴ ساعته است؛ این مقدار (ثانیه) زودتر از انقضا دور انداخته می‌شود
    'token_margin' => 300,

    'endpoints' => [
        'token' => 'auth/token',
        'customers' => 'customers',
        'grades' => 'grades',
    ],
];
