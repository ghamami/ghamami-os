<?php

namespace App\Services;

/**
 * فهرست مرکزی دسترسی‌های قابل اختصاص به رول‌های سفارشی در سیستم.
 */
final class PermissionRegistry
{
    /** @return array<string, array{label: string, group: string}> */
    public static function all(): array
    {
        return [
            'admin.dashboard.view' => ['label' => 'مشاهده داشبورد مدیر', 'group' => 'مدیر'],
            'customers.view_own' => ['label' => 'مشاهده مشتریان من (کارشناس)', 'group' => 'مشتریان و استخر'],
            'customers.view_all' => ['label' => 'مشاهده همه‌ی مشتریان (مدیر)', 'group' => 'مشتریان و استخر'],
            'customers.assign' => ['label' => 'اختصاص و رهاسازی مشتری (مدیر)', 'group' => 'مشتریان و استخر'],
            'pool.view' => ['label' => 'مشاهده استخر مشتریان (کارشناس)', 'group' => 'مشتریان و استخر'],
            'pool.claim' => ['label' => 'برداشت از استخر (کارشناس)', 'group' => 'مشتریان و استخر'],
            'pool.distribute' => ['label' => 'توزیع خودکار استخر (مدیر)', 'group' => 'مشتریان و استخر'],
            'calls.record' => ['label' => 'ثبت تماس و پیگیری (کارشناس)', 'group' => 'تماس و پیگیری'],
            'followups.view' => ['label' => 'مشاهده پیگیری‌های من (کارشناس)', 'group' => 'تماس و پیگیری'],
            'followups.view_all' => ['label' => 'مشاهده تقویم پیگیری همه (مدیر)', 'group' => 'تماس و پیگیری'],
            'messages.send' => ['label' => 'ارسال پیامک و لینک (کارشناس)', 'group' => 'پیام‌رسانی و نظرسنجی'],
            'messages.logs_own' => ['label' => 'مشاهده لاگ پیام‌های خود (کارشناس)', 'group' => 'پیام‌رسانی و نظرسنجی'],
            'messages.logs_all' => ['label' => 'مشاهده لاگ همه‌ی پیام‌ها (مدیر)', 'group' => 'پیام‌رسانی و نظرسنجی'],
            'surveys.participate' => ['label' => 'ثبت پاسخ نظرسنجی مشتری (کارشناس)', 'group' => 'پیام‌رسانی و نظرسنجی'],
            'surveys.manage' => ['label' => 'ساخت و مدیریت نظرسنجی‌ها (مدیر)', 'group' => 'پیام‌رسانی و نظرسنجی'],
            'issues.report' => ['label' => 'گزارش مشکل سایت مشتری (کارشناس)', 'group' => 'ایراد سایت'],
            'issues.manage' => ['label' => 'مدیریت ارجاعات و سایت‌های هدف (مدیر)', 'group' => 'ایراد سایت'],
            'imports.run' => ['label' => 'ایمپورت، ثبت دستی و سینک با API', 'group' => 'ابزار و مدیریت'],
            'distribution.manage' => ['label' => 'توزیع مشتریان (پیش‌نمایش/اجرا) (مدیر)', 'group' => 'ابزار و مدیریت'],
            'reports.view' => ['label' => 'مشاهده گزارش‌های مدیریتی', 'group' => 'ابزار و مدیریت'],
            'leaderboard.view' => ['label' => 'مشاهدهٔ جدول بهترین‌ها (کارشناس)', 'group' => 'گزارش‌ها و رتبه‌بندی'],
            'logs.activities' => ['label' => 'مشاهده لاگ فعالیت‌ها (مدیر)', 'group' => 'ابزار و مدیریت'],
            'users.manage' => ['label' => 'مدیریت کاربران (مدیر)', 'group' => 'ابزار و مدیریت'],
            'roles.manage' => ['label' => 'مدیریت نقش‌ها و دسترسی‌ها (مدیر)', 'group' => 'ابزار و مدیریت'],
            'menus.manage' => ['label' => 'مدیریت منوی سایدبار (مدیر)', 'group' => 'ابزار و مدیریت'],
            'proformas.view' => ['label' => 'مشاهدهٔ پیش‌فاکتورها', 'group' => 'پیش‌فاکتور و ارسال'],
            'proformas.schedule' => ['label' => 'زمان‌بندی پیش‌فاکتور', 'group' => 'پیش‌فاکتور و ارسال'],
            'proformas.stamp' => ['label' => 'ثبت ارسال پیش‌فاکتور', 'group' => 'پیش‌فاکتور و ارسال'],
            'proformas.cancel' => ['label' => 'لغو پیش‌فاکتور', 'group' => 'پیش‌فاکتور و ارسال'],
            'proformas.manual' => ['label' => 'ثبت دستی پیش‌فاکتور', 'group' => 'پیش‌فاکتور و ارسال'],
            'proformas.revert' => ['label' => 'بازگردانی وضعیت پیش‌فاکتور', 'group' => 'پیش‌فاکتور و ارسال'],
            'proformas.reports' => ['label' => 'گزارش‌های پیش‌فاکتور', 'group' => 'پیش‌فاکتور و ارسال'],
            'proformas.settings' => ['label' => 'تنظیمات پیش‌فاکتور', 'group' => 'پیش‌فاکتور و ارسال'],
            'statuses.manage' => ['label' => 'مدیریت وضعیت‌ها (مدیر)', 'group' => 'ابزار و مدیریت'],
            'templates.manage' => ['label' => 'مدیریت قالب‌های پیامک (مدیر)', 'group' => 'ابزار و مدیریت'],
            'settings.manage' => ['label' => 'مدیریت تنظیمات سیستم (مدیر)', 'group' => 'ابزار و مدیریت'],
        ];
    }

    /** @return array<int, string> */
    public static function defaultAgentPermissions(): array
    {
        return [
            'customers.view_own',
            'pool.claim',
            'calls.record',
            'followups.view',
            'messages.send',
            'messages.logs_own',
            'surveys.participate',
            'issues.report',
            'leaderboard.view',
            'proformas.view',
        ];
    }
}
