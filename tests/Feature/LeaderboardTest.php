<?php

namespace Tests\Feature;

use App\Models\CallLog;
use App\Models\Customer;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaderboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_leaderboard_ranks_active_agents_by_sales_and_hides_inactive(): void
    {
        $top = User::factory()->agent()->create(['name' => 'کارشناس برتر', 'monthly_target' => 5]);
        $second = User::factory()->agent()->create(['name' => 'کارشناس دوم', 'monthly_target' => 5]);
        $inactive = User::factory()->agent()->inactive()->create(['name' => 'غیرفعال']);

        $bought = Status::create(['name' => 'خرید کرد', 'color' => '#10b981', 'is_final' => true, 'counts_as_success' => true]);

        $c1 = Customer::factory()->create(['assigned_to' => $top->id]);
        $c2 = Customer::factory()->create(['assigned_to' => $top->id]);
        $c3 = Customer::factory()->create(['assigned_to' => $second->id]);
        $c4 = Customer::factory()->create(['assigned_to' => $inactive->id]);

        CallLog::create(['customer_id' => $c1->id, 'user_id' => $top->id, 'status_id' => $bought->id]);
        CallLog::create(['customer_id' => $c2->id, 'user_id' => $top->id, 'status_id' => $bought->id]);
        CallLog::create(['customer_id' => $c3->id, 'user_id' => $second->id, 'status_id' => $bought->id]);
        CallLog::create(['customer_id' => $c4->id, 'user_id' => $inactive->id, 'status_id' => $bought->id]);

        $response = $this->actingAs($second)->get(route('agent.leaderboard'))->assertOk();
        $board = $response->viewData('board');

        $this->assertCount(2, $board, 'کارشناس غیرفعال نباید در جدول باشد');
        $this->assertSame($top->id, $board[0]['agent_id']);
        $this->assertSame(1, $board[0]['rank']);
        $this->assertSame($second->id, $board[1]['agent_id']);
        $this->assertSame(2, $board[1]['rank']);
        $this->assertSame(2, $response->viewData('salesToNext'));
    }

    public function test_admin_cannot_access_agent_leaderboard(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('agent.leaderboard'))->assertForbidden();
    }
}
