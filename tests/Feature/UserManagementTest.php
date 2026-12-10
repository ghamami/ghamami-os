<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_only_admin_can_open_the_users_page(): void
    {
        $this->actingAs($this->admin)->get(route('admin.users'))->assertOk();
        $this->actingAs(User::factory()->agent()->create())->get(route('admin.users'))->assertForbidden();
    }

    public function test_admin_creates_an_agent_with_normalized_username(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('admin.users.store'), [
                'name' => 'علی رضایی',
                'username' => 'Ali.R۱',
                'password' => 'secret-pass-1',
                'role' => 'agent',
                'monthly_target' => 25,
            ])
            ->assertCreated()
            ->assertJson(['ok' => true]);

        $user = User::where('username', 'ali.r1')->firstOrFail();
        $this->assertSame('agent', $user->role);
        $this->assertSame(25, $user->monthly_target);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('secret-pass-1', $user->password));
    }

    public function test_creating_a_user_validates_input(): void
    {
        User::factory()->create(['username' => 'taken']);

        $this->actingAs($this->admin)->postJson(route('admin.users.store'), [
            'name' => 'x', 'username' => 'taken', 'password' => 'long-enough-1', 'role' => 'agent',
        ])->assertStatus(422)->assertJsonStructure(['data' => ['errors' => ['username']]]);

        $this->actingAs($this->admin)->postJson(route('admin.users.store'), [
            'name' => 'x', 'username' => 'bad name!', 'password' => 'long-enough-1', 'role' => 'agent',
        ])->assertStatus(422)->assertJsonStructure(['data' => ['errors' => ['username']]]);

        $this->actingAs($this->admin)->postJson(route('admin.users.store'), [
            'name' => 'x', 'username' => 'fine', 'password' => 'short', 'role' => 'agent',
        ])->assertStatus(422)->assertJsonStructure(['data' => ['errors' => ['password']]]);

        $this->actingAs($this->admin)->postJson(route('admin.users.store'), [
            'name' => 'x', 'username' => 'fine', 'password' => 'long-enough-1', 'role' => 'superuser',
        ])->assertStatus(422)->assertJsonStructure(['data' => ['errors' => ['role']]]);
    }

    public function test_admin_role_gets_zero_target(): void
    {
        $this->actingAs($this->admin)->postJson(route('admin.users.store'), [
            'name' => 'مدیر دوم', 'username' => 'admin2', 'password' => 'long-enough-1', 'role' => 'admin', 'monthly_target' => 50,
        ])->assertCreated();

        $this->assertSame(0, User::where('username', 'admin2')->value('monthly_target'));
    }

    public function test_update_keeps_the_password_when_left_blank_and_changes_it_when_given(): void
    {
        $agent = User::factory()->agent()->create(['password' => 'old-password-1']);
        $oldHash = $agent->password;

        $this->actingAs($this->admin)->putJson(route('admin.users.update', $agent), [
            'name' => 'نام جدید', 'password' => '', 'role' => 'agent', 'monthly_target' => 40, 'is_active' => true,
        ])->assertOk();

        $agent->refresh();
        $this->assertSame('نام جدید', $agent->name);
        $this->assertSame(40, $agent->monthly_target);
        $this->assertSame($oldHash, $agent->password, 'رمز خالی یعنی بدون تغییر');

        $this->actingAs($this->admin)->putJson(route('admin.users.update', $agent), [
            'name' => 'نام جدید', 'password' => 'brand-new-pass-9', 'role' => 'agent', 'monthly_target' => 40, 'is_active' => true,
        ])->assertOk();

        $this->assertTrue(Hash::check('brand-new-pass-9', $agent->fresh()->password));
    }

    public function test_admin_can_deactivate_an_agent(): void
    {
        $agent = User::factory()->agent()->create();

        $this->actingAs($this->admin)->putJson(route('admin.users.update', $agent), [
            'name' => $agent->name, 'role' => 'agent', 'monthly_target' => 20, 'is_active' => false,
        ])->assertOk();

        $this->assertFalse($agent->fresh()->is_active);
    }

    public function test_admin_cannot_deactivate_or_demote_themselves(): void
    {
        $this->actingAs($this->admin)->putJson(route('admin.users.update', $this->admin), [
            'name' => $this->admin->name, 'role' => 'admin', 'is_active' => false,
        ])->assertStatus(422);

        $this->actingAs($this->admin)->putJson(route('admin.users.update', $this->admin), [
            'name' => $this->admin->name, 'role' => 'agent', 'is_active' => true,
        ])->assertStatus(422);

        $fresh = $this->admin->fresh();
        $this->assertTrue($fresh->is_active);
        $this->assertTrue($fresh->isAdmin());
    }

    public function test_agent_cannot_use_user_endpoints(): void
    {
        $agent = User::factory()->agent()->create();

        $this->actingAs($agent)->postJson(route('admin.users.store'), [
            'name' => 'x', 'username' => 'hacker', 'password' => 'long-enough-1', 'role' => 'admin',
        ])->assertForbidden();

        $this->assertNull(User::where('username', 'hacker')->first());
    }
}
