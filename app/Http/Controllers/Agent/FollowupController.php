<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\CallLog;
use App\Models\Customer;
use App\Models\Followup;
use App\Models\Grade;
use App\Models\Status;
use App\Support\CustomerRow;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FollowupController extends Controller
{
    public function index(Request $request): View
    {
        $tab = (string) $request->input('tab', 'open'); // open | followed
        if (! in_array($tab, ['open', 'followed'], true)) {
            $tab = 'open';
        }

        $dateFilter = (string) $request->input('date', '');
        $categoryFilter = (string) $request->input('category', ''); // overdue | today | upcoming | done
        $statusFilter = (string) $request->input('status', '');
        $gradeFilter = (string) $request->input('grade', '');
        $searchQuery = trim((string) $request->input('q', ''));

        $parsedDate = null;
        if ($dateFilter !== '') {
            try {
                $parsedDate = Carbon::parse($dateFilter);
            } catch (\Throwable) {
                $parsedDate = null;
            }
        }

        $userId = $request->user()->id;

        $followupsQuery = Followup::query()
            ->with(['customer.grade', 'customer.status'])
            ->where('user_id', $userId)
            ->when($tab === 'open', fn (Builder $q) => $q->whereNull('done_at'))
            ->when($tab === 'followed', function (Builder $q) use ($categoryFilter) {
                if ($categoryFilter === 'done') {
                    $q->whereNotNull('done_at');
                } elseif ($categoryFilter === 'overdue') {
                    $q->whereNull('done_at')->where('due_at', '<', now());
                } elseif ($categoryFilter === 'today') {
                    $q->whereNull('done_at')->whereBetween('due_at', [now()->startOfDay(), now()->endOfDay()]);
                } elseif ($categoryFilter === 'upcoming') {
                    $q->whereNull('done_at')->where('due_at', '>', now()->endOfDay());
                }
            })
            ->when($parsedDate !== null, function (Builder $q) use ($parsedDate) {
                $q->whereBetween('due_at', [$parsedDate->copy()->startOfDay(), $parsedDate->copy()->endOfDay()]);
            })
            ->when($searchQuery !== '', function (Builder $q) use ($searchQuery) {
                $q->whereHas('customer', function (Builder $c) use ($searchQuery) {
                    $c->where(function (Builder $sub) use ($searchQuery) {
                        $sub->where('first_name', 'like', '%'.$searchQuery.'%')
                            ->orWhere('last_name', 'like', '%'.$searchQuery.'%')
                            ->orWhere('phone', 'like', '%'.$searchQuery.'%');
                    });
                });
            })
            ->when($statusFilter === 'none', fn (Builder $q) => $q->whereHas('customer', fn (Builder $c) => $c->whereNull('status_id')))
            ->when(ctype_digit($statusFilter), fn (Builder $q) => $q->whereHas('customer', fn (Builder $c) => $c->where('status_id', (int) $statusFilter)))
            ->when($gradeFilter === 'none', fn (Builder $q) => $q->whereHas('customer', fn (Builder $c) => $c->whereNull('grade_id')))
            ->when(ctype_digit($gradeFilter), fn (Builder $q) => $q->whereHas('customer', fn (Builder $c) => $c->where('grade_id', (int) $gradeFilter)))
            ->orderBy('due_at')
            ->limit(500);

        $followups = $followupsQuery->get();

        $rows = $followups->map(function (Followup $f) {
            $state = $f->done_at !== null ? 'done' : CustomerRow::state($f->due_at);

            $due = $f->due_at;
            $todayKey = now()->toDateString();
            $tomorrowKey = now()->copy()->addDay()->toDateString();
            $dueKey = $due ? $due->toDateString() : '';
            $dayLabel = 'بدون تاریخ مشخص';
            if ($dueKey === $todayKey) {
                $dayLabel = 'امروز';
            } elseif ($dueKey === $tomorrowKey) {
                $dayLabel = 'فردا';
            } elseif ($due) {
                $weekday = jdate_fa($due, 'l');
                $monthName = jdate_fa($due, 'F');
                $dayNum = jdate_fa($due, 'j');
                $dayLabel = $weekday.' '.$dayNum.' '.$monthName;
            }

            return [
                'id' => (int) $f->id,
                'customer_id' => (int) $f->customer_id,
                'name' => (string) ($f->customer?->full_name ?? ''),
                'phone' => (string) ($f->customer?->phone ?? ''),
                'grade' => $f->customer?->grade?->title,
                'status_name' => $f->customer?->status?->name,
                'status_color' => $f->customer?->status?->color,
                'due_label' => $dayLabel,
                'due_date' => $dueKey,
                'due_jdate' => $due ? jdate_fa($due, 'Y/m/d') : '',
                'due_jweekday' => $due ? jdate_fa($due, 'l') : '',
                'day_label' => $dayLabel,
                'state' => (string) ($state ?? 'upcoming'),
                'is_done' => $f->done_at !== null,
                'note' => (string) ($f->note ?? ''),
            ];
        })->values()->all();

        // مشتری‌های پیگیری‌شده بر اساس تماس‌های ثبت‌شده و پیگیری‌ها با فیلتر تقویم و دسته‌بندی
        $followedCustomers = Customer::query()
            ->with(['grade', 'status'])
            ->where('assigned_to', $userId)
            ->where(function (Builder $q) {
                $q->whereNotNull('last_contacted_at')
                    ->orWhereHas('followups');
            })
            ->when($searchQuery !== '', function (Builder $q) use ($searchQuery) {
                $q->where(function (Builder $sub) use ($searchQuery) {
                    $sub->where('first_name', 'like', '%'.$searchQuery.'%')
                        ->orWhere('last_name', 'like', '%'.$searchQuery.'%')
                        ->orWhere('phone', 'like', '%'.$searchQuery.'%');
                });
            })
            ->when($parsedDate !== null, function (Builder $q) use ($parsedDate) {
                $start = $parsedDate->copy()->startOfDay();
                $end = $parsedDate->copy()->endOfDay();
                $q->where(function (Builder $sub) use ($start, $end) {
                    $sub->whereBetween('last_contacted_at', [$start, $end])
                        ->orWhereBetween('next_followup_at', [$start, $end])
                        ->orWhereHas('followups', fn (Builder $f) => $f->whereBetween('due_at', [$start, $end]));
                });
            })
            ->when($statusFilter === 'none', fn (Builder $q) => $q->whereNull('status_id'))
            ->when(ctype_digit($statusFilter), fn (Builder $q) => $q->where('status_id', (int) $statusFilter))
            ->when($gradeFilter === 'none', fn (Builder $q) => $q->whereNull('grade_id'))
            ->when(ctype_digit($gradeFilter), fn (Builder $q) => $q->where('grade_id', (int) $gradeFilter))
            ->when($categoryFilter === 'overdue', fn (Builder $q) => $q->where('next_followup_at', '<', now()))
            ->when($categoryFilter === 'today', fn (Builder $q) => $q->whereBetween('next_followup_at', [now()->startOfDay(), now()->endOfDay()]))
            ->when($categoryFilter === 'upcoming', fn (Builder $q) => $q->where('next_followup_at', '>', now()->endOfDay()))
            ->orderByDesc('last_contacted_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $followedRows = $followedCustomers->getCollection()->map(fn (Customer $c) => CustomerRow::make($c))->values()->all();

        $recentCallsCount = CallLog::query()->where('user_id', $userId)->count();

        return view('agent.followups.index', [
            'tab' => $tab,
            'rows' => $rows,
            'followedCustomers' => $followedCustomers,
            'followedRows' => $followedRows,
            'recentCallsCount' => $recentCallsCount,
            'filters' => [
                'date' => $parsedDate ? $parsedDate->toDateString() : '',
                'category' => $categoryFilter,
                'status' => $statusFilter,
                'grade' => $gradeFilter,
                'q' => $searchQuery,
            ],
            'statuses' => Status::ordered()->get(['id', 'name', 'color', 'is_final']),
            'grades' => Grade::orderBy('id')->get(['id', 'title']),
        ]);
    }

    /** «انجام شد» بدون ثبت تماس جدید */
    public function done(Request $request, Followup $followup): JsonResponse
    {
        Gate::authorize('update', $followup);

        if ($followup->done_at === null) {
            $followup->forceFill(['done_at' => now()])->save();

            $next = Followup::query()
                ->where('customer_id', $followup->customer_id)
                ->whereNull('done_at')
                ->min('due_at');

            $followup->customer()->update(['next_followup_at' => $next]);
        }

        return ApiResponse::ok(['id' => $followup->id], __('work.followups.marked_done'));
    }
}
