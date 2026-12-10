<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * توزیع خودکار مشتری‌های استخر بین چند کارشناس («ورق‌پخش‌کردن»).
 *
 * مشتری‌ها به ترتیب اولویت (گرید بهتر اول) یکی‌یکی به کارشناس‌ها داده می‌شوند،
 * پس هر کارشناس ترکیب منصفانه‌ای از گریدها می‌گیرد.
 *   equal         : همه به یک اندازه
 *   fill_capacity : هر کارشناس تا سقف برداشتش پر می‌شود
 */
final class CustomerDistributor
{
    public const EQUAL = 'equal';

    public const FILL_CAPACITY = 'fill_capacity';

    /**
     * @param  array<int, int>  $agentIds
     * @param  array<int, string>  $grades  شناسه‌ی گرید یا «none»؛ خالی = همه
     * @return array{pool: int, rows: array<int, array{agent_id: int, name: string, current: int, add: int}>, allocation: array<int, array<int, int>>, total: int}
     */
    public function plan(array $agentIds, ?int $limit, array $grades, string $method): array
    {
        $agents = User::query()->agents()->active()->whereIn('id', $agentIds)->orderBy('id')->get(['id', 'name']);
        $cap = (int) config('pigir.claim_cap');

        $load = [];
        $capacity = [];
        foreach ($agents as $agent) {
            $load[$agent->id] = Customer::query()->activeWorkOf($agent->id)->count();
            $capacity[$agent->id] = $method === self::FILL_CAPACITY ? max(0, $cap - $load[$agent->id]) : PHP_INT_MAX;
        }

        $base = $this->candidates($grades);
        $pool = (clone $base)->count();

        $ids = $agents->isEmpty()
            ? []
            : $base->poolOrder()->limit($limit ?? max(1, $pool))->pluck('id')->all();

        $order = $agents->pluck('id')->all();
        $allocation = array_fill_keys($order, []);
        $n = count($order);
        $cursor = 0;

        foreach ($ids as $customerId) {
            $placed = false;

            for ($try = 0; $try < $n; $try++) {
                $agentId = $order[$cursor % $n];
                $cursor++;

                if (count($allocation[$agentId]) < $capacity[$agentId]) {
                    $allocation[$agentId][] = $customerId;
                    $placed = true;
                    break;
                }
            }

            if (! $placed) {
                break; // هیچ‌کس ظرفیت ندارد
            }
        }

        $rows = [];
        foreach ($agents as $agent) {
            $rows[] = [
                'agent_id' => $agent->id,
                'name' => $agent->name,
                'current' => $load[$agent->id],
                'add' => count($allocation[$agent->id]),
            ];
        }

        return [
            'pool' => $pool,
            'rows' => $rows,
            'allocation' => $allocation,
            'total' => array_sum(array_map('count', $allocation)),
        ];
    }

    /**
     * @param  array<int, int>  $agentIds
     * @param  array<int, string>  $grades
     * @return array{pool: int, rows: array<int, array<string, mixed>>, total: int}
     */
    public function run(array $agentIds, ?int $limit, array $grades, string $method, User $by): array
    {
        $result = DB::transaction(function () use ($agentIds, $limit, $grades, $method, $by) {
            $plan = $this->plan($agentIds, $limit, $grades, $method);
            $now = now();
            $assigned = array_fill_keys(array_keys($plan['allocation']), 0);
            $logs = [];

            foreach ($plan['allocation'] as $agentId => $ids) {
                foreach (array_chunk($ids, 500) as $chunk) {
                    // فقط آن‌هایی که هنوز آزادند (اگر بین پیش‌نمایش و اجرا کسی برداشته باشد)
                    $free = Customer::query()->pool()->whereIn('id', $chunk)->lockForUpdate()->pluck('id')->all();

                    if ($free === []) {
                        continue;
                    }

                    Customer::query()->whereIn('id', $free)->update([
                        'assigned_to' => $agentId,
                        'claimed_at' => $now,
                        'locked_by' => null,
                        'locked_at' => null,
                    ]);

                    $assigned[$agentId] += count($free);

                    foreach ($free as $customerId) {
                        $logs[] = [
                            'user_id' => $by->id,
                            'customer_id' => $customerId,
                            'action' => 'distributed',
                            'old_value' => null,
                            'new_value' => (string) $agentId,
                            'created_at' => $now,
                        ];
                    }
                }
            }

            foreach (array_chunk($logs, 500) as $chunk) {
                ActivityLog::query()->insert($chunk);
            }

            foreach ($plan['rows'] as &$row) {
                $row['add'] = $assigned[$row['agent_id']] ?? 0;
            }
            unset($row);

            return ['pool' => $plan['pool'], 'rows' => $plan['rows'], 'total' => array_sum($assigned)];
        });

        return $result;
    }

    /** @param array<int, string> $grades */
    private function candidates(array $grades): Builder
    {
        $query = Customer::query()->pool();

        if ($grades === []) {
            return $query;
        }

        $ids = array_values(array_filter($grades, fn ($g) => ctype_digit((string) $g)));
        $none = in_array('none', $grades, true);

        return $query->where(function (Builder $q) use ($ids, $none) {
            if ($ids !== []) {
                $q->whereIn('grade_id', array_map('intval', $ids));
            }

            if ($none) {
                $ids === [] ? $q->whereNull('grade_id') : $q->orWhereNull('grade_id');
            }
        });
    }
}
