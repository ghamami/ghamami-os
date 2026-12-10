<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ActivityLogIndexRequest;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Status;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    private const ACTIONS = [
        'call',
        'assigned',
        'released',
        'claimed',
        'distributed',
        'expired',
        'site_issue_reported',
        'site_issue_status',
        'settings_updated',
    ];

    public function index(ActivityLogIndexRequest $request): View
    {
        $filters = [
            'action' => (string) $request->input('action', ''),
            'user' => (string) $request->input('user', ''),
            'q' => (string) $request->input('q', ''),
            'from' => (string) $request->input('from', ''),
            'to' => (string) $request->input('to', ''),
        ];

        $logs = ActivityLog::query()
            ->with(['user:id,name', 'customer:id,first_name,last_name,phone'])
            ->when($filters['action'] !== '', fn (Builder $q) => $q->where('action', $filters['action']))
            ->when($filters['user'] === 'system', fn (Builder $q) => $q->whereNull('user_id'))
            ->when(ctype_digit($filters['user']), fn (Builder $q) => $q->where('user_id', (int) $filters['user']))
            ->when($filters['q'] !== '', fn (Builder $q) => $q->whereIn('customer_id', Customer::query()->search($filters['q'])->select('id')))
            ->when($filters['from'] !== '', fn (Builder $q) => $q->where('created_at', '>=', Carbon::parse($filters['from'])->startOfDay()))
            ->when($filters['to'] !== '', fn (Builder $q) => $q->where('created_at', '<=', Carbon::parse($filters['to'])->endOfDay()))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $usersMap = User::query()->pluck('name', 'id')->all();
        $statusesMap = Status::query()->get(['id', 'name', 'color'])->keyBy('id');

        $rows = $logs->getCollection()->map(fn (ActivityLog $log) => [
            'id' => $log->id,
            'at' => jdatetime($log->created_at),
            'ago' => fa($log->created_at->diffForHumans()),
            'action' => $log->action,
            'action_label' => __('activity.actions.'.$log->action),
            'action_color' => $this->actionColor($log->action),
            'actor' => $log->user?->name ?? __('activity.system'),
            'customer_name' => $log->customer?->full_name,
            'customer_phone' => $log->customer?->phone,
            'detail' => $this->describe($log, $usersMap, $statusesMap),
        ])->all();

        return view('admin.logs.activities', [
            'logs' => $logs,
            'rows' => $rows,
            'actions' => self::ACTIONS,
            'filters' => $filters,
            'hasFilters' => implode('', $filters) !== '',
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'stats' => [
                'total' => ActivityLog::count(),
                'calls' => ActivityLog::where('action', 'call')->count(),
                'assignments' => ActivityLog::whereIn('action', ['assigned', 'distributed'])->count(),
                'pool_moves' => ActivityLog::whereIn('action', ['claimed', 'released', 'expired'])->count(),
            ],
        ]);
    }

    private function actionColor(string $action): string
    {
        return match ($action) {
            'call' => 'indigo',
            'assigned', 'distributed' => 'sky',
            'claimed' => 'green',
            'released', 'expired' => 'amber',
            'site_issue_reported', 'site_issue_status' => 'red',
            'settings_updated' => 'violet',
            default => 'gray',
        };
    }

    private function describe(ActivityLog $log, array $usersMap, $statusesMap): string
    {
        $userName = fn (?string $id): string => $id && isset($usersMap[(int) $id])
            ? $usersMap[(int) $id]
            : ($id ? '#'.fa($id) : __('activity.pool_label'));

        $statusName = fn (?string $id): string => $id && $statusesMap->has((int) $id)
            ? $statusesMap->get((int) $id)->name
            : ($id ? '#'.fa($id) : __('activity.no_status'));

        return match ($log->action) {
            'call' => __('activity.details.call', [
                'from' => $statusName($log->old_value),
                'to' => $statusName($log->new_value),
            ]),
            'assigned' => $log->old_value
                ? __('activity.details.reassigned', ['from' => $userName($log->old_value), 'to' => $userName($log->new_value)])
                : __('activity.details.assigned', ['to' => $userName($log->new_value)]),
            'distributed' => __('activity.details.distributed', ['to' => $userName($log->new_value)]),
            'claimed' => __('activity.details.claimed', ['to' => $userName($log->new_value)]),
            'released' => __('activity.details.released', ['from' => $userName($log->old_value)]),
            'expired' => __('activity.details.expired', ['from' => $userName($log->old_value)]),
            'site_issue_reported' => __('activity.details.site_issue_reported', ['site' => (string) $log->new_value]),
            'site_issue_status' => __('activity.details.site_issue_status', [
                'from' => __('issues.statuses.'.($log->old_value ?: 'open')),
                'to' => __('issues.statuses.'.($log->new_value ?: 'open')),
            ]),
            'settings_updated' => $this->describeSettings($log->new_value),
            default => trim(($log->old_value ?? '').' → '.($log->new_value ?? '')),
        };
    }

    private function describeSettings(?string $keys): string
    {
        if (! $keys) {
            return __('activity.details.settings_generic');
        }

        $labels = collect(explode(',', $keys))
            ->filter()
            ->map(fn (string $k) => __('settings.fields.'.$k))
            ->implode('، ');

        return __('activity.details.settings', ['fields' => $labels]);
    }
}
