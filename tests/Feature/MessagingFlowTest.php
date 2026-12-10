<?php

namespace Tests\Feature;

use App\Jobs\SendMessageJob;
use App\Models\Customer;
use App\Models\MessageLog;
use App\Models\MessageTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class MessagingFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    private MessageTemplate $template;

    private string $smsValue = '3498123456789012';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config([
            'messaging.sms.base_url' => 'https://sms.test/api/SendSMS',
            'messaging.sms.username' => 'u',
            'messaging.sms.password' => 'p',
            'messaging.sms.from' => '30001234',
            'messaging.shop_url' => 'https://shop.test',
            'messaging.batch_max' => 3,
        ]);

        $this->agent = User::factory()->agent()->create();
        $this->template = MessageTemplate::create(['title' => 'لینک', 'body' => "سلام {name}\n{link}", 'purpose' => 'site_link']);

        Http::fake(['*SendSMS/SendSMS' => fn () => Http::response(['Value' => $this->smsValue, 'RetStatus' => 1, 'StrRetStatus' => 'Ok'])]);
    }

    private function mine(array $attributes = []): Customer
    {
        return Customer::factory()->create($attributes + ['assigned_to' => $this->agent->id]);
    }

    // ───────────── ارسال به یک مشتری ─────────────

    public function test_agent_sends_the_site_link_to_their_customer(): void
    {
        $customer = $this->mine(['wants_link' => true]);

        $this->actingAs($this->agent)
            ->postJson(route('agent.customers.message', $customer))
            ->assertOk()
            ->assertJson(['ok' => true])
            ->assertJsonPath('data.results.sms.ok', true)
            ->assertJsonPath('data.customer.wants_link', false)
            ->assertJsonPath('data.messages.0.status', 'sent');

        $this->assertSame(1, MessageLog::where('customer_id', $customer->id)->where('status', 'sent')->count());
    }

    public function test_a_specific_template_can_be_chosen(): void
    {
        $other = MessageTemplate::create(['title' => 'پیگیری', 'body' => 'پیگیری سفارش {first_name}']);
        $customer = $this->mine(['first_name' => 'سارا']);

        $this->actingAs($this->agent)
            ->postJson(route('agent.customers.message', $customer), ['template_id' => $other->id])
            ->assertOk();

        $this->assertSame('پیگیری سفارش سارا', MessageLog::firstOrFail()->body);
    }

    public function test_sending_is_forbidden_for_customers_the_agent_does_not_own(): void
    {
        $theirs = Customer::factory()->create(['assigned_to' => User::factory()->agent()->create()->id]);
        $free = Customer::factory()->create();

        $this->actingAs($this->agent)->postJson(route('agent.customers.message', $theirs))->assertForbidden();
        $this->actingAs($this->agent)->postJson(route('agent.customers.message', $free))->assertForbidden();

        $this->assertSame(0, MessageLog::count());
    }

    public function test_do_not_contact_customer_is_rejected(): void
    {
        $customer = $this->mine(['do_not_contact' => true]);

        $this->actingAs($this->agent)->postJson(route('agent.customers.message', $customer))->assertStatus(422);

        $this->assertSame(0, MessageLog::count());
    }

    public function test_missing_template_or_channel_gives_a_clear_error(): void
    {
        $customer = $this->mine();

        config(['messaging.sms.username' => null]);
        $this->actingAs($this->agent)->postJson(route('agent.customers.message', $customer))->assertStatus(422);

        config(['messaging.sms.username' => 'u']);
        $this->template->delete();
        $this->actingAs($this->agent)->postJson(route('agent.customers.message', $customer))->assertStatus(422);
    }

    public function test_provider_failure_is_reported_and_logged(): void
    {
        $this->smsValue = '2';
        $customer = $this->mine(['wants_link' => true]);

        $this->actingAs($this->agent)
            ->postJson(route('agent.customers.message', $customer))
            ->assertStatus(502)
            ->assertJson(['ok' => false]);

        $this->assertSame('failed', MessageLog::firstOrFail()->status);
        $this->assertTrue($customer->fresh()->wants_link);
    }

    public function test_admin_cannot_use_the_agent_message_endpoint(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->postJson(route('agent.customers.message', $this->mine()))
            ->assertForbidden();
    }

    public function test_call_drawer_data_includes_recent_messages(): void
    {
        $customer = $this->mine();
        MessageLog::create(['customer_id' => $customer->id, 'channel' => 'sms', 'body' => 'x', 'status' => 'sent']);

        $this->actingAs($this->agent)
            ->getJson(route('agent.customers.show', $customer))
            ->assertOk()
            ->assertJsonPath('data.messages.0.channel', 'sms');
    }

    // ───────────── ارسال گروهی ─────────────

    public function test_bulk_send_queues_one_job_per_eligible_customer(): void
    {
        Queue::fake();

        $a = $this->mine();
        $b = $this->mine();
        $dnc = $this->mine(['do_not_contact' => true]);
        $foreign = Customer::factory()->create(['assigned_to' => User::factory()->agent()->create()->id]);

        $this->actingAs($this->agent)
            ->postJson(route('agent.bulk.send'), ['ids' => [$a->id, $b->id, $dnc->id], 'template_id' => $this->template->id])
            ->assertOk()
            ->assertJsonPath('data.queued', 2)
            ->assertJsonPath('data.skipped', 1);

        Queue::assertPushed(SendMessageJob::class, 2);

        $this->actingAs($this->agent)
            ->postJson(route('agent.bulk.send'), ['ids' => [$foreign->id], 'template_id' => $this->template->id])
            ->assertStatus(422);
    }

    public function test_bulk_send_runs_jobs_and_writes_logs_with_the_sync_queue(): void
    {
        $a = $this->mine();
        $b = $this->mine();

        $this->actingAs($this->agent)
            ->postJson(route('agent.bulk.send'), ['ids' => [$a->id, $b->id], 'template_id' => $this->template->id])
            ->assertOk();

        $this->assertSame(2, MessageLog::where('status', 'sent')->where('user_id', $this->agent->id)->count());
    }

    public function test_bulk_batch_size_is_limited(): void
    {
        $ids = Customer::factory()->count(4)->create(['assigned_to' => $this->agent->id])->pluck('id')->all();

        $this->actingAs($this->agent)
            ->postJson(route('agent.bulk.send'), ['ids' => $ids, 'template_id' => $this->template->id])
            ->assertStatus(422);
    }

    public function test_links_go_only_to_ticked_customers_and_clear_the_tick(): void
    {
        $ticked = $this->mine(['wants_link' => true]);
        $plain = $this->mine();
        $dnc = $this->mine(['wants_link' => true, 'do_not_contact' => true]);
        $foreign = Customer::factory()->create(['wants_link' => true, 'assigned_to' => User::factory()->agent()->create()->id]);

        $this->actingAs($this->agent)
            ->postJson(route('agent.bulk.links'))
            ->assertOk()
            ->assertJsonPath('data.queued', 1);

        $this->assertFalse($ticked->fresh()->wants_link);
        $this->assertTrue($dnc->fresh()->wants_link);
        $this->assertTrue($foreign->fresh()->wants_link);
        $this->assertSame(1, MessageLog::count());
        $this->assertSame($ticked->id, MessageLog::first()->customer_id);
        $this->assertFalse($plain->fresh()->wants_link);
    }

    public function test_links_endpoint_with_nobody_ticked_returns_an_error(): void
    {
        $this->mine();

        $this->actingAs($this->agent)->postJson(route('agent.bulk.links'))->assertStatus(422);
    }

    public function test_bulk_page_lists_only_my_messageable_customers(): void
    {
        $mine = $this->mine(['wants_link' => true]);
        $this->mine(['do_not_contact' => true]);
        Customer::factory()->create(['assigned_to' => User::factory()->agent()->create()->id]);

        $response = $this->actingAs($this->agent)->get(route('agent.bulk'))->assertOk();

        $this->assertSame([$mine->id], collect($response->viewData('rows'))->pluck('id')->all());
        $this->assertSame(1, $response->viewData('linkCount'));
    }

    public function test_bulk_page_link_filter(): void
    {
        $ticked = $this->mine(['wants_link' => true]);
        $this->mine();

        $rows = $this->actingAs($this->agent)->get(route('agent.bulk', ['link' => 1]))->assertOk()->viewData('rows');

        $this->assertSame([$ticked->id], collect($rows)->pluck('id')->all());
    }

    public function test_admin_cannot_open_the_agent_bulk_page(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('agent.bulk'))->assertForbidden();
    }
}
