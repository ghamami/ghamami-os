<?php

namespace Tests\Feature;

use App\Models\CallLog;
use App\Models\Customer;
use App\Models\CustomRole;
use App\Models\Grade;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_reports_page_is_admin_only(): void
    {
        $this->actingAs($this->admin)->get(route('admin.reports'))->assertOk();
        $this->actingAs(User::factory()->agent()->create())->get(route('admin.reports'))->assertForbidden();
    }

    public function test_agent_with_legacy_reports_permission_cannot_open_admin_reports_or_export(): void
    {
        $role = CustomRole::create([
            'name' => 'Agent reports legacy role',
            'slug' => 'agent-reports-legacy-role',
            'base_role' => User::ROLE_AGENT,
            'permissions' => ['reports.view', 'leaderboard.view'],
            'is_active' => true,
        ]);
        $agent = User::factory()->agent()->create(['custom_role_id' => $role->id]);

        $this->actingAs($agent)->get(route('admin.reports'))->assertForbidden();
        $this->actingAs($agent)->get(route('admin.reports.export'))->assertForbidden();
    }

    public function test_report_aggregates_calls_sales_and_grade_filter(): void
    {
        Grade::create(['id' => 1, 'title' => 'A+']);
        Grade::create(['id' => 2, 'title' => 'B']);

        $agentA = User::factory()->agent()->create(['name' => 'الف', 'monthly_target' => 5]);
        $agentB = User::factory()->agent()->create(['name' => 'ب', 'monthly_target' => 5]);

        $noAnswer = Status::create(['name' => 'پاسخ نداد', 'color' => '#9ca3af']);
        $bought = Status::create(['name' => 'خرید کرد', 'color' => '#10b981', 'is_final' => true, 'counts_as_success' => true]);

        $c1 = Customer::factory()->create(['assigned_to' => $agentA->id, 'grade_id' => 1, 'status_id' => $bought->id]);
        $c2 = Customer::factory()->create(['assigned_to' => $agentB->id, 'grade_id' => 2, 'status_id' => $noAnswer->id]);

        // دو بار ثبت فروش روی یک مشتری نباید دو فروش بشمارد
        CallLog::create(['customer_id' => $c1->id, 'user_id' => $agentA->id, 'status_id' => $bought->id]);
        CallLog::create(['customer_id' => $c1->id, 'user_id' => $agentA->id, 'status_id' => $bought->id]);
        CallLog::create(['customer_id' => $c2->id, 'user_id' => $agentB->id, 'status_id' => $noAnswer->id]);

        $response = $this->actingAs($this->admin)->get(route('admin.reports', ['period' => 'this_month']))->assertOk();
        $summary = $response->viewData('summary');

        $this->assertSame(3, $summary['calls']);
        $this->assertSame(2, $summary['successful_calls']);
        $this->assertSame(1, $summary['sales']);

        $filtered = $this->actingAs($this->admin)->get(route('admin.reports', ['grade' => '1']))->assertOk();
        $this->assertSame(2, $filtered->viewData('summary')['calls']);
        $this->assertSame(1, $filtered->viewData('summary')['sales']);
    }

    public function test_csv_export_downloads_utf8_report(): void
    {
        User::factory()->agent()->create(['name' => 'سارا کریمی']);

        $response = $this->actingAs($this->admin)
            ->get(route('admin.reports.export', ['period' => 'this_month']))
            ->assertOk();

        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('سارا کریمی', $content);
    }
}
