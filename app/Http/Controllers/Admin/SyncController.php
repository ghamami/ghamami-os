<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\Crm\CrmApiException;
use App\Services\Crm\CustomerSyncService;
use App\Services\Crm\SyncAlreadyRunningException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class SyncController extends Controller
{
    /** «همگام‌سازی همین حالا» — برای چند هزار مشتری همزمان در همین درخواست اجرا می‌شود. */
    public function run(Request $request, CustomerSyncService $sync): JsonResponse
    {
        set_time_limit(300);

        try {
            $run = $sync->run($request->user(), 'manual');
        } catch (SyncAlreadyRunningException) {
            return ApiResponse::fail(__('crm.sync.already_running'), 409);
        } catch (CrmApiException $e) {
            return ApiResponse::fail(__('crm.sync.failed', ['reason' => $e->getMessage()]), 502);
        } catch (Throwable $e) {
            report($e);

            return ApiResponse::fail(__('crm.sync.failed_unknown'), 500);
        }

        return ApiResponse::ok($run->summary(), __('crm.sync.done'));
    }
}
