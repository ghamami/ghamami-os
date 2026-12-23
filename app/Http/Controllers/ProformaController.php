<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProformaIndexRequest;
use App\Http\Requests\ProformaManualRequest;
use App\Http\Requests\ProformaScheduleRequest;
use App\Http\Responses\ApiResponse;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Proforma;
use App\Models\ProformaNotification;
use App\Services\AuditLogger;
use App\Services\ProformaNotificationService;
use App\Support\Fa;
use App\Support\ProformaAuditPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Morilog\Jalali\Jalalian;

class ProformaController extends Controller
{
    public function dashboard(): View
    {
        $now = now('UTC');
        $tehranNow = now('Asia/Tehran');
        $todayStart = $tehranNow->copy()->startOfDay()->utc();
        $todayEnd = $tehranNow->copy()->endOfDay()->utc();
        $hours = (int) config('proformas.price_valid_hours', 3);
        $open = [Proforma::STATUS_PENDING, Proforma::STATUS_IN_WAREHOUSE];

        $records = Proforma::query()
            ->whereIn('status', $open)
            ->where(function (Builder $query) use ($now, $hours) {
                $query->where('due_at', '<=', $now->copy()->addMinutes((int) config('proformas.due_soon_minutes', 60)))
                    ->orWhere('registered_at', '<=', $now->copy()->subHours($hours));
            })
            ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_at')
            ->limit(20)
            ->get();

        return view('proformas.dashboard', [
            'stats' => [
                'due_today' => $this->openQuery()->whereBetween('due_at', [$todayStart, $todayEnd])->count(),
                'overdue' => $this->openQuery()->whereNotNull('due_at')->where('due_at', '<', $now)->count(),
                'in_warehouse' => Proforma::query()->where('status', Proforma::STATUS_IN_WAREHOUSE)->count(),
                'price_expired' => $this->priceExpiredQuery($now, $hours)->count(),
            ],
            'proformas' => $records,
        ]);
    }

    public function index(ProformaIndexRequest $request): View
    {
        $filters = [
            'status' => (string) $request->validated('status', ''),
            'urgency' => (string) $request->validated('urgency', ''),
            'q' => trim((string) $request->validated('q', '')),
            'from' => (string) $request->validated('from', ''),
            'to' => (string) $request->validated('to', ''),
        ];
        $now = now('UTC');
        $tehranNow = now('Asia/Tehran');
        $hours = (int) config('proformas.price_valid_hours', 3);

        $query = Proforma::query()
            ->with('customer:id,first_name,last_name,phone')
            ->when($filters['status'] !== '', fn (Builder $q) => $q->where('status', $filters['status']))
            ->when($filters['q'] !== '', function (Builder $query) use ($filters) {
                $term = Fa::normalize($filters['q']);
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->where(function (Builder $q) use ($like, $term) {
                    $q->where('number', 'like', $like)
                        ->orWhere('external_id', 'like', $like)
                        ->orWhere('customer_name', 'like', $like)
                        ->orWhere('customer_mobile', 'like', $like)
                        ->orWhereHas('customer', fn (Builder $customer) => $customer->search($term));
                });
            })
            ->when($filters['from'] !== '', fn (Builder $q) => $q->where('registered_at', '>=', $this->dateBoundary($filters['from'])))
            ->when($filters['to'] !== '', fn (Builder $q) => $q->where('registered_at', '<=', $this->dateBoundary($filters['to'], true)));

        match ($filters['urgency']) {
            'overdue' => $query->whereIn('status', [Proforma::STATUS_PENDING, Proforma::STATUS_IN_WAREHOUSE])
                ->whereNotNull('due_at')->where('due_at', '<', $now),
            'today' => $query->whereIn('status', [Proforma::STATUS_PENDING, Proforma::STATUS_IN_WAREHOUSE])
                ->whereBetween('due_at', [
                    $tehranNow->copy()->startOfDay()->utc(),
                    $tehranNow->copy()->endOfDay()->utc(),
                ]),
            'price_expired' => $this->applyPriceExpired($query, $now, $hours),
            default => null,
        };

        $proformas = $query
            ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('proformas.index', [
            'proformas' => $proformas,
            'filters' => $filters,
            'statuses' => $this->statusOptions(),
            'hasFilters' => collect($filters)->contains(fn ($value) => $value !== ''),
        ]);
    }

