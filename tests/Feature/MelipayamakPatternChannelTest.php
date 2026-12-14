<?php

namespace Tests\Feature;

use App\Models\MessageTemplate;
use App\Models\Proforma;
use App\Models\ProformaNotification;
use App\Jobs\SendProformaNotificationJob;
use App\Services\ProformaNotificationService;
use App\Services\Messaging\MelipayamakSmsChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MelipayamakPatternChannelTest extends TestCase
{
    use RefreshDatabase;

    private string $fixtureKey;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixtureKey = str_repeat('K', 24);
        config([
            'messaging.sms.pattern_url' => 'https://pattern.test/api/send/shared',
            'messaging.sms.pattern_key' => $this->fixtureKey,
            'messaging.sms.timeout' => 20,
            'proformas.sms_enabled' => false,
            'proformas.sms_test_mode' => true,
            'proformas.sms_test_numbers' => '',
        ]);
    }

    public function test_pattern_success_posts_json_and_returns_positive_rec_id_with_masked_log(): void
    {
        Http::fake(['*' => Http::response(['recId' => 987654, 'status' => 'success'])]);
        Log::spy();

        $result = app(MelipayamakSmsChannel::class)
            ->sendPattern('09121234567', 'body-123', ['987', 'https://shop.test/c/abc']);

        $this->assertTrue($result->ok);
        $this->assertSame('987654', $result->ref);
        Http::assertSent(function (Request $request) {
            return $request->method() === 'POST'
                && $request->url() === 'https://pattern.test/api/send/shared/'.$this->fixtureKey
                && $request->hasHeader('Content-Type', 'application/json')
                && $request->data() === [
                    'bodyId' => 'body-123',
                    'to' => '09121234567',
                    'args' => ['987', 'https://shop.test/c/abc'],
                ];
        });
        Log::shouldHaveReceived('info')->once()->withArgs(function (string $message, array $context) {
            return $message === 'Melipayamak pattern SMS request'
                && $context['api_key'] !== $this->fixtureKey
                && ! str_contains(json_encode($context), $this->fixtureKey);
        });
    }

    public function test_provider_status_is_returned_as_definitive_error_without_retry(): void
    {
        Http::fake(['*' => Http::response(['recId' => 0, 'status' => 'invalid body'])]);

        $result = app(MelipayamakSmsChannel::class)->sendPattern('09121234567', 'body-1', []);

        $this->assertFalse($result->ok);
        $this->assertFalse($result->uncertain);
        $this->assertFalse($result->retryable);
        $this->assertStringContainsString('invalid body', $result->message);
    }

    public function test_timeout_and_ambiguous_response_are_uncertain_and_never_retryable(): void
    {
        Http::fake(fn () => throw new ConnectionException('simulated timeout'));

        $timeout = app(MelipayamakSmsChannel::class)->sendPattern('09121234567', 'body-1', []);
        $this->assertTrue($timeout->uncertain);
        $this->assertFalse($timeout->retryable);

        Http::fake(['*' => Http::response(['unexpected' => 'shape'])]);
        $ambiguous = app(MelipayamakSmsChannel::class)->sendPattern('09121234567', 'body-1', []);
        $this->assertTrue($ambiguous->uncertain);
        $this->assertFalse($ambiguous->retryable);
    }

    public function test_proforma_notification_uses_template_argument_order_and_saves_rec_id(): void
    {
        $proforma = Proforma::query()->create([
            'fiscal_year' => 1405,
            'number' => 'PATTERN-1',
            'customer_mobile' => '09120000000',
            'source' => Proforma::SOURCE_MANUAL,
        ]);
        $notification = $proforma->notifications()->firstOrFail();
        $notification->forceFill(['status' => ProformaNotification::STATUS_PENDING])->save();
        $template = MessageTemplate::query()->where('purpose', 'proforma_registered')->firstOrFail();
        $template->forceFill([
            'provider_pattern_id' => 'body-xyz',
            'provider_pattern_args' => 'link,number',
        ])->save();

        config([
            'proformas.sms_enabled' => true,
            'proformas.sms_test_mode' => true,
            'proformas.sms_test_numbers' => '09120000000',
            'proformas.public_base_url' => 'https://public.test',
        ]);
        Http::fake(['*' => Http::response(['recId' => '7654321', 'status' => 'success'])]);

        app(ProformaNotificationService::class)->send($notification->id);

        Http::assertSent(fn (Request $request) => $request->data()['bodyId'] === 'body-xyz'
            && $request->data()['args'][0] === 'https://public.test/c/'.basename($request->data()['args'][0])
            && str_starts_with($request->data()['args'][0], 'https://public.test/c/')
            && $request->data()['args'][1] === 'PATTERN-1');
        $this->assertSame(ProformaNotification::STATUS_SENT, $notification->fresh()->status);
        $this->assertSame('7654321', $notification->fresh()->provider_ref);
    }

    public function test_uncertain_pattern_result_sets_terminal_uncertain_status(): void
    {
        $proforma = Proforma::query()->create([
            'fiscal_year' => 1405,
            'number' => 'PATTERN-TIMEOUT',
            'customer_mobile' => '09120000000',
            'source' => Proforma::SOURCE_MANUAL,
        ]);
        $notification = $proforma->notifications()->firstOrFail();
        $notification->forceFill(['status' => ProformaNotification::STATUS_PENDING])->save();
        MessageTemplate::query()->where('purpose', 'proforma_registered')->firstOrFail()
            ->forceFill(['provider_pattern_id' => 'body-timeout', 'provider_pattern_args' => 'number'])
            ->save();
        config([
            'proformas.sms_enabled' => true,
            'proformas.sms_test_mode' => true,
            'proformas.sms_test_numbers' => '09120000000',
        ]);
        Http::fake(fn () => throw new ConnectionException('simulated timeout'));

        app(ProformaNotificationService::class)->send($notification->id);

        $this->assertSame(ProformaNotification::STATUS_UNCERTAIN, $notification->fresh()->status);
        $this->assertFalse($notification->fresh()->retryable);
        $this->assertSame(1, $notification->fresh()->attempts);
    }

    public function test_sms_test_command_requires_test_mode_and_allowlisted_number(): void
    {
        MessageTemplate::query()->where('purpose', 'proforma_registered')->firstOrFail()
            ->forceFill(['provider_pattern_id' => 'body-cli', 'provider_pattern_args' => 'number'])
            ->save();
        config([
            'proformas.sms_test_mode' => true,
            'proformas.sms_test_numbers' => '09120000000',
        ]);
        Http::fake(['*' => Http::response(['recId' => 13579, 'status' => 'success'])]);

        $this->artisan('proformas:sms-test 09121111111 --purpose=proforma_registered')
            ->assertExitCode(1);
        Http::assertNothingSent();

        $this->artisan('proformas:sms-test 09120000000 --purpose=proforma_registered')
            ->assertSuccessful();
        Http::assertSent(fn (Request $request) => $request->data() === [
            'bodyId' => 'body-cli',
            'to' => '09120000000',
            'args' => ['TEST-0001'],
        ]);
    }

    public function test_uncertain_notification_can_only_be_retried_through_manual_request(): void
    {
        Queue::fake();
        $proforma = Proforma::query()->create([
            'fiscal_year' => 1405,
            'number' => 'PATTERN-RETRY',
            'source' => Proforma::SOURCE_MANUAL,
        ]);
        $notification = $proforma->notifications()->firstOrFail();
        $notification->forceFill([
            'status' => ProformaNotification::STATUS_UNCERTAIN,
            'error_code' => 'uncertain',
        ])->save();
        $service = app(ProformaNotificationService::class);

        $this->assertTrue($service->requestManualRetry($notification->id));
        $this->assertSame(ProformaNotification::STATUS_PENDING, $notification->fresh()->status);
        Queue::assertPushed(SendProformaNotificationJob::class);
        $this->assertFalse($service->requestManualRetry($notification->id));
    }
}
