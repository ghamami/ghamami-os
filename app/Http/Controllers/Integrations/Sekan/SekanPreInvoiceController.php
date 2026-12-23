<?php

namespace App\Http\Controllers\Integrations\Sekan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Integrations\Sekan\StoreSekanPreInvoiceRequest;
use App\Http\Responses\ApiResponse;
use App\Services\Integrations\Sekan\SekanPreInvoiceIngestService;
use Illuminate\Http\JsonResponse;
use Throwable;

class SekanPreInvoiceController extends Controller
{
    public function store(
        StoreSekanPreInvoiceRequest $request,
        SekanPreInvoiceIngestService $ingest,
    ): JsonResponse {
        try {
            $result = $ingest->ingest($request->validated());
        } catch (Throwable $exception) {
            report($exception);

            return ApiResponse::fail(__('ui.errors.server'), 500);
        }

        if ($result['status'] === 'conflict') {
            return ApiResponse::fail(
                $result['reason'] ?? 'پیش‌فاکتور یا اطلاعات مشتری با داده‌های موجود تعارض دارد و نیازمند بررسی است.',
                409,
            );
        }

        $duplicate = $result['status'] === 'duplicate';

        return ApiResponse::ok([
            'id' => $result['proforma']?->id,
            'external_id' => $result['external_id'],
            'duplicate' => $duplicate,
        ], $duplicate ? 'پیش‌فاکتور قبلاً ثبت شده است.' : 'پیش‌فاکتور دریافت و ثبت شد.', $duplicate ? 200 : 201);
    }
}
