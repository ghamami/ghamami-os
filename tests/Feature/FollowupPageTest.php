<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Followup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FollowupPageTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->agent = User::factory()->agent()->create();
        $this->travelTo(now()->setDate(2026, 11, 22)->setTime(10, 0));
    }

    private function followup(User $user, \DateTimeInterface $due, array $extra = []): Followup
    {
        $customer = Customer::factory()->create(['assigned_to' => $user->id, 'next_followup_at' => $due]);

        return Followup::create(['customer_id' => $customer->id, 'user_id' => $user->id, 'due_at' => $due] + $extra);
    }

    public function test_page_lists_only_my_open_followups_with_their_state(): void
    {
        $overdue = $this->followup($this->agent, now()->subHours(2));
        $today = $this->followup($this->agent, now()->setTime(18, 0));
        $upcoming = $this->followup($this->agent, now()->addDays(2));

        $this->followup($this->agent, now()->subDay(), ['done_at' => now()]);              // انجام‌شده
        $this->followup(User::factory()->agent()->create(), now()->addHour());           // مال کارشناس دیگر

        $rows = collect($this->actingAs($this->agent)->get(route('agent.followups'))->assertOk()->viewData('rows'));

        $this->assertSame([$overdue->id, $today->id, $upcoming->id], $rows->pluck('id')->all());
        $this->assertSame(['overdue', 'today', 'upcoming'], $rows->pluck('state')->all());
    }

    public function test_empty_page_renders(): void
    {
        $this->actingAs($this->agent)->get(route('agent.followups'))->assertOk();
    }

    public function test_marking_done_updates_the_customers_next_followup(): void
    {
        $followup = $this->followup($this->agent, now()->addDay());

        $this->actingAs($this->agent)->postJson(route('agent.followups.done', $followup))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertNotNull($followup->fresh()->done_at);
        $this->assertNull($followup->customer->fresh()->next_followup_at);
    }

    public function test_marking_done_falls_back_to_the_next_open_followup(): void
    {
        $first = $this->followup($this->agent, now()->addDay());
        $later = Followup::create(['customer_id' => $first->customer_id, 'user_id' => $this->agent->id, 'due_at' => now()->addDays(5)]);

        $this->actingAs($this->agent)->postJson(route('agent.followups.done', $first))->assertOk();

        $this->assertEquals(
            $later->due_at->format('Y-m-d H:i'),
            $first->customer->fresh()->next_followup_at->format('Y-m-d H:i')
        );
    }

    public function test_agent_cannot_complete_someone_elses_followup(): void
    {
        $theirs = $this->followup(User::factory()->agent()->create(), now()->addDay());

        $this->actingAs($this->agent)->postJson(route('agent.followups.done', $theirs))->assertForbidden();

        $this->assertNull($theirs->fresh()->done_at);
    }

    public function test_admin_cannot_open_the_agent_followups_page(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('agent.followups'))->assertForbidden();
    }
}
