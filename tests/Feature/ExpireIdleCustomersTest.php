<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpireIdleCustomersTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['pigir.idle_days' => 7]);
        $this->agent = User::factory()->agent()->create();
    }

    private function assigned(array $attributes = []): Customer
    {
        return Customer::factory()->create($attributes + [
            'assigned_to' => $this->agent->id,
            'claimed_at' => now()->subDays(10),
        ]);
    }

    private function expire(): void
    {
        $this->artisan('customers:expire-idle')->assertExitCode(0);
    }

    public function test_idle_customer_returns_to_the_pool(): void
    {
        $idle = $this->assigned();

        $this->expire();

        $this->assertNull($idle->fresh()->assigned_to);

        $log = ActivityLog::where('action', 'expired')->firstOrFail();
        $this->assertSame((string) $this->agent->id, $log->old_value);
        $this->assertNull($log->user_id, 'عملیات سیستمی است');
    }

    public function test_active_customers_are_kept(): void
    {
        $final = Status::create(['name' => 'خرید کرد', 'color' => '#10b981', 'is_final' => true]);

        $recentClaim = $this->assigned(['claimed_at' => now()->subDays(2)]);
        $recentCall = $this->assigned(['last_contacted_at' => now()->subDays(3)]);
        $futureFollowup = $this->assigned(['next_followup_at' => now()->addDays(2)]);
        $recentOverdue = $this->assigned(['next_followup_at' => now()->subDays(2)]);
        $finished = $this->assigned(['status_id' => $final->id]);

        $this->expire();

        foreach ([$recentClaim, $recentCall, $futureFollowup, $recentOverdue, $finished] as $customer) {
            $this->assertSame($this->agent->id, $customer->fresh()->assigned_to);
        }
    }

    public function test_long_overdue_followup_does_not_keep_a_customer(): void
    {
        $stale = $this->assigned(['next_followup_at' => now()->subDays(9), 'last_contacted_at' => now()->subDays(20)]);

        $this->expire();

        $this->assertNull($stale->fresh()->assigned_to);
        $this->assertNull($stale->fresh()->next_followup_at);
    }

    public function test_command_does_nothing_when_disabled(): void
    {
        config(['pigir.idle_days' => 0]);
        $idle = $this->assigned();

        $this->expire();

        $this->assertSame($this->agent->id, $idle->fresh()->assigned_to);
    }

    public function test_agent_sees_a_notice_about_expired_customers(): void
    {
        $this->assigned();
        $this->expire();

        $response = $this->actingAs($this->agent)->get(route('agent.customers'))->assertOk();

        $this->assertSame(1, $response->viewData('expiredCount'));
    }

    public function test_expired_customer_can_be_claimed_again(): void
    {
        $idle = $this->assigned();
        $this->expire();

        $this->actingAs(User::factory()->agent()->create())
            ->postJson(route('agent.pool.claim'), ['ids' => [$idle->id]])
            ->assertOk();
    }
}
