<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomRole;
use App\Models\Followup;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class V5FeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Artisan::call('migrate');
    }

    public function test_custom_role_grants_import_permission_to_agent(): void
    {
        $admin = User::factory()->admin()->create();
        $agent = User::factory()->agent()->create();

        // بدون مجوز دسترسی ندارد
        $this->actingAs($agent)->get(route('agent.imports'))->assertForbidden();

        $role = CustomRole::create([
            'name' => 'کارشناس ایمپورت',
            'slug' => 'import-agent',
            'base_role' => User::ROLE_AGENT,
            'permissions' => ['imports.run'],
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.roles.assign_user'), [
                'user_id' => $agent->id,
                'custom_role_id' => $role->id,
            ])
            ->assertOk();

        $this->actingAs($agent->fresh())->get(route('agent.imports'))->assertOk();
    }

    public function test_my_customers_orders_newest_claimed_first_and_shows_multi_phone_hover(): void
    {
        $agent = User::factory()->agent()->create();

        $older = Customer::factory()->create([
            'assigned_to' => $agent->id,
            'first_name' => 'مسعود',
            'last_name' => 'محمدی',
            'phone' => '09120001111',
            'claimed_at' => now()->subHours(5),
        ]);

        $newer = Customer::factory()->create([
            'assigned_to' => $agent->id,
            'first_name' => 'مسعود',
            'last_name' => 'محمدی',
            'phone' => '09120002222',
            'claimed_at' => now()->subMinutes(5),
        ]);

        $res = $this->actingAs($agent)->get(route('agent.customers'))->assertOk();
        $rows = $res->viewData('rows');

        $this->assertSame($newer->id, $rows[0]['id']);
        $this->assertSame($older->id, $rows[1]['id']);
        $this->assertContains('09120001111', $rows[0]['extra_phones']);
    }

    public function test_followed_tab_and_admin_calendar_and_surveys_work(): void
    {
        $admin = User::factory()->admin()->create();
        $agent = User::factory()->agent()->create();
        $customer = Customer::factory()->create([
            'assigned_to' => $agent->id,
            'last_contacted_at' => now(),
            'next_followup_at' => now()->addDay(),
        ]);

        Followup::create([
            'customer_id' => $customer->id,
            'user_id' => $agent->id,
            'due_at' => now()->addDay(),
            'note' => 'تماس پیگیری',
        ]);

        $this->actingAs($agent)->get(route('agent.followups', ['tab' => 'followed']))->assertOk();
        $this->actingAs($admin)->get(route('admin.followups'))->assertOk();

        $createRes = $this->actingAs($admin)->postJson(route('admin.surveys.store'), [
            'title' => 'نظرسنجی خرید',
            'is_active' => true,
            'questions' => [
                ['question' => 'امتیاز شما به پشتیبانی؟', 'type' => 'score'],
            ],
        ])->assertCreated();

        $surveyId = $createRes->json('data.id');
        $qId = SurveyQuestion::where('survey_id', $surveyId)->value('id');

        $this->actingAs($agent)->postJson(route('agent.surveys.respond'), [
            'survey_id' => $surveyId,
            'customer_id' => $customer->id,
            'answers' => [(string) $qId => '5'],
        ])->assertCreated();

        $this->assertDatabaseHas('survey_responses', [
            'survey_id' => $surveyId,
            'customer_id' => $customer->id,
        ]);
    }
}
