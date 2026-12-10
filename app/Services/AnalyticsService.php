<?php

namespace App\Services;

use App\Models\CallLog;
use App\Models\Customer;
use App\Models\Grade;
use App\Models\MessageLog;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Morilog\Jalali\Jalalian;

/**
 * محاسبات آماری برای داشبورد مدیر، داشبورد کارشناس، گزارش‌ها و جدول برترین‌ها.
 * همه‌ی کوئری‌ها با MySQL و SQLite سازگار هستند.
 */
final class AnalyticsService
{
    /**
     * بازه‌ی زمانی براساس انتخاب کاربر (با تقویم شمسی برای ماه جاری و ماه قبل).
     *
     * @return array{preset: string, start: Carbon, end: Carbon, from: string, to: string, label: string}
     */
    public function period(string $preset = 'this_month', ?string $from = null, ?string $to = null): array
    {
        $now = now();
        $jNow = Jalalian::fromCarbon($now);

        if ($preset === 'custom' && $from && $to) {
            try {
                $start = Carbon::parse($from)->startOfDay();
                $end = Carbon::parse($to)->endOfDay();

                if ($start->gt($end)) {
                    [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
                }

                return [
                    'preset' => 'custom',
                    'start' => $start,
                    'end' => $end,
                    'from' => $start->toDateString(),
                    'to' => $end->toDateString(),
                    'label' => jdate_fa($start, 'j F Y').' تا '.jdate_fa($end, 'j F Y'),
                ];
            } catch (\Throwable) {
                $preset = 'this_month';
            }
        }

        return match ($preset) {
            'today' => [
                'preset' => 'today',
                'start' => $now->copy()->startOfDay(),
                'end' => $now->copy()->endOfDay(),
                'from' => $now->toDateString(),
                'to' => $now->toDateString(),
                'label' => __('reports.periods.today').' ('.jdate_fa($now, 'j F').')',
            ],
            'week' => [
                'preset' => 'week',
                'start' => $now->copy()->subDays(6)->startOfDay(),
                'end' => $now->copy()->endOfDay(),
                'from' => $now->copy()->subDays(6)->toDateString(),
                'to' => $now->toDateString(),
                'label' => __('reports.periods.week'),
            ],
            'last_month' => $this->jalaliMonthRange(
                $jNow->getMonth() === 1 ? $jNow->getYear() - 1 : $jNow->getYear(),
                $jNow->getMonth() === 1 ? 12 : $jNow->getMonth() - 1,
                'last_month'
            ),
            default => $this->jalaliMonthRange($jNow->getYear(), $jNow->getMonth(), 'this_month'),
        };
    }

    /**
     * شناسه‌های وضعیت‌های «تماس موفق» و «فروش (نهایی + موفق)».
     *
     * @return array{success: array<int, int>, sales: array<int, int>, final: array<int, int>}
     */
    public function statusGroups(): array
    {
        $statuses = Status::query()->get(['id', 'is_final', 'counts_as_success']);

        return [
            'success' => $statuses->where('counts_as_success', true)->pluck('id')->values()->all(),
            'sales' => $statuses->where('is_final', true)->where('counts_as_success', true)->pluck('id')->values()->all(),
            'final' => $statuses->where('is_final', true)->pluck('id')->values()->all(),
        ];
    }

    /**
     * آمار کلی تماس‌ها و فروش در یک بازه (با فیلتر اختیاری کارشناس و گرید).
     *
     * @return array{calls: int, unique_customers: int, successful_calls: int, sales: int, conversion_rate: float, messages_sent: int}
     */
    public function summary(Carbon $start, Carbon $end, ?int $agentId = null, ?string $grade = null): array
    {
        $groups = $this->statusGroups();
        $base = $this->callsQuery($start, $end, $agentId, $grade);

        $calls = (clone $base)->count();
        $uniqueCustomers = (clone $base)->distinct()->count('customer_id');

        $successfulCalls = $groups['success'] === []
            ? 0
            : (clone $base)->whereIn('status_id', $groups['success'])->count();

        $sales = $groups['sales'] === []
            ? 0
            : (clone $base)->whereIn('status_id', $groups['sales'])->distinct()->count('customer_id');

        $messagesSent = MessageLog::query()
            ->where('status', MessageLog::STATUS_SENT)
            ->whereBetween('created_at', [$start, $end])
            ->when($agentId !== null, fn (Builder $q) => $q->where('user_id', $agentId))
            ->when($grade !== null && $grade !== '', fn (Builder $q) => $this->applyGradeToRelation($q, $grade))
            ->count();

        return [
            'calls' => $calls,
            'unique_customers' => $uniqueCustomers,
            'successful_calls' => $successfulCalls,
            'sales' => $sales,
            'conversion_rate' => $uniqueCustomers > 0 ? round(($sales / $uniqueCustomers) * 100, 1) : 0.0,
            'messages_sent' => $messagesSent,
        ];
    }

    /**
     * روند روزانه‌ی تماس‌ها برای نمودار (تا حداکثر ۳۱ روز).
     *
     * @return array<int, array{date: string, label: string, full_label: string, total: int, success: int}>
     */
    public function dailyCallTrend(Carbon $start, Carbon $end, ?int $agentId = null, ?string $grade = null): array
    {
        $groups = $this->statusGroups();
        $rangeStart = $start->copy()->startOfDay();
        $rangeEnd = $end->copy()->endOfDay();

        // اگر بازه‌ی گزارش خیلی طولانی بود، ۳۰ روز پایانی بازه را در نمودار نشان می‌دهیم
        if ($rangeStart->diffInDays($rangeEnd) > 30) {
            $rangeStart = $rangeEnd->copy()->subDays(29)->startOfDay();
        }

        $totalByDate = $this->callsQuery($rangeStart, $rangeEnd, $agentId, $grade)
            ->selectRaw('DATE(created_at) as d, COUNT(*) as c')
            ->groupBy('d')
            ->pluck('c', 'd')
            ->all();

        $successByDate = $groups['success'] === []
            ? []
            : $this->callsQuery($rangeStart, $rangeEnd, $agentId, $grade)
                ->whereIn('status_id', $groups['success'])
                ->selectRaw('DATE(created_at) as d, COUNT(*) as c')
                ->groupBy('d')
                ->pluck('c', 'd')
                ->all();

        $points = [];
        $cursor = $rangeStart->copy();

        while ($cursor->lte($rangeEnd)) {
            $key = $cursor->toDateString();
            $points[] = [
                'date' => $key,
                'label' => jdate_fa($cursor, 'j F'),
                'short' => fa(Jalalian::fromCarbon($cursor)->getDay()),
                'full_label' => jdate_fa($cursor, 'l j F'),
                'total' => (int) ($totalByDate[$key] ?? 0),
                'success' => (int) ($successByDate[$key] ?? 0),
            ];
            $cursor->addDay();
        }

        return $points;
    }

    /**
     * جدول عملکرد کارشناسان (برای گزارش مدیر، داشبورد مدیر و جدول برترین‌ها).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function agentPerformance(
        Carbon $start,
        Carbon $end,
        ?int $onlyAgentId = null,
        ?string $grade = null,
        bool $onlyActive = false,
    ): Collection {
        $groups = $this->statusGroups();

        $agents = User::query()
            ->agents()
            ->when($onlyActive, fn (Builder $q) => $q->active())
            ->when($onlyAgentId !== null, fn (Builder $q) => $q->whereKey($onlyAgentId))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get(['id', 'name', 'monthly_target', 'is_active']);

        if ($agents->isEmpty()) {
            return collect();
        }

        $agentIds = $agents->pluck('id')->all();

        $callTotals = $this->callsQuery($start, $end, null, $grade)
            ->whereIn('user_id', $agentIds)
            ->selectRaw('user_id, COUNT(*) as calls, COUNT(DISTINCT customer_id) as unique_customers')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $successTotals = $groups['success'] === []
            ? collect()
            : $this->callsQuery($start, $end, null, $grade)
                ->whereIn('user_id', $agentIds)
                ->whereIn('status_id', $groups['success'])
                ->selectRaw('user_id, COUNT(*) as c')
                ->groupBy('user_id')
                ->pluck('c', 'user_id');

        $salesTotals = $groups['sales'] === []
            ? collect()
            : $this->callsQuery($start, $end, null, $grade)
                ->whereIn('user_id', $agentIds)
                ->whereIn('status_id', $groups['sales'])
                ->selectRaw('user_id, COUNT(DISTINCT customer_id) as c')
                ->groupBy('user_id')
                ->pluck('c', 'user_id');

        $activeCustomers = Customer::query()
            ->whereIn('assigned_to', $agentIds)
            ->where(fn (Builder $q) => $q->whereNull('status_id')->orWhereNotIn('status_id', $groups['final']))
            ->selectRaw('assigned_to, COUNT(*) as c')
            ->groupBy('assigned_to')
            ->pluck('c', 'assigned_to');

        $visitRequests = Customer::query()
            ->whereIn('assigned_to', $agentIds)
            ->where('wants_visit', true)
            ->selectRaw('assigned_to, COUNT(*) as c')
            ->groupBy('assigned_to')
            ->pluck('c', 'assigned_to');

        $messagesSent = MessageLog::query()
            ->where('status', MessageLog::STATUS_SENT)
            ->whereIn('user_id', $agentIds)
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('user_id, COUNT(*) as c')
            ->groupBy('user_id')
            ->pluck('c', 'user_id');

        return $agents->map(function (User $agent) use (
            $callTotals,
            $successTotals,
            $salesTotals,
            $activeCustomers,
            $visitRequests,
            $messagesSent
        ) {
            $row = $callTotals->get($agent->id);
            $calls = (int) ($row->calls ?? 0);
            $unique = (int) ($row->unique_customers ?? 0);
            $successful = (int) ($successTotals[$agent->id] ?? 0);
            $sales = (int) ($salesTotals[$agent->id] ?? 0);
            $target = (int) $agent->monthly_target;

            return [
                'agent_id' => $agent->id,
                'name' => $agent->name,
                'is_active' => (bool) $agent->is_active,
                'monthly_target' => $target,
                'active_customers' => (int) ($activeCustomers[$agent->id] ?? 0),
                'calls' => $calls,
                'unique_customers' => $unique,
                'successful_calls' => $successful,
                'sales' => $sales,
                'conversion_rate' => $unique > 0 ? round(($sales / $unique) * 100, 1) : 0.0,
                'target_percent' => $target > 0 ? min(999, (int) round(($sales / $target) * 100)) : 0,
                'wants_visit' => (int) ($visitRequests[$agent->id] ?? 0),
                'messages_sent' => (int) ($messagesSent[$agent->id] ?? 0),
            ];
        });
    }

    /**
     * رتبه‌بندی کارشناسان فعال (برای جدول برترین‌ها و نمایش رتبه‌ی کارشناس).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function leaderboard(Carbon $start, Carbon $end): Collection
    {
        $sorted = $this->agentPerformance($start, $end, null, null, onlyActive: true)
            ->sort(function (array $a, array $b) {
                return [$b['sales'], $b['target_percent'], $b['successful_calls'], $b['calls'], $a['name']]
                    <=> [$a['sales'], $a['target_percent'], $a['successful_calls'], $a['calls'], $b['name']];
            })
            ->values();

        return $sorted->map(function (array $row, int $index) {
            $row['rank'] = $index + 1;

            return $row;
        });
    }

    /**
     * تفکیک مشتریان فعلی براساس وضعیت (برای نمودار وضعیت‌ها در داشبورد).
     *
     * @return array<int, array{id: ?int, name: string, color: string, count: int, percent: float}>
     */
    public function customerStatusBreakdown(?int $agentId = null): array
    {
        $statuses = Status::query()->ordered()->get(['id', 'name', 'color']);
        $counts = Customer::query()
            ->when($agentId !== null, fn (Builder $q) => $q->where('assigned_to', $agentId))
            ->selectRaw('status_id, COUNT(*) as c')
            ->groupBy('status_id')
            ->pluck('c', 'status_id');

        $total = (int) $counts->sum();
        $rows = [];

        foreach ($statuses as $status) {
            $count = (int) ($counts[$status->id] ?? 0);
            $rows[] = [
                'id' => $status->id,
                'name' => $status->name,
                'color' => $status->color,
                'count' => $count,
                'percent' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
            ];
        }

        $untagged = (int) ($counts[null] ?? ($counts[''] ?? 0));
        if ($untagged > 0) {
            $rows[] = [
                'id' => null,
                'name' => __('dashboard.no_status'),
                'color' => '#9ca3af',
                'count' => $untagged,
                'percent' => $total > 0 ? round(($untagged / $total) * 100, 1) : 0.0,
            ];
        }

        return $rows;
    }

    /**
     * تفکیک تماس‌های یک بازه براساس وضعیت نتیجه‌ی تماس.
     *
     * @return array<int, array{name: string, color: string, count: int, percent: float}>
     */
    public function callsByStatus(Carbon $start, Carbon $end, ?int $agentId = null, ?string $grade = null): array
    {
        $statuses = Status::query()->ordered()->get(['id', 'name', 'color'])->keyBy('id');
        $counts = $this->callsQuery($start, $end, $agentId, $grade)
            ->selectRaw('status_id, COUNT(*) as c')
            ->groupBy('status_id')
            ->pluck('c', 'status_id');

        $total = (int) $counts->sum();
        $rows = [];

        foreach ($statuses as $status) {
            $count = (int) ($counts[$status->id] ?? 0);
            if ($count === 0) {
                continue;
            }

            $rows[] = [
                'name' => $status->name,
                'color' => $status->color,
                'count' => $count,
                'percent' => $total > 0 ? round(($count / $total) * 100, 1) : 0.0,
            ];
        }

        usort($rows, fn ($a, $b) => $b['count'] <=> $a['count']);

        return $rows;
    }

    /**
     * تفکیک مشتریان، تماس‌ها و فروش براساس گرید.
     *
     * @return array<int, array{title: string, customers: int, calls: int, sales: int}>
     */
    public function gradeBreakdown(Carbon $start, Carbon $end, ?int $agentId = null): array
    {
        $groups = $this->statusGroups();
        $grades = Grade::query()->orderBy('id')->get(['id', 'title']);

        $customerCounts = Customer::query()
            ->when($agentId !== null, fn (Builder $q) => $q->where('assigned_to', $agentId))
            ->selectRaw('grade_id, COUNT(*) as c')
            ->groupBy('grade_id')
            ->pluck('c', 'grade_id');

        $callCounts = DB::table('call_logs')
            ->join('customers', 'customers.id', '=', 'call_logs.customer_id')
            ->whereBetween('call_logs.created_at', [$start, $end])
            ->when($agentId !== null, fn ($q) => $q->where('call_logs.user_id', $agentId))
            ->selectRaw('customers.grade_id, COUNT(*) as c')
            ->groupBy('customers.grade_id')
            ->pluck('c', 'grade_id');

        $saleCounts = $groups['sales'] === []
            ? collect()
            : DB::table('call_logs')
                ->join('customers', 'customers.id', '=', 'call_logs.customer_id')
                ->whereBetween('call_logs.created_at', [$start, $end])
                ->whereIn('call_logs.status_id', $groups['sales'])
                ->when($agentId !== null, fn ($q) => $q->where('call_logs.user_id', $agentId))
                ->selectRaw('customers.grade_id, COUNT(DISTINCT call_logs.customer_id) as c')
                ->groupBy('customers.grade_id')
                ->pluck('c', 'grade_id');

        $rows = [];
        foreach ($grades as $grade) {
            $rows[] = [
                'title' => $grade->title,
                'customers' => (int) ($customerCounts[$grade->id] ?? 0),
                'calls' => (int) ($callCounts[$grade->id] ?? 0),
                'sales' => (int) ($saleCounts[$grade->id] ?? 0),
            ];
        }

        $noneCustomers = (int) ($customerCounts[null] ?? ($customerCounts[''] ?? 0));
        $noneCalls = (int) ($callCounts[null] ?? ($callCounts[''] ?? 0));
        $noneSales = (int) ($saleCounts[null] ?? ($saleCounts[''] ?? 0));

        if ($noneCustomers > 0 || $noneCalls > 0 || $noneSales > 0) {
            $rows[] = [
                'title' => __('reports.no_grade'),
                'customers' => $noneCustomers,
                'calls' => $noneCalls,
                'sales' => $noneSales,
            ];
        }

        return $rows;
    }

    /** @return array{preset: string, start: Carbon, end: Carbon, from: string, to: string, label: string} */
    private function jalaliMonthRange(int $year, int $month, string $preset): array
    {
        $first = new Jalalian($year, $month, 1, 0, 0, 0);
        $last = new Jalalian($year, $month, $first->getMonthDays(), 23, 59, 59);
        $start = $first->toCarbon()->startOfDay();
        $end = $last->toCarbon()->endOfDay();

        return [
            'preset' => $preset,
            'start' => $start,
            'end' => $end,
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'label' => $first->format('F Y'),
        ];
    }

    private function callsQuery(Carbon $start, Carbon $end, ?int $agentId, ?string $grade): Builder
    {
        return CallLog::query()
            ->whereBetween('created_at', [$start, $end])
            ->when($agentId !== null, fn (Builder $q) => $q->where('user_id', $agentId))
            ->when($grade !== null && $grade !== '', fn (Builder $q) => $this->applyGradeToRelation($q, $grade));
    }

    private function applyGradeToRelation(Builder $query, string $grade): Builder
    {
        return $query->whereHas('customer', function (Builder $q) use ($grade) {
            if ($grade === 'none') {
                $q->whereNull('grade_id');
            } elseif (ctype_digit($grade)) {
                $q->where('grade_id', (int) $grade);
            }
        });
    }
}
