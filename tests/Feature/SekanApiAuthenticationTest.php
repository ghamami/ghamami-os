<?php

namespace Tests\Feature;

use Tests\TestCase;

class SekanApiAuthenticationTest extends TestCase
{
    private const HEALTH_PATH = '/api/integrations/sekan/health';

    public function test_sekan_health_rejects_missing_and_invalid_tokens(): void
    {
        config(['sekan.api_token' => 'test-only-sekan-secret']);

        $this->getJson(self::HEALTH_PATH)
            ->assertUnauthorized()
            ->assertExactJson([
                'ok' => false,
                'message' => __('ui.errors.unauthenticated'),
                'data' => null,
            ]);

        $this->withToken('wrong-test-token')
            ->getJson(self::HEALTH_PATH)
            ->assertUnauthorized();
    }

    public function test_sekan_health_accepts_a_valid_configured_test_token(): void
    {
        config(['sekan.api_token' => 'test-only-sekan-secret']);

        $this->withToken('test-only-sekan-secret')
            ->getJson(self::HEALTH_PATH)
            ->assertOk()
            ->assertExactJson([
                'ok' => true,
                'message' => 'API is healthy.',
                'data' => ['status' => 'ok'],
            ]);
    }

    public function test_sekan_health_rejects_requests_when_no_token_is_configured(): void
    {
        config(['sekan.api_token' => '']);

        $this->withToken('test-only-sekan-secret')
            ->getJson(self::HEALTH_PATH)
            ->assertUnauthorized();
    }

    public function test_existing_login_web_route_remains_available(): void
    {
        $this->get('/login')->assertOk();
    }
}
