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
            'messaging.sms.base_url' => 'https://sms.test',
            'messaging.sms.timeout' => 3,
        ]);
        $proforma = $this->makeProforma();
        $notification = $proforma->notifications()->firstOrFail();
        $notification->forceFill(['status' => ProformaNotification::STATUS_PENDING])->save();
        config([
            'proformas.sms_enabled' => true,
            'proformas.sms_test_mode' => true,
            'proformas.sms_test_numbers' => '09120000000',
        ]);
        Http::fake([
            'https://sms.test/SendSMS' => Http::sequence()
                ->push(['error' => 'temporary'], 503)
                ->push(['Value' => '123456789', 'RetStatus' => 1]),
        ]);

        $service = app(ProformaNotificationService::class);
        $this->assertSame('retry', $service->send($notification->id));
        $this->assertTrue($notification->fresh()->retryable);
        $this->assertNull($service->send($notification->id));

        $this->assertSame(ProformaNotification::STATUS_SENT, $notification->fresh()->status);
        $this->assertSame(2, $notification->fresh()->attempts);
        Http::assertSentCount(2);
    }

    public function test_sms_delivery_claim_is_idempotent_and_logs_audit(): void
    {
        config([
            'messaging.sms.username' => 'user',
            'messaging.sms.password' => 'secret',
            'messaging.sms.from' => '5000',
            'messaging.sms.base_url' => 'https://sms.test',
            'messaging.sms.timeout' => 3,
        ]);
        Http::fake([
            'https://sms.test/SendSMS' => Http::response(['Value' => '123456789', 'RetStatus' => 1]),
        ]);
        $proforma = $this->makeProforma();
        $notification = $proforma->notifications()->firstOrFail();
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
        Http::assertSentCount(1);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'proforma_notification_sent',
            'subject_type' => 'proforma',
            'subject_id' => $proforma->id,
        ]);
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
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'proforma_delivery_preference_selected',
            'subject_id' => $proforma->id,
        ]);
        $this->assertDatabaseMissing('proforma_delivery_tokens', ['token_hash' => $token]);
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
}
