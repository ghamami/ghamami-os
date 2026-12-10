<?php

namespace App\Services\Crm;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** کلاینت فقط‌خواندنی API سی‌آرام (Bearer + تمدید خودکار بعد از ۴۰۱). */
final class CrmClient
{
    public function __construct(private readonly CrmTokenService $tokens) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function customersPage(int $page, int $pageSize): array
    {
        $json = $this->get((string) config('crm.endpoints.customers'), [
            'page' => $page,
            'pageSize' => $pageSize,
        ]);

        return $json['data'];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function grades(): array
    {
        return $this->get((string) config('crm.endpoints.grades'))['data'];
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array{data: array<int, mixed>}
     */
    private function get(string $endpoint, array $query = []): array
    {
        $token = $this->tokens->get();
        $response = $this->send($token, $endpoint, $query);

        if ($response->status() === 401) {
            $token = $this->tokens->refresh($token);
            $response = $this->send($token, $endpoint, $query);
        }

        if (! $response->successful()) {
            throw new CrmApiException("درخواست به سی‌آرام ناموفق بود ({$endpoint}، HTTP {$response->status()}).");
        }

        $json = $response->json();

        if (! is_array($json) || ! isset($json['data']) || ! is_array($json['data'])) {
            throw new CrmApiException("ساختار پاسخ سی‌آرام ({$endpoint}) مطابق مستندات نیست.");
        }

        return $json;
    }

    /** @param array<string, mixed> $query */
    private function send(string $token, string $endpoint, array $query): Response
    {
        try {
            return Http::baseUrl((string) config('crm.base_url'))
                ->withToken($token)
                ->acceptJson()
                ->timeout((int) config('crm.timeout'))
                ->retry(2, 500, fn ($exception) => $exception instanceof ConnectionException, throw: false)
                ->get($endpoint, $query);
        } catch (ConnectionException $e) {
            throw new CrmApiException("اتصال به سی‌آرام برقرار نشد ({$endpoint}): ".Str::limit($e->getMessage(), 220));
        }
    }
}
