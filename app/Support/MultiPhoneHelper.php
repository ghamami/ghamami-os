<?php

namespace App\Support;

use App\Models\Customer;
use Illuminate\Support\Collection;

/**
 * شناسایی مشتری‌های هم‌نام با شماره‌های متفاوت (مثلاً «مسعود محمدی» با چند شماره)
 * تا نشانگر چندشماره‌ای و شماره‌های دیگر هنگام هاور موس نمایش داده شوند.
 */
final class MultiPhoneHelper
{
    /**
     * @param  iterable<int, Customer>  $customers
     * @return array<int, array{count: int, phones: array<int, string>, label: string}>
     */
    public static function mapForCustomers(iterable $customers): array
    {
        $list = $customers instanceof Collection ? $customers : collect($customers);
        if ($list->isEmpty()) {
            return [];
        }

        $names = $list
            ->map(fn (Customer $c) => trim(Fa::normalize((string) ($c->full_name ?? ''))))
            ->filter(fn (string $n) => $n !== '')
            ->unique()
            ->values()
            ->all();

        if ($names === []) {
            return [];
        }

        // جستجو با یک کوئری روی کل جدول مشتریان برای یافتن شماره‌های مرتبط با هم‌نام‌ها
        $allMatches = Customer::query()
            ->whereNotNull('first_name')
            ->whereNotNull('phone')
            ->get(['id', 'first_name', 'last_name', 'phone']);

        $groupedByName = [];
        foreach ($allMatches as $row) {
            $norm = trim(Fa::normalize((string) ($row->full_name ?? '')));
            if ($norm === '' || ! in_array($norm, $names, true)) {
                continue;
            }
            $groupedByName[$norm][$row->id] = $row->phone;
        }

        $result = [];
        foreach ($list as $customer) {
            $norm = trim(Fa::normalize((string) ($customer->full_name ?? '')));
            if ($norm === '' || ! isset($groupedByName[$norm])) {
                continue;
            }

            $others = [];
            foreach ($groupedByName[$norm] as $otherId => $phone) {
                if ((int) $otherId !== (int) $customer->id && $phone && ! in_array($phone, $others, true)) {
                    $others[] = $phone;
                }
            }

            if ($others !== []) {
                $totalPhones = count($others) + 1;
                $result[$customer->id] = [
                    'count' => $totalPhones,
                    'phones' => $others,
                    'label' => fa($totalPhones).' شماره',
                ];
            }
        }

        return $result;
    }
}
