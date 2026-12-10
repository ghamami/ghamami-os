<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Agent\BulkIndexRequest;
use App\Http\Requests\Agent\BulkMessageRequest;
use App\Http\Requests\Agent\CustomSmsRequest;
use App\Http\Requests\Agent\SendMessageRequest;
use App\Http\Responses\ApiResponse;
use App\Jobs\SendMessageJob;
use App\Models\Customer;
use App\Models\Grade;
use App\Models\MessageLog;
use App\Models\MessageTemplate;
use App\Models\Status;
use App\Models\TargetSite;
use App\Services\Messaging\MessageSender;
use App\Services\Messaging\SmsCostCalculator;
use App\Support\CustomerRow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function __construct(
        private readonly MessageSender $sender,
        private readonly SmsCostCalculator $costCalculator,
    ) {}

    /** ارسال فوری به یک مشتری (دکمه‌ی «ارسال لینک سایت» در پنجره‌ی تماس) */
    public function sendOne(SendMessageRequest $request, Customer $customer): JsonResponse
    {
        Gate::authorize('update', $customer);
        set_time_limit(60);

        $template = $request->template();

        if ($template === null) {
            return ApiResponse::fail(__('messaging.errors.no_template'), 422);
        }

        $channels = $this->sender->availableChannelNames();

        if ($channels === []) {
            return ApiResponse::fail(__('messaging.errors.no_channel'), 422);
        }

        $targetSiteId = $request->filled('target_site_id') ? $request->integer('target_site_id') : null;
        $outcome = $this->sender->send($customer, $request->user(), $template->body, $channels, $template, $targetSiteId);

        if ($outcome['blocked']) {
            return ApiResponse::fail(__('messaging.errors.dnc'), 422);
        }

        $failures = collect($outcome['results'])->reject(fn (array $r) => $r['ok']);
        $data = [
            'results' => $outcome['results'],
            'customer' => CustomerRow::make($customer->fresh()),
            'messages' => $this->recentMessages($customer),
        ];

        if ($failures->count() === count($outcome['results'])) {
            return ApiResponse::fail($failures->first()['message'] ?: __('messaging.errors.failed'), 502, $data);
        }

        return ApiResponse::ok($data, __('messaging.sent'));
    }

    /** ارسال پیامک دلخواه نوشته‌شده توسط کارشناس در کشوی تماس */
    public function sendCustomSms(CustomSmsRequest $request, Customer $customer): JsonResponse
    {
        Gate::authorize('update', $customer);
        set_time_limit(60);

        $channels = $this->sender->availableChannelNames();
        if ($channels === []) {
            return ApiResponse::fail(__('messaging.errors.no_channel'), 422);
        }

        $targetSiteId = $request->filled('target_site_id') ? $request->integer('target_site_id') : null;
        $rawBody = (string) $request->validated('message');

        $outcome = $this->sender->send($customer, $request->user(), $rawBody, $channels, null, $targetSiteId);

        if ($outcome['blocked']) {
            return ApiResponse::fail(__('messaging.errors.dnc'), 422);
        }

        $estimate = $this->costCalculator->estimate($rawBody, 1, appendUnsubscribe: true);
        $failures = collect($outcome['results'])->reject(fn (array $r) => $r['ok']);
        $data = [
            'results' => $outcome['results'],
            'estimate' => $estimate + ['formatted_cost' => $this->costCalculator->formatCost($estimate['estimated_cost'], $estimate['currency'])],
            'customer' => CustomerRow::make($customer->fresh()),
            'messages' => $this->recentMessages($customer),
        ];

        if ($failures->count() === count($outcome['results'])) {
            return ApiResponse::fail($failures->first()['message'] ?: __('messaging.errors.failed'), 502, $data);
        }

        return ApiResponse::ok($data, __('messaging.sent'));
    }

    /** لاگ ارسال پیام‌های اختصاصی کارشناس فعلی */
    public function myLogs(Request $request): View
    {
        $user = $request->user();
        $statusFilter = (string) $request->input('status', '');
        $q = (string) $request->input('q', '');

        $base = MessageLog::query()->where('user_id', $user->id);

        $logs = (clone $base)
            ->with(['customer:id,first_name,last_name,phone', 'template:id,title', 'targetSite:id,title,url'])
            ->when(in_array($statusFilter, ['sent', 'failed', 'queued'], true), fn (Builder $query) => $query->where('status', $statusFilter))
            ->when($q !== '', fn (Builder $query) => $query->whereIn('customer_id', Customer::query()->search($q)->select('id')))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('agent.messages.logs', [
            'logs' => $logs,
            'filters' => ['status' => $statusFilter, 'q' => $q],
            'hasFilters' => $statusFilter !== '' || $q !== '',
            'stats' => [
                'total' => (clone $base)->count(),
                'sent' => (clone $base)->where('status', MessageLog::STATUS_SENT)->count(),
                'failed' => (clone $base)->where('status', MessageLog::STATUS_FAILED)->count(),
            ],
        ]);
    }

    /** صفحه‌ی «ارسال گروهی» کارشناس */
    public function bulkIndex(BulkIndexRequest $request): View
    {
        $user = $request->user();

        $filters = [
            'q' => (string) $request->input('q', ''),
            'status' => (string) $request->input('status', ''),
            'grade' => (string) $request->input('grade', ''),
            'link' => $request->boolean('link'),
        ];

        $base = fn () => Customer::query()->where('assigned_to', $user->id)->where('do_not_contact', false);

        $customers = $base()
            ->with(['grade', 'status'])
            ->search($filters['q'])
            ->when($filters['status'] === 'none', fn (Builder $q) => $q->whereNull('status_id'))
            ->when(ctype_digit($filters['status']), fn (Builder $q) => $q->where('status_id', (int) $filters['status']))
            ->when($filters['grade'] === 'none', fn (Builder $q) => $q->whereNull('grade_id'))
            ->when(ctype_digit($filters['grade']), fn (Builder $q) => $q->where('grade_id', (int) $filters['grade']))
            ->when($filters['link'], fn (Builder $q) => $q->where('wants_link', true))
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString();

        return view('agent.bulk.index', [
            'customers' => $customers,
            'rows' => $customers->getCollection()->map(fn (Customer $c) => CustomerRow::make($c))->values()->all(),
            'filters' => $filters,
            'hasFilters' => $filters['q'] !== '' || $filters['status'] !== '' || $filters['grade'] !== '' || $filters['link'],
            'statuses' => Status::ordered()->get(['id', 'name']),
            'grades' => Grade::orderBy('id')->get(['id', 'title']),
            'templates' => MessageTemplate::query()->orderBy('id')->get(['id', 'title', 'body', 'purpose']),
            'linkCount' => $base()->where('wants_link', true)->count(),
            'channels' => $this->channelStates(),
            'config' => [
                'sendUrl' => route('agent.bulk.send'),
                'linksUrl' => route('agent.bulk.links'),
                'pageIds' => $customers->pluck('id')->values()->all(),
                'batchMax' => (int) config('messaging.batch_max'),
                'limitMessage' => __('messaging.bulk.limit', ['n' => ':n']),
                'confirmSend' => __('messaging.bulk.confirm'),
                'confirmLinks' => __('messaging.bulk.confirm_links'),
            ],
        ]);
    }

    /** ارسال گروهی: هر مشتری یک Job در صف */
    public function bulkSend(BulkMessageRequest $request): JsonResponse
    {
        set_time_limit(300);

        $user = $request->user();
        $template = MessageTemplate::query()->findOrFail($request->integer('template_id'));
        $channels = $this->sender->availableChannelNames();

        if ($channels === []) {
            return ApiResponse::fail(__('messaging.errors.no_channel'), 422);
        }

        $ids = array_map('intval', $request->validated('ids'));

        $eligible = Customer::query()
            ->where('assigned_to', $user->id)
            ->where('do_not_contact', false)
            ->whereIn('id', $ids)
            ->pluck('id');

        if ($eligible->isEmpty()) {
            return ApiResponse::fail(__('messaging.bulk.none_eligible'), 422);
        }

        foreach ($eligible as $customerId) {
            SendMessageJob::dispatch($customerId, $user->id, $template->body, $channels, $template->id);
        }

        $skipped = count($ids) - $eligible->count();

        return ApiResponse::ok(
            ['queued' => $eligible->count(), 'skipped' => $skipped],
            __('messaging.bulk.queued', ['count' => fa($eligible->count())])
                .($skipped > 0 ? ' '.__('messaging.bulk.skipped', ['count' => fa($skipped)]) : '')
        );
    }

    /** «ارسال لینک سایت به همه‌ی تیک‌دارها» */
    public function bulkLinks(Request $request): JsonResponse
    {
        abort_unless($request->user()->isAgent(), 403);
        set_time_limit(300);

        $user = $request->user();
        $template = MessageTemplate::siteLink();

        if ($template === null) {
            return ApiResponse::fail(__('messaging.errors.no_template'), 422);
        }

        $channels = $this->sender->availableChannelNames();

        if ($channels === []) {
            return ApiResponse::fail(__('messaging.errors.no_channel'), 422);
        }

        $ids = Customer::query()
            ->where('assigned_to', $user->id)
            ->where('wants_link', true)
            ->where('do_not_contact', false)
            ->limit((int) config('messaging.batch_max'))
            ->pluck('id');

        if ($ids->isEmpty()) {
            return ApiResponse::fail(__('messaging.bulk.no_ticked'), 422);
        }

        foreach ($ids as $customerId) {
            SendMessageJob::dispatch($customerId, $user->id, $template->body, $channels, $template->id);
        }

        return ApiResponse::ok(['queued' => $ids->count()], __('messaging.bulk.queued', ['count' => fa($ids->count())]));
    }

    /** @return array<int, array<string, mixed>> */
    private function recentMessages(Customer $customer): array
    {
        return $customer->messageLogs()
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'channel' => $m->channel,
                'status' => $m->status,
                'error' => $m->error,
                'at' => fa($m->created_at->diffForHumans()),
            ])->all();
    }

    /** @return array<string, array{available: bool}> */
    private function channelStates(): array
    {
        $states = [];

        foreach ($this->sender->channels() as $name => $channel) {
            $states[$name] = ['available' => $channel->isAvailable()];
        }

        return $states;
    }
}
