<?php

namespace Tests\Feature;

use App\Models\Proforma;
use App\Models\ProformaDeliveryToken;
use App\Models\ProformaNotification;
use App\Models\User;
use App\Services\AppSettings;
use App\Services\ProformaNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ProformaAutomationTest extends TestCase
{
    use RefreshDatabase;

    private static int $number = 0;

    protected function setUp(): void
    {
        parent::setUp();
        AppSettings::clearCache();
        config([
            'proformas.sms_enabled' => false,
            'proformas.sms_test_mode' => true,
            'proformas.sms_test_numbers' => '',
            'proformas.sms_daily_cap' => 100,
            'proformas.reminder_enabled' => false,
            'proformas.reminder_after_hours' => 24,
        ]);
    }

    public function test_sms_automation_settings_have_safe_defaults_and_persist(): void
    {
        $settings = app(AppSettings::class);
        $values = $settings->all();

        $this->assertFalse($values['proformas.sms_enabled']);
        $this->assertTrue($values['proformas.sms_test_mode']);
        $this->assertSame('', $values['proformas.sms_test_numbers']);
        $this->assertSame(100, $values['proformas.sms_daily_cap']);
        $this->assertFalse($values['proformas.reminder_enabled']);

        $settings->save([
            'proformas' => [
                'sms_enabled' => true,
                'sms_test_mode' => false,
                'sms_test_numbers' => '09120000000',
                'sms_daily_cap' => 25,
                'public_base_url' => 'https://example.test',
                'reminder_enabled' => true,
                'reminder_after_hours' => 12,
            ],
        ]);

        AppSettings::clearCache();
        $this->assertTrue($settings->all()['proformas.sms_enabled']);
        $this->assertSame(25, $settings->all()['proformas.sms_daily_cap']);
        $this->assertSame('https://example.test', $settings->all()['proformas.public_base_url']);
    }

    public function test_admin_settings_endpoint_validates_nested_automation_values(): void
    {
        $admin = User::factory()->admin()->create(['custom_role_id' => null]);

        $response = $this->actingAs($admin)->putJson(route('admin.settings.update'), [
            'claim_cap' => 80,
            'claim_batch_max' => 50,
            'idle_days' => 7,
            'idle_notice_days' => 7,
            'shop_url' => 'https://shop.example.test',
            'messaging_batch_max' => 100,
            'proformas' => [
                'sms_enabled' => true,
                'sms_test_mode' => false,
                'sms_test_numbers' => '09120000000',
                'sms_daily_cap' => 50,
                'public_base_url' => 'https://example.test',
                'reminder_enabled' => true,
                'reminder_after_hours' => 12,
            ],
        ])->assertOk();

        $this->assertTrue($response->json('data.values')['proformas.sms_enabled']);
        $this->assertSame(50, $response->json('data.values')['proformas.sms_daily_cap']);
        AppSettings::clearCache();
        $this->assertTrue(app(AppSettings::class)->all()['proformas.sms_enabled']);
    }

    public function test_new_proforma_automatically_issues_a_hash_only_reusable_token_once(): void
    {
        config(['proformas.public_base_url' => 'https://crm.example.test']);
        $proforma = $this->makeProforma();
        $tokens = app(\App\Services\ProformaDeliveryTokenService::class);
        $deliveryToken = $proforma->deliveryTokens()->firstOrFail();
        $url = $tokens->urlForActive($proforma);

        $this->assertNotNull($url);
        $this->assertStringStartsWith('https://crm.example.test/c/', $url);
        $plaintext = basename($url);
        $this->assertSame(hash('sha256', $plaintext), $deliveryToken->token_hash);
        $this->assertNotSame($plaintext, $deliveryToken->token_hash);
        $this->assertSame(1, ProformaDeliveryToken::query()->count());

        $first = $tokens->ensureIssued($proforma);
        $second = $tokens->ensureIssued($proforma);

        $this->assertSame($first, $second);
        $this->assertSame($plaintext, $first['token']);
        $this->assertSame(1, ProformaDeliveryToken::query()->count());
        $this->assertNull($deliveryToken->fresh()->revoked_at);
    }

    public function test_disabled_automation_records_a_skipped_notification_and_never_queues_old_work(): void
    {
        config(['proformas.sms_enabled' => false]);
        $proforma = $this->makeProforma();

        $notification = app(ProformaNotificationService::class)->queue($proforma, 'proforma_registered');

        $this->assertSame(ProformaNotification::STATUS_SKIPPED, $notification->fresh()->status);
        $this->assertSame('sms_disabled', $notification->fresh()->error_code);
        config(['proformas.sms_enabled' => true]);
        $this->assertSame($notification->id, app(ProformaNotificationService::class)
            ->queue($proforma, 'proforma_registered')->id);
        $this->assertSame(ProformaNotification::STATUS_SKIPPED, $notification->fresh()->status);
    }

    public function test_demo_test_mode_and_invalid_phone_have_specific_skip_codes(): void
    {
        config([
            'proformas.sms_enabled' => true,
            'proformas.sms_test_mode' => false,
        ]);
        $demo = $this->makeProforma(['source' => Proforma::SOURCE_DEMO]);
        $this->assertSame('demo', $demo->notifications()->firstOrFail()->error_code);

        config([
            'proformas.sms_test_mode' => true,
            'proformas.sms_test_numbers' => '',
        ]);
        $testMode = $this->makeProforma();
        $this->assertSame('test_mode', $testMode->notifications()->firstOrFail()->error_code);

        config([
            'proformas.sms_test_mode' => false,
            'proformas.sms_test_numbers' => '',
            'proformas.sms_enabled' => false,
        ]);
        $invalid = $this->makeProforma(['customer_mobile' => null]);
        $notification = $invalid->notifications()->firstOrFail();
        $notification->forceFill(['status' => ProformaNotification::STATUS_PENDING])->save();
        config(['proformas.sms_enabled' => true]);
        app(ProformaNotificationService::class)->send($notification->id);
        $this->assertSame('invalid_number', $notification->fresh()->error_code);
    }

    public function test_definitive_temporary_provider_error_is_retried_without_duplicate_claims(): void
    {
        config([
            'proformas.sms_enabled' => false,
            'messaging.sms.username' => 'user',
            'messaging.sms.password' => 'secret',
            'messaging.sms.from' => '5000',
            'messaging.sms.pattern_url' => 'https://sms.test/Pattern',
            'messaging.sms.timeout' => 3,
            'messaging.sms.pattern_body_ids.proforma_registered' => '621895',
        ]);
        $proforma = $this->makeProforma();
        $notification = $proforma->notifications()->firstOrFail();
        $token = app(\App\Services\ProformaDeliveryTokenService::class)->tokenForActive($proforma);
        $notification->forceFill(['status' => ProformaNotification::STATUS_PENDING])->save();
        config([
            'proformas.sms_enabled' => true,
            'proformas.sms_test_mode' => true,
            'proformas.sms_test_numbers' => '09120000000',
        ]);
        Http::fake([
            'https://sms.test/Pattern' => Http::sequence()
                ->push([], 503)
                ->push(['Value' => '123456789', 'RetStatus' => 1, 'StrRetStatus' => 'Ok']),
        ]);

        $service = app(ProformaNotificationService::class);
        $this->assertSame('retry', $service->send($notification->id));
        $this->assertTrue($notification->fresh()->retryable);
        $this->assertNull($service->send($notification->id));

        $this->assertSame(ProformaNotification::STATUS_SENT, $notification->fresh()->status);
        $this->assertSame(2, $notification->fresh()->attempts);
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->url() === 'https://sms.test/Pattern'
            && $request['bodyId'] === '621895'
            && $request['text'] === $proforma->number.';'.$token.';c');
    }

    public function test_sms_delivery_claim_is_idempotent_and_logs_audit(): void
    {
        config([
            'messaging.sms.username' => 'user',
            'messaging.sms.password' => 'secret',
            'messaging.sms.from' => '5000',
            'messaging.sms.pattern_url' => 'https://sms.test/Pattern',
            'messaging.sms.timeout' => 3,
            'messaging.sms.pattern_body_ids.proforma_registered' => '621895',
        ]);
        Http::fake([
            'https://sms.test/Pattern' => Http::response([
                'Value' => '123456789',
                'RetStatus' => 1,
                'StrRetStatus' => 'Ok',
            ]),
        ]);
        $proforma = $this->makeProforma();
        $notification = $proforma->notifications()->firstOrFail();
        $deliveryToken = $proforma->deliveryTokens()->firstOrFail();
        $token = app(\App\Services\ProformaDeliveryTokenService::class)->tokenForActive($proforma);
        $notification->forceFill(['status' => ProformaNotification::STATUS_PENDING])->save();
        config([
            'proformas.sms_enabled' => true,
            'proformas.sms_test_mode' => true,
            'proformas.sms_test_numbers' => '09120000000',
            'proformas.sms_daily_cap' => 100,
        ]);

        $service = app(ProformaNotificationService::class);
        $service->send($notification->id);
        $service->send($notification->id);

        $this->assertSame(ProformaNotification::STATUS_SENT, $notification->fresh()->status);
        $this->assertSame(1, $notification->fresh()->attempts);
        $this->assertSame('123456789', $notification->fresh()->provider_ref);
        $this->assertSame(1, ProformaDeliveryToken::query()->where('proforma_id', $proforma->id)->count());
        $this->assertNull($deliveryToken->fresh()->revoked_at);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->url() === 'https://sms.test/Pattern'
            && $request['bodyId'] === '621895'
            && $request['text'] === $proforma->number.';'.$token.';c');
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'proforma_notification_sent',
            'subject_type' => 'proforma',
            'subject_id' => $proforma->id,
        ]);
    }

    public function test_registered_notification_rejects_the_old_pattern_id_without_sending(): void
    {
        config([
            'messaging.sms.pattern_body_ids.proforma_registered' => '620316',
            'proformas.sms_enabled' => true,
            'proformas.sms_test_mode' => true,
            'proformas.sms_test_numbers' => '09120000000',
        ]);
        $proforma = $this->makeProforma();
        $notification = $proforma->notifications()->firstOrFail();
        $notification->forceFill(['status' => ProformaNotification::STATUS_PENDING])->save();
        Http::fake();

        app(ProformaNotificationService::class)->send($notification->id);

        $this->assertSame(ProformaNotification::STATUS_FAILED, $notification->fresh()->status);
        $this->assertSame('pattern_id_mismatch', $notification->fresh()->error_code);
        Http::assertNothingSent();
    }

    public function test_failed_registered_sms_can_be_retried_with_the_same_token_and_link_args(): void
    {
        config([
            'messaging.sms.username' => 'user',
            'messaging.sms.password' => 'local-test-password',
            'messaging.sms.pattern_url' => 'https://sms.test/Pattern',
            'messaging.sms.timeout' => 3,
            'messaging.sms.pattern_body_ids.proforma_registered' => '621895',
            'proformas.sms_enabled' => true,
            'proformas.sms_test_mode' => true,
            'proformas.sms_test_numbers' => '09120000000',
        ]);
        $proforma = $this->makeProforma(['number' => 'RETRY-SAME-TOKEN']);
        $notification = $proforma->notifications()->firstOrFail();
        $tokenService = app(\App\Services\ProformaDeliveryTokenService::class);
        $tokenHashBefore = $proforma->deliveryTokens()->firstOrFail()->token_hash;
        $tokenBefore = $tokenService->tokenForActive($proforma);
        $notification->forceFill(['status' => ProformaNotification::STATUS_PENDING])->save();
        Http::fake([
            'https://sms.test/Pattern' => Http::sequence()
                ->push(['Value' => '-2', 'RetStatus' => 0, 'StrRetStatus' => 'Rejected'])
                ->push(['Value' => '987654321', 'RetStatus' => 1, 'StrRetStatus' => 'Ok']),
        ]);

        $service = app(ProformaNotificationService::class);
        $service->send($notification->id);

        $failed = $notification->fresh();
        $this->assertSame(ProformaNotification::STATUS_FAILED, $failed->status);
        $this->assertNotNull($failed->error);
        $this->assertStringNotContainsString('local-test-password', $failed->error);
        $this->assertStringNotContainsString($tokenBefore, $failed->error);
        $this->assertNull($failed->sent_at);

        Queue::fake();
        $this->assertTrue($service->requestFailedRetry($notification->id));
        $this->assertFalse($service->requestFailedRetry($notification->id));
        Queue::assertPushed(\App\Jobs\SendProformaNotificationJob::class, 1);
        $service->send($notification->id);

        $this->assertSame(ProformaNotification::STATUS_SENT, $notification->fresh()->status);
        $this->assertNotNull($notification->fresh()->sent_at);
        $this->assertSame($tokenHashBefore, $proforma->deliveryTokens()->firstOrFail()->token_hash);
        $this->assertSame($tokenBefore, $tokenService->tokenForActive($proforma));
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->data()['bodyId'] === '621895'
            && $request->data()['text'] === 'RETRY-SAME-TOKEN;'.$tokenBefore.';c');
    }

    public function test_public_delivery_link_stores_only_hash_and_records_choice(): void
    {
        $proforma = $this->makeProforma(['customer_name' => 'مشتری آزمایشی']);
        $token = str_repeat('a', 64);
        ProformaDeliveryToken::query()->create([
            'proforma_id' => $proforma->id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDay(),
        ]);

        $this->get(route('public.proforma-delivery.show', $token))
            ->assertOk()
            ->assertSee('تحویل حضوری');
        $this->post(route('public.proforma-delivery.store', $token), [
            'delivery_preference' => 'pickup',
        ])->assertRedirect();

        $this->assertSame('pickup', $proforma->fresh()->delivery_preference);
        $this->assertSame('customer', $proforma->fresh()->delivery_preference_by);
        $this->assertNull($proforma->fresh()->delivery_address);
        $this->assertNotNull($proforma->fresh()->delivery_preference_at);
        $this->assertSame(Proforma::STATUS_PENDING, $proforma->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'proforma_delivery_preference_selected',
            'subject_id' => $proforma->id,
        ]);
        $this->assertDatabaseMissing('proforma_delivery_tokens', ['token_hash' => $token]);
    }

    public function test_shipping_requires_address_and_saves_valid_address_without_changing_operational_status(): void
    {
        $warehouseAt = now()->subHour()->startOfSecond();
        $proforma = $this->makeProforma();
        $proforma->forceFill([
            'status' => Proforma::STATUS_IN_WAREHOUSE,
            'warehouse_at' => $warehouseAt,
        ])->save();
        $proforma = $proforma->fresh();
        $token = $this->issueToken($proforma, 'd');

        $this->from('/c/'.$token)->post('/c/'.$token, [
            'delivery_preference' => 'shipping',
        ])->assertRedirect('/c/'.$token)
            ->assertSessionHasErrors('delivery_address');

        $this->assertSame('unknown', $proforma->fresh()->delivery_preference);
        $this->assertNull($proforma->fresh()->delivery_address);

        $this->post('/c/'.$token, [
            'delivery_preference' => 'shipping',
            'delivery_address' => str_repeat('آ', 2001),
        ])->assertRedirect('/c/'.$token)
            ->assertSessionHasErrors('delivery_address');

        $address = 'تهران، خیابان نمونه، کوچه یک، پلاک ۱۲، واحد ۳';
        $this->post('/c/'.$token, [
            'delivery_preference' => 'shipping',
            'delivery_address' => $address,
        ])->assertRedirect('/c/'.$token)
            ->assertSessionHas('success');

        $proforma->refresh();
        $this->assertSame('shipping', $proforma->delivery_preference);
        $this->assertSame($address, $proforma->delivery_address);
        $this->assertNotNull($proforma->delivery_preference_at);
        $this->assertSame(Proforma::STATUS_IN_WAREHOUSE, $proforma->status);
        $this->assertEquals($warehouseAt, $proforma->warehouse_at);
        $this->assertNull($proforma->sent_at);

        $event = \App\Models\ActivityLog::query()
            ->where('action', 'proforma_delivery_preference_selected')
            ->where('subject_id', $proforma->id)
            ->firstOrFail();
        $this->assertSame('shipping', $event->after_value['delivery_preference']);
        $this->assertArrayHasKey('delivery_preference_at', $event->after_value);
        $this->assertArrayNotHasKey('delivery_address', $event->after_value);
        $this->assertArrayNotHasKey('delivery_address', $event->before_value ?? []);
        $this->assertStringNotContainsString($address, json_encode($event->after_value));
    }

    public function test_pickup_clears_preexisting_delivery_address(): void
    {
        $proforma = $this->makeProforma(['delivery_address' => 'نشانی قبلی']);
        $token = $this->issueToken($proforma, 'e');

        $this->post('/c/'.$token, [
            'delivery_preference' => 'pickup',
            'delivery_address' => 'نشانی ارسالی که نباید ذخیره شود',
        ])->assertRedirect('/c/'.$token);

        $this->assertSame('pickup', $proforma->fresh()->delivery_preference);
        $this->assertNull($proforma->fresh()->delivery_address);
    }

    public function test_repeated_delivery_choice_does_not_change_first_choice_or_address(): void
    {
        $proforma = $this->makeProforma();
        $token = $this->issueToken($proforma, 'f');

        $this->post('/c/'.$token, [
            'delivery_preference' => 'shipping',
            'delivery_address' => 'نشانی انتخاب اول، پلاک ۱',
        ])->assertRedirect('/c/'.$token);
        $selectedAt = $proforma->fresh()->delivery_preference_at;

        $this->post('/c/'.$token, [
            'delivery_preference' => 'pickup',
        ])->assertRedirect('/c/'.$token)
            ->assertSessionHas('already_selected');

        $this->assertSame('shipping', $proforma->fresh()->delivery_preference);
        $this->assertSame('نشانی انتخاب اول، پلاک ۱', $proforma->fresh()->delivery_address);
        $this->assertEquals($selectedAt, $proforma->fresh()->delivery_preference_at);
        $this->assertSame(Proforma::STATUS_PENDING, $proforma->fresh()->status);
    }

    public function test_public_delivery_form_shows_address_field_and_invalid_tokens_stay_rejected(): void
    {
        $proforma = $this->makeProforma();
        $token = $this->issueToken($proforma, '1');

        $page = $this->get('/c/'.$token)->assertOk()
            ->assertSee('delivery_address')
            ->assertSee('ارسال سفارش')
            ->assertSee('ثبت انتخاب');
        $page->assertSee('x-show="method === \'shipping\'"', false)
            ->assertSee('x-bind:required="method === \'shipping\'"', false)
            ->assertSee('maxlength="2000"', false);
        $this->assertMatchesRegularExpression(
            '#<script type="module" src="[^"]*(app-[^"]+.js|resources/js/app.js)"#',
            $page->getContent(),
        );
        $this->get('/c/'.str_repeat('z', 64))->assertNotFound();

        $expiredToken = $this->issueToken($this->makeProforma(), '2', now()->subSecond());
        $this->get('/c/'.$expiredToken)->assertNotFound();
        $this->post('/c/'.$expiredToken, ['delivery_preference' => 'pickup'])->assertNotFound();
    }

    public function test_cancelled_and_expired_public_links_use_the_same_invalid_link_response(): void
    {
        $cancelled = $this->makeProforma(['status' => Proforma::STATUS_CANCELLED]);
        $cancelled->forceFill(['status' => Proforma::STATUS_CANCELLED])->save();
        $expired = $this->makeProforma();
        $cancelledToken = str_repeat('b', 64);
        $expiredToken = str_repeat('c', 64);
        ProformaDeliveryToken::query()->create([
            'proforma_id' => $cancelled->id,
            'token_hash' => hash('sha256', $cancelledToken),
            'expires_at' => now()->addDay(),
        ]);
        ProformaDeliveryToken::query()->create([
            'proforma_id' => $expired->id,
            'token_hash' => hash('sha256', $expiredToken),
            'expires_at' => now()->subSecond(),
        ]);

        $cancelledResponse = $this->get('/c/'.$cancelledToken);
        $expiredResponse = $this->get('/c/'.$expiredToken);
        $cancelledResponse->assertNotFound();
        $expiredResponse->assertNotFound();
        $this->assertSame($cancelledResponse->getContent(), $expiredResponse->getContent());
    }

    public function test_reminders_are_only_queued_after_successful_registration_and_without_delivery_choice(): void
    {
        config([
            'proformas.sms_enabled' => false,
            'proformas.sms_test_mode' => true,
            'proformas.sms_test_numbers' => '09120000000',
            'proformas.reminder_enabled' => true,
            'proformas.reminder_after_hours' => 24,
        ]);
        $eligible = $this->makeProforma(['delivery_preference' => 'unknown']);
        $alreadyChosen = $this->makeProforma(['delivery_preference' => 'pickup']);
        $failed = $this->makeProforma();

        foreach ([
            [$eligible, ProformaNotification::STATUS_SENT],
            [$alreadyChosen, ProformaNotification::STATUS_SENT],
            [$failed, ProformaNotification::STATUS_FAILED],
        ] as [$proforma, $status]) {
            $registered = $proforma->notifications()->firstOrFail();
            $registered->forceFill([
                'status' => $status,
                'sent_at' => $status === ProformaNotification::STATUS_SENT ? now()->subDays(2) : null,
            ])->save();
        }

        config(['proformas.sms_enabled' => true]);
        Queue::fake();
        $this->assertSame(1, app(ProformaNotificationService::class)->runReminders());
        $this->assertDatabaseHas('proforma_notifications', [
            'proforma_id' => $eligible->id,
            'type' => 'proforma_reminder',
            'status' => ProformaNotification::STATUS_PENDING,
        ]);
        $this->assertDatabaseMissing('proforma_notifications', [
            'proforma_id' => $alreadyChosen->id,
            'type' => 'proforma_reminder',
        ]);
        $this->assertDatabaseMissing('proforma_notifications', [
            'proforma_id' => $failed->id,
            'type' => 'proforma_reminder',
        ]);
    }

    private function makeProforma(array $overrides = []): Proforma
    {
        $sequence = ++self::$number;

        return Proforma::query()->create(array_merge([
            'fiscal_year' => 1405,
            'number' => 'AUTO-'.str_pad((string) $sequence, 5, '0', STR_PAD_LEFT),
            'customer_name' => 'Test Customer',
            'customer_mobile' => '09120000000',
            'source' => Proforma::SOURCE_MANUAL,
        ], $overrides));
    }

    private function issueToken(Proforma $proforma, string $character, ?\Illuminate\Support\Carbon $expiresAt = null): string
    {
        $token = str_repeat($character, 64);
        ProformaDeliveryToken::query()->create([
            'proforma_id' => $proforma->id,
            'token_hash' => hash('sha256', $token),
            'expires_at' => $expiresAt ?? now()->addDay(),
        ]);

        return $token;
    }
}
