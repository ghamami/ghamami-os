<?php

namespace App\Http\Controllers;

use App\Models\Proforma;
use App\Services\AuditLogger;
use App\Services\ProformaDeliveryTokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PublicProformaDeliveryController extends Controller
{
    public function show(string $token, ProformaDeliveryTokenService $tokens): View
    {
        $deliveryToken = $tokens->findUsable($token);
        abort_unless($deliveryToken && $deliveryToken->proforma
            && $deliveryToken->proforma->status !== Proforma::STATUS_CANCELLED, 404);

        return view('public.proforma-delivery', [
            'proforma' => $deliveryToken->proforma,
            'token' => $token,
            'alreadySelected' => $deliveryToken->proforma->delivery_preference !== 'unknown',
        ]);
    }

    public function store(
        Request $request,
        string $token,
        ProformaDeliveryTokenService $tokens,
        AuditLogger $audit,
    ): RedirectResponse
    {
        $data = $request->validate([
            'delivery_preference' => ['required', 'in:pickup,shipping'],
        ]);
        $deliveryToken = $tokens->findUsable($token);
        abort_unless($deliveryToken && $deliveryToken->proforma
            && $deliveryToken->proforma->status !== Proforma::STATUS_CANCELLED, 404);

        DB::transaction(function () use ($deliveryToken, $data, $audit, $request) {
            $proforma = Proforma::query()->lockForUpdate()->findOrFail($deliveryToken->proforma_id);
            abort_if($proforma->status === Proforma::STATUS_CANCELLED, 404);
            if ($proforma->delivery_preference !== 'unknown') {
                return;
            }

            $before = ['delivery_preference' => $proforma->delivery_preference];
            $proforma->forceFill([
                'delivery_preference' => $data['delivery_preference'],
                'delivery_preference_at' => now(),
                'delivery_preference_by' => 'customer',
            ])->save();

            $audit->record(
                'proforma_delivery_preference_selected',
                'proforma',
                (int) $proforma->id,
                before: $before,
                after: ['delivery_preference' => $data['delivery_preference']],
                request: $request,
            );
        });

        return redirect()->route('public.proforma-delivery.show', $token)
            ->with('success', 'انتخاب شما ثبت شد.');
    }
}
