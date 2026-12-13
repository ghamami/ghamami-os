<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\Fa;
use App\Support\ProformaActivityRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Morilog\Jalali\Jalalian;

class ProformaActivityController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $filters = $request->validate([
            'event' => ['nullable', 'string', 'in:'.implode(',', array_keys(ProformaActivityRegistry::events()))],
            'actor' => ['nullable', 'integer', 'min:1'],
            'range' => ['nullable', 'in:3,today,7,30'],
            'before' => ['nullable', 'integer', 'min:1'],
        ]);
        $range = $filters['range'] ?? '3';
        $nowTehran = now('Asia/Tehran');
        $from = match ($range) {
            'today' => $nowTehran->copy()->startOfDay(),
            '7' => $nowTehran->copy()->subDays(6)->startOfDay(),
            '30' => $nowTehran->copy()->subDays(29)->startOfDay(),
            default => $nowTehran->copy()->subDays(2)->startOfDay(),
        };
        $query = ActivityLog::query()
            ->with(['user:id,name', 'subjectProforma:id,number'])
            ->where('subject_type', 'proforma')
            ->whereIn('action', array_keys(ProformaActivityRegistry::events()))
            ->where('created_at', '>=', $from->copy()->utc())
            ->when(! empty($filters['event']), fn (Builder $q) => $q->where('action', $filters['event']))
            ->when(! empty($filters['actor']), fn (Builder $q) => $q->where('user_id', $filters['actor']))
            ->when(! empty($filters['before']), fn (Builder $q) => $q->where('id', '<', $filters['before']));

        if ($request->expectsJson()) {
            $logs = $query->orderByDesc('created_at')->orderByDesc('id')->limit(31)->get();
            $hasMore = $logs->count() > 30;
            $logs = $logs->take(30);
            return ApiResponse::ok([
                'items' => $logs->map(fn (ActivityLog $log) => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'title' => ProformaActivityRegistry::title($log->action),
                    'proforma_id' => $log->subject_id,
                    'number' => $log->subjectProforma?->number ?? '—',
                    'actor' => $log->user?->name ?? '—',
                    'created_at' => $log->created_at->setTimezone('Asia/Tehran')->toIso8601String(),
                    'day' => $log->created_at->setTimezone('Asia/Tehran')->toDateString(),
                    'day_label' => $this->dayLabel($log->created_at->setTimezone('Asia/Tehran'), $nowTehran),
                    'time' => Fa::digits($log->created_at->setTimezone('Asia/Tehran')->format('H:i')),
                ])->values(),
                'has_more' => $hasMore,
                'next' => $logs->last()?->id,
                'today_count' => ActivityLog::query()
                    ->where('subject_type', 'proforma')
                    ->whereIn('action', array_keys(ProformaActivityRegistry::events()))
                    ->where('created_at', '>=', $nowTehran->copy()->startOfDay()->utc())
                    ->count(),
            ]);
        }

        return view('proformas.activity', [
            'events' => ProformaActivityRegistry::events(),
            'actors' => User::query()->whereIn('id', ActivityLog::query()
                ->where('subject_type', 'proforma')->whereIn('action', array_keys(ProformaActivityRegistry::events()))
                ->select('user_id')->distinct())->orderBy('name')->get(['id', 'name']),
            'initialFilters' => ['event' => $filters['event'] ?? '', 'actor' => $filters['actor'] ?? '', 'range' => $range],
            'jalaliToday' => Jalalian::fromCarbon($nowTehran)->format('%d %B %Y'),
        ]);
    }

    private function dayLabel(Carbon $day, Carbon $today): string
    {
        $diff = $today->copy()->startOfDay()->diff($day->copy()->startOfDay())->days;
        return match ($diff) {
            0 => 'امروز',
            1 => 'دیروز',
            2 => 'پریروز',
            default => Jalalian::fromCarbon($day)->format('%d %B %Y'),
        };
    }
}
