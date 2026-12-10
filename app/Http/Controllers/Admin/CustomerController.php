<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CustomerIndexRequest;
use App\Models\Customer;
use App\Models\Grade;
use App\Models\Status;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(CustomerIndexRequest $request): View
    {
        $filters = [
            'q' => (string) $request->input('q', ''),
            'status' => (string) $request->input('status', ''),
            'grade' => (string) $request->input('grade', ''),
            'source' => (string) $request->input('source', ''),
            'assignment' => (string) $request->input('assignment', 'all'),
            'missing' => $request->boolean('missing'),
        ];

        $customers = Customer::query()
            ->with(['grade', 'status', 'assignee:id,name'])
            ->search($filters['q'])
            ->when($filters['status'] === 'none', fn (Builder $q) => $q->whereNull('status_id'))
            ->when(ctype_digit($filters['status']), fn (Builder $q) => $q->where('status_id', (int) $filters['status']))
            ->when($filters['grade'] === 'none', fn (Builder $q) => $q->whereNull('grade_id'))
            ->when(ctype_digit($filters['grade']), fn (Builder $q) => $q->where('grade_id', (int) $filters['grade']))
            ->when($filters['source'] !== '', fn (Builder $q) => $q->where('source', $filters['source']))
            ->when($filters['assignment'] === 'unassigned', fn (Builder $q) => $q->whereNull('assigned_to'))
            ->when($filters['assignment'] === 'assigned', fn (Builder $q) => $q->whereNotNull('assigned_to'))
            ->when($filters['missing'], fn (Builder $q) => $q->where('missing_from_source', true))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
            'filters' => $filters,
            'hasFilters' => $filters['q'] !== '' || $filters['status'] !== '' || $filters['grade'] !== ''
                || $filters['source'] !== '' || $filters['assignment'] !== 'all' || $filters['missing'],
            'agents' => User::agents()->active()->orderBy('name')->get(['id', 'name']),
            'selection' => [
                'pageIds' => $customers->pluck('id')->values()->all(),
                'assignUrl' => route('admin.customers.assign'),
                'releaseUrl' => route('admin.customers.release'),
                'confirmRelease' => __('work.assign.confirm_release'),
            ],
            'statuses' => Status::ordered()->get(['id', 'name']),
            'grades' => Grade::orderBy('id')->get(['id', 'title']),
            'stats' => [
                'total' => Customer::count(),
                'unassigned' => Customer::unassigned()->count(),
                'from_crm' => Customer::whereNotNull('external_id')->count(),
                'missing' => Customer::where('missing_from_source', true)->count(),
            ],
        ]);
    }
}
