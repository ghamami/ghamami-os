<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_activity_log_page_is_admin_only(): void
    {
        $this->actingAs($this->admin)->get(route('admin.logs.activities'))->assertOk();
        $this->actingAs(User::factory()->agent()->create())->get(route('admin.logs.activities'))->assertForbidden();
    }

    public function test_logs_are_formatted_with_human_readable_status_and_agent_names(): void
    {
        $agent = User::factory()->agent()->create(['name' => 'مهدی رضایی']);
        $oldStatus = Status::create(['name' => 'جدید', 'color' => '#6366f1']);
        $newStatus = Status::create(['name' => 'خرید کرد', 'color' => '#10b981', 'is_final' => true, 'counts_as_success' => true]);
        $customer = Customer::factory()->create(['first_name' => 'علی', 'last_name' => 'احمدی', 'phone' => '09120001111']);

        ActivityLog::create([
            'user_id' => $agent->id,
            'customer_id' => $customer->id,
            'action' => 'call',
            'old_value' => (string) $oldStatus->id,
            'new_value' => (string) $newStatus->id,
        ]);

        ActivityLog::create([
            'user_id' => null,
            'customer_id' => $customer->id,
            'action' => 'expired',
            'old_value' => (string) $agent->id,
            'new_value' => null,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.logs.activities'))->assertOk();
        $rows = $response->viewData('rows');

        $this->assertCount(2, $rows);
        $this->assertStringContainsString('مهدی رضایی', $rows[0]['detail']);
        $this->assertStringContainsString('جدید', $rows[1]['detail']);
        $this->assertStringContainsString('خرید کرد', $rows[1]['detail']);
    }

    public function test_filters_by_action_actor_and_customer_search(): void
    {
        $agent = User::factory()->agent()->create();
        $ali = Customer::factory()->create(['first_name' => 'علی', 'last_name' => 'نوری', 'phone' => '09121112222']);
        $sara = Customer::factory()->create(['first_name' => 'سارا', 'last_name' => 'کریمی', 'phone' => '09351112222']);

        $call = ActivityLog::create(['user_id' => $agent->id, 'customer_id' => $ali->id, 'action' => 'call', 'new_value' => '1']);
        $expired = ActivityLog::create(['user_id' => null, 'customer_id' => $sara->id, 'action' => 'expired', 'old_value' => (string) $agent->id]);

        $byAction = $this->actingAs($this->admin)->get(route('admin.logs.activities', ['action' => 'call']))->viewData('rows');
        $this->assertSame([$call->id], array_column($byAction, 'id'));

        $bySystem = $this->actingAs($this->admin)->get(route('admin.logs.activities', ['user' => 'system']))->viewData('rows');
        $this->assertSame([$expired->id], array_column($bySystem, 'id'));

        $bySearch = $this->actingAs($this->admin)->get(route('admin.logs.activities', ['q' => 'نوری']))->viewData('rows');
        $this->assertSame([$call->id], array_column($bySearch, 'id'));
    }
}
