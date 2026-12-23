<?php

namespace App\Services;

use App\Models\Proforma;
use App\Models\ProformaDeliveryToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ProformaDeliveryTokenService
{
    /** @return array{token: string, url: string}|null */
    public function ensureIssued(Proforma $proforma): ?array
    {
        return DB::transaction(function () use ($proforma): ?array {
            $lockedProforma = Proforma::query()->lockForUpdate()->findOrFail($proforma->getKey());
            $activeTokens = $lockedProforma->deliveryTokens()
                ->usable()
                ->orderByDesc('id')
                ->get();

            if ($activeTokens->isNotEmpty()) {
                return $this->recoverableLink($activeTokens);
            }

            // The temporary value is a hash too; the plaintext token is never stored.
            $deliveryToken = $lockedProforma->deliveryTokens()->create([
                'token_hash' => hash('sha256', Str::random(64)),
                'expires_at' => now()->addDays(30),
            ]);

            $plaintext = $this->derivePlaintext($deliveryToken);
            $deliveryToken->forceFill(['token_hash' => hash('sha256', $plaintext)])->save();

            return $this->link($plaintext);
        });
    }

    public function urlForActive(Proforma $proforma): ?string
    {
        return $this->linkForActive($proforma)['url'] ?? null;
    }

    public function tokenForActive(Proforma $proforma): ?string
    {
        return $this->linkForActive($proforma)['token'] ?? null;
    }

    /** @return array{token: string, url: string}|null */
    public function linkForActive(Proforma $proforma): ?array
    {
        $tokens = $proforma->deliveryTokens()
            ->usable()
            ->orderByDesc('id')
            ->get();

        return $this->recoverableLink($tokens);
    }

    public function findUsable(string $plaintext): ?ProformaDeliveryToken
    {
        return ProformaDeliveryToken::query()
            ->usable()
            ->where('token_hash', hash('sha256', $plaintext))
            ->with('proforma')
            ->first();
    }

    /**
     * New tokens are deterministically derived from their row id and APP_KEY so
     * their links can be rendered later while the database retains hashes only.
     * Legacy random tokens intentionally remain unrecoverable.
     *
     * @param  iterable<ProformaDeliveryToken>  $tokens
     * @return array{token: string, url: string}|null
     */
    private function recoverableLink(iterable $tokens): ?array
    {
        foreach ($tokens as $deliveryToken) {
            $plaintext = $this->derivePlaintext($deliveryToken);
            if (hash_equals($deliveryToken->token_hash, hash('sha256', $plaintext))) {
                return $this->link($plaintext);
            }
        }

        return null;
    }

    private function derivePlaintext(ProformaDeliveryToken $deliveryToken): string
    {
        $key = (string) config('app.key');
        if ($key === '') {
            throw new \RuntimeException('APP_KEY is required to derive delivery tokens.');
        }

        return hash_hmac(
            'sha256',
            'proforma-delivery:'.$deliveryToken->proforma_id.':'.$deliveryToken->getKey(),
            $key,
        );
    }

    /** @return array{token: string, url: string} */
    private function link(string $plaintext): array
    {
        $base = rtrim((string) config('proformas.public_base_url', config('app.url')), '/');

        return ['token' => $plaintext, 'url' => $base.'/c/'.$plaintext];
    }
}
