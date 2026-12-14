<?php

namespace App\Services;

use App\Models\Proforma;
use App\Models\ProformaDeliveryToken;
use Illuminate\Support\Str;

final class ProformaDeliveryTokenService
{
    /** @return array{token: string, url: string} */
    public function issue(Proforma $proforma): array
    {
        $plaintext = Str::random(64);

        ProformaDeliveryToken::query()
            ->where('proforma_id', $proforma->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        ProformaDeliveryToken::query()->create([
            'proforma_id' => $proforma->id,
            'token_hash' => hash('sha256', $plaintext),
            'expires_at' => now()->addDays(30),
        ]);

        $base = rtrim((string) config('proformas.public_base_url', config('app.url')), '/');

        return ['token' => $plaintext, 'url' => $base.'/c/'.$plaintext];
    }

    public function findUsable(string $plaintext): ?ProformaDeliveryToken
    {
        return ProformaDeliveryToken::query()
            ->usable()
            ->where('token_hash', hash('sha256', $plaintext))
            ->with('proforma')
            ->first();
    }
}
