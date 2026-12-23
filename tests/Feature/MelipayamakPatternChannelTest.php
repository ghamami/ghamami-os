<?php

namespace Tests\Feature;

use App\Jobs\SendProformaNotificationJob;
use App\Models\MessageTemplate;
use App\Models\Proforma;
use App\Models\ProformaNotification;
use App\Services\Messaging\MelipayamakSmsChannel;
use App\Services\ProformaNotificationService;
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

    private string $fixtureUsername = 'pattern-test-user';

    private string $fixturePassword = 'pattern-test-password';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'messaging.sms.pattern_url' => 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber',
            'messaging.sms.username' => $this->fixtureUsername,
            'messaging.sms.password' => $this->fixturePassword,
            'messaging.sms.pattern_body_ids.proforma_registered' => '621895',
            'messaging.sms.timeout' => 20,
            'proformas.sms_enabled' => false,
            'proformas.sms_test_mode' => true,
            'proformas.sms_test_numbers' => '',
        ]);
    }

    public function test_pattern_success_posts_documented_form_fields_and_parses_status(): void
    {
        Http::fake(['*' => Http::response([
            'Value' => '654321',
            'RetStatus' => 1,
            'StrRetStatus' => 'Ok',
        ])]);
        Log::spy();

        $result = app(MelipayamakSmsChannel::class)
            ->sendPattern('09121234567', 'sample-body', ['987']);

        $this->assertTrue($result->ok);
        $this->assertSame('654321', $result->ref);
        Http::assertSent(function (Request $request) {
            return $request->method() === 'POST'
                && $request->url() === 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber'
                && $request->hasHeader('Content-Type', 'application/x-www-form-urlencoded')
                && $request->data() === [
                    'username' => $this->fixtureUsername,
                    'password' => $this->fixturePassword,
                    'text' => '987',
                    'to' => '09121234567',
                    'bodyId' => 'sample-body',
                ];
        });
        Log::shouldHaveReceived('info')->once()->withArgs(function (string $message, array $context) {
            return $message === 'Melipayamak pattern SMS request'
                && ! str_contains(json_encode($context), $this->fixtureUsername)
                && ! str_contains(json_encode($context), $this->fixturePassword);
        });
    }

    public function test_blank_pattern_url_uses_documented_default_endpoint(): void
    {
        config(['messaging.sms.pattern_url' => " \t "]);
        Http::fake(['*' => Http::response([
            'Value' => '987654',
            'RetStatus' => 1,
            'StrRetStatus' => 'Ok',
        ])]);

        $result = app(MelipayamakSmsChannel::class)
            ->sendPattern('09121234567', 'sample-body', ['987']);

        $this->assertTrue($result->ok);
        Http::assertSent(fn (Request $request) => $request->url()
            === 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber');
    }

    public function test_provider_status_is_returned_as_definitive_error_without_retry(): void
    {
        Http::fake(['*' => Http::response([
            'Value' => '10',
            'RetStatus' => 0,
            'StrRetStatus' => 'Sensitive provider response text',
        ])]);

        $result = app(MelipayamakSmsChannel::class)->sendPattern('09121234567', 'body-1', []);

        $this->assertFalse($result->ok);
        $this->assertFalse($result->uncertain);
        $this->assertFalse($result->retryable);
        $this->assertStringContainsString('لینک', $result->message);
        $this->assertStringNotContainsString('Sensitive provider response text', $result->message);
    }

    public function test_sensitive_provider_status_is_not_exposed_and_unknown_code_is_preserved(): void
    {
        Http::fake(['*' => Http::response([
            'Value' => '11',
            'RetStatus' => 0,
            'StrRetStatus' => 'Sensitive provider response with test values',
        ])]);

        $result = app(MelipayamakSmsChannel::class)
            ->sendPattern('09121234567', 'body-1', ['PRIVATE-SMS-VARIABLE']);

        $this->assertFalse($result->ok);
        $this->assertStringContainsString('کد 11', $result->message);
        $this->assertStringNotContainsString('Sensitive provider response', $result->message);
        $this->assertStringNotContainsString($this->fixtureUsername, $result->message);
        $this->assertStringNotContainsString($this->fixturePassword, $result->message);
        $this->assertStringNotContainsString('09121234567', $result->message);
        $this->assertStringNotContainsString('PRIVATE-SMS-VARIABLE', $result->message);
    }

    public function test_pattern_rejects_link_values_without_making_a_request(): void
    {
        Http::fake();

        $result = app(MelipayamakSmsChannel::class)
            ->sendPattern('09121234567', 'sample-body', ['https://shop.test/c/test']);

        $this->assertFalse($result->ok);
        $this->assertStringContainsString('لینک', $result->message);
        Http::assertNothingSent();
    }

    public function test_pattern_rejects_values_that_would_add_extra_variables(): void
    {
        Http::fake();

        $result = app(MelipayamakSmsChannel::class)
            ->sendPattern('09121234567', 'sample-body', ['PF-123;unexpected']);

        $this->assertFalse($result->ok);
        $this->assertStringContainsString('جداکننده', $result->message);
        Http::assertNothingSent();
    }

    public function test_multiple_non_link_variables_are_joined_in_order(): void
    {
        Http::fake(['*' => Http::response([
            'Value' => '987654',
            'RetStatus' => '1',
            'StrRetStatus' => 'Ok',
        ])]);

        $result = app(MelipayamakSmsChannel::class)
            ->sendPattern('09121234567', 'warehouse-body', ['PF-123', 'تحویل به انبار']);

        $this->assertTrue($result->ok);
        Http::assertSent(fn (Request $request) => $request->data()['text'] === 'PF-123;تحویل به انبار'
            && $request->data()['bodyId'] === 'warehouse-body');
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

    public function test_registered_proforma_uses_approved_pattern_with_number_token_and_path_prefix(): void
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
            'provider_pattern_id' => 'stale-db-body',
            'provider_pattern_args' => 'link,number',
        ])->save();

        config([
            'proformas.sms_enabled' => true,
            'proformas.sms_test_mode' => true,
            'proformas.sms_test_numbers' => '09120000000',
            'proformas.public_base_url' => 'https://public.test',
        ]);
        Http::fake(['*' => Http::response([
            'Value' => '7654321',
            'RetStatus' => 1,
            'StrRetStatus' => 'Ok',
        ])]);

        app(ProformaNotificationService::class)->send($notification->id);
        $token = app(\App\Services\ProformaDeliveryTokenService::class)->tokenForActive($proforma);

        Http::assertSent(fn (Request $request) => $request->data()['bodyId'] === '621895'
            && $request->data()['text'] === 'PATTERN-1;'.$token.';c'
            && ! str_contains($request->data()['text'], 'https://'));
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
            ->forceFill(['provider_pattern_id' => 'body-cli', 'provider_pattern_args' => 'link,number'])
            ->save();
        $proforma = Proforma::query()->create([
            'fiscal_year' => 1405,
            'number' => 'PATTERN-CLI',
            'source' => Proforma::SOURCE_MANUAL,
        ]);
        $token = app(\App\Services\ProformaDeliveryTokenService::class)->tokenForActive($proforma);
        config([
            'proformas.sms_test_mode' => true,
            'proformas.sms_test_numbers' => '09120000000',
        ]);
        Http::fake(['*' => Http::response([
            'Value' => '13579',
            'RetStatus' => 1,
            'StrRetStatus' => 'Ok',
        ])]);

        $this->artisan('proformas:sms-test 09121111111 --purpose=proforma_registered --proforma='.$proforma->id)
            ->assertExitCode(1);
        Http::assertNothingSent();

        $this->artisan('proformas:sms-test 09120000000 --purpose=proforma_registered --proforma='.$proforma->id)
            ->assertSuccessful();
        Http::assertSent(fn (Request $request) => $request->data() === [
            'username' => $this->fixtureUsername,
            'password' => $this->fixturePassword,
            'text' => 'PATTERN-CLI;'.$token.';c',
            'to' => '09120000000',
            'bodyId' => '621895',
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
