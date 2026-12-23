<?php

namespace App\Http\Controllers;

use App\Models\Proforma;
use App\Services\AuditLogger;
use App\Services\ProformaDeliveryTokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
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
        $deliveryToken = $tokens->findUsable($token);
        abort_unless($deliveryToken && $deliveryToken->proforma
            && $deliveryToken->proforma->status !== Proforma::STATUS_CANCELLED, 404);

        $alreadySelected = DB::transaction(function () use ($deliveryToken, $audit, $request) {
            $proforma = Proforma::query()->lockForUpdate()->findOrFail($deliveryToken->proforma_id);
            abort_if($proforma->status === Proforma::STATUS_CANCELLED, 404);

            if ($proforma->delivery_preference !== 'unknown') {
                return true;
            }

            $data = Validator::make($request->all(), [
                'delivery_preference' => ['required', 'in:pickup,shipping'],
                'delivery_address' => [
                    'exclude_unless:delivery_preference,shipping',
                    'required',
                    'string',
                    'max:2000',
                ],
            ])->validate();

            $selectedAt = now();
            $before = [
                'delivery_preference' => $proforma->delivery_preference,
                'delivery_preference_at' => $proforma->delivery_preference_at?->toISOString(),
            ];
            $proforma->forceFill([
                'delivery_preference' => $data['delivery_preference'],
                'delivery_preference_at' => $selectedAt,
                'delivery_preference_by' => 'customer',
                'delivery_address' => $data['delivery_preference'] === 'shipping'
                    ? trim($data['delivery_address'])
                    : null,
            ])->save();

            $audit->record(
                'proforma_delivery_preference_selected',
                'proforma',
                (int) $proforma->id,
                before: $before,
                after: [
                    'delivery_preference' => $data['delivery_preference'],
                    'delivery_preference_at' => $selectedAt->toISOString(),
                ],
                request: $request,
            );

            return false;
        });

        return redirect()->route('public.proforma-delivery.show', $token)
            ->with($alreadySelected ? 'already_selected' : 'success', $alreadySelected
                ? 'نوع تحویل شما قبلاً ثبت شده و قابل تغییر نیست.'
                : 'انتخاب شما ثبت شد.');
    }
}
