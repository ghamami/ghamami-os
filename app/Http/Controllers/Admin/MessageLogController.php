<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MessageLogIndexRequest;
use App\Models\Customer;
use App\Models\MessageLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class MessageLogController extends Controller
{
    public function index(MessageLogIndexRequest $request): View
    {
        $filters = [
            'channel' => (string) $request->input('channel', ''),
            'status' => (string) $request->input('status', ''),
            'user' => (string) $request->input('user', ''),
            'q' => (string) $request->input('q', ''),
        ];

        $logs = MessageLog::query()
            ->with(['customer:id,first_name,last_name,phone', 'user:id,name'])
            ->when($filters['channel'] !== '', fn (Builder $q) => $q->where('channel', $filters['channel']))
            ->when($filters['status'] !== '', fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(ctype_digit($filters['user']), fn (Builder $q) => $q->where('user_id', (int) $filters['user']))
            ->when($filters['q'] !== '', fn (Builder $q) => $q->whereIn('customer_id', Customer::query()->search($filters['q'])->select('id')))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.logs.messages', [
            'logs' => $logs,
            'filters' => $filters,
            'hasFilters' => implode('', $filters) !== '',
            'agents' => User::query()->agents()->orderBy('name')->get(['id', 'name']),
            'stats' => [
                'total' => MessageLog::count(),
                'sent' => MessageLog::where('status', MessageLog::STATUS_SENT)->count(),
                'failed' => MessageLog::where('status', MessageLog::STATUS_FAILED)->count(),
            ],
        ]);
    }
}
