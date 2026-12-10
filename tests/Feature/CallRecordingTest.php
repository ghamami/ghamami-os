<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\CallLog;
use App\Models\Customer;
use App\Models\Followup;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CallRecordingTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    private Customer $customer;

    private Status $new;

    private Status $interested;

    private Status $bought;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->new = Status::create(['name' => 'جدید', 'color' => '#6366f1', 'is_default' => true]);
        $this->interested = Status::create(['name' => 'علاقه‌مند', 'color' => '#8b5cf6', 'counts_as_success' => true]);
        $this->bought = Status::create(['name' => 'خرید کرد', 'color' => '#10b981', 'is_final' => true, 'counts_as_success' => true]);

        $this->agent = User::factory()->agent()->create();
        $this->customer = Customer::factory()->create([
            'assigned_to' => $this->agent->id,
            'status_id' => $this->new->id,
        ]);
    }

    private function recordCall(array $data, ?User $as = null, ?Customer $customer = null)
    {
        return $this->actingAs($as ?? $this->agent)
            ->postJson(route('agent.customers.call', $customer ?? $this->customer), $data);
    }

    private function future(int $days = 1): string
    {
        return now()->addDays($days)->format('Y-m-d\TH:i');
    }

    public function test_recording_a_call_updates_customer_and_writes_a_log(): void
    {
        $this->recordCall([
            'status_id' => $this->interested->id,
            'note' => 'خواهان قیمت بیشتر بود',
            'wants_visit' => true,
            'wants_link' => false,
        ])
            ->assertOk()
            ->assertJson(['ok' => true])
            ->assertJsonPath('data.customer.status_name', 'علاقه‌مند')
            ->assertJsonPath('data.log.note', 'خواهان قیمت بیشتر بود');

        $customer = $this->customer->fresh();
        $this->assertSame($this->interested->id, $customer->status_id);
        $this->assertNotNull($customer->last_contacted_at);
        $this->assertTrue($customer->wants_visit);
        $this->assertFalse($customer->wants_link);

        $log = CallLog::firstOrFail();
        $this->assertSame($this->agent->id, $log->user_id);
        $this->assertSame($this->customer->id, $log->customer_id);
        $this->assertSame($this->interested->id, $log->status_id);
        $this->assertSame('خواهان قیمت بیشتر بود', $log->note);

        $activity = ActivityLog::where('action', 'call')->firstOrFail();
        $this->assertSame((string) $this->new->id, $activity->old_value);
        $this->assertSame((string) $this->interested->id, $activity->new_value);
    }

    public function test_followup_is_created_and_mirrored_on_the_customer(): void
    {
        $when = $this->future(2);

        $this->recordCall(['status_id' => $this->interested->id, 'note' => 'فردا زنگ بزن', 'followup_at' => $when])->assertOk();

        $followup = Followup::firstOrFail();
        $this->assertSame($this->agent->id, $followup->user_id);
        $this->assertNull($followup->done_at);
        $this->assertSame($when, $followup->due_at->format('Y-m-d\TH:i'));
        $this->assertSame($when, $this->customer->fresh()->next_followup_at->format('Y-m-d\TH:i'));
    }

    public function test_next_call_closes_the_previous_followup(): void
    {
        $this->recordCall(['status_id' => $this->interested->id, 'followup_at' => $this->future(1)])->assertOk();
        $this->recordCall(['status_id' => $this->interested->id])->assertOk();

        $this->assertSame(0, Followup::whereNull('done_at')->count());
        $this->assertSame(1, Followup::whereNotNull('done_at')->count());
        $this->assertNull($this->customer->fresh()->next_followup_at);
    }

    public function test_new_followup_replaces_the_old_one(): void
    {
        $this->recordCall(['status_id' => $this->interested->id, 'followup_at' => $this->future(1)])->assertOk();
        $second = $this->future(5);
        $this->recordCall(['status_id' => $this->interested->id, 'followup_at' => $second])->assertOk();

        $this->assertSame(1, Followup::whereNull('done_at')->count());
        $this->assertSame($second, $this->customer->fresh()->next_followup_at->format('Y-m-d\TH:i'));
    }

    public function test_agent_cannot_book_the_same_followup_time_for_two_customers(): void
    {
        $when = $this->future(2);
        $otherCustomer = Customer::factory()->create([
            'assigned_to' => $this->agent->id,
            'status_id' => $this->new->id,
        ]);

        $this->recordCall([
            'status_id' => $this->interested->id,
            'followup_at' => $when,
        ])->assertOk();

        $this->recordCall([
            'status_id' => $this->interested->id,
            'followup_at' => $when,
        ], null, $otherCustomer)
            ->assertUnprocessable()
            ->assertJsonPath('data.errors.followup_at.0', 'برای این ساعت، قبلاً پیگیری مشتری دیگری ثبت کرده‌اید. لطفاً زمان دیگری انتخاب کنید.');

        $this->assertSame(1, Followup::whereNull('done_at')->count());
        $this->assertSame(1, CallLog::count());
    }

    public function test_same_customer_can_replace_its_own_followup_time(): void
    {
        $when = $this->future(2);

        $this->recordCall([
            'status_id' => $this->interested->id,
            'followup_at' => $when,
        ])->assertOk();

        $this->recordCall([
            'status_id' => $this->interested->id,
            'followup_at' => $when,
        ])->assertOk();

        $this->assertSame(1, Followup::whereNull('done_at')->count());
        $this->assertSame(1, Followup::whereNotNull('done_at')->count());
        $this->assertSame(2, CallLog::count());
    }

    public function test_final_status_ignores_the_followup(): void
    {
        $this->recordCall(['status_id' => $this->bought->id, 'followup_at' => $this->future(3)])->assertOk();

        $this->assertSame(0, Followup::count());
        $this->assertNull($this->customer->fresh()->next_followup_at);
        $this->assertSame($this->bought->id, $this->customer->fresh()->status_id);
    }

    public function test_followup_in_the_past_is_rejected(): void
    {
        $this->recordCall(['status_id' => $this->interested->id, 'followup_at' => now()->subDay()->format('Y-m-d\TH:i')])
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['errors' => ['followup_at']]]);

        $this->assertSame(0, CallLog::count());
    }

    public function test_status_is_required_and_must_exist(): void
    {
        $this->recordCall(['note' => 'بدون وضعیت'])->assertStatus(422)->assertJsonStructure(['data' => ['errors' => ['status_id']]]);
        $this->recordCall(['status_id' => 9999])->assertStatus(422)->assertJsonStructure(['data' => ['errors' => ['status_id']]]);

        $this->assertSame(0, CallLog::count());
    }

    public function test_do_not_contact_can_be_set_and_cleared(): void
    {
        $this->recordCall(['status_id' => $this->new->id, 'do_not_contact' => true])->assertOk();
        $this->assertTrue($this->customer->fresh()->do_not_contact);

        $this->recordCall(['status_id' => $this->new->id, 'do_not_contact' => false])->assertOk();
        $this->assertFalse($this->customer->fresh()->do_not_contact);
    }

    public function test_blank_note_is_stored_as_null(): void
    {
        $this->recordCall(['status_id' => $this->new->id, 'note' => '   '])->assertOk();

        $this->assertNull(CallLog::firstOrFail()->note);
    }

    public function test_agent_cannot_record_a_call_for_someone_elses_customer(): void
    {
        $other = User::factory()->agent()->create();

        $this->recordCall(['status_id' => $this->interested->id], $other)->assertForbidden();

        $this->assertSame(0, CallLog::count());
        $this->assertSame($this->new->id, $this->customer->fresh()->status_id);
    }

    public function test_agent_cannot_record_a_call_for_an_unassigned_customer(): void
    {
        $free = Customer::factory()->create();

        $this->recordCall(['status_id' => $this->interested->id], null, $free)->assertForbidden();
    }

    public function test_admin_cannot_use_the_agent_call_endpoint(): void
    {
        $admin = User::factory()->admin()->create();

        $this->recordCall(['status_id' => $this->interested->id], $admin)->assertForbidden();
    }

    public function test_guest_is_rejected(): void
    {
        $this->postJson(route('agent.customers.call', $this->customer), ['status_id' => $this->new->id])->assertUnauthorized();
    }
}
