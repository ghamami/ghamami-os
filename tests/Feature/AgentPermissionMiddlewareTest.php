<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomRole;
use App\Models\Followup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AgentPermissionMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    #[DataProvider('permissionProtectedAgentRoutes')]
    public function test_agent_with_route_permission_can_directly_access_route(
        string $routeName,
        array|string $permission,
        string $method,
    ): void {
        $agent = $this->agentWithPermissions((array) $permission, $routeName);
        $url = $this->urlForRoute($routeName, $agent);

        $response = $this->actingAs($agent)->call($method, $url);

        $this->assertNotSame(
            403,
            $response->getStatusCode(),
            "The authorized agent was denied direct access to {$routeName}."
        );
    }

    #[DataProvider('permissionProtectedAgentRoutes')]
    public function test_agent_without_route_permission_gets_forbidden_on_direct_url(
        string $routeName,
        array|string $permission,
        string $method,
    ): void {
        $agent = $this->agentWithPermissions([], $routeName);
        $url = $this->urlForRoute($routeName, $agent);

        $this->actingAs($agent)
            ->call($method, $url)
            ->assertForbidden();
    }

    public static function permissionProtectedAgentRoutes(): array
    {
        return [
            'bulk page' => ['agent.bulk', 'messages.send', 'GET'],
            'bulk links' => ['agent.bulk.links', 'messages.send', 'POST'],
            'bulk send' => ['agent.bulk.send', 'messages.send', 'POST'],
            'customer list' => ['agent.customers', 'customers.view_own', 'GET'],
            'customer call' => ['agent.customers.call', ['customers.view_own', 'calls.record'], 'POST'],
            'customer custom sms' => ['agent.customers.custom_sms', 'customers.view_own', 'POST'],
            'customer message' => ['agent.customers.message', 'customers.view_own', 'POST'],
            'customer details' => ['agent.customers.show', 'customers.view_own', 'GET'],
            'followups page' => ['agent.followups', 'followups.view', 'GET'],
            'complete followup' => ['agent.followups.done', 'followups.view', 'POST'],
            'site issues page' => ['agent.issues', 'issues.report', 'GET'],
            'store site issue' => ['agent.issues.store', 'issues.report', 'POST'],
            'leaderboard' => ['agent.leaderboard', 'leaderboard.view', 'GET'],
            'message logs' => ['agent.messages.logs', 'messages.logs_own', 'GET'],
            'pool page' => ['agent.pool', 'pool.claim', 'GET'],
            'claim from pool' => ['agent.pool.claim', 'pool.claim', 'POST'],
            'surveys page' => ['agent.surveys', 'surveys.participate', 'GET'],
            'survey response' => ['agent.surveys.respond', 'surveys.participate', 'POST'],
        ];
    }

    public function test_default_agent_has_leaderboard_permission_without_admin_reports_permission(): void
    {
        $agent = User::factory()->agent()->create();

        $this->assertTrue($agent->hasPermission('leaderboard.view'));
        $this->assertFalse($agent->hasPermission('reports.view'));
    }

    public function test_agent_call_route_requires_call_record_permission_independently_of_customer_view(): void
    {
        $agent = $this->agentWithPermissions(['customers.view_own'], 'call-without-record');
        $url = $this->urlForRoute('agent.customers.call', $agent);

        $this->actingAs($agent)->post($url)->assertForbidden();
    }

    public function test_dashboard_hides_links_when_agent_lacks_the_corresponding_permission(): void
    {
        $agent = $this->agentWithPermissions(['customers.view_own'], 'dashboard-link-visibility');

        $response = $this->actingAs($agent)->get(route('agent.dashboard'))->assertOk();

        $response->assertSee(route('agent.customers'));
        $response->assertDontSee(route('agent.pool'));
        $response->assertDontSee(route('agent.leaderboard'));
        $response->assertDontSee(route('agent.bulk'));
        $response->assertDontSee(route('agent.followups'));
    }

    private function agentWithPermissions(array $permissions, string $testCase): User
    {
        $slug = 'permission-test-'.Str::slug($testCase).'-'.Str::lower(Str::random(6));
        $role = CustomRole::create([
            'name' => $slug,
            'slug' => $slug,
            'base_role' => User::ROLE_AGENT,
            'permissions' => $permissions,
            'is_active' => true,
        ]);

        return User::factory()->agent()->create(['custom_role_id' => $role->id]);
    }

    private function urlForRoute(string $routeName, User $agent): string
    {
        $customer = Customer::factory()->create(['assigned_to' => $agent->id]);
        $followup = Followup::create([
            'customer_id' => $customer->id,
            'user_id' => $agent->id,
            'due_at' => now()->addDay(),
            'note' => 'Permission middleware test',
        ]);

        return route($routeName, match ($routeName) {
            'agent.customers.show',
            'agent.customers.call',
            'agent.customers.message',
            'agent.customers.custom_sms' => ['customer' => $customer->id],
            'agent.followups.done' => ['followup' => $followup->id],
            default => [],
        });
    }
}
