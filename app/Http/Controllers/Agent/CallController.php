<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Agent\CallStoreRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Customer;
use App\Services\CallRecorder;
use App\Support\CustomerRow;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class CallController extends Controller
{
    public function store(CallStoreRequest $request, Customer $customer, CallRecorder $recorder): JsonResponse
    {
        Gate::authorize('update', $customer);

        $data = $request->validated();
        // تیک‌ها همیشه از فرم می‌آیند؛ اگر ارسال نشدند false حساب می‌شوند
        $data['wants_visit'] = $request->boolean('wants_visit');
        $data['wants_link'] = $request->boolean('wants_link');
        $data['do_not_contact'] = $request->boolean('do_not_contact');

        $log = $recorder->record($customer, $request->user(), $data);

        return ApiResponse::ok([
            'customer' => CustomerRow::make($customer->fresh()),
            'log' => CustomerRow::log($log),
        ], __('work.call.saved'));
    }
}
