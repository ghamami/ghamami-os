<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DistributionRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Customer;
use App\Models\Grade;
use App\Models\User;
use App\Services\CustomerDistributor;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DistributionController extends Controller
{
    public function index(): View
    {
        $agents = User::query()->agents()->active()->orderBy('name')->get(['id', 'name'])
            ->map(fn (User $a) => [
                'id' => $a->id,
                'name' => $a->name,
                'active_customers' => Customer::query()->activeWorkOf($a->id)->count(),
            ])->values()->all();

        return view('admin.distribution.index', [
            'agents' => $agents,
            'poolSize' => Customer::query()->pool()->count(),
            'grades' => Grade::orderBy('id')->get(['id', 'title']),
            'cap' => (int) config('pigir.claim_cap'),
            'config' => [
                'previewUrl' => route('admin.distribution.preview'),
                'runUrl' => route('admin.distribution.run'),
            ],
        ]);
    }

    public function preview(DistributionRequest $request, CustomerDistributor $distributor): JsonResponse
    {
        $p = $request->plan();
        $plan = $distributor->plan($p['agent_ids'], $p['limit'], $p['grades'], $p['method']);

        return ApiResponse::ok([
            'pool' => $plan['pool'],
            'total' => $plan['total'],
            'rows' => $plan['rows'],
        ]);
    }

    public function run(DistributionRequest $request, CustomerDistributor $distributor): JsonResponse
    {
        set_time_limit(300);

        $p = $request->plan();
        $result = $distributor->run($p['agent_ids'], $p['limit'], $p['grades'], $p['method'], $request->user());

        if ($result['total'] === 0) {
            return ApiResponse::fail(__('pool.distribution.nothing'), 409, $result);
        }

        return ApiResponse::ok($result, __('pool.distribution.done', ['count' => fa($result['total'])]));
    }
}
