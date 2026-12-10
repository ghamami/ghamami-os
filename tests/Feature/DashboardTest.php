<?php

namespace Tests\Feature;

use App\Models\CallLog;
use App\Models\Customer;
use App\Models\Followup;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_admin_dashboard_renders_and_computes_stats(): void
    {
        $admin = User::factory()->admin()->create();
        $agent = User::factory()->agent()->create(['monthly_target' => 10]);
        $interested = Status::create(['name' => 'علاقه‌مند', 'color' => '#8b5cf6', 'counts_as_success' => true]);
        $bought = Status::create(['name' => 'خرید کرد', 'color' => '#10b981', 'is_final' => true, 'counts_as_success' => true]);

        $c1 = Customer::factory()->create(['assigned_to' => $agent->id, 'status_id' => $bought->id]);
        Customer::factory()->create(); // در استخر

        CallLog::create(['customer_id' => $c1->id, 'user_id' => $agent->id, 'status_id' => $interested->id]);
        CallLog::create(['customer_id' => $c1->id, 'user_id' => $agent->id, 'status_id' => $bought->id]);
        Followup::create(['customer_id' => $c1->id, 'user_id' => $agent->id, 'due_at' => now()->subHour()]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $stats = $response->viewData('stats');

        $this->assertSame(2, $stats['total_customers']);
        $this->assertSame(1, $stats['pool_size']);
        $this->assertSame(2, $stats['today_calls']);
        $this->assertSame(1, $stats['month_sales']);
        $this->assertSame(10, $stats['month_target']);
        $this->assertSame(1, $stats['overdue_followups']);
    }

    public function test_agent_dashboard_renders_with_personal_stats_and_followups(): void
    {
        $agent = User::factory()->agent()->create(['monthly_target' => 4]);
        $other = User::factory()->agent()->create();
        $bought = Status::create(['name' => 'خرید کرد', 'color' => '#10b981', 'is_final' => true, 'counts_as_success' => true]);

        $mine = Customer::factory()->create(['assigned_to' => $agent->id, 'status_id' => $bought->id]);
        $theirs = Customer::factory()->create(['assigned_to' => $other->id, 'status_id' => $bought->id]);

        CallLog::create(['customer_id' => $mine->id, 'user_id' => $agent->id, 'status_id' => $bought->id]);
        CallLog::create(['customer_id' => $theirs->id, 'user_id' => $other->id, 'status_id' => $bought->id]);
        Followup::create(['customer_id' => $mine->id, 'user_id' => $agent->id, 'due_at' => now()->subMinute()]);

        $response = $this->actingAs($agent)->get(route('agent.dashboard'))->assertOk();
        $stats = $response->viewData('stats');

        $this->assertSame(1, $stats['today_calls']);
        $this->assertSame(1, $stats['month_sales']);
        $this->assertSame(25, $stats['target_percent']);
        $this->assertSame(1, $stats['overdue_followups']);
        $this->assertCount(1, $response->viewData('urgentFollowups'));
    }

    public function test_dashboards_are_role_protected(): void
    {
        $admin = User::factory()->admin()->create();
        $agent = User::factory()->agent()->create();

        $this->actingAs($agent)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('agent.dashboard'))->assertForbidden();
    }
}
