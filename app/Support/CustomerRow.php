<?php

namespace App\Support;

use App\Models\CallLog;
use App\Models\Customer;
use Carbon\CarbonInterface;

/** قالب یکسان JSON مشتری و تماس برای صفحه‌ها و پنجره‌ی تماس (همه برچسب‌ها آماده‌ی نمایش). */
final class CustomerRow
{
    /** @return array<string, mixed> */
    public static function make(Customer $customer): array
    {
        $customer->loadMissing(['grade', 'status']);
        $at = $customer->next_followup_at;

        return [
            'id' => $customer->id,
            'name' => $customer->full_name,
            'phone' => $customer->phone,
            'accounting_ref' => $customer->accounting_ref,
            'grade' => $customer->grade?->title ?? ($customer->grade_id ? '#'.$customer->grade_id : null),
            'status_id' => $customer->status_id,
            'status_name' => $customer->status?->name,
            'status_color' => $customer->status?->color,
            'followup_label' => $at ? jdate_fa($at, 'j F H:i') : null,
            'followup_state' => self::state($at),
            'last_contact' => $customer->last_contacted_at ? fa($customer->last_contacted_at->diffForHumans()) : null,
            'wants_visit' => (bool) $customer->wants_visit,
            'wants_link' => (bool) $customer->wants_link,
            'do_not_contact' => (bool) $customer->do_not_contact,
        ];
    }

    /** ردیف استخر: شماره‌ی ماسک‌شده تا کارشناس قبل از برداشتن نتواند تماس بگیرد */
    public static function pool(Customer $customer): array
    {
        $customer->loadMissing('grade');
        $phone = (string) $customer->phone;

        return [
            'id' => $customer->id,
            'name' => $customer->full_name,
            'grade' => $customer->grade?->title ?? ($customer->grade_id ? '#'.$customer->grade_id : null),
            'masked_phone' => substr($phone, 0, 4).'•••••'.substr($phone, -2),
        ];
    }

    /** @return array<string, mixed> */
    public static function log(CallLog $log): array
    {
        $log->loadMissing(['user', 'status']);

        return [
            'id' => $log->id,
            'at' => jdatetime($log->created_at),
            'ago' => fa($log->created_at->diffForHumans()),
            'user' => $log->user?->name,
            'status' => $log->status?->name,
            'color' => $log->status?->color,
            'note' => $log->note,
            'customer_note' => $log->customer_note,
            'agent_note' => $log->agent_note,
            'followup' => $log->followup_at ? jdate_fa($log->followup_at, 'l j F H:i') : null,
        ];
    }

    /** overdue | today | upcoming | null */
    public static function state(?CarbonInterface $at): ?string
    {
        if ($at === null) {
            return null;
        }

        if ($at->isPast()) {
            return 'overdue';
        }

        return $at->isToday() ? 'today' : 'upcoming';
    }
}
