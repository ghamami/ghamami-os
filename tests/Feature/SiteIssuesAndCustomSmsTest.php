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

        $fakeChannel = new class implements MessageChannel {
            public function name(): string { return 'sms'; }
            public function isAvailable(): bool { return true; }
            public function send(string $phone, string $body): ChannelResult { return ChannelResult::sent('ref-123'); }
        };

        $this->app->bind(MessageSender::class, function ($app) use ($fakeChannel) {
            $sender = new MessageSender($app->make(\App\Services\Messaging\TemplateRenderer::class));
            return new class($app->make(\App\Services\Messaging\TemplateRenderer::class), $fakeChannel) {
                public function __construct(
                    private readonly \App\Services\Messaging\TemplateRenderer $renderer,
                    private readonly MessageChannel $ch,
                ) {}
                public function channels(): array { return ['sms' => $this->ch]; }
                public function availableChannelNames(): array { return ['sms']; }
                public function send($customer, $by, $templateBody, $channelNames, $template = null, $targetSiteId = null): array {
                    if ($customer->do_not_contact) return ['blocked' => true, 'results' => []];
                    $siteUrl = $targetSiteId ? \App\Models\TargetSite::whereKey($targetSiteId)->value('url') : null;
                    $body = $this->renderer->render($templateBody, $customer, $siteUrl);
                    $log = MessageLog::create([
                        'customer_id' => $customer->id,
                        'user_id' => $by?->id,
                        'template_id' => $template?->id,
                        'target_site_id' => $targetSiteId,
                        'channel' => 'sms',
                        'body' => $body,
                        'status' => MessageLog::STATUS_SENT,
                        'provider_ref' => 'ref-123',
                    ]);
                    return ['blocked' => false, 'results' => ['sms' => ['ok' => true, 'message' => '']]];
                }
            };
        });
    }

    public function test_agent_can_send_custom_sms_and_only_sees_own_message_logs(): void
    {
        $agent1 = User::factory()->agent()->create();
        $agent2 = User::factory()->agent()->create();
        $c1 = Customer::factory()->create(['assigned_to' => $agent1->id, 'first_name' => 'علی', 'last_name' => 'احمدی', 'phone' => '09120001111']);
        $c2 = Customer::factory()->create(['assigned_to' => $agent2->id, 'first_name' => 'سارا', 'last_name' => 'رضایی', 'phone' => '09120002222']);

        MessageLog::create([
            'customer_id' => $c2->id,
            'user_id' => $agent2->id,
            'channel' => 'sms',
            'body' => 'پیام کارشناس دوم',
            'status' => MessageLog::STATUS_SENT,
        ]);

        $this->actingAs($agent1)
            ->postJson(route('agent.customers.custom_sms', $c1), ['message' => 'سلام {name}، سفارش شما ثبت شد'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('message_logs', [
            'customer_id' => $c1->id,
            'user_id' => $agent1->id,
            'body' => 'سلام علی احمدی، سفارش شما ثبت شد',
            'status' => MessageLog::STATUS_SENT,
        ]);

        $response = $this->actingAs($agent1)->get(route('agent.messages.logs'))->assertOk();
        $response->assertSee('سلام علی احمدی، سفارش شما ثبت شد');
        $response->assertDontSee('پیام کارشناس دوم');
    }

    public function test_site_issue_hides_phone_in_agent_list_searches_all_fields_and_admin_manages_sites(): void
    {
        $admin = User::factory()->admin()->create();
        $agent = User::factory()->agent()->create();
        $customer = Customer::factory()->create([
            'assigned_to' => $agent->id,
            'first_name' => 'حسین',
            'last_name' => 'موسوی',
            'phone' => '09129998877',
            'accounting_ref' => 'ACC-7788',
        ]);

        $defaultSite = TargetSite::where('url', 'https://ghamami24.ir')->firstOrFail();

        $res = $this->actingAs($agent)->get(route('agent.issues', ['q' => '09129998877']))->assertOk();
        $res->assertSee('حسین موسوی');
        $res->assertDontSee('09129998877');

        $this->actingAs($agent)
            ->postJson(route('agent.issues.store'), [
                'customer_ids' => [$customer->id],
                'target_site_id' => $defaultSite->id,
                'description' => 'خطا در ثبت سبد خرید',
            ])
            ->assertCreated()
            ->assertJson(['ok' => true]);

        $issue = CustomerSiteIssue::firstOrFail();
        $this->assertSame('open', $issue->status);
        $this->assertSame('https://ghamami24.ir', $issue->site_url_snapshot);

        // مدیر سایت جدید اضافه می‌کند و ارجاع را بررسی می‌کند
        $this->actingAs($admin)
            ->postJson(route('admin.issues.sites.store'), [
                'title' => 'پنل همکاران',
                'url' => 'https://partner.ghamami24.ir',
                'is_active' => true,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('target_sites', ['url' => 'https://partner.ghamami24.ir']);

        $this->actingAs($admin)
            ->putJson(route('admin.issues.update', $issue), [
                'status' => 'resolved',
                'admin_note' => 'مشکل درگاه برطرف شد',
            ])
            ->assertOk();

        $this->assertSame('resolved', $issue->fresh()->status);
        $this->assertSame('مشکل درگاه برطرف شد', $issue->fresh()->admin_note);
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
