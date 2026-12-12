<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\AppSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        AppSettings::clearCache();
        $this->admin = User::factory()->admin()->create();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'claim_cap' => 45,
            'claim_batch_max' => 25,
            'idle_days' => 7,
            'idle_notice_days' => 5,
            'shop_url' => 'https://ghamami24.ir/shop',
            'sms_unsubscribe_suffix' => 'لغو11',
            'messaging_batch_max' => 150,
        ], $overrides);
    }

    public function test_settings_page_renders_for_admin_only(): void
    {
        $this->actingAs($this->admin)->get(route('admin.settings'))->assertOk();
        $this->actingAs(User::factory()->agent()->create())->get(route('admin.settings'))->assertForbidden();
    }

    public function test_admin_can_update_settings_and_runtime_config_changes(): void
    {
        $this->actingAs($this->admin)
            ->putJson(route('admin.settings.update'), $this->payload())
            ->assertOk()
            ->assertJson(['ok' => true])
            ->assertJsonPath('data.values.claim_cap', 45)
            ->assertJsonPath('data.values.idle_days', 7);

        $this->assertSame('45', Setting::find('claim_cap')->value);
        $this->assertSame(45, config('pigir.claim_cap'));
        $this->assertSame(7, config('pigir.idle_days'));
        $this->assertSame('https://ghamami24.ir/shop', config('messaging.shop_url'));
        $this->assertSame(150, config('messaging.batch_max'));

        $log = ActivityLog::where('action', 'settings_updated')->firstOrFail();
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertStringContainsString('claim_cap', (string) $log->new_value);
    }

    public function test_invalid_values_are_rejected(): void
    {
        $this->actingAs($this->admin)
            ->putJson(route('admin.settings.update'), $this->payload(['claim_cap' => 0, 'shop_url' => 'not-a-url']))
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['errors' => ['claim_cap', 'shop_url']]]);
    }

    public function test_agent_cannot_update_settings(): void
    {
        $agent = User::factory()->agent()->create();

        $this->actingAs($agent)
            ->putJson(route('admin.settings.update'), $this->payload())
            ->assertForbidden();

        $this->assertSame(3, Setting::count());
        $this->assertSame('3', Setting::find('proformas.price_valid_hours')->value);
    }
}
