<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Followup;
use App\Services\AnalyticsService;
use App\Services\CustomerClaimer;
use App\Support\CustomerRow;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, AnalyticsService $analytics): View
    {
        $user = $request->user();
        $today = $analytics->period('today');
        $month = $analytics->period('this_month');

        $todayStats = $analytics->summary($today['start'], $today['end'], $user->id);
        $monthStats = $analytics->summary($month['start'], $month['end'], $user->id);

        $cap = (int) config('pigir.claim_cap');
        $activeCustomers = Customer::query()->activeWorkOf($user->id)->count();
        $remaining = CustomerClaimer::capacityFor($user);

        $trendStart = now()->subDays(13)->startOfDay();
        $trendEnd = now()->endOfDay();
        $trend = $analytics->dailyCallTrend($trendStart, $trendEnd, $user->id);

        $board = $analytics->leaderboard($month['start'], $month['end']);
        $myStanding = $board->firstWhere('agent_id', $user->id);

        $urgentFollowups = Followup::query()
            ->with('customer.grade')
            ->where('user_id', $user->id)
            ->open()
            ->where('due_at', '<=', now()->endOfDay())
            ->orderBy('due_at')
            ->limit(8)
            ->get()
            ->map(fn (Followup $f) => [
                'id' => $f->id,
                'name' => $f->customer?->full_name,
                'phone' => $f->customer?->phone,
                'grade' => $f->customer?->grade?->title,
                'due_label' => jdate_fa($f->due_at, 'j F H:i'),
                'state' => CustomerRow::state($f->due_at),
                'note' => $f->note,
            ]);

        $target = (int) $user->monthly_target;

        return view('agent.dashboard', [
            'monthLabel' => $month['label'],
            'stats' => [
                'today_calls' => $todayStats['calls'],
                'today_success' => $todayStats['successful_calls'],
                'active_customers' => $activeCustomers,
                'cap' => $cap,
                'remaining' => $remaining,
                'pool_size' => Customer::query()->pool()->count(),
                'overdue_followups' => Followup::query()->where('user_id', $user->id)->open()->where('due_at', '<', now())->count(),
                'today_followups' => Followup::query()->where('user_id', $user->id)->open()->whereBetween('due_at', [now(), now()->endOfDay()])->count(),
                'month_sales' => $monthStats['sales'],
                'month_calls' => $monthStats['calls'],
                'month_success' => $monthStats['successful_calls'],
                'conversion_rate' => $monthStats['conversion_rate'],
                'monthly_target' => $target,
                'target_percent' => $target > 0 ? min(999, (int) round(($monthStats['sales'] / $target) * 100)) : 0,
                'wants_link' => Customer::query()->where('assigned_to', $user->id)->where('wants_link', true)->where('do_not_contact', false)->count(),
            ],
            'expiredCount' => ActivityLog::query()
                ->where('action', 'expired')
                ->where('old_value', (string) $user->id)
                ->where('created_at', '>=', now()->subDays((int) config('pigir.idle_notice_days')))
                ->count(),
            'rank' => $myStanding['rank'] ?? null,
            'totalAgents' => $board->count(),
            'trend' => $trend,
            'trendMax' => max(1, (int) collect($trend)->max('total')),
            'urgentFollowups' => $urgentFollowups,
            'statusBreakdown' => $analytics->customerStatusBreakdown($user->id),
        ]);
    }
}
