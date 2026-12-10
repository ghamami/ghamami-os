<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Agent\ClaimRequest;
use App\Http\Requests\Agent\PoolIndexRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Customer;
use App\Models\Grade;
use App\Services\CustomerClaimer;
use App\Support\CustomerRow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class PoolController extends Controller
{
    public function index(PoolIndexRequest $request): View
    {
        $filters = [
            'q' => (string) $request->input('q', ''),
            'grade' => (string) $request->input('grade', ''),
        ];

        // جستجو فقط در نام است (نه شماره) تا از راه جستجو شماره‌ی ماسک‌شده لو نرود
        $term = $filters['q'] === '' ? [] : preg_split('/\s+/u', \App\Support\Fa::normalize($filters['q']));

        $customers = Customer::query()
            ->pool()
            ->with('grade')
            ->when($term !== [], function (Builder $query) use ($term) {
                foreach ($term as $word) {
                    $like = '%'.addcslashes($word, '%_\\').'%';
                    $query->where(fn (Builder $q) => $q->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like));
                }
            })
            ->when($filters['grade'] === 'none', fn (Builder $q) => $q->whereNull('grade_id'))
            ->when(ctype_digit($filters['grade']), fn (Builder $q) => $q->where('grade_id', (int) $filters['grade']))
            ->poolOrder()
            ->paginate(25)
            ->withQueryString();

        $cap = (int) config('pigir.claim_cap');
        $remaining = CustomerClaimer::capacityFor($request->user());

        return view('agent.pool.index', [
            'customers' => $customers,
            'rows' => $customers->getCollection()->map(fn (Customer $c) => CustomerRow::pool($c))->values()->all(),
            'filters' => $filters,
            'hasFilters' => implode('', $filters) !== '',
            'grades' => Grade::orderBy('id')->get(['id', 'title']),
            'poolSize' => Customer::query()->pool()->count(),
            'cap' => $cap,
            'remaining' => $remaining,
            'used' => max(0, $cap - $remaining),
            'config' => [
                'claimUrl' => route('agent.pool.claim'),
                'remaining' => $remaining,
                'batchMax' => (int) config('pigir.claim_batch_max'),
            ],
        ]);
    }

    public function claim(ClaimRequest $request, CustomerClaimer $claimer): JsonResponse
    {
        $result = $claimer->claim($request->validated('ids'), $request->user());

        if ($result['claimed'] === 0) {
            $message = $result['remaining'] <= 0 && $result['cap_blocked'] > 0
                ? __('pool.claim.cap_reached', ['cap' => fa(config('pigir.claim_cap'))])
                : __('pool.claim.none_taken');

            return ApiResponse::fail($message, 409, $result);
        }

        $message = __('pool.claim.done', ['count' => fa($result['claimed'])]);

        if ($result['taken'] > 0) {
            $message .= ' '.__('pool.claim.some_taken', ['count' => fa($result['taken'])]);
        }

        if ($result['cap_blocked'] > 0) {
            $message .= ' '.__('pool.claim.some_cap', ['count' => fa($result['cap_blocked'])]);
        }

        return ApiResponse::ok($result, $message);
    }
}
