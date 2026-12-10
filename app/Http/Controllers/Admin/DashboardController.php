<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Followup;
use App\Models\MessageLog;
use App\Models\SyncRun;
use App\Models\User;
use App\Services\AnalyticsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(AnalyticsService $analytics): View
    {
        $today = $analytics->period('today');
        $month = $analytics->period('this_month');

        $todayStats = $analytics->summary($today['start'], $today['end']);
        $monthStats = $analytics->summary($month['start'], $month['end']);

        $trendStart = now()->subDays(13)->startOfDay();
        $trendEnd = now()->endOfDay();
        $trend = $analytics->dailyCallTrend($trendStart, $trendEnd);

        $teamPerformance = $analytics->leaderboard($month['start'], $month['end']);
        $totalMonthlyTarget = (int) User::query()->agents()->active()->sum('monthly_target');

        $lastSync = SyncRun::query()->latest('started_at')->first();
        $smsWeekSent = MessageLog::query()
            ->where('status', MessageLog::STATUS_SENT)
            ->where('created_at', '>=', now()->subDays(7))
            ->count();
        $smsWeekFailed = MessageLog::query()
            ->where('status', MessageLog::STATUS_FAILED)
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        return view('admin.dashboard', [
            'monthLabel' => $month['label'],
            'stats' => [
                'total_customers' => Customer::count(),
                'pool_size' => Customer::query()->pool()->count(),
                'today_calls' => $todayStats['calls'],
                'today_success' => $todayStats['successful_calls'],
                'month_sales' => $monthStats['sales'],
                'month_calls' => $monthStats['calls'],
                'month_target' => $totalMonthlyTarget,
                'target_percent' => $totalMonthlyTarget > 0
                    ? min(999, (int) round(($monthStats['sales'] / $totalMonthlyTarget) * 100))
                    : 0,
                'overdue_followups' => Followup::query()->open()->where('due_at', '<', now())->count(),
                'today_followups' => Followup::query()->open()->whereBetween('due_at', [now(), now()->endOfDay()])->count(),
            ],
            'highlights' => [
                'active_agents' => User::query()->agents()->active()->count(),
                'wants_visit' => Customer::where('wants_visit', true)->count(),
                'wants_link' => Customer::where('wants_link', true)->where('do_not_contact', false)->count(),
                'missing_from_source' => Customer::where('missing_from_source', true)->count(),
                'sms_week_sent' => $smsWeekSent,
                'sms_week_failed' => $smsWeekFailed,
            ],
            'trend' => $trend,
            'trendMax' => max(1, (int) collect($trend)->max('total')),
            'statusBreakdown' => $analytics->customerStatusBreakdown(),
            'team' => $teamPerformance->take(8),
            'lastSync' => $lastSync,
        ]);
    }
}
