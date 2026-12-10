<?php

namespace Tests\Feature;

use App\Models\CallLog;
use App\Models\Customer;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentCustomerTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->agent = User::factory()->agent()->create();
    }

    /** @return array<int, int> */
    private function ids(array $query = [], ?User $as = null): array
    {
        $response = $this->actingAs($as ?? $this->agent)->get(route('agent.customers', $query))->assertOk();

        return collect($response->viewData('rows'))->pluck('id')->all();
    }

    public function test_agent_sees_only_their_own_customers(): void
    {
        $mine = Customer::factory()->create(['assigned_to' => $this->agent->id]);
        Customer::factory()->create(['assigned_to' => User::factory()->agent()->create()->id]);
        Customer::factory()->create(); // بدون صاحب

        $this->assertSame([$mine->id], $this->ids());
    }

    public function test_empty_list_renders(): void
    {
        $this->assertSame([], $this->ids());
    }

    public function test_admin_cannot_open_the_agent_list(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('agent.customers'))->assertForbidden();
    }

    public function test_search_and_filters(): void
    {
        $status = Status::create(['name' => 'علاقه‌مند', 'color' => '#8b5cf6']);

        $ali = Customer::factory()->create([
            'assigned_to' => $this->agent->id, 'first_name' => 'علی', 'last_name' => 'احمدی', 'phone' => '09120001111',
            'status_id' => $status->id, 'wants_visit' => true,
        ]);
        $sara = Customer::factory()->create([
            'assigned_to' => $this->agent->id, 'first_name' => 'سارا', 'last_name' => 'رضایی', 'phone' => '09350002222',
            'do_not_contact' => true,
        ]);

        $this->assertSame([$ali->id], $this->ids(['q' => 'احمدی']));
        $this->assertSame([$sara->id], $this->ids(['q' => '۰۹۳۵']));
        $this->assertSame([$ali->id], $this->ids(['status' => $status->id]));
        $this->assertSame([$sara->id], $this->ids(['status' => 'none']));
        $this->assertSame([$ali->id], $this->ids(['tick' => 'visit']));
        $this->assertSame([$sara->id], $this->ids(['tick' => 'dnc']));
    }

    public function test_followup_filters_and_ordering(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 22)->setTime(10, 0));

        $none = Customer::factory()->create(['assigned_to' => $this->agent->id]);
        $upcoming = Customer::factory()->create(['assigned_to' => $this->agent->id, 'next_followup_at' => now()->addDays(3)]);
        $today = Customer::factory()->create(['assigned_to' => $this->agent->id, 'next_followup_at' => now()->setTime(18, 0)]);
        $overdue = Customer::factory()->create(['assigned_to' => $this->agent->id, 'next_followup_at' => now()->subDay()]);

        $this->assertSame([$overdue->id], $this->ids(['followup' => 'overdue']));
        $this->assertSame([$today->id], $this->ids(['followup' => 'today']));
        $this->assertSame([$upcoming->id], $this->ids(['followup' => 'upcoming']));

        // پیگیری‌دارها اول (به ترتیب نزدیکی)، بی‌پیگیری‌ها آخر
        $this->assertSame([$overdue->id, $today->id, $upcoming->id, $none->id], $this->ids());
    }

    public function test_row_carries_followup_state(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 22)->setTime(10, 0));
        Customer::factory()->create(['assigned_to' => $this->agent->id, 'next_followup_at' => now()->subHour()]);

        $rows = $this->actingAs($this->agent)->get(route('agent.customers'))->viewData('rows');

        $this->assertSame('overdue', $rows[0]['followup_state']);
        $this->assertNotNull($rows[0]['followup_label']);
    }

    public function test_show_returns_customer_and_timeline_for_the_owner(): void
    {
        $status = Status::create(['name' => 'پیگیری', 'color' => '#0ea5e9']);
        $customer = Customer::factory()->create(['assigned_to' => $this->agent->id, 'first_name' => 'علی', 'last_name' => 'احمدی']);

        CallLog::create(['customer_id' => $customer->id, 'user_id' => $this->agent->id, 'status_id' => $status->id, 'note' => 'اولین تماس']);
        CallLog::create(['customer_id' => $customer->id, 'user_id' => $this->agent->id, 'status_id' => $status->id, 'note' => 'دومین تماس']);

        $this->actingAs($this->agent)
            ->getJson(route('agent.customers.show', $customer))
            ->assertOk()
            ->assertJsonPath('data.customer.name', 'علی احمدی')
            ->assertJsonPath('data.timeline.0.note', 'دومین تماس')
            ->assertJsonPath('data.timeline.1.note', 'اولین تماس');
    }

    public function test_show_is_forbidden_for_other_agents_and_unassigned_customers(): void
    {
        $other = User::factory()->agent()->create();
        $theirs = Customer::factory()->create(['assigned_to' => $other->id]);
        $free = Customer::factory()->create();

        $this->actingAs($this->agent)->getJson(route('agent.customers.show', $theirs))->assertForbidden();
        $this->actingAs($this->agent)->getJson(route('agent.customers.show', $free))->assertForbidden();
    }

    public function test_invalid_filter_value_is_rejected(): void
    {
        $this->actingAs($this->agent)
            ->getJson(route('agent.customers', ['followup' => 'whenever']))
            ->assertStatus(422);
    }
}
