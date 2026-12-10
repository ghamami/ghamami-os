<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Followup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_assigns_selected_customers_to_an_agent(): void
    {
        $agent = User::factory()->agent()->create();
        $customers = Customer::factory()->count(3)->create();

        $this->actingAs($this->admin)
            ->postJson(route('admin.customers.assign'), ['ids' => $customers->pluck('id')->all(), 'agent_id' => $agent->id])
            ->assertOk()
            ->assertJsonPath('data.changed', 3);

        $this->assertSame(3, Customer::where('assigned_to', $agent->id)->count());
        $this->assertSame(3, ActivityLog::where('action', 'assigned')->where('new_value', (string) $agent->id)->count());
        $this->assertNotNull(Customer::first()->claimed_at);
    }

    public function test_assigning_again_changes_nothing(): void
    {
        $agent = User::factory()->agent()->create();
        $customer = Customer::factory()->create(['assigned_to' => $agent->id]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.customers.assign'), ['ids' => [$customer->id], 'agent_id' => $agent->id])
            ->assertOk()
            ->assertJsonPath('data.changed', 0);

        $this->assertSame(0, ActivityLog::count());
    }

    public function test_reassigning_moves_open_followups_to_the_new_agent(): void
    {
        $a = User::factory()->agent()->create();
        $b = User::factory()->agent()->create();
        $customer = Customer::factory()->create(['assigned_to' => $a->id]);
        $open = Followup::create(['customer_id' => $customer->id, 'user_id' => $a->id, 'due_at' => now()->addDay()]);
        $done = Followup::create(['customer_id' => $customer->id, 'user_id' => $a->id, 'due_at' => now()->subDay(), 'done_at' => now()]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.customers.assign'), ['ids' => [$customer->id], 'agent_id' => $b->id])
            ->assertOk();

        $this->assertSame($b->id, $customer->fresh()->assigned_to);
        $this->assertSame($b->id, $open->fresh()->user_id, 'پیگیری باز باید به کارشناس جدید برود');
        $this->assertSame($a->id, $done->fresh()->user_id, 'پیگیری انجام‌شده تاریخچه است و عوض نمی‌شود');

        $log = ActivityLog::where('action', 'assigned')->firstOrFail();
        $this->assertSame((string) $a->id, $log->old_value);
        $this->assertSame((string) $b->id, $log->new_value);
    }

    public function test_release_clears_owner_and_open_followups(): void
    {
        $agent = User::factory()->agent()->create();
        $customer = Customer::factory()->create(['assigned_to' => $agent->id, 'next_followup_at' => now()->addDay()]);
        Followup::create(['customer_id' => $customer->id, 'user_id' => $agent->id, 'due_at' => now()->addDay()]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.customers.release'), ['ids' => [$customer->id]])
            ->assertOk()
            ->assertJsonPath('data.changed', 1);

        $customer->refresh();
        $this->assertNull($customer->assigned_to);
        $this->assertNull($customer->next_followup_at);
        $this->assertSame(0, Followup::count());
        $this->assertSame(1, ActivityLog::where('action', 'released')->count());
    }

    public function test_releasing_an_unassigned_customer_is_a_no_op(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($this->admin)
            ->postJson(route('admin.customers.release'), ['ids' => [$customer->id]])
            ->assertOk()
            ->assertJsonPath('data.changed', 0);
    }

    public function test_only_active_agents_can_receive_customers(): void
    {
        $customer = Customer::factory()->create();
        $inactive = User::factory()->agent()->inactive()->create();
        $otherAdmin = User::factory()->admin()->create();

        foreach ([$inactive->id, $otherAdmin->id, 99999] as $id) {
            $this->actingAs($this->admin)
                ->postJson(route('admin.customers.assign'), ['ids' => [$customer->id], 'agent_id' => $id])
                ->assertStatus(422)
                ->assertJsonStructure(['data' => ['errors' => ['agent_id']]]);
        }

        $this->assertNull($customer->fresh()->assigned_to);
    }

    public function test_unknown_customer_ids_are_rejected(): void
    {
        $agent = User::factory()->agent()->create();

        $this->actingAs($this->admin)
            ->postJson(route('admin.customers.assign'), ['ids' => [999999], 'agent_id' => $agent->id])
            ->assertStatus(422);
    }

    public function test_agent_cannot_assign_or_release(): void
    {
        $agent = User::factory()->agent()->create();
        $customer = Customer::factory()->create();

        $this->actingAs($agent)
            ->postJson(route('admin.customers.assign'), ['ids' => [$customer->id], 'agent_id' => $agent->id])
            ->assertForbidden();

        $this->actingAs($agent)
            ->postJson(route('admin.customers.release'), ['ids' => [$customer->id]])
            ->assertForbidden();

        $this->assertNull($customer->fresh()->assigned_to);
    }

    public function test_admin_list_offers_only_active_agents_for_assignment(): void
    {
        $active = User::factory()->agent()->create();
        User::factory()->agent()->inactive()->create();

        $response = $this->actingAs($this->admin)->get(route('admin.customers'))->assertOk();

        $this->assertSame([$active->id], $response->viewData('agents')->pluck('id')->all());
    }
}
