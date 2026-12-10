<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * برداشت مشتری از استخر توسط کارشناس («برای خودم بردار»).
 *
 * هم‌زمانی: ردیف کارشناس قفل می‌شود (سقف برداشتِ هم‌زمان از دو تب رد نشود) و
 * مشتری‌ها با lockForUpdate خوانده می‌شوند (دو کارشناس یک مشتری را نمی‌گیرند).
 */
final class CustomerClaimer
{
    public static function capacityFor(User $agent): int
    {
        $cap = (int) config('pigir.claim_cap');

        return max(0, $cap - Customer::query()->activeWorkOf($agent->id)->count());
    }

    /**
     * @param  array<int, int>  $ids
     * @return array{claimed: int, taken: int, cap_blocked: int, remaining: int}
     */
    public function claim(array $ids, User $agent): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        return DB::transaction(function () use ($ids, $agent) {
            User::query()->whereKey($agent->id)->lockForUpdate()->first();

            $remaining = self::capacityFor($agent);

            $free = Customer::query()
                ->pool()
                ->whereIn('id', $ids)
                ->lockForUpdate()
                ->get(['id'])
                ->sortBy(fn (Customer $c) => array_search($c->id, $ids, true))
                ->values();

            $taken = count($ids) - $free->count(); // قبلاً کس دیگری برداشته یا از استخر خارج شده
            $selected = $free->take($remaining);
            $capBlocked = $free->count() - $selected->count();

            if ($selected->isNotEmpty()) {
                $now = now();

                Customer::query()->whereIn('id', $selected->pluck('id'))->update([
                    'assigned_to' => $agent->id,
                    'claimed_at' => $now,
                    'locked_by' => null,
                    'locked_at' => null,
                ]);

                ActivityLog::query()->insert($selected->map(fn (Customer $c) => [
                    'user_id' => $agent->id,
                    'customer_id' => $c->id,
                    'action' => 'claimed',
                    'old_value' => null,
                    'new_value' => (string) $agent->id,
                    'created_at' => $now,
                ])->all());
            }

            return [
                'claimed' => $selected->count(),
                'taken' => $taken,
                'cap_blocked' => $capBlocked,
                'remaining' => $remaining - $selected->count(),
            ];
        });
    }
}
