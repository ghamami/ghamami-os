<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SiteIssueUpdateRequest;
use App\Http\Requests\Admin\TargetSiteStoreRequest;
use App\Http\Responses\ApiResponse;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\CustomerSiteIssue;
use App\Models\TargetSite;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * مدیریت «ارجاعات ایراد سایت» در پنل مدیر + مدیریت لیست سایت‌های هدف.
 */
class SiteIssueController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'q' => (string) $request->input('q', ''),
            'status' => (string) $request->input('status', ''),
            'site' => (string) $request->input('site', ''),
            'agent' => (string) $request->input('agent', ''),
        ];

        $issues = CustomerSiteIssue::query()
            ->with([
                'customer:id,first_name,last_name,phone,accounting_ref',
                'agent:id,name',
                'targetSite:id,title,url',
                'resolver:id,name',
            ])
            ->when(
                in_array($filters['status'], ['open', 'reviewing', 'resolved'], true),
                fn (Builder $q) => $q->where('status', $filters['status'])
            )
            ->when(ctype_digit($filters['site']), fn (Builder $q) => $q->where('target_site_id', (int) $filters['site']))
            ->when(ctype_digit($filters['agent']), fn (Builder $q) => $q->where('user_id', (int) $filters['agent']))
            ->when(
                $filters['q'] !== '',
                fn (Builder $q) => $q->whereIn('customer_id', Customer::query()->search($filters['q'])->select('id'))
            )
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $sites = TargetSite::query()->ordered()->withCount('issues')->get();

        return view('admin.issues.index', [
            'issues' => $issues,
            'sites' => $sites,
            'agents' => User::query()->agents()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
            'hasFilters' => implode('', $filters) !== '',
            'stats' => [
                'total' => CustomerSiteIssue::count(),
                'open' => CustomerSiteIssue::where('status', CustomerSiteIssue::STATUS_OPEN)->count(),
                'reviewing' => CustomerSiteIssue::where('status', CustomerSiteIssue::STATUS_REVIEWING)->count(),
                'resolved' => CustomerSiteIssue::where('status', CustomerSiteIssue::STATUS_RESOLVED)->count(),
            ],
            'urls' => [
                'updateIssue' => route('admin.issues.update', '__ID__'),
                'storeSite' => route('admin.issues.sites.store'),
                'updateSite' => route('admin.issues.sites.update', '__ID__'),
            ],
        ]);
    }

    public function update(SiteIssueUpdateRequest $request, CustomerSiteIssue $issue): JsonResponse
    {
        $newStatus = (string) $request->validated('status');
        $oldStatus = (string) $issue->status;
        $note = trim((string) ($request->validated('admin_note') ?? ''));
        $note = $note === '' ? null : $note;

        $isResolved = $newStatus === CustomerSiteIssue::STATUS_RESOLVED;

        $issue->forceFill([
            'status' => $newStatus,
            'admin_note' => $note,
            'resolved_at' => $isResolved ? ($issue->resolved_at ?? now()) : null,
            'resolved_by' => $isResolved ? $request->user()->id : null,
        ])->save();

        if ($oldStatus !== $newStatus) {
            ActivityLog::create([
                'user_id' => $request->user()->id,
                'customer_id' => $issue->customer_id,
                'action' => 'site_issue_status',
                'old_value' => $oldStatus,
                'new_value' => $newStatus,
            ]);
        }

        return ApiResponse::ok(['id' => $issue->id, 'status' => $issue->status], __('issues.admin.updated'));
    }

    public function storeSite(TargetSiteStoreRequest $request): JsonResponse
    {
        $data = $request->validated();
        $site = TargetSite::create([
            'title' => $data['title'],
            'url' => $data['url'],
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => (int) ($data['sort_order'] ?? ((int) TargetSite::max('sort_order') + 1)),
        ]);

        return ApiResponse::ok(['id' => $site->id], __('issues.sites.created'), 201);
    }

    public function updateSite(TargetSiteStoreRequest $request, TargetSite $site): JsonResponse
    {
        $data = $request->validated();
        $site->update([
            'title' => $data['title'],
            'url' => $data['url'],
            'is_active' => $request->boolean('is_active', $site->is_active),
            'sort_order' => (int) ($data['sort_order'] ?? $site->sort_order),
        ]);

        return ApiResponse::ok(['id' => $site->id], __('issues.sites.updated'));
    }
}
