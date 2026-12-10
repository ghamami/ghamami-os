<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Agent\AgentCustomerIndexRequest;
use App\Http\Responses\ApiResponse;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Grade;
use App\Models\Status;
use App\Models\TargetSite;
use App\Support\CustomerRow;
use App\Support\MultiPhoneHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(AgentCustomerIndexRequest $request): View
    {
        $user = $request->user();

        $filters = [
            'q' => (string) $request->input('q', ''),
            'status' => (string) $request->input('status', ''),
            'grade' => (string) $request->input('grade', ''),
            'followup' => (string) $request->input('followup', ''),
            'tick' => (string) $request->input('tick', ''),
            'sort' => (string) $request->input('sort', 'claimed_desc'),
        ];

        $mine = fn () => Customer::query()->where('assigned_to', $user->id);

        $query = $mine()
            ->with(['grade', 'status'])
            ->search($filters['q'])
            ->when($filters['status'] === 'none', fn (Builder $q) => $q->whereNull('status_id'))
            ->when(ctype_digit($filters['status']), fn (Builder $q) => $q->where('status_id', (int) $filters['status']))
            ->when($filters['grade'] === 'none', fn (Builder $q) => $q->whereNull('grade_id'))
            ->when(ctype_digit($filters['grade']), fn (Builder $q) => $q->where('grade_id', (int) $filters['grade']))
            ->when($filters['followup'] === 'overdue', fn (Builder $q) => $q->where('next_followup_at', '<', now()))
            ->when($filters['followup'] === 'today', fn (Builder $q) => $q->whereBetween('next_followup_at', [now(), now()->endOfDay()]))
            ->when($filters['followup'] === 'upcoming', fn (Builder $q) => $q->where('next_followup_at', '>', now()->endOfDay()))
            ->when($filters['tick'] === 'visit', fn (Builder $q) => $q->where('wants_visit', true))
            ->when($filters['tick'] === 'link', fn (Builder $q) => $q->where('wants_link', true))
            ->when($filters['tick'] === 'dnc', fn (Builder $q) => $q->where('do_not_contact', true));

        match ($filters['sort']) {
            'claimed_asc' => $query->orderByRaw('CASE WHEN claimed_at IS NULL THEN 1 ELSE 0 END')
                ->orderBy('claimed_at')
                ->orderBy('id'),
            'followup_asc' => $query->orderByRaw('CASE WHEN next_followup_at IS NULL THEN 1 ELSE 0 END')
                ->orderBy('next_followup_at')
                ->orderByDesc('id'),
            'last_contact_desc' => $query->orderByRaw('CASE WHEN last_contacted_at IS NULL THEN 1 ELSE 0 END')
                ->orderByDesc('last_contacted_at')
                ->orderByDesc('id'),
            'grade_asc' => $query->orderByRaw('CASE WHEN grade_id IS NULL THEN 1 ELSE 0 END')
                ->orderBy('grade_id')
                ->orderByDesc('id'),
            'status' => $query->orderByRaw('CASE WHEN status_id IS NULL THEN 1 ELSE 0 END')
                ->orderBy('status_id')
                ->orderByDesc('id'),
            default => $query->orderByRaw('CASE WHEN claimed_at IS NULL THEN 1 ELSE 0 END')
                ->orderByDesc('claimed_at')
                ->orderByDesc('id'),
        };

        $customers = $query->paginate(25)->withQueryString();
        $multiPhones = MultiPhoneHelper::mapForCustomers($customers->getCollection());

        $rows = $customers->getCollection()->map(function (Customer $c) use ($multiPhones) {
            $base = CustomerRow::make($c);
            $mp = $multiPhones[$c->id] ?? null;
            $base['multi_phone_count'] = $mp['count'] ?? 1;
            $base['extra_phones'] = $mp['phones'] ?? [];
            $base['multi_phone_label'] = $mp['label'] ?? null;

            return $base;
        })->values()->all();

        $hasAnyFilter = $filters['q'] !== ''
            || $filters['status'] !== ''
            || $filters['grade'] !== ''
            || $filters['followup'] !== ''
            || $filters['tick'] !== ''
            || ($filters['sort'] !== '' && $filters['sort'] !== 'claimed_desc');

        return view('agent.customers.index', [
            'customers' => $customers,
            'rows' => $rows,
            'filters' => $filters,
            'hasFilters' => $hasAnyFilter,
            'statuses' => Status::ordered()->get(['id', 'name', 'color', 'is_final']),
            'grades' => Grade::orderBy('id')->get(['id', 'title']),
            'sites' => TargetSite::query()->active()->ordered()->get(['id', 'title', 'url']),
            'expiredCount' => ActivityLog::query()
                ->where('action', 'expired')
                ->where('old_value', (string) $user->id)
                ->where('created_at', '>=', now()->subDays((int) config('pigir.idle_notice_days')))
                ->count(),
            'stats' => [
                'total' => $mine()->count(),
                'overdue' => $mine()->where('next_followup_at', '<', now())->count(),
                'today' => $mine()->whereBetween('next_followup_at', [now(), now()->endOfDay()])->count(),
            ],
        ]);
    }

    /** اطلاعات کامل مشتری + تاریخچه‌ی تماس برای پنجره‌ی تماس */
    public function show(Request $request, Customer $customer): JsonResponse
    {
        Gate::authorize('view', $customer);

        $timeline = $customer->callLogs()
            ->with(['user:id,name', 'status:id,name,color'])
            ->latest('id')
            ->limit(30)
            ->get()
            ->map(fn ($log) => CustomerRow::log($log))
            ->all();

        return ApiResponse::ok([
            'customer' => CustomerRow::make($customer) + [
                'followup_input' => $customer->next_followup_at
                    ? $customer->next_followup_at->format('Y-m-d\TH:i')
                    : '',
            ],
            'timeline' => $timeline,
            'messages' => $customer->messageLogs()->latest('id')->limit(5)->get()->map(fn ($m) => [
                'id' => $m->id,
                'channel' => $m->channel,
                'status' => $m->status,
                'error' => $m->error,
                'at' => fa($m->created_at->diffForHumans()),
            ])->all(),
        ]);
    }
}
