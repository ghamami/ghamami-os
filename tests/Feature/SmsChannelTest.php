<?php

namespace Tests\Feature;

use App\Services\Messaging\MelipayamakSmsChannel;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SmsChannelTest extends TestCase
{
    private MelipayamakSmsChannel $sms;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'messaging.sms.base_url' => 'https://sms.test/api/SendSMS',
            'messaging.sms.username' => 'demo-user',
            'messaging.sms.password' => 'demo-api-key',
            'messaging.sms.from' => '30001234',
            'messaging.sms.unsubscribe_suffix' => 'لغو11',
        ]);

        $this->sms = new MelipayamakSmsChannel;
    }

    private function fakeSend(mixed $value, int $retStatus = 1, int $http = 200): void
    {
        Http::fake(['*SendSMS/SendSMS' => Http::response(['Value' => (string) $value, 'RetStatus' => $retStatus, 'StrRetStatus' => 'Ok'], $http)]);
    }

    public function test_it_reports_unavailable_without_configuration_and_sends_nothing(): void
    {
        Http::fake();
        config(['messaging.sms.username' => null]);

        $result = $this->sms->send('09121234567', 'سلام');

        $this->assertFalse($this->sms->isAvailable());
        $this->assertFalse($result->ok);
        $this->assertStringContainsString('پیکربندی', $result->message);
        Http::assertNothingSent();
    }

    public function test_successful_send_returns_the_provider_reference_and_posts_the_right_form(): void
    {
        $this->fakeSend('3498123456789012');

        $result = $this->sms->send('09121234567', 'سلام');

        $this->assertTrue($result->ok);
        $this->assertSame('3498123456789012', $result->ref);

        Http::assertSent(function (Request $request) {
            $data = $request->data();

            return $request->url() === 'https://sms.test/api/SendSMS/SendSMS'
                && $request->method() === 'POST'
                && $data['username'] === 'demo-user'
                && $data['password'] === 'demo-api-key'
                && $data['to'] === '09121234567'
                && $data['from'] === '30001234'
                && str_ends_with($data['text'], 'لغو11');
        });
    }

    public function test_unsubscribe_suffix_is_added_once_and_can_be_disabled(): void
    {
        $this->assertSame("سلام\nلغو11", $this->sms->withUnsubscribe('سلام'));
        $this->assertSame("سلام\nلغو11", $this->sms->withUnsubscribe("سلام\nلغو11"), 'دوبار اضافه نمی‌شود');

        config(['messaging.sms.unsubscribe_suffix' => '']);
        $this->assertSame('سلام', $this->sms->withUnsubscribe('سلام'));
    }

    #[DataProvider('errorCodes')]
    public function test_provider_error_codes_become_clear_persian_messages(string $code, string $expected): void
    {
        $this->fakeSend($code);

        $result = $this->sms->send('09121234567', 'سلام');

        $this->assertFalse($result->ok);
        $this->assertStringContainsString($expected, $result->message);
    }

    public static function errorCodes(): array
    {
        return [
            'اعتبار' => ['2', 'اعتبار'],
            'خط فرستنده' => ['5', 'فرستنده'],
            'لینک' => ['14', 'لینک'],
            'لغو۱۱' => ['15', 'لغو11'],
            'شماره نامعتبر' => ['18', 'نامعتبر'],
            'لیست سیاه' => ['35', 'لیست سیاه'],
            'آی‌پی مجاز' => ['109', 'آی‌پی'],
            'فقط کلید API' => ['110', 'کلید API'],
            'رمز اشتباه' => ['0', 'رمز'],
        ];
    }

    public function test_unknown_code_is_reported_with_the_code(): void
    {
        $this->fakeSend('77');

        $result = $this->sms->send('09121234567', 'سلام');

        $this->assertFalse($result->ok);
        $this->assertStringContainsString('77', $result->message);
    }

    public function test_http_error_from_the_provider_is_handled(): void
    {
        $this->fakeSend('3498123456789012', 1, 500);

        $result = $this->sms->send('09121234567', 'سلام');

        $this->assertFalse($result->ok);
        $this->assertStringContainsString('500', $result->message);
    }

    public function test_connection_failure_is_handled(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $result = $this->sms->send('09121234567', 'سلام');

        $this->assertFalse($result->ok);
        $this->assertStringContainsString('اتصال', $result->message);
    }

    public function test_credit_check_returns_the_balance(): void
    {
        Http::fake(['*GetCredit' => Http::response(['Value' => '1520', 'RetStatus' => 1, 'StrRetStatus' => 'Ok'])]);

        $result = $this->sms->credit();

        $this->assertTrue($result->ok);
        $this->assertSame('1520', $result->ref);
    }

    public function test_credit_check_reports_access_errors(): void
    {
        Http::fake(['*GetCredit' => Http::response(['Value' => '110-', 'RetStatus' => 1, 'StrRetStatus' => 'Ok'])]);

        $result = $this->sms->credit();

        $this->assertFalse($result->ok);
        $this->assertStringContainsString('کلید API', $result->message);
    }
}
