<?php

use App\Http\Controllers\Integrations\Sekan\SekanPreInvoiceController;
use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\Route;

Route::middleware('sekan.api')
    ->prefix('integrations/sekan')
    ->name('integrations.sekan.')
    ->group(function () {
        Route::get('/health', fn () => ApiResponse::ok(
            ['status' => 'ok'],
            'API is healthy.',
        ))->name('health');

        Route::post('/pre-invoices', [SekanPreInvoiceController::class, 'store'])
            ->name('pre-invoices.store');
    });
