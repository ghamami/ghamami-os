<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportIndexRequest;
use App\Models\Grade;
use App\Models\User;
use App\Services\AnalyticsService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(ReportIndexRequest $request, AnalyticsService $analytics): View
    {
        $filters = [
            'period' => (string) $request->input('period', 'this_month'),
            'from' => (string) $request->input('from', ''),
            'to' => (string) $request->input('to', ''),
            'agent' => (string) $request->input('agent', ''),
            'grade' => (string) $request->input('grade', ''),
        ];

        $period = $analytics->period(
            $filters['period'],
            $filters['from'] !== '' ? $filters['from'] : null,
            $filters['to'] !== '' ? $filters['to'] : null,
        );

        $agentId = ctype_digit($filters['agent']) ? (int) $filters['agent'] : null;
        $grade = $filters['grade'] !== '' ? $filters['grade'] : null;

        $summary = $analytics->summary($period['start'], $period['end'], $agentId, $grade);
        $trend = $analytics->dailyCallTrend($period['start'], $period['end'], $agentId, $grade);
        $rows = $analytics->agentPerformance($period['start'], $period['end'], $agentId, $grade);
        $byStatus = $analytics->callsByStatus($period['start'], $period['end'], $agentId, $grade);
        $byGrade = $analytics->gradeBreakdown($period['start'], $period['end'], $agentId);

        $totals = [
            'active_customers' => (int) $rows->sum('active_customers'),
            'calls' => (int) $rows->sum('calls'),
            'unique_customers' => (int) $rows->sum('unique_customers'),
            'successful_calls' => (int) $rows->sum('successful_calls'),
            'sales' => (int) $rows->sum('sales'),
            'monthly_target' => (int) $rows->sum('monthly_target'),
            'wants_visit' => (int) $rows->sum('wants_visit'),
            'messages_sent' => (int) $rows->sum('messages_sent'),
        ];
        $totals['conversion_rate'] = $totals['unique_customers'] > 0
            ? round(($totals['sales'] / $totals['unique_customers']) * 100, 1)
            : 0.0;

        return view('admin.reports.index', [
            'filters' => $filters + ['resolved_from' => $period['from'], 'resolved_to' => $period['to']],
            'period' => $period,
            'summary' => $summary,
            'trend' => $trend,
            'trendMax' => max(1, (int) collect($trend)->max('total')),
            'rows' => $rows,
            'totals' => $totals,
            'byStatus' => $byStatus,
            'byGrade' => $byGrade,
            'agents' => User::query()->agents()->orderBy('name')->get(['id', 'name']),
            'grades' => Grade::query()->orderBy('id')->get(['id', 'title']),
            'exportUrl' => route('admin.reports.export', array_filter([
                'period' => $period['preset'],
                'from' => $period['preset'] === 'custom' ? $period['from'] : null,
                'to' => $period['preset'] === 'custom' ? $period['to'] : null,
                'agent' => $agentId,
                'grade' => $grade,
            ], fn ($v) => $v !== null && $v !== '')),
        ]);
    }

    public function export(ReportIndexRequest $request, AnalyticsService $analytics): StreamedResponse
    {
        $period = $analytics->period(
            (string) $request->input('period', 'this_month'),
            $request->input('from') ?: null,
            $request->input('to') ?: null,
        );

        $agentId = ctype_digit((string) $request->input('agent', '')) ? (int) $request->input('agent') : null;
        $grade = $request->input('grade') ?: null;

        $rows = $analytics->agentPerformance($period['start'], $period['end'], $agentId, $grade);
        $filename = "pigir-report-{$period['from']}-to-{$period['to']}.csv";

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                __('reports.columns.agent'),
                __('reports.columns.active'),
                __('reports.columns.calls'),
                __('reports.columns.unique'),
                __('reports.columns.success'),
                __('reports.columns.sales'),
                __('reports.columns.target'),
                __('reports.columns.target_percent'),
                __('reports.columns.conversion'),
                __('reports.columns.visit'),
                __('reports.columns.messages'),
            ], ',', '"', '\\');

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['name'],
                    $row['active_customers'],
                    $row['calls'],
                    $row['unique_customers'],
                    $row['successful_calls'],
                    $row['sales'],
                    $row['monthly_target'],
                    $row['target_percent'].'%',
                    $row['conversion_rate'].'%',
                    $row['wants_visit'],
                    $row['messages_sent'],
                ], ',', '"', '\\');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
