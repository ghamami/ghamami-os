<?php

namespace Tests\Feature;

use App\Models\CustomRole;
use App\Models\User;
use App\Services\PermissionRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PermissionGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_gate_and_has_permission_match_for_legacy_default_active_inactive_and_missing_roles(): void
    {
        $permission = 'customers.view_all';
        $this->assertArrayHasKey($permission, PermissionRegistry::all());

        $legacyAdmin = User::factory()->admin()->create(['custom_role_id' => null]);
        $defaultAgent = User::factory()->agent()->create(['custom_role_id' => null]);
        $activeRole = $this->role('gate-active', [$permission], true);
        $inactiveRole = $this->role('gate-inactive', [$permission], false);
        $activeCustomUser = User::factory()->agent()->create(['custom_role_id' => $activeRole->id]);
        $inactiveCustomUser = User::factory()->agent()->create(['custom_role_id' => $inactiveRole->id]);
        $deletedCustomUser = User::factory()->admin()->create(['custom_role_id' => null]);
        $deletedCustomUser->forceFill(['custom_role_id' => 999999]);
        $deletedCustomUser->setRelation('customRole', null);

        foreach ([$legacyAdmin, $defaultAgent, $activeCustomUser, $inactiveCustomUser, $deletedCustomUser] as $user) {
            $this->assertSame(
                $user->hasPermission($permission),
                $user->can($permission),
                'Gate and hasPermission should agree for '.$user->username,
            );
        }

        $this->assertTrue($legacyAdmin->can($permission));
        $this->assertFalse($defaultAgent->can($permission));
        $this->assertTrue($activeCustomUser->can($permission));
        $this->assertFalse($inactiveCustomUser->can($permission));
        $this->assertFalse($deletedCustomUser->can($permission));
    }

    public function test_unregistered_policy_ability_is_not_granted_by_legacy_admin_status(): void
    {
        Gate::define('sample.policy-ability', fn (User $user): bool => false);
        $legacyAdmin = User::factory()->admin()->create(['custom_role_id' => null]);

        $this->assertFalse($legacyAdmin->can('sample.policy-ability'));
    }

    private function role(string $slug, array $permissions, bool $isActive): CustomRole
    {
        return CustomRole::create([
            'name' => $slug,
            'slug' => $slug,
            'base_role' => User::ROLE_AGENT,
            'permissions' => $permissions,
            'is_active' => $isActive,
        ]);
    }
}
