<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PoolClaimTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    private Status $new;

    private Status $final;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['pigir.claim_cap' => 3]);

        $this->new = Status::create(['name' => 'جدید', 'color' => '#6366f1', 'is_default' => true]);
        $this->final = Status::create(['name' => 'خرید کرد', 'color' => '#10b981', 'is_final' => true]);
        $this->agent = User::factory()->agent()->create();
    }

    private function claim(array $ids, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->agent)->postJson(route('agent.pool.claim'), ['ids' => $ids]);
    }

    /** @return array<int, array<string, mixed>> */
    private function poolRows(array $query = []): array
    {
        return $this->actingAs($this->agent)->get(route('agent.pool', $query))->assertOk()->viewData('rows');
    }

    public function test_pool_lists_only_free_claimable_customers_best_grade_first(): void
    {
        $noGrade = Customer::factory()->create();
        $gradeTwo = Customer::factory()->create(['grade_id' => 2]);
        $gradeOne = Customer::factory()->create(['grade_id' => 1]);

        Customer::factory()->create(['assigned_to' => User::factory()->agent()->create()->id]); // صاحب دارد
        Customer::factory()->create(['do_not_contact' => true]);                              // تماس نگیرید
        Customer::factory()->create(['missing_from_source' => true]);                          // در سی‌آرام نیست

        $ids = collect($this->poolRows())->pluck('id')->all();

        $this->assertSame([$gradeOne->id, $gradeTwo->id, $noGrade->id], $ids);
    }

    public function test_pool_hides_the_full_phone_number(): void
    {
        Customer::factory()->create(['phone' => '09121234567']);

        $row = $this->poolRows()[0];

        $this->assertArrayNotHasKey('phone', $row);
        $this->assertSame('0912•••••67', $row['masked_phone']);
    }

    public function test_pool_search_matches_names_but_never_phone_numbers(): void
    {
        $ali = Customer::factory()->create(['first_name' => 'علی', 'last_name' => 'احمدی', 'phone' => '09120001111']);
        Customer::factory()->create(['first_name' => 'سارا', 'last_name' => 'رضایی', 'phone' => '09350002222']);

        $this->assertSame([$ali->id], collect($this->poolRows(['q' => 'احمدی']))->pluck('id')->all());
        $this->assertSame([], $this->poolRows(['q' => '0912000']), 'جستجوی شماره نباید کار کند');
    }

    public function test_claiming_assigns_customers_and_logs_it(): void
    {
        $a = Customer::factory()->create();
        $b = Customer::factory()->create();

        $this->claim([$a->id, $b->id])
            ->assertOk()
            ->assertJsonPath('data.claimed', 2)
            ->assertJsonPath('data.remaining', 1);

        $this->assertSame($this->agent->id, $a->fresh()->assigned_to);
        $this->assertNotNull($a->fresh()->claimed_at);
        $this->assertSame(2, ActivityLog::where('action', 'claimed')->where('user_id', $this->agent->id)->count());
    }

    public function test_claim_cap_is_enforced_and_partial_claims_are_reported(): void
    {
        Customer::factory()->count(2)->create(['assigned_to' => $this->agent->id, 'status_id' => $this->new->id]);
        $free = Customer::factory()->count(3)->create();

        $this->claim($free->pluck('id')->all())
            ->assertOk()
            ->assertJsonPath('data.claimed', 1)
            ->assertJsonPath('data.cap_blocked', 2)
            ->assertJsonPath('data.remaining', 0);

        // ظرفیت پر شد؛ دفعه‌ی بعد هیچ‌چیز برداشته نمی‌شود
        $this->claim([$free[1]->id])->assertStatus(409)->assertJson(['ok' => false]);

        $this->assertSame(3, Customer::where('assigned_to', $this->agent->id)->count());
    }

    public function test_claim_follows_the_order_of_the_request(): void
    {
        $first = Customer::factory()->create();
        $second = Customer::factory()->create();
        Customer::factory()->count(2)->create(['assigned_to' => $this->agent->id, 'status_id' => $this->new->id]); // یک جای خالی می‌ماند

        $this->claim([$second->id, $first->id])->assertOk()->assertJsonPath('data.claimed', 1);

        $this->assertSame($this->agent->id, $second->fresh()->assigned_to);
        $this->assertNull($first->fresh()->assigned_to);
    }

    public function test_final_status_customers_do_not_count_against_the_cap(): void
    {
        Customer::factory()->count(3)->create(['assigned_to' => $this->agent->id, 'status_id' => $this->final->id]);
        $free = Customer::factory()->count(3)->create();

        $this->claim($free->pluck('id')->all())->assertOk()->assertJsonPath('data.claimed', 3);
    }

    public function test_customers_taken_by_someone_else_are_skipped(): void
    {
        $other = User::factory()->agent()->create();
        $taken = Customer::factory()->create(['assigned_to' => $other->id]);
        $free = Customer::factory()->create();

        $this->claim([$taken->id, $free->id])
            ->assertOk()
            ->assertJsonPath('data.claimed', 1)
            ->assertJsonPath('data.taken', 1);

        $this->assertSame($other->id, $taken->fresh()->assigned_to, 'مشتری دیگران نباید دست بخورد');
    }

    public function test_claiming_only_unavailable_customers_fails_cleanly(): void
    {
        $dnc = Customer::factory()->create(['do_not_contact' => true]);
        $missing = Customer::factory()->create(['missing_from_source' => true]);

        $this->claim([$dnc->id, $missing->id, 999999])->assertStatus(409);

        $this->assertNull($dnc->fresh()->assigned_to);
        $this->assertNull($missing->fresh()->assigned_to);
    }

    public function test_batch_size_is_limited(): void
    {
        $this->claim(range(1, 51))->assertStatus(422);
    }

    public function test_admin_and_guests_cannot_claim(): void
    {
        $customer = Customer::factory()->create();

        $this->claim([$customer->id], User::factory()->admin()->create())->assertForbidden();

        auth()->logout();
        $this->app['auth']->forgetGuards();

        $this->postJson(route('agent.pool.claim'), ['ids' => [$customer->id]])->assertUnauthorized();

        $this->assertNull($customer->fresh()->assigned_to);
    }

    public function test_pool_page_reports_remaining_capacity(): void
    {
        Customer::factory()->count(2)->create(['assigned_to' => $this->agent->id, 'status_id' => $this->new->id]);

        $response = $this->actingAs($this->agent)->get(route('agent.pool'))->assertOk();

        $this->assertSame(1, $response->viewData('remaining'));
        $this->assertSame(2, $response->viewData('used'));
    }
}