    public function show(Proforma $proforma, ProformaAuditPresenter $auditPresenter): View
    {
        $proforma->load(['customer', 'creator:id,name', 'updater:id,name']);
        $timeline = ActivityLog::query()
            ->with('user:id,name')
            ->where('subject_type', 'proforma')
            ->where('subject_id', $proforma->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return view('proformas.show', [
            'proforma' => $proforma,
            'timeline' => $timeline,
            'auditChanges' => $timeline->mapWithKeys(fn (ActivityLog $event) => [
                $event->id => $auditPresenter->changes($event->before_value, $event->after_value),
            ]),
            'auditPresenter' => $auditPresenter,
            'statusLabels' => $this->statusOptions(),
        ]);
    }

    public function modal(
        Proforma $proforma,
        ProformaAuditPresenter $auditPresenter,
    ): JsonResponse {
        $proforma->load(['customer', 'creator:id,name', 'updater:id,name']);
        $registeredNotification = $proforma->notifications()
            ->where('type', 'proforma_registered')
            ->first();
        $timeline = ActivityLog::query()->with('user:id,name')
            ->where('subject_type', 'proforma')->where('subject_id', $proforma->id)
            ->orderByDesc('created_at')->orderByDesc('id')->limit(20)->get();

        return ApiResponse::ok([
            'id' => $proforma->id,
            'number' => $proforma->number,
            'html' => view('proformas.partials.modal-detail', [
                'proforma' => $proforma,
                'registeredNotification' => $registeredNotification,
                'timeline' => $timeline,
                'auditChanges' => $timeline->mapWithKeys(fn (ActivityLog $event) => [
                    $event->id => $auditPresenter->changes($event->before_value, $event->after_value),
                ]),
                'auditPresenter' => $auditPresenter,
            ])->render(),
        ]);
    }

    public function retryRegisteredSms(
        Proforma $proforma,
        ProformaNotificationService $notifications,
    ): JsonResponse {
        $notification = $proforma->notifications()
            ->where('type', 'proforma_registered')
            ->first();

        if (! $notification instanceof ProformaNotification
            || $notification->status !== ProformaNotification::STATUS_FAILED
            || ! $notifications->requestFailedRetry($notification->id)) {
            return ApiResponse::fail('ارسال مجدد فقط برای پیامک ناموفق مجاز است.', 409);
        }

        return ApiResponse::ok(['id' => $proforma->id], 'درخواست ارسال مجدد در صف قرار گرفت.');
    }

    public function legacyShow(Proforma $proforma): RedirectResponse
    {
        return redirect()->route('proformas.dashboard', ['open' => $proforma->id]);
    }

    public function create(Request $request): View|JsonResponse
    {
        $data = [
            'proforma' => null,
            'formTitle' => 'ثبت دستی پیش‌فاکتور',
            'submitLabel' => 'ثبت پیش‌فاکتور',
            'submitUrl' => route('proformas.store'),
            'searchUrl' => route('proformas.customers.search'),
            'initialFiscalYear' => Jalalian::fromCarbon(now())->getYear(),
        ];
        return $request->boolean('modal')
            ? ApiResponse::ok(['html' => view('proformas.partials.modal-form', $data)->render()])
            : view('proformas.form', $data);
    }

    public function edit(Request $request, Proforma $proforma): View|JsonResponse
    {
        abort_unless($proforma->source === Proforma::SOURCE_MANUAL, 403);

        $proforma->load('customer');
        $data = [
            'proforma' => $proforma,
            'formTitle' => 'ویرایش پیش‌فاکتور دستی',
            'submitLabel' => 'ذخیرهٔ تغییرات',
            'submitUrl' => route('proformas.update', $proforma),
            'searchUrl' => route('proformas.customers.search'),
            'initialFiscalYear' => $proforma->fiscal_year,
        ];
        return $request->boolean('modal')
            ? ApiResponse::ok(['html' => view('proformas.partials.modal-form', $data)->render()])
            : view('proformas.form', $data);
    }

    public function searchCustomers(Request $request): JsonResponse
    {
        $validated = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);
        $customers = Customer::query()
            ->search($validated['q'])
            ->orderBy('first_name')
            ->limit(12)
            ->get(['id', 'first_name', 'last_name', 'phone', 'accounting_ref'])
            ->map(fn (Customer $customer) => [
                'id' => $customer->id,
                'name' => $customer->full_name,
                'mobile' => $customer->phone,
                'accounting_ref' => $customer->accounting_ref,
            ]);

        return ApiResponse::ok(['customers' => $customers]);
    }

