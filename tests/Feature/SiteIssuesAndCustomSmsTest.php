<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerSiteIssue;
use App\Models\MessageLog;
use App\Models\TargetSite;
use App\Models\User;
use App\Services\Messaging\MessageChannel;
use App\Services\Messaging\MessageSender;
use App\Services\Messaging\ChannelResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class SiteIssuesAndCustomSmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Artisan::call('migrate');

        $fakeSmsChannel = new class implements MessageChannel {
            public function name(): string { return 'sms'; }
            public function isAvailable(): bool { return true; }
            public function send(string $phone, string $body): ChannelResult {
                return ChannelResult::sent('ref-123');
            }
        };

        $fakeRubikaChannel = new class implements MessageChannel {
            public function name(): string { return 'rubika'; }
            public function isAvailable(): bool { return false; }
            public function send(string $phone, string $body): ChannelResult {
                return ChannelResult::sent('unused');
            }
        };

        $this->app->instance(
            \App\Services\Messaging\MelipayamakSmsChannel::class,
            $fakeSmsChannel
        );

        $this->app->instance(
            \App\Services\Messaging\RubikaChannel::class,
            $fakeRubikaChannel
        );
    }

    public function test_agent_can_send_custom_sms_and_only_sees_own_message_logs(): void
    {
        $agent1 = User::factory()->agent()->create();
        $agent2 = User::factory()->agent()->create();
        $c1 = Customer::factory()->create(['assigned_to' => $agent1->id, 'first_name' => 'Ø¹Ù„ÛŒ', 'last_name' => 'Ø§Ø­Ù…Ø¯ÛŒ', 'phone' => '09120001111']);
        $c2 = Customer::factory()->create(['assigned_to' => $agent2->id, 'first_name' => 'Ø³Ø§Ø±Ø§', 'last_name' => 'Ø±Ø¶Ø§ÛŒÛŒ', 'phone' => '09120002222']);

        MessageLog::create([
            'customer_id' => $c2->id,
            'user_id' => $agent2->id,
            'channel' => 'sms',
            'body' => 'Ù¾ÛŒØ§Ù… Ú©Ø§Ø±Ø´Ù†Ø§Ø³ Ø¯ÙˆÙ…',
            'status' => MessageLog::STATUS_SENT,
        ]);

        $this->actingAs($agent1)
            ->postJson(route('agent.customers.custom_sms', $c1), ['message' => 'Ø³Ù„Ø§Ù… {name}ØŒ Ø³ÙØ§Ø±Ø´ Ø´Ù…Ø§ Ø«Ø¨Øª Ø´Ø¯'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('message_logs', [
            'customer_id' => $c1->id,
            'user_id' => $agent1->id,
            'body' => 'Ø³Ù„Ø§Ù… Ø¹Ù„ÛŒ Ø§Ø­Ù…Ø¯ÛŒØŒ Ø³ÙØ§Ø±Ø´ Ø´Ù…Ø§ Ø«Ø¨Øª Ø´Ø¯',
            'status' => MessageLog::STATUS_SENT,
        ]);

        $response = $this->actingAs($agent1)->get(route('agent.messages.logs'))->assertOk();
        $response->assertSee('Ø³Ù„Ø§Ù… Ø¹Ù„ÛŒ Ø§Ø­Ù…Ø¯ÛŒØŒ Ø³ÙØ§Ø±Ø´ Ø´Ù…Ø§ Ø«Ø¨Øª Ø´Ø¯');
        $response->assertDontSee('Ù¾ÛŒØ§Ù… Ú©Ø§Ø±Ø´Ù†Ø§Ø³ Ø¯ÙˆÙ…');
    }

    public function test_site_issue_hides_phone_in_agent_list_searches_all_fields_and_admin_manages_sites(): void
    {
        $admin = User::factory()->admin()->create();
        $agent = User::factory()->agent()->create();
        $customer = Customer::factory()->create([
            'assigned_to' => $agent->id,
            'first_name' => 'Ø­Ø³ÛŒÙ†',
            'last_name' => 'Ù…ÙˆØ³ÙˆÛŒ',
            'phone' => '09129998877',
            'accounting_ref' => 'ACC-7788',
        ]);

        $defaultSite = TargetSite::where('url', 'https://ghamami24.ir')->firstOrFail();

        $res = $this->actingAs($agent)->get(route('agent.issues', ['q' => '09129998877']))->assertOk();
        $res->assertSee('Ø­Ø³ÛŒÙ† Ù…ÙˆØ³ÙˆÛŒ');
        $html = $res->getContent();
        preg_match_all('/<tbody\b[^>]*>(.*?)<\/tbody>/is', $html, $tableMatches);
        $this->assertNotEmpty($tableMatches[1], 'Customer table body was not found.');
        $this->assertStringNotContainsString('09129998877', implode("
", $tableMatches[1]));

        $this->actingAs($agent)
            ->postJson(route('agent.issues.store'), [
                'customer_ids' => [$customer->id],
                'target_site_id' => $defaultSite->id,
                'description' => 'Ø®Ø·Ø§ Ø¯Ø± Ø«Ø¨Øª Ø³Ø¨Ø¯ Ø®Ø±ÛŒØ¯',
            ])
            ->assertCreated()
            ->assertJson(['ok' => true]);

        $issue = CustomerSiteIssue::firstOrFail();
        $this->assertSame('open', $issue->status);
        $this->assertSame('https://ghamami24.ir', $issue->site_url_snapshot);

        // Ù…Ø¯ÛŒØ± Ø³Ø§ÛŒØª Ø¬Ø¯ÛŒØ¯ Ø§Ø¶Ø§ÙÙ‡ Ù…ÛŒâ€ŒÚ©Ù†Ø¯ Ùˆ Ø§Ø±Ø¬Ø§Ø¹ Ø±Ø§ Ø¨Ø±Ø±Ø³ÛŒ Ù…ÛŒâ€ŒÚ©Ù†Ø¯
        $this->actingAs($admin)
            ->postJson(route('admin.issues.sites.store'), [
                'title' => 'Ù¾Ù†Ù„ Ù‡Ù…Ú©Ø§Ø±Ø§Ù†',
                'url' => 'https://partner.ghamami24.ir',
                'is_active' => true,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('target_sites', ['url' => 'https://partner.ghamami24.ir']);

        $this->actingAs($admin)
            ->putJson(route('admin.issues.update', $issue), [
                'status' => 'resolved',
                'admin_note' => 'Ù…Ø´Ú©Ù„ Ø¯Ø±Ú¯Ø§Ù‡ Ø¨Ø±Ø·Ø±Ù Ø´Ø¯',
            ])
            ->assertOk();

        $this->assertSame('resolved', $issue->fresh()->status);
        $this->assertSame('Ù…Ø´Ú©Ù„ Ø¯Ø±Ú¯Ø§Ù‡ Ø¨Ø±Ø·Ø±Ù Ø´Ø¯', $issue->fresh()->admin_note);
    }

    public function test_sidebar_renders_accordion_structure_for_admin_and_agent(): void
    {
        $admin = User::factory()->admin()->create();
        $agent = User::factory()->agent()->create();

        $adminHtml = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('مدیریت مشتری', $adminHtml);
        $this->assertStringContainsString('ابزار', $adminHtml);
        $this->assertStringContainsString('مدیریت', $adminHtml);
        $this->assertStringContainsString('لاگ‌ها', $adminHtml);

        $agentHtml = $this->actingAs($agent)->get(route('agent.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('داشبورد', $agentHtml);
        $this->assertStringContainsString('مدیریت مشتری', $agentHtml);
        $this->assertStringContainsString('گزارش مشکل مشتری', $agentHtml);
    }
}
