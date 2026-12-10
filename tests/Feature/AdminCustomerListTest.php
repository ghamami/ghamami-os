<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Grade;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCustomerListTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->admin()->create();
    }

    /** @return array<int, int> شناسه‌ی مشتری‌های نتیجه */
    private function idsFor(array $query = []): array
    {
        $response = $this->actingAs($this->admin)->get(route('admin.customers', $query))->assertOk();

        return $response->viewData('customers')->pluck('id')->all();
    }

    public function test_agent_cannot_see_the_admin_list(): void
    {
        $agent = User::factory()->agent()->create();

        $this->actingAs($agent)->get(route('admin.customers'))->assertForbidden();
    }

    public function test_search_works_by_name_and_phone_with_any_digits(): void
    {
        $ali = Customer::factory()->create(['first_name' => 'علی', 'last_name' => 'احمدی', 'phone' => '09120001111']);
        $sara = Customer::factory()->create(['first_name' => 'سارا', 'last_name' => 'رضایی', 'phone' => '09350002222']);

        $this->assertSame([$ali->id], $this->idsFor(['q' => 'احمدی']));
        $this->assertSame([$sara->id], $this->idsFor(['q' => '0002222']));
        $this->assertSame([$sara->id], $this->idsFor(['q' => '۰۹۳۵']), 'ارقام فارسی هم جستجو می‌شود');
        $this->assertSame([$ali->id], $this->idsFor(['q' => 'علی  احمدی']), 'جستجوی چندکلمه‌ای');
        $this->assertSame([], $this->idsFor(['q' => 'وجود‌ندارد']));
    }

    public function test_filters_by_status_grade_source_assignment_and_missing(): void
    {
        $agent = User::factory()->agent()->create();
        $status = Status::create(['name' => 'علاقه‌مند', 'color' => '#8b5cf6']);
        Grade::create(['id' => 2, 'title' => 'A']);

        $a = Customer::factory()->create(['status_id' => $status->id, 'grade_id' => 2, 'assigned_to' => $agent->id]);
        $b = Customer::factory()->fromCrm(10)->create(['missing_from_source' => true]);
        $c = Customer::factory()->create(['source' => Customer::SOURCE_IMPORT]);

        $this->assertSame([$a->id], $this->idsFor(['status' => $status->id]));
        $this->assertEqualsCanonicalizing([$b->id, $c->id], $this->idsFor(['status' => 'none']));
        $this->assertSame([$a->id], $this->idsFor(['grade' => 2]));
        $this->assertSame([$b->id], $this->idsFor(['source' => 'crm']));
        $this->assertSame([$c->id], $this->idsFor(['source' => 'import']));
        $this->assertSame([$a->id], $this->idsFor(['assignment' => 'assigned']));
        $this->assertEqualsCanonicalizing([$b->id, $c->id], $this->idsFor(['assignment' => 'unassigned']));
        $this->assertSame([$b->id], $this->idsFor(['missing' => 1]));
    }

    public function test_list_is_paginated_by_25(): void
    {
        Customer::factory()->count(30)->create();

        $response = $this->actingAs($this->admin)->get(route('admin.customers'))->assertOk();
        $this->assertSame(30, $response->viewData('customers')->total());
        $this->assertSame(25, $response->viewData('customers')->count());

        $page2 = $this->actingAs($this->admin)->get(route('admin.customers', ['page' => 2]))->assertOk();
        $this->assertSame(5, $page2->viewData('customers')->count());
    }

    public function test_invalid_filter_values_are_rejected_not_crashing(): void
    {
        $this->actingAs($this->admin)
            ->getJson(route('admin.customers', ['source' => 'hacker']))
            ->assertStatus(422);
    }

    public function test_empty_list_renders(): void
    {
        $this->actingAs($this->admin)->get(route('admin.customers'))->assertOk();
    }

    public function test_imports_page_renders_with_history(): void
    {
        $this->actingAs($this->admin)->get(route('admin.imports'))->assertOk();
    }
}
