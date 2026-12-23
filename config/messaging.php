<?php

/*
 * ارسال پیام به مشتری: پیامک (ملی‌پیامک) و روبیکا.
 * مقدارهای حساس فقط در .env بمانند.
 */
return [

    // لینکی که جای {link} در قالب‌ها می‌نشیند
    'shop_url' => env('SHOP_URL', 'https://ghamami24.ir'),

    // سقف تعداد گیرنده در یک ارسال گروهی
    'batch_max' => 200,

    'sms' => [
        'base_url' => env('SMS_BASE_URL', 'https://rest.payamak-panel.com/api/SendSMS'),
        'pattern_url' => trim((string) env('SMS_PATTERN_URL', ''))
            ?: 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber',
        'pattern_body_ids' => [
            'proforma_registered' => env('SMS_PATTERN_PROFORMA_REGISTERED_BODY_ID', '621895'),
        ],
        // نام کاربری پنل ملی‌پیامک
        'username' => env('SMS_USERNAME'),
        // بهتر است «کلید API» پنل باشد نه رمز عبور (پنل ممکن است رمز را رد کند)
        'password' => env('SMS_PASSWORD'),
        // شماره‌ی خط اختصاصی فرستنده (خطوط عمومی از وب‌سرویس کار نمی‌کنند)
        'from' => env('SMS_FROM'),
        'timeout' => (int) env('SMS_TIMEOUT', 20),
        // طبق قوانین، پایان پیامِ تبلیغاتی باید «لغو11» باشد؛ خالی = اضافه نشود
        'unsubscribe_suffix' => env('SMS_UNSUBSCRIBE_SUFFIX', 'لغو11'),
        // تعرفه‌ی هر بخش پیامک برای برآورد هزینه و واحد پول
        'price_per_part' => (int) env('SMS_PRICE_PER_PART', 0),
        'currency' => env('SMS_CURRENCY', 'تومان'),
    ],

    // روبیکا: API رسمی برای ارسال به شماره‌ی موبایل وجود ندارد؛ کانال فعلاً غیرفعال است.
    'rubika' => [
        'enabled' => (bool) env('RUBIKA_ENABLED', false),
    ],
];
