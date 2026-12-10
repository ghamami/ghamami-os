<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DistributionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['pigir.claim_cap' => 3]);

        Status::create(['name' => 'جدید', 'color' => '#6366f1', 'is_default' => true]);
        $this->admin = User::factory()->admin()->create();
    }

    private function payload(array $agentIds, array $extra = []): array
    {
        return array_merge(['agent_ids' => $agentIds, 'method' => 'equal'], $extra);
    }

    private function preview(array $payload)
    {
        return $this->actingAs($this->admin)->postJson(route('admin.distribution.preview'), $payload);
    }

    private function runDistribution(array $payload)
    {
        return $this->actingAs($this->admin)->postJson(route('admin.distribution.run'), $payload);
    }

    public function test_page_renders_for_admin_only(): void
    {
        $this->actingAs($this->admin)->get(route('admin.distribution'))->assertOk();
        $this->actingAs(User::factory()->agent()->create())->get(route('admin.distribution'))->assertForbidden();
    }

    public function test_equal_split_deals_a_fair_mix_of_grades(): void
    {
        $a = User::factory()->agent()->create();
        $b = User::factory()->agent()->create();

        foreach ([1, 1, 2, 2, null, null] as $grade) {
            Customer::factory()->create(['grade_id' => $grade]);
        }

        $this->runDistribution($this->payload([$a->id, $b->id]))->assertOk()->assertJsonPath('data.total', 6);

        foreach ([$a, $b] as $agent) {
            $grades = Customer::where('assigned_to', $agent->id)->orderBy('grade_id')->pluck('grade_id')->all();
            $this->assertCount(3, $grades);
            $this->assertEqualsCanonicalizing([1, 2, null], $grades, 'هر کارشناس باید از هر گرید یکی بگیرد');
        }
    }

    public function test_uneven_pool_is_split_as_evenly_as_possible(): void
    {
        $a = User::factory()->agent()->create();
        $b = User::factory()->agent()->create();
        Customer::factory()->count(5)->create();

        $this->preview($this->payload([$a->id, $b->id]))
            ->assertOk()
            ->assertJsonPath('data.total', 5)
            ->assertJsonPath('data.rows.0.add', 3)
            ->assertJsonPath('data.rows.1.add', 2);
    }

    public function test_preview_changes_nothing(): void
    {
        $agent = User::factory()->agent()->create();
        Customer::factory()->count(3)->create();

        $this->preview($this->payload([$agent->id]))->assertOk();

        $this->assertSame(0, Customer::whereNotNull('assigned_to')->count());
        $this->assertSame(0, ActivityLog::count());
    }

    public function test_run_assigns_and_logs_every_customer(): void
    {
        $agent = User::factory()->agent()->create();
        Customer::factory()->count(3)->create();

        $this->runDistribution($this->payload([$agent->id]))->assertOk();

        $this->assertSame(3, Customer::where('assigned_to', $agent->id)->count());
        $this->assertNotNull(Customer::first()->claimed_at);
        $this->assertSame(3, ActivityLog::where('action', 'distributed')->where('user_id', $this->admin->id)->count());
    }

    public function test_fill_capacity_respects_each_agents_remaining_room(): void
    {
        $a = User::factory()->agent()->create();
        $b = User::factory()->agent()->create();
        Customer::factory()->create(['assigned_to' => $a->id]); // یک مشتری فعال دارد؛ جا برای ۲ تا
        Customer::factory()->count(10)->create();

        $this->runDistribution($this->payload([$a->id, $b->id], ['method' => 'fill_capacity']))
            ->assertOk()
            ->assertJsonPath('data.total', 5); // A:2 + B:3

        $this->assertSame(3, Customer::where('assigned_to', $a->id)->count());
        $this->assertSame(3, Customer::where('assigned_to', $b->id)->count());
    }

    public function test_limit_and_grade_filter_are_applied(): void
    {
        $agent = User::factory()->agent()->create();
        Customer::factory()->count(3)->create(['grade_id' => 1]);
        Customer::factory()->count(3)->create(['grade_id' => 2]);
        Customer::factory()->count(2)->create(['grade_id' => null]);

        $this->preview($this->payload([$agent->id], ['grades' => ['1']]))->assertJsonPath('data.total', 3);
        $this->preview($this->payload([$agent->id], ['grades' => ['1', '2'], 'limit' => 4]))->assertJsonPath('data.total', 4);
        $this->preview($this->payload([$agent->id], ['grades' => ['none']]))->assertJsonPath('data.total', 2);
        $this->preview($this->payload([$agent->id], ['grades' => ['2', 'none']]))->assertJsonPath('data.total', 5);
    }

    public function test_assigned_dnc_and_missing_customers_are_never_distributed(): void
    {
        $agent = User::factory()->agent()->create();
        $other = User::factory()->agent()->create();

        $free = Customer::factory()->create();
        Customer::factory()->create(['assigned_to' => $other->id]);
        Customer::factory()->create(['do_not_contact' => true]);
        Customer::factory()->create(['missing_from_source' => true]);

        $this->runDistribution($this->payload([$agent->id]))->assertOk()->assertJsonPath('data.total', 1);

        $this->assertSame($agent->id, $free->fresh()->assigned_to);
        $this->assertSame(1, Customer::where('assigned_to', $agent->id)->count());
    }

    public function test_only_active_agents_can_be_selected(): void
    {
        $inactive = User::factory()->agent()->inactive()->create();
        $admin2 = User::factory()->admin()->create();
        Customer::factory()->create();

        foreach ([$inactive->id, $admin2->id] as $id) {
            $this->runDistribution($this->payload([$id]))->assertStatus(422);
        }

        $this->assertSame(0, Customer::whereNotNull('assigned_to')->count());
    }

    public function test_nothing_to_distribute_returns_a_clear_error(): void
    {
        $agent = User::factory()->agent()->create();

        $this->runDistribution($this->payload([$agent->id]))->assertStatus(409)->assertJson(['ok' => false]);
    }

    public function test_invalid_input_is_rejected(): void
    {
        $agent = User::factory()->agent()->create();

        $this->preview(['method' => 'equal'])->assertStatus(422);
        $this->preview($this->payload([$agent->id], ['method' => 'random']))->assertStatus(422);
        $this->preview($this->payload([$agent->id], ['limit' => 0]))->assertStatus(422);
    }

    public function test_agent_cannot_distribute(): void
    {
        $agent = User::factory()->agent()->create();
        Customer::factory()->create();

        $this->actingAs($agent)->postJson(route('admin.distribution.run'), $this->payload([$agent->id]))->assertForbidden();

        $this->assertSame(0, Customer::whereNotNull('assigned_to')->count());
    }
}
