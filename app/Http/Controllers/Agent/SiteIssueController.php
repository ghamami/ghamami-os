<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Agent\SiteIssueStoreRequest;
use App\Http\Responses\ApiResponse;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\CustomerSiteIssue;
use App\Models\TargetSite;
use App\Support\Fa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * تب «گزارش مشکل مشتری» برای کارشناسان فروش.
 * توجه: در لیست این صفحه شماره موبایل مشتری نمایش داده نمی‌شود، اما جستجو روی تمام اطلاعات
 * مشتری (نام، نام خانوادگی، شماره، کد حسابداری، گرید و وضعیت) انجام می‌شود.
 */
class SiteIssueController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $q = trim((string) $request->input('q', ''));
        $siteFilter = (string) $request->input('site', '');

        $term = Fa::normalize($q);
        $words = $term === '' ? [] : (preg_split('/\s+/u', $term) ?: []);

        // کارشناس می‌تواند از میان مشتری‌های خود یا استخر جستجو کند
        $customers = Customer::query()
            ->with(['grade', 'status'])
            ->where(function (Builder $query) use ($user) {
                $query->where('assigned_to', $user->id)
                    ->orWhereNull('assigned_to');
            })
            ->when($words !== [], function (Builder $query) use ($words) {
                foreach ($words as $word) {
                    $like = '%'.addcslashes($word, '%_\\').'%';

                    $query->where(function (Builder $sub) use ($like) {
                        $sub->where('first_name', 'like', $like)
                            ->orWhere('last_name', 'like', $like)
                            ->orWhere('phone', 'like', $like)
                            ->orWhere('accounting_ref', 'like', $like)
                            ->orWhereHas('grade', fn (Builder $g) => $g->where('title', 'like', $like))
                            ->orWhereHas('status', fn (Builder $s) => $s->where('name', 'like', $like));
                    });
                }
            })
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $sites = TargetSite::query()->active()->ordered()->get(['id', 'title', 'url']);

        $recentIssues = CustomerSiteIssue::query()
            ->with(['customer:id,first_name,last_name,accounting_ref', 'targetSite:id,title,url'])
            ->where('user_id', $user->id)
            ->when(ctype_digit($siteFilter), fn (Builder $query) => $query->where('target_site_id', (int) $siteFilter))
            ->latest('id')
            ->limit(20)
            ->get();

        // بدون افشای شماره موبایل در خروجی لیست
        $rows = $customers->getCollection()->map(fn (Customer $c) => [
            'id' => $c->id,
            'name' => $c->full_name ?? __('crm.customers.unnamed'),
            'accounting_ref' => $c->accounting_ref,
            'grade' => $c->grade?->title,
            'status_name' => $c->status?->name,
            'status_color' => $c->status?->color,
            'is_mine' => $c->assigned_to === $user->id,
        ])->values()->all();

        return view('agent.issues.index', [
            'customers' => $customers,
            'rows' => $rows,
            'sites' => $sites,
            'recentIssues' => $recentIssues,
            'filters' => ['q' => $q, 'site' => $siteFilter],
            'hasFilters' => $q !== '' || $siteFilter !== '',
            'config' => [
                'storeUrl' => route('agent.issues.store'),
                'pageIds' => $customers->pluck('id')->values()->all(),
            ],
        ]);
    }

    public function store(SiteIssueStoreRequest $request): JsonResponse
    {
        $user = $request->user();
        $site = TargetSite::query()->whereKey($request->integer('target_site_id'))->firstOrFail();
        $description = trim((string) ($request->validated('description') ?? ''));
        $description = $description === '' ? null : $description;
        $ids = array_values(array_unique(array_map('intval', $request->validated('customer_ids'))));

        $allowedCustomerIds = Customer::query()
            ->whereIn('id', $ids)
            ->where(fn (Builder $q) => $q->where('assigned_to', $user->id)->orWhereNull('assigned_to'))
            ->pluck('id')
            ->all();

        if ($allowedCustomerIds === []) {
            return ApiResponse::fail(__('issues.errors.no_eligible'), 422);
        }

        $created = 0;

        DB::transaction(function () use ($allowedCustomerIds, $user, $site, $description, &$created) {
            $now = now();

            foreach ($allowedCustomerIds as $customerId) {
                $issue = CustomerSiteIssue::create([
                    'customer_id' => $customerId,
                    'user_id' => $user->id,
                    'target_site_id' => $site->id,
                    'site_url_snapshot' => $site->url,
                    'status' => CustomerSiteIssue::STATUS_OPEN,
                    'description' => $description,
                ]);

                ActivityLog::create([
                    'user_id' => $user->id,
                    'customer_id' => $customerId,
                    'action' => 'site_issue_reported',
                    'old_value' => null,
                    'new_value' => $site->url.' #'.$issue->id,
                    'created_at' => $now,
                ]);

                $created++;
            }
        });

        return ApiResponse::ok([
            'created' => $created,
            'site' => $site->title,
        ], __('issues.submitted', ['count' => fa($created), 'site' => $site->title]), 201);
    }
}
