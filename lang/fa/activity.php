<?php

return [
    'title' => 'تاریخچه‌ی فعالیت‌ها',
    'subtitle' => 'ردپای همه‌ی عملیات مهم سیستم: ثبت تماس، اختصاص، برداشت از استخر، رهاسازی و تغییر تنظیمات.',

    'stats' => [
        'total' => 'کل رویدادها',
        'calls' => 'تماس‌های ثبت‌شده',
        'assignments' => 'اختصاص و توزیع',
        'pool_moves' => 'گردش استخر',
    ],

    'filters' => [
        'search' => 'جستجوی مشتری',
        'search_placeholder' => 'نام، شماره یا کد حسابداری…',
        'action' => 'نوع عملیات',
        'user' => 'انجام‌دهنده',
        'from' => 'از تاریخ',
        'to' => 'تا تاریخ',
        'all' => 'همه',
        'system_only' => 'سیستم (خودکار)',
        'apply' => 'اعمال فیلتر',
        'clear' => 'پاک کردن فیلتر',
    ],

    'columns' => [
        'time' => 'زمان',
        'action' => 'عملیات',
        'actor' => 'انجام‌دهنده',
        'ip' => 'نشانی IP',
        'subject' => 'موضوع',
        'customer' => 'مشتری',
        'detail' => 'شرح تغییر',
    ],

    'actions' => [
        'call' => 'ثبت تماس',
        'assigned' => 'اختصاص دستی',
        'released' => 'رهاسازی به استخر',
        'claimed' => 'برداشت از استخر',
        'distributed' => 'توزیع خودکار',
        'expired' => 'بازگشت خودکار',
        'site_issue_reported' => 'گزارش مشکل سایت',
        'site_issue_status' => 'تغییر وضعیت ایراد سایت',
        'settings_updated' => 'تغییر تنظیمات',
        'role_created' => 'ساخت نقش',
        'role_updated' => 'ویرایش نقش',
        'role_activated' => 'فعال‌سازی نقش',
        'role_deactivated' => 'غیرفعال‌سازی نقش',
        'user_role_assigned' => 'تخصیص نقش کاربر',
        'user_created' => 'ساخت کاربر',
        'user_activated' => 'فعال‌سازی کاربر',
        'user_deactivated' => 'غیرفعال‌سازی کاربر',
        'user_role_changed' => 'تغییر نقش کاربر',
        'security_lockout_blocked' => 'جلوگیری امنیتی از قفل‌شدن مدیران',
        'menu_layout_updated' => 'ویرایش چیدمان منوی سایدبار',
        'menu_layout_reset' => 'بازنشانی چیدمان منوی سایدبار',
    ],

    'details' => [
        'call' => 'تغییر وضعیت از «:from» به «:to»',
        'assigned' => 'اختصاص از استخر به «:to»',
        'reassigned' => 'انتقال از «:from» به «:to»',
        'distributed' => 'توزیع خودکار به «:to»',
        'claimed' => 'برداشته شد توسط «:to»',
        'released' => 'آزاد شد از «:from» به استخر',
        'expired' => 'به‌خاطر بی‌تماسی از «:from» به استخر برگشت',
        'site_issue_reported' => 'ارجاع مشکل سایت به «:site»',
        'site_issue_status' => 'وضعیت ایراد سایت از «:from» به «:to» تغییر کرد',
        'settings' => 'ویرایش تنظیمات: :fields',
        'settings_generic' => 'تنظیمات سیستم بروزرسانی شد',
    ],

    'subjects' => [
        'role' => 'نقش',
        'user' => 'کاربر',
    ],
    'audit_change' => 'قبل: :before | بعد: :after',

    'system' => 'سیستم',
    'pool_label' => 'استخر',
    'no_status' => 'بدون وضعیت',
    'no_customer' => '—',
    'empty_title' => 'فعالیتی پیدا نشد',
    'empty_description' => 'هنوز رویدادی ثبت نشده یا فیلترهای انتخاب‌شده نتیجه‌ای ندارند.',
];
