<?php

namespace App\Support;

final class ProformaActivityRegistry
{
    /** @var array<string, string> */
    private const EVENTS = [
        'proforma_created' => 'پیش‌فاکتور ثبت شد',
        'proforma_updated' => 'پیش‌فاکتور ویرایش شد',
        'proforma_scheduled' => 'مهلت یا یادداشت تغییر کرد',
        'proforma_sent_to_warehouse' => 'تحویل به انبار ثبت شد',
        'proforma_marked_sent' => 'ارسال پیش‌فاکتور ثبت شد',
        'proforma_cancelled' => 'پیش‌فاکتور لغو شد',
        'proforma_reverted' => 'وضعیت پیش‌فاکتور بازگردانی شد',
        'proforma_delivery_preference_selected' => 'مشتری نوع تحویل را انتخاب کرد',
        'proforma_notification_sent' => 'پیامک خودکار پیش‌فاکتور ارسال شد',
        'proforma_notification_failed' => 'ارسال پیامک پیش‌فاکتور ناموفق بود',
        'proforma_notification_uncertain' => 'وضعیت ارسال پیامک نامشخص است',
        'proforma_notification_manual_retry_requested' => 'retry دستی پیامک درخواست شد',
    ];

    /** @return array<string, string> */
    public static function events(): array
    {
        return self::EVENTS;
    }

    public static function title(string $action): string
    {
        $key = 'proformas.timeline_actions.'.$action;
        $translated = __($key);

        return $translated !== $key ? $translated : (self::EVENTS[$action] ?? 'رویداد پیش‌فاکتور');
    }
}
