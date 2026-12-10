<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Http\Responses\ApiResponse;
use App\Models\SyncRun;
use App\Services\AppSettings;
use App\Services\Messaging\MelipayamakSmsChannel;
use App\Services\Messaging\RubikaChannel;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(AppSettings $settings, MelipayamakSmsChannel $sms, RubikaChannel $rubika): View
    {
        $lastSync = SyncRun::query()->latest('started_at')->first();

        return view('admin.settings.index', [
            'values' => $settings->all(),
            'updateUrl' => route('admin.settings.update'),
            'integrations' => [
                'crm_ready' => filled(config('crm.api_key')),
                'crm_url' => (string) config('crm.base_url'),
                'last_sync' => $lastSync,
                'sms_ready' => $sms->isAvailable(),
                'sms_from' => (string) (config('messaging.sms.from') ?: '—'),
                'rubika_ready' => $rubika->isAvailable(),
                'queue_connection' => (string) config('queue.default'),
            ],
        ]);
    }

    public function update(UpdateSettingsRequest $request, AppSettings $settings): JsonResponse
    {
        $changed = $settings->save($request->validated(), $request->user());

        return ApiResponse::ok(
            ['values' => $settings->all(), 'changed' => $changed],
            __('settings.saved')
        );
    }
}