    public function store(ProformaManualRequest $request, AuditLogger $audit): JsonResponse
    {
        $data = $request->validated();
        $customer = ! empty($data['customer_id']) ? Customer::query()->findOrFail($data['customer_id']) : null;
        $proforma = Proforma::create($this->manualPayload($data, $customer) + [
            'source' => Proforma::SOURCE_MANUAL,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        $audit->record(
            'proforma_created',
            'proforma',
            (int) $proforma->id,
            after: $this->manualAuditValues($proforma),
            request: $request,
            actorId: $request->user()->id,
        );

        return ApiResponse::ok([
            'id' => $proforma->id,
            'redirect' => route('proformas.show', $proforma),
        ], 'پیش‌فاکتور ثبت شد.', 201);
    }

    public function update(ProformaManualRequest $request, Proforma $proforma, AuditLogger $audit): JsonResponse
    {
        abort_unless($proforma->source === Proforma::SOURCE_MANUAL, 403);
        $before = $this->manualAuditValues($proforma);
        $data = $request->validated();
        $customer = ! empty($data['customer_id']) ? Customer::query()->findOrFail($data['customer_id']) : null;
        $proforma->fill($this->manualPayload($data, $customer));
        $proforma->updated_by = $request->user()->id;
        $proforma->save();

        $audit->record(
            'proforma_updated',
            'proforma',
            (int) $proforma->id,
            before: $before,
            after: $this->manualAuditValues($proforma),
            request: $request,
            actorId: $request->user()->id,
        );

        return ApiResponse::ok(['id' => $proforma->id, 'redirect' => route('proformas.show', $proforma)], 'تغییرات ذخیره شد.');
    }

    public function schedule(ProformaScheduleRequest $request, Proforma $proforma, AuditLogger $audit): JsonResponse
    {
        $data = $request->validated();
        $before = ['due_at' => $proforma->due_at?->toISOString(), 'note' => $proforma->note];

        if (array_key_exists('due_at', $data)) {
            $proforma->due_at = $data['due_at'];
        }
        if (array_key_exists('note', $data)) {
            $proforma->note = trim((string) $data['note']) === '' ? null : trim($data['note']);
        }

        $proforma->updated_by = $request->user()->id;
        $proforma->save();
        $audit->record(
            'proforma_scheduled',
            'proforma',
            (int) $proforma->id,
            before: $before,
            after: ['due_at' => $proforma->due_at?->toISOString(), 'note' => $proforma->note],
            request: $request,
            actorId: $request->user()->id,
        );

        return ApiResponse::ok(['id' => $proforma->id], 'مهلت و یادداشت ذخیره شد.');
    }

    public function sendToWarehouse(Request $request, Proforma $proforma): JsonResponse
    {
        $proforma->sendToWarehouse($request->user());

        return ApiResponse::ok(['id' => $proforma->id], 'پیش‌فاکتور به انبار تحویل شد.');
    }

    public function markSent(Request $request, Proforma $proforma): JsonResponse
    {
        $proforma->markSent($request->user());

        return ApiResponse::ok(['id' => $proforma->id], 'ارسال پیش‌فاکتور ثبت شد.');
    }

    public function cancel(Request $request, Proforma $proforma): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $proforma->cancel($data['reason'], $request->user());

        return ApiResponse::ok(['id' => $proforma->id], 'پیش‌فاکتور لغو شد.');
    }

    public function revert(Request $request, Proforma $proforma): JsonResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $proforma->revert($request->user());

        return ApiResponse::ok(['id' => $proforma->id], 'وضعیت پیش‌فاکتور بازگردانی شد.');
    }

    /** @return array<string, string> */
    private function statusOptions(): array
    {
        return [
            Proforma::STATUS_PENDING => 'در انتظار',
            Proforma::STATUS_IN_WAREHOUSE => 'در انبار',
            Proforma::STATUS_SENT => 'ارسال‌شده',
            Proforma::STATUS_CANCELLED => 'لغوشده',
        ];
    }

    private function openQuery(): Builder
    {
        return Proforma::query()->whereIn('status', [Proforma::STATUS_PENDING, Proforma::STATUS_IN_WAREHOUSE]);
    }

    private function priceExpiredQuery(Carbon $now, int $hours): Builder
    {
        return $this->openQuery()->where('registered_at', '<=', $now->copy()->subHours($hours));
    }

    private function applyPriceExpired(Builder $query, Carbon $now, int $hours): Builder
    {
        return $query->whereIn('status', [Proforma::STATUS_PENDING, Proforma::STATUS_IN_WAREHOUSE])
            ->where('registered_at', '<=', $now->copy()->subHours($hours));
    }

    private function dateBoundary(string $date, bool $end = false): Carbon
    {
        $boundary = Carbon::createFromFormat('!Y-m-d', $date, config('app.timezone'));

        return ($end ? $boundary->endOfDay() : $boundary->startOfDay())->utc();
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function manualPayload(array $data, ?Customer $customer): array
    {
        return [
            'fiscal_year' => (int) $data['fiscal_year'],
            'number' => trim($data['number']),
            'customer_id' => $customer?->id,
            'customer_name' => $customer?->full_name ?? (trim((string) ($data['customer_name'] ?? '')) ?: null),
            'customer_mobile' => $customer?->phone ?? (trim((string) ($data['customer_mobile'] ?? '')) ?: null),
            'total_before_discount' => $data['total_before_discount'] ?? null,
            'due_at' => $data['due_at'] ?? null,
            'note' => trim((string) ($data['note'] ?? '')) ?: null,
        ];
    }

    /** @return array<string, mixed> */
    private function manualAuditValues(Proforma $proforma): array
    {
        return [
            'fiscal_year' => $proforma->fiscal_year,
            'number' => $proforma->number,
            'customer_id' => $proforma->customer_id,
            'customer_name' => $proforma->customer_name,
            'customer_mobile' => $proforma->customer_mobile,
            'total_before_discount' => $proforma->total_before_discount,
            'due_at' => $proforma->due_at?->toISOString(),
            'note' => $proforma->note,
        ];
    }
}
