<?php

namespace Tests\Feature;

use App\Models\CustomRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLockoutGuardTest extends TestCase
{
    use RefreshDatabase;

    private const LOCKOUT_MESSAGE = 'این تغییر مجاز نیست؛ باید دست‌کم یک مدیر کاملِ فعال با دسترسی مدیریت نقش‌ها و کاربران باقی بماند.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_role_permission_removal_is_denied_when_it_would_remove_the_last_full_admin(): void
    {
        $fullAdminRole = $this->role('only-full-admin-role', ['roles.manage', 'users.manage']);
        $this->userWithRole($fullAdminRole);
        $roleManager = $this->userWithRole($this->role('role-manager', ['roles.manage']));

        $this->actingAs($roleManager)
            ->putJson(route('admin.roles.update', $fullAdminRole), $this->rolePayload(
                $fullAdminRole,
                ['roles.manage'],
            ))
            ->assertUnprocessable()
            ->assertJsonPath('data.errors.lockout.0', self::LOCKOUT_MESSAGE);

        $this->assertSame(
            ['roles.manage', 'users.manage'],
            $fullAdminRole->fresh()->permissions,
        );
    }

    public function test_role_permission_removal_is_allowed_when_another_full_admin_remains(): void
    {
        $targetRole = $this->role('target-full-admin', ['roles.manage', 'users.manage']);
        $this->userWithRole($targetRole);
        $this->legacyAdmin();
        $roleManager = $this->userWithRole($this->role('role-manager-backup', ['roles.manage']));

        $this->actingAs($roleManager)
            ->putJson(route('admin.roles.update', $targetRole), $this->rolePayload(
                $targetRole,
                ['roles.manage'],
            ))
            ->assertOk();

        $this->assertSame(['roles.manage'], $targetRole->fresh()->permissions);
    }

    public function test_role_deactivation_is_denied_when_it_would_remove_the_last_full_admin(): void
    {
        $fullAdminRole = $this->role('only-active-full-admin', ['roles.manage', 'users.manage']);
        $this->userWithRole($fullAdminRole);
        $roleManager = $this->userWithRole($this->role('role-manager-deactivate', ['roles.manage']));

        $this->actingAs($roleManager)
            ->putJson(route('admin.roles.update', $fullAdminRole), $this->rolePayload(
                $fullAdminRole,
                ['roles.manage', 'users.manage'],
                false,
            ))
            ->assertUnprocessable()
            ->assertJsonPath('data.errors.lockout.0', self::LOCKOUT_MESSAGE);

        $this->assertTrue($fullAdminRole->fresh()->is_active);
    }

    public function test_role_deactivation_is_allowed_when_another_full_admin_remains(): void
    {
        $targetRole = $this->role('target-deactivated-role', ['roles.manage', 'users.manage']);
        $this->userWithRole($targetRole);
        $this->legacyAdmin();
        $roleManager = $this->userWithRole($this->role('role-manager-deactivate-backup', ['roles.manage']));

        $this->actingAs($roleManager)
            ->putJson(route('admin.roles.update', $targetRole), $this->rolePayload(
                $targetRole,
                ['roles.manage', 'users.manage'],
                false,
            ))
            ->assertOk();

        $this->assertFalse($targetRole->fresh()->is_active);
    }

    public function test_role_assignment_cannot_remove_the_last_full_admin(): void
    {
        $fullAdminRole = $this->role('role-assignment-last-admin', ['roles.manage', 'users.manage']);
        $fullAdmin = $this->userWithRole($fullAdminRole);
        $nonAdminRole = $this->role('non-admin-assignment', ['roles.manage']);
        $roleManager = $this->userWithRole($this->role('assignment-manager', ['roles.manage']));

        $this->actingAs($roleManager)
            ->postJson(route('admin.roles.assign_user'), [
                'user_id' => $fullAdmin->id,
                'custom_role_id' => $nonAdminRole->id,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('data.errors.lockout.0', self::LOCKOUT_MESSAGE);

        $this->assertSame($fullAdminRole->id, $fullAdmin->fresh()->custom_role_id);
    }

    public function test_role_assignment_is_allowed_when_another_full_admin_remains(): void
    {
        $fullAdminRole = $this->role('role-assignment-with-backup', ['roles.manage', 'users.manage']);
        $fullAdmin = $this->userWithRole($fullAdminRole);
        $this->legacyAdmin();
        $nonAdminRole = $this->role('non-admin-assignment-backup', ['roles.manage']);
        $roleManager = $this->userWithRole($this->role('assignment-manager-backup', ['roles.manage']));

        $this->actingAs($roleManager)
            ->postJson(route('admin.roles.assign_user'), [
                'user_id' => $fullAdmin->id,
                'custom_role_id' => $nonAdminRole->id,
            ])
            ->assertOk();

        $this->assertSame($nonAdminRole->id, $fullAdmin->fresh()->custom_role_id);
    }

    public function test_full_admin_cannot_assign_themselves_a_role_that_removes_their_access(): void
    {
        $fullAdminRole = $this->role('self-assignment-admin', ['roles.manage', 'users.manage']);
        $fullAdmin = $this->userWithRole($fullAdminRole);
        $this->legacyAdmin();
        $nonAdminRole = $this->role('self-assignment-agent', ['roles.manage']);

        $this->actingAs($fullAdmin)
            ->postJson(route('admin.roles.assign_user'), [
                'user_id' => $fullAdmin->id,
                'custom_role_id' => $nonAdminRole->id,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('data.errors.lockout.0', 'نمی‌توانید دسترسی مدیر کامل حساب خودتان را کاهش دهید.');

        $this->assertSame($fullAdminRole->id, $fullAdmin->fresh()->custom_role_id);
    }

    public function test_user_deactivation_cannot_remove_the_last_full_admin(): void
    {
        $fullAdmin = $this->legacyAdmin();
        $userManager = $this->userWithRole($this->role('user-manager-deactivate', ['users.manage']));

        $this->actingAs($userManager)
            ->putJson(route('admin.users.update', $fullAdmin), $this->userPayload($fullAdmin, isActive: false))
            ->assertUnprocessable()
            ->assertJsonPath('data.errors.lockout.0', self::LOCKOUT_MESSAGE);

        $this->assertTrue($fullAdmin->fresh()->is_active);
    }

    public function test_user_deactivation_is_allowed_when_another_full_admin_remains(): void
    {
        $targetAdmin = $this->legacyAdmin();
        $this->legacyAdmin();
        $userManager = $this->userWithRole($this->role('user-manager-deactivate-backup', ['users.manage']));

        $this->actingAs($userManager)
            ->putJson(route('admin.users.update', $targetAdmin), $this->userPayload($targetAdmin, isActive: false))
            ->assertOk();

        $this->assertFalse($targetAdmin->fresh()->is_active);
    }

    public function test_user_role_change_cannot_remove_the_last_full_admin(): void
    {
        $fullAdmin = $this->legacyAdmin();
        $userManager = $this->userWithRole($this->role('user-manager-demote', ['users.manage']));

        $this->actingAs($userManager)
            ->putJson(route('admin.users.update', $fullAdmin), $this->userPayload($fullAdmin, role: User::ROLE_AGENT))
            ->assertUnprocessable()
            ->assertJsonPath('data.errors.lockout.0', self::LOCKOUT_MESSAGE);

        $this->assertSame(User::ROLE_ADMIN, $fullAdmin->fresh()->role);
    }

    public function test_user_role_change_is_allowed_when_another_full_admin_remains(): void
    {
        $targetAdmin = $this->legacyAdmin();
        $this->legacyAdmin();
        $userManager = $this->userWithRole($this->role('user-manager-demote-backup', ['users.manage']));

        $this->actingAs($userManager)
            ->putJson(route('admin.users.update', $targetAdmin), $this->userPayload($targetAdmin, role: User::ROLE_AGENT))
            ->assertOk();

        $this->assertSame(User::ROLE_AGENT, $targetAdmin->fresh()->role);
    }

    public function test_full_admin_cannot_reduce_their_own_access_by_editing_their_role(): void
    {
        $fullAdminRole = $this->role('self-role-edit-admin', ['roles.manage', 'users.manage']);
        $fullAdmin = $this->userWithRole($fullAdminRole);
        $this->legacyAdmin();

        $this->actingAs($fullAdmin)
            ->putJson(route('admin.roles.update', $fullAdminRole), $this->rolePayload(
                $fullAdminRole,
                ['roles.manage'],
            ))
            ->assertUnprocessable()
            ->assertJsonPath('data.errors.lockout.0', 'نمی‌توانید دسترسی مدیر کامل حساب خودتان را کاهش دهید.');

        $this->assertSame(['roles.manage', 'users.manage'], $fullAdminRole->fresh()->permissions);
    }

    private function role(string $slug, array $permissions): CustomRole
    {
        return CustomRole::create([
            'name' => $slug,
            'slug' => $slug,
            'base_role' => in_array('roles.manage', $permissions, true)
                && in_array('users.manage', $permissions, true)
                ? User::ROLE_ADMIN
                : User::ROLE_AGENT,
            'permissions' => $permissions,
            'is_active' => true,
        ]);
    }

    private function userWithRole(CustomRole $role): User
    {
        return User::factory()->create([
            'role' => $role->base_role,
            'custom_role_id' => $role->id,
        ]);
    }

    private function legacyAdmin(): User
    {
        return User::factory()->admin()->create(['custom_role_id' => null]);
    }

    private function rolePayload(CustomRole $role, array $permissions, bool $isActive = true): array
    {
        return [
            'name' => $role->name,
            'base_role' => $role->base_role,
            'permissions' => $permissions,
            'is_active' => $isActive,
        ];
    }

    private function userPayload(User $user, string $role = User::ROLE_ADMIN, bool $isActive = true): array
    {
        return [
            'name' => $user->name,
            'role' => $role,
            'monthly_target' => $user->monthly_target,
            'is_active' => $isActive,
        ];
    }
}
