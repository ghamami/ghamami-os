<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureCustomRoleIsActive;
use App\Models\CustomRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Tests\TestCase;

class CustomRoleSafetyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_inactive_custom_role_grants_no_permissions_and_shows_clear_page(): void
    {
        $role = $this->makeRole('inactive-agent-role', User::ROLE_AGENT, ['*'], false);
        $user = User::factory()->agent()->create(['custom_role_id' => $role->id]);

        $this->assertFalse($user->hasPermission('customers.view_own'));

        $this->actingAs($user)
            ->get(route('agent.dashboard'))
            ->assertForbidden()
            ->assertSee('نقش شما غیرفعال است، با مدیر تماس بگیرید.');
    }

    public function test_missing_custom_role_fails_closed_even_for_legacy_admin_user(): void
    {
        $user = User::factory()->admin()->create();
        $user->forceFill(['custom_role_id' => 999999]);
        $user->setRelation('customRole', null);

        $this->assertFalse($user->hasPermission('reports.view'));
        $this->assertFalse($user->hasPermission('admin.dashboard.view'));

        $request = Request::create('/admin/dashboard', 'GET');
        $request->setUserResolver(fn () => $user);

        $response = app(EnsureCustomRoleIsActive::class)->handle(
            $request,
            fn () => response('The missing role must not pass through.')
        );

        $this->assertSame(403, $response->getStatusCode());
        $this->assertStringContainsString('نقش شما غیرفعال است، با مدیر تماس بگیرید.', $response->getContent());
    }

    public function test_admin_with_null_custom_role_keeps_legacy_admin_access(): void
    {
        $admin = User::factory()->admin()->create(['custom_role_id' => null]);

        $this->assertTrue($admin->hasPermission('reports.view'));
        $this->assertTrue($admin->hasPermission('admin.dashboard.view'));
        $this->actingAs($admin)->get(route('admin.reports'))->assertOk();
    }

    public function test_assigning_another_custom_role_replaces_the_users_single_role(): void
    {
        $firstRole = $this->makeRole('first-agent-role', User::ROLE_AGENT, ['customers.view_own']);
        $secondRole = $this->makeRole('second-agent-role', User::ROLE_AGENT, ['leaderboard.view']);
        $user = User::factory()->agent()->create(['custom_role_id' => $firstRole->id]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->postJson(route('admin.roles.assign_user'), [
                'user_id' => $user->id,
                'custom_role_id' => $secondRole->id,
            ])
            ->assertOk();

        $user->refresh();
        $this->assertSame($secondRole->id, $user->custom_role_id);
        $this->assertSame($secondRole->id, $user->customRole->id);
        $this->assertSame(User::ROLE_AGENT, $user->role);
    }

    public function test_custom_role_with_assigned_users_cannot_be_deleted(): void
    {
        $role = $this->makeRole('assigned-agent-role', User::ROLE_AGENT, ['customers.view_own']);
        User::factory()->agent()->create(['custom_role_id' => $role->id]);

        try {
            $role->delete();
            $this->fail('A role assigned to a user must be protected by the restrictive foreign key.');
        } catch (QueryException) {
            $this->assertDatabaseHas('custom_roles', ['id' => $role->id]);
        }
    }

    private function makeRole(string $slug, string $baseRole, array $permissions, bool $isActive = true): CustomRole
    {
        return CustomRole::create([
            'name' => $slug,
            'slug' => $slug,
            'base_role' => $baseRole,
            'permissions' => $permissions,
            'is_active' => $isActive,
        ]);
    }
}
