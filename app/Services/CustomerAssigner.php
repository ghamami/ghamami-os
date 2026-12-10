<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Followup;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** اختصاص و رها کردن مشتری‌ها توسط مدیر؛ هر تغییر در activity_logs ثبت می‌شود. */
final class CustomerAssigner
{
    /**
     * مشتری‌ها را به یک کارشناس می‌دهد (انتقال از کارشناس قبلی هم همین است).
     *
     * @param  array<int, int>  $ids
     * @return int تعداد مشتری‌هایی که واقعاً عوض شدند
     */
    public function assign(array $ids, User $agent, User $by): int
    {
        $changed = 0;

        DB::transaction(function () use ($ids, $agent, $by, &$changed) {
            $now = now();
            $customers = Customer::query()->whereIn('id', $ids)->lockForUpdate()->get(['id', 'assigned_to']);

            $changeIds = [];
            $logs = [];

            foreach ($customers as $customer) {
                if ($customer->assigned_to === $agent->id) {
                    continue;
                }

                $changeIds[] = $customer->id;
                $logs[] = [
                    'user_id' => $by->id,
                    'customer_id' => $customer->id,
                    'action' => 'assigned',
                    'old_value' => $customer->assigned_to ? (string) $customer->assigned_to : null,
                    'new_value' => (string) $agent->id,
                    'created_at' => $now,
                ];
            }

            foreach (array_chunk($changeIds, 500) as $chunk) {
                Customer::query()->whereIn('id', $chunk)->update([
                    'assigned_to' => $agent->id,
                    'claimed_at' => $now,
                    'locked_by' => null,
                    'locked_at' => null,
                ]);

                // پیگیری‌های باز همراه مشتری به کارشناس جدید می‌رود
                Followup::query()->whereIn('customer_id', $chunk)->whereNull('done_at')->update(['user_id' => $agent->id]);
            }

            if ($logs !== []) {
                ActivityLog::query()->insert($logs);
            }

            $changed = count($changeIds);
        });

        return $changed;
    }

    /**
     * مشتری‌ها را بدون صاحب می‌کند (به استخر برمی‌گردد). $by = null یعنی عملیات سیستمی (مثل انقضا).
     *
     * @param  array<int, int>  $ids
     * @return int تعداد مشتری‌هایی که واقعاً رها شدند
     */
    public function release(array $ids, ?User $by = null, string $action = 'released'): int
    {
        $released = 0;

        DB::transaction(function () use ($ids, $by, $action, &$released) {
            $now = now();
            $customers = Customer::query()
                ->whereIn('id', $ids)
                ->whereNotNull('assigned_to')
                ->lockForUpdate()
                ->get(['id', 'assigned_to']);

            $logs = $customers->map(fn ($c) => [
                'user_id' => $by?->id,
                'customer_id' => $c->id,
                'action' => $action,
                'old_value' => (string) $c->assigned_to,
                'new_value' => null,
                'created_at' => $now,
            ])->all();

            foreach ($customers->pluck('id')->chunk(500) as $chunk) {
                Customer::query()->whereIn('id', $chunk)->update([
                    'assigned_to' => null,
                    'claimed_at' => null,
                    'next_followup_at' => null,
                    'locked_by' => null,
                    'locked_at' => null,
                ]);

                // پیگیری باز بدون صاحب بی‌معنی است
                Followup::query()->whereIn('customer_id', $chunk)->whereNull('done_at')->delete();
            }

            if ($logs !== []) {
                ActivityLog::query()->insert($logs);
            }

            $released = count($logs);
        });

        return $released;
    }
}
