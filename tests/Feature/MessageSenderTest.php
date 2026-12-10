<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\MessageLog;
use App\Models\MessageTemplate;
use App\Models\User;
use App\Services\Messaging\MessageSender;
use App\Services\Messaging\TemplateRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MessageSenderTest extends TestCase
{
    use RefreshDatabase;

    private MessageSender $sender;

    /** مقدار Value که پاسخ ساختگی ملی‌پیامک برمی‌گرداند؛ در هر تست قابل تغییر است */
    private string $smsValue = '3498123456789012';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'messaging.sms.base_url' => 'https://sms.test/api/SendSMS',
            'messaging.sms.username' => 'u',
            'messaging.sms.password' => 'p',
            'messaging.sms.from' => '30001234',
            'messaging.shop_url' => 'https://shop.test',
        ]);

        $this->sender = app(MessageSender::class);

        Http::fake(['*SendSMS/SendSMS' => fn () => Http::response(['Value' => $this->smsValue, 'RetStatus' => 1, 'StrRetStatus' => 'Ok'])]);
    }

    private function sms(mixed $value = '3498123456789012'): void
    {
        $this->smsValue = (string) $value;
    }

    private function siteLink(): MessageTemplate
    {
        return MessageTemplate::create(['title' => 'لینک', 'body' => "سلام {name}\n{link}", 'purpose' => 'site_link']);
    }

    public function test_renderer_fills_name_first_name_and_link(): void
    {
        $customer = Customer::factory()->create(['first_name' => 'علی', 'last_name' => 'احمدی']);
        $renderer = new TemplateRenderer;

        $this->assertSame(
            'سلام علی احمدی | علی | https://shop.test',
            $renderer->render('سلام {name} | {first_name} | {link}', $customer)
        );
    }

    public function test_renderer_falls_back_when_the_name_is_missing(): void
    {
        $customer = Customer::factory()->create(['first_name' => null, 'last_name' => null]);

        $this->assertSame('سلام مشتری', (new TemplateRenderer)->render('سلام {name}', $customer));
    }

    public function test_successful_sms_is_logged_with_the_provider_reference(): void
    {
        $this->sms();
        $agent = User::factory()->agent()->create();
        $customer = Customer::factory()->create(['first_name' => 'علی', 'last_name' => 'احمدی', 'phone' => '09121234567']);
        $template = $this->siteLink();

        $outcome = $this->sender->send($customer, $agent, $template->body, ['sms'], $template);

        $this->assertFalse($outcome['blocked']);
        $this->assertTrue($outcome['results']['sms']['ok']);

        $log = MessageLog::firstOrFail();
        $this->assertSame('sms', $log->channel);
        $this->assertSame('sent', $log->status);
        $this->assertSame('3498123456789012', $log->provider_ref);
        $this->assertSame($agent->id, $log->user_id);
        $this->assertSame("سلام علی احمدی\nhttps://shop.test", $log->body);

        Http::assertSent(fn (Request $r) => str_contains($r->data()['text'], 'سلام علی احمدی'));
    }

    public function test_failed_sms_is_logged_with_a_readable_error(): void
    {
        $this->sms('2');
        $customer = Customer::factory()->create();

        $outcome = $this->sender->send($customer, null, 'سلام', ['sms']);

        $this->assertFalse($outcome['results']['sms']['ok']);

        $log = MessageLog::firstOrFail();
        $this->assertSame('failed', $log->status);
        $this->assertNull($log->user_id);
        $this->assertStringContainsString('اعتبار', (string) $log->error);
    }

    public function test_rubika_is_logged_as_not_connected_without_touching_the_network(): void
    {
        $customer = Customer::factory()->create();

        $outcome = $this->sender->send($customer, null, 'سلام', ['rubika']);

        $this->assertFalse($outcome['results']['rubika']['ok']);
        $this->assertSame('failed', MessageLog::firstOrFail()->status);
        Http::assertNothingSent();
        $this->assertSame(['sms'], $this->sender->availableChannelNames(), 'روبیکا در کانال‌های آماده نیست');
    }

    public function test_do_not_contact_customers_are_never_messaged(): void
    {
        $customer = Customer::factory()->create(['do_not_contact' => true]);

        $outcome = $this->sender->send($customer, null, 'سلام', ['sms']);

        $this->assertTrue($outcome['blocked']);
        $this->assertSame(0, MessageLog::count());
        Http::assertNothingSent();
    }

    public function test_site_link_send_clears_the_wants_link_tick_only_on_success(): void
    {
        $template = $this->siteLink();
        $ok = Customer::factory()->create(['wants_link' => true]);
        $failed = Customer::factory()->create(['wants_link' => true]);

        $this->sms();
        $this->sender->send($ok, null, $template->body, ['sms'], $template);
        $this->assertFalse($ok->fresh()->wants_link);

        $this->sms('2');
        $this->sender->send($failed, null, $template->body, ['sms'], $template);
        $this->assertTrue($failed->fresh()->wants_link, 'ارسال ناموفق تیک را برنمی‌دارد');
    }

    public function test_unknown_channel_names_are_ignored(): void
    {
        $customer = Customer::factory()->create();

        $outcome = $this->sender->send($customer, null, 'سلام', ['telegram']);

        $this->assertSame([], $outcome['results']);
        $this->assertSame(0, MessageLog::count());
    }
}
