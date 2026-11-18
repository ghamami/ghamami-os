<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_login_page_renders(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('نام کاربری');
    }

    public function test_agent_logs_in_and_lands_on_agent_dashboard(): void
    {
        User::factory()->agent()->create(['username' => 'sara']);

        $this->post(route('login.store'), ['username' => 'sara', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->get(route('dashboard'))->assertRedirect(route('agent.dashboard'));
    }

    public function test_admin_lands_on_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_wrong_password_is_rejected(): void
    {
        User::factory()->create(['username' => 'sara']);

        $this->from(route('login'))
            ->post(route('login.store'), ['username' => 'sara', 'password' => 'wrong'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->inactive()->create(['username' => 'sara']);

        $this->post(route('login.store'), ['username' => 'sara', 'password' => 'password'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_username_accepts_persian_digits_and_uppercase(): void
    {
        User::factory()->create(['username' => 'agent1']);

        $this->post(route('login.store'), ['username' => 'AGENT۱', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
    }

    public function test_login_is_rate_limited_after_five_failures(): void
    {
        User::factory()->create(['username' => 'sara']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), ['username' => 'sara', 'password' => 'wrong']);
        }

        // حتی با رمز درست، تا پایان محدودیت رد می‌شود
        $this->post(route('login.store'), ['username' => 'sara', 'password' => 'password'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_user_deactivated_mid_session_is_kicked_out(): void
    {
        $user = User::factory()->agent()->create();
        $this->actingAs($user);

        $user->update(['is_active' => false]);

        $this->get(route('agent.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
