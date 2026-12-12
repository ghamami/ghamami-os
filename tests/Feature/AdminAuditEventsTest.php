<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\CustomRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuditEventsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = User::factory()->admin()->create(['custom_role_id' => null]);
    }

    public function test_role_create_edit_and_activation_events_include_deltas_and_request_context(): void
    {
        $this->actingAs($this->admin)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.15'])
            ->postJson(route('admin.roles.store'), [
                'name' => 'Audit role',
                'base_role' => User::ROLE_AGENT,
                'description' => 'Initial',
                'permissions' => ['users.manage'],
                'is_active' => true,
            ])
            ->assertCreated();

        $role = CustomRole::query()->where('name', 'Audit role')->firstOrFail();
        $created = ActivityLog::query()->where('action', 'role_created')->firstOrFail();
        $this->assertSame($this->admin->id, $created->user_id);
        $this->assertSame('App\\Models\\CustomRole', $created->subject_type);
        $this->assertSame($role->id, $created->subject_id);
        $this->assertNotNull($created->created_at);
        $this->assertNotNull($created->ip_address);
        $this->assertNull($created->before_value);
        $this->assertSame(['users.manage'], $created->after_value['permissions']);

        $this->actingAs($this->admin)
            ->putJson(route('admin.roles.update', $role), [
                'name' => 'Audit role renamed',
                'base_role' => User::ROLE_AGENT,
                'description' => 'Updated',
                'permissions' => ['roles.manage'],
                'is_active' => true,
            ])
            ->assertOk();

        $updated = ActivityLog::query()->where('action', 'role_updated')->firstOrFail();
        $this->assertSame(['users.manage'], $updated->before_value['permissions']);
        $this->assertSame(['roles.manage'], $updated->after_value['permissions']);
        $this->assertSame(['roles.manage'], $updated->after_value['permissions_added']);
        $this->assertSame(['users.manage'], $updated->after_value['permissions_removed']);
        $this->assertSame('Audit role renamed', $updated->after_value['name']);

        $this->actingAs($this->admin)
            ->putJson(route('admin.roles.update', $role), [
                'name' => 'Audit role renamed',
                'base_role' => User::ROLE_AGENT,
                'description' => 'Updated',
                'permissions' => ['roles.manage'],
                'is_active' => false,
            ])
            ->assertOk();

        $deactivated = ActivityLog::query()->where('action', 'role_deactivated')->firstOrFail();
        $this->assertTrue($deactivated->before_value['is_active']);
        $this->assertFalse($deactivated->after_value['is_active']);

        $this->actingAs($this->admin)
            ->putJson(route('admin.roles.update', $role), [
                'name' => 'Audit role renamed',
                'base_role' => User::ROLE_AGENT,
                'description' => 'Updated',
                'permissions' => ['roles.manage'],
                'is_active' => true,
            ])
            ->assertOk();

        $activated = ActivityLog::query()->where('action', 'role_activated')->firstOrFail();
        $this->assertFalse($activated->before_value['is_active']);
        $this->assertTrue($activated->after_value['is_active']);
    }

    public function test_user_create_activation_deactivation_and_legacy_role_changes_are_audited_without_passwords(): void
    {
        $secret = 'never-log-this-pass-123';
        $this->actingAs($this->admin)
            ->withServerVariables(['REMOTE_ADDR' => '198.51.100.24'])
            ->postJson(route('admin.users.store'), [
                'name' => 'Audit User',
                'username' => 'audit.user',
                'password' => $secret,
                'role' => User::ROLE_AGENT,
            ])
            ->assertCreated();

        $user = User::query()->where('username', 'audit.user')->firstOrFail();
        $created = ActivityLog::query()->where('action', 'user_created')->firstOrFail();
        $this->assertSame($user->id, $created->subject_id);
        $this->assertSame('App\\Models\\User', $created->subject_type);
        $this->assertSame(User::ROLE_AGENT, $created->after_value['role']);
        $this->assertTrue($created->after_value['is_active']);

        $this->actingAs($this->admin)->putJson(route('admin.users.update', $user), [
            'name' => $user->name,
            'role' => User::ROLE_ADMIN,
            'is_active' => false,
            'password' => 'updated-secret-pass-1',
        ])->assertOk();

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'user_deactivated',
            'subject_id' => $user->id,
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'user_role_changed',
            'subject_id' => $user->id,
        ]);

        $deactivated = ActivityLog::query()
            ->where('action', 'user_deactivated')
            ->where('subject_id', $user->id)
            ->firstOrFail();
        $roleChanged = ActivityLog::query()
            ->where('action', 'user_role_changed')
            ->where('subject_id', $user->id)
            ->firstOrFail();
        $this->assertTrue($deactivated->before_value['is_active']);
        $this->assertFalse($deactivated->after_value['is_active']);
        $this->assertSame(User::ROLE_AGENT, $roleChanged->before_value['role']);
        $this->assertSame(User::ROLE_ADMIN, $roleChanged->after_value['role']);

        $this->actingAs($this->admin)->putJson(route('admin.users.update', $user), [
            'name' => $user->name,
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ])->assertOk();

        $activated = ActivityLog::query()
            ->where('action', 'user_activated')
            ->where('subject_id', $user->id)
            ->firstOrFail();
        $this->assertFalse($activated->before_value['is_active']);
        $this->assertTrue($activated->after_value['is_active']);

        $serializedLogs = ActivityLog::query()->get()->toJson();
        $this->assertStringNotContainsString($secret, $serializedLogs);
        $this->assertStringNotContainsString('updated-secret-pass-1', $serializedLogs);
        $this->assertStringNotContainsString($user->fresh()->password, $serializedLogs);
    }

    public function test_custom_role_assignment_event_records_previous_and_new_roles(): void
    {
        $oldRole = $this->role('audit-old', ['customers.view_own']);
        $newRole = $this->role('audit-new', ['leaderboard.view']);
        $user = User::factory()->agent()->create(['custom_role_id' => $oldRole->id]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.roles.assign_user'), [
                'user_id' => $user->id,
                'custom_role_id' => $newRole->id,
            ])
            ->assertOk();

        $event = ActivityLog::query()->where('action', 'user_role_assigned')->firstOrFail();
        $this->assertSame('user', $event->subject_type);
        $this->assertSame($user->id, $event->subject_id);
        $this->assertSame($oldRole->id, $event->before_value['custom_role_id']);
        $this->assertSame($newRole->id, $event->after_value['custom_role_id']);
        $this->assertSame(User::ROLE_AGENT, $event->before_value['role']);
        $this->assertSame(User::ROLE_AGENT, $event->after_value['role']);
    }

    public function test_lockout_rejection_is_recorded_as_a_security_event_after_the_mutation_rolls_back(): void
    {
        $fullAdminRole = $this->role('only-admin-role-audit', ['roles.manage', 'users.manage']);
        $target = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'custom_role_id' => $fullAdminRole->id,
        ]);
        $roleManager = $this->role('audit-role-manager', ['roles.manage']);
        $actor = User::factory()->agent()->create(['custom_role_id' => $roleManager->id]);
        $this->admin->delete();

        $this->actingAs($actor)
            ->withServerVariables(['REMOTE_ADDR' => '192.0.2.77'])
            ->putJson(route('admin.roles.update', $fullAdminRole), [
                'name' => $fullAdminRole->name,
                'base_role' => User::ROLE_ADMIN,
                'permissions' => ['roles.manage'],
                'is_active' => true,
            ])
            ->assertUnprocessable();

        $this->assertSame(['roles.manage', 'users.manage'], $fullAdminRole->fresh()->permissions);
        $event = ActivityLog::query()->where('action', 'security_lockout_blocked')->firstOrFail();
        $this->assertSame($fullAdminRole->id, $event->subject_id);
        $this->assertSame('role', $event->subject_type);
        $this->assertSame(['roles.manage', 'users.manage'], $event->before_value['permissions']);
        $this->assertSame(['roles.manage'], $event->after_value['permissions']);
        $this->assertSame($actor->id, $event->user_id);
        $this->assertNotNull($event->ip_address);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.logs.activities', ['action' => 'security_lockout_blocked']))
            ->assertOk();
        $this->assertSame(
            [$event->id],
            array_column($response->viewData('rows'), 'id'),
        );
    }

    private function role(string $slug, array $permissions): CustomRole
    {
        return CustomRole::create([
            'name' => $slug,
            'slug' => $slug,
            'base_role' => User::ROLE_AGENT,
            'permissions' => $permissions,
            'is_active' => true,
        ]);
    }
}
