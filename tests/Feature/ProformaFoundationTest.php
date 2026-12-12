<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Proforma;
use App\Models\Setting;
use App\Models\User;
use App\Services\AppSettings;
use App\Services\PermissionRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProformaFoundationTest extends TestCase
{
    use RefreshDatabase;

    private static int $numberSequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        AppSettings::clearCache();
    }

    public function test_proforma_transitions_are_audited_and_revert_restores_previous_state(): void
    {
        $admin = User::factory()->admin()->create(['custom_role_id' => null]);
        $proforma = $this->makeProforma([
            'customer_name' => 'مشتری آزمایشی',
            'customer_mobile' => '09120000000',
            'total_before_discount' => 125000000,
        ]);

        $proforma->sendToWarehouse($admin);
        $this->assertSame(Proforma::STATUS_IN_WAREHOUSE, $proforma->fresh()->status);
        $warehouseAt = $proforma->fresh()->warehouse_at;
        $this->assertNotNull($warehouseAt);
        $proforma->markSent($admin);
        $this->assertSame(Proforma::STATUS_SENT, $proforma->fresh()->status);
        $this->assertNotNull($proforma->fresh()->sent_at);
        $proforma->revert($admin);
        $this->assertSame(Proforma::STATUS_IN_WAREHOUSE, $proforma->fresh()->status);
        $this->assertNull($proforma->fresh()->sent_at);
        $this->assertEquals($warehouseAt, $proforma->fresh()->warehouse_at);

        $log = ActivityLog::query()->where('action', 'proforma_reverted')->firstOrFail();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('proforma', $log->subject_type);
        $this->assertSame(Proforma::STATUS_SENT, $log->before_value['status']);
        $this->assertSame(Proforma::STATUS_IN_WAREHOUSE, $log->after_value['status']);
    }

    public function test_cancel_requires_a_reason_and_preserves_it_for_manager_revert(): void
    {
        $admin = User::factory()->admin()->create(['custom_role_id' => null]);
        $proforma = $this->makeProforma();

        try {
            $proforma->cancel('   ', $admin);
            $this->fail('A cancellation reason is required.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('reason', $exception->errors());
        }

        $proforma->cancel('درخواست مشتری', $admin);
        $this->assertNotNull($proforma->fresh()->cancelled_at);
        $proforma->revert($admin);

        $this->assertSame(Proforma::STATUS_PENDING, $proforma->fresh()->status);
        $this->assertNull($proforma->fresh()->cancellation_reason);
        $this->assertNull($proforma->fresh()->cancelled_at);
    }

    public function test_invalid_transitions_and_non_admin_reverts_are_rejected(): void
    {
        $agent = User::factory()->agent()->create();
        $proforma = $this->makeProforma();

        try {
            $proforma->markSent($agent);
            $this->fail('A pending proforma cannot be marked sent.');
        } catch (ValidationException) {
            $this->assertSame(Proforma::STATUS_PENDING, $proforma->fresh()->status);
        }

        $proforma->sendToWarehouse($agent);
        try {
            $proforma->revert($agent);
            $this->fail('Agents cannot revert proforma status.');
        } catch (ValidationException) {
            $this->assertSame(Proforma::STATUS_IN_WAREHOUSE, $proforma->fresh()->status);
        }
    }

    public function test_reverting_warehouse_status_clears_warehouse_timestamp(): void
    {
        $admin = User::factory()->admin()->create(['custom_role_id' => null]);
        $proforma = $this->makeProforma();

        $proforma->sendToWarehouse($admin);
        $this->assertNotNull($proforma->fresh()->warehouse_at);

        $proforma->revert($admin);

        $this->assertSame(Proforma::STATUS_PENDING, $proforma->fresh()->status);
        $this->assertNull($proforma->fresh()->warehouse_at);
    }

    public function test_updating_proforma_does_not_change_registered_at(): void
    {
        $proforma = $this->makeProforma();
        $registeredAt = $proforma->registered_at->copy();

        $proforma->note = 'یادداشت به‌روزشده';
        $proforma->save();

        $this->assertEquals($registeredAt, $proforma->fresh()->registered_at);
    }

    public function test_price_deadlines_and_status_colors_follow_open_status_rules(): void
    {
        config([
            'proformas.price_valid_hours' => 3,
            'proformas.due_soon_minutes' => 60,
        ]);
        $now = now();

        $expired = $this->makeProforma([
            'registered_at' => $now->copy()->subHours(4),
        ]);
        $soon = $this->makeProforma([
            'registered_at' => $now->copy()->subHours(2)->subMinutes(30),
        ]);
        $sent = $this->makeProforma([
            'registered_at' => $now->copy()->subHours(4),
        ]);
        $sent->forceFill(['status' => Proforma::STATUS_SENT])->save();

        $this->assertTrue($expired->isPriceExpired());
        $this->assertSame('red', $expired->statusColor());
        $this->assertTrue($soon->isDueSoon());
        $this->assertSame('amber', $soon->statusColor());
        $this->assertFalse($sent->isPriceExpired());
        $this->assertSame('green', $sent->statusColor());
    }

    public function test_proforma_settings_defaults_and_agent_permission_are_registered(): void
    {
        $settings = app(AppSettings::class)->all();

        $this->assertSame(3, $settings['proformas.price_valid_hours']);
        $this->assertSame(60, $settings['proformas.due_soon_minutes']);
        $this->assertSame('rial', $settings['proformas.display_unit']);
        $this->assertContains('proformas.view', PermissionRegistry::defaultAgentPermissions());
        $this->assertSame(
            'پیش‌فاکتور و ارسال',
            PermissionRegistry::all()['proformas.revert']['group'],
        );

        $this->assertSame('3', Setting::find('proformas.price_valid_hours')->value);
    }

    public function test_demo_command_creates_and_clears_only_demo_proformas(): void
    {
        $this->makeProforma(['source' => Proforma::SOURCE_SITE, 'customer_name' => 'واقعی']);

        $this->artisan('proformas:demo')->assertSuccessful();
        $this->assertSame(30, Proforma::query()->where('source', Proforma::SOURCE_DEMO)->count());
        $this->assertSame(1, Proforma::query()->where('source', Proforma::SOURCE_SITE)->count());
        $this->assertSame(30, Proforma::query()->whereNotNull('due_at')->where('source', Proforma::SOURCE_DEMO)->count());
        $this->assertSame(30, Proforma::query()->whereNotNull('number')->where('source', Proforma::SOURCE_DEMO)->count());
        $this->assertSame(30, Proforma::query()->where('fiscal_year', 1405)->where('source', Proforma::SOURCE_DEMO)->count());
        $this->assertEqualsCanonicalizing(
            [
                Proforma::STATUS_PENDING,
                Proforma::STATUS_IN_WAREHOUSE,
                Proforma::STATUS_SENT,
                Proforma::STATUS_CANCELLED,
            ],
            Proforma::query()->where('source', Proforma::SOURCE_DEMO)->distinct()->pluck('status')->all(),
        );

        $this->artisan('proformas:demo --clear')->assertSuccessful();
        $this->assertSame(0, Proforma::query()->where('source', Proforma::SOURCE_DEMO)->count());
        $this->assertSame(1, Proforma::query()->where('source', Proforma::SOURCE_SITE)->count());
    }

    public function test_default_agents_receive_view_permission_without_other_proforma_permissions(): void
    {
        $agent = User::factory()->agent()->create(['custom_role_id' => null]);

        $this->assertTrue($agent->hasPermission('proformas.view'));
        $this->assertFalse($agent->hasPermission('proformas.schedule'));
    }

    public function test_fiscal_year_and_number_pair_and_external_id_are_unique(): void
    {
        $this->makeProforma(['external_id' => 'sekan-unique-1']);

        try {
            $this->makeProforma(['number' => 'TEST-DUPLICATE']);
            $this->makeProforma(['number' => 'TEST-DUPLICATE']);
            $this->fail('Fiscal year and number must be unique together.');
        } catch (QueryException) {
            $this->assertDatabaseCount('proformas', 2);
        }

        try {
            $this->makeProforma(['external_id' => 'sekan-unique-1']);
            $this->fail('External ID must be unique.');
        } catch (QueryException) {
            $this->assertDatabaseCount('proformas', 2);
        }
    }

    public function test_only_supported_sources_are_accepted_by_the_model(): void
    {
        $this->makeProforma(['source' => Proforma::SOURCE_SEKAN]);
        $this->makeProforma(['source' => Proforma::SOURCE_MANUAL]);

        try {
            $this->makeProforma(['source' => 'website']);
            $this->fail('Legacy website source must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('source', $exception->errors());
        }
    }

    private function makeProforma(array $overrides = []): Proforma
    {
        $sequence = ++self::$numberSequence;

        return Proforma::create(array_merge([
            'fiscal_year' => 1405,
            'number' => 'TEST-'.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT),
            'source' => Proforma::SOURCE_MANUAL,
        ], $overrides));
    }
}
