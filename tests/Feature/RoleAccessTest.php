<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * دسترسی نقش‌ها باید در سمت سرور اعمال شود، نه فقط با مخفی‌کردن دکمه.
 */
class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_agent_can_open_agent_pages(): void
    {
        $agent = User::factory()->agent()->create();

        foreach (['dashboard', 'customers', 'pool', 'followups', 'bulk', 'leaderboard'] as $page) {
            $this->actingAs($agent)->get(route("agent.$page"))->assertOk();
        }
    }

    public function test_agent_cannot_open_any_admin_page(): void
    {
        $agent = User::factory()->agent()->create();

        foreach (['dashboard', 'customers', 'distribution', 'imports', 'reports', 'users', 'statuses', 'templates', 'settings', 'logs.messages', 'logs.activities'] as $page) {
            $this->actingAs($agent)->get(route("admin.$page"))->assertForbidden();
        }
    }

    public function test_admin_can_open_admin_pages(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (['dashboard', 'customers', 'distribution', 'imports', 'reports', 'users', 'statuses', 'templates', 'settings', 'logs.messages', 'logs.activities'] as $page) {
            $this->actingAs($admin)->get(route("admin.$page"))->assertOk();
        }
    }

    public function test_admin_does_not_use_agent_workspace(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('agent.customers'))->assertForbidden();
    }

    public function test_forbidden_json_uses_standard_envelope(): void
    {
        $agent = User::factory()->agent()->create();

        $this->actingAs($agent)
            ->getJson(route('admin.users'))
            ->assertForbidden()
            ->assertJsonStructure(['ok', 'message', 'data'])
            ->assertJson(['ok' => false]);
    }

    public function test_unauthenticated_json_uses_standard_envelope(): void
    {
        $this->getJson(route('agent.customers'))
            ->assertUnauthorized()
            ->assertJson(['ok' => false]);
    }

    public function test_user_policy_blocks_agents(): void
    {
        $agent = User::factory()->agent()->create();
        $admin = User::factory()->admin()->create();

        $this->assertFalse($agent->can('viewAny', User::class));
        $this->assertFalse($agent->can('update', $admin));
        $this->assertTrue($admin->can('viewAny', User::class));
        $this->assertFalse($admin->can('delete', $admin), 'ادمین نباید بتواند خودش را حذف کند');
    }
}
