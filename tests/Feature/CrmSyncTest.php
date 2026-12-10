<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Grade;
use App\Models\Status;
use App\Models\SyncRun;
use App\Models\User;
use App\Services\Crm\CrmApiException;
use App\Services\Crm\CustomerSyncService;
use App\Services\Crm\SyncAlreadyRunningException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CrmSyncTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, array<string, mixed>> */
    private array $crmCustomers = [];

    private int $tokenCounter = 0;

    /** @var array<int, int> کدهای خطایی که درخواست‌های بعدیِ مشتری‌ها یکی‌یکی برمی‌گردانند */
    private array $customersFailures = [];

    private ?int $customersAlwaysFail = null;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'crm.base_url' => 'https://crm.test/api/shop/v1',
            'crm.api_key' => 'dsk_test_key',
            'crm.request_delay_ms' => 0,
            'crm.page_size' => 200,
        ]);

        Cache::flush();
        $this->tokenCounter = 0;

        Status::create(['name' => 'جدید', 'color' => '#6366f1', 'is_default' => true]);

        $this->fakeCrm([
            $this->row(500, 'علی', 'احمدی', '09120000000', 3),
            $this->row(501, 'سارا', 'رضایی', '+989121111111', 1),
        ]);
    }

    /** @param array<int, array<string, mixed>> $customers */
    private function fakeCrm(array $customers): void
    {
        $this->crmCustomers = $customers;

        Http::fake([
            '*/auth/token' => function () {
                $this->tokenCounter++;

                return Http::response(['accessToken' => 'token-'.$this->tokenCounter, 'tokenType' => 'Bearer', 'expiresIn' => 86400]);
            },
            '*/grades*' => Http::response(['data' => [['id' => 1, 'title' => 'A+'], ['id' => 2, 'title' => 'A'], ['id' => 3, 'title' => 'B']]]),
            '*/customers*' => function (Request $request) {
                if ($this->customersAlwaysFail !== null) {
                    return Http::response(['message' => 'down'], $this->customersAlwaysFail);
                }

                if ($this->customersFailures !== []) {
                    return Http::response(['message' => 'fail'], array_shift($this->customersFailures));
                }

                parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
                $page = (int) ($query['page'] ?? 1);
                $size = (int) ($query['pageSize'] ?? 200);

                return Http::response([
                    'data' => array_slice($this->crmCustomers, ($page - 1) * $size, $size),
                    'meta' => ['page' => $page, 'total' => count($this->crmCustomers)],
                ]);
            },
        ]);
    }

    /** @return array<string, mixed> */
    private function row(int $id, ?string $first, ?string $last, mixed $phone, ?int $grade): array
    {
        // شکل واقعی پاسخ سی‌آرام (customerId، customerGradeId، accountingCode ...)
        return [
            'customerId' => $id,
            'firstName' => $first,
            'lastName' => $last,
            'phoneNumber' => $phone,
            'isActive' => true,
            'dateRegister' => '2026-01-02T10:11:12',
            'lastOnlineAt' => '2026-11-01T09:00:00',
            'accountingCode' => null,
            'customerType' => 1,
            'customerGradeId' => $grade,
            'statusConfirm' => 1,
            'cityId' => 0,
            'provinceId' => 0,
            'areaId' => 0,
        ];
    }

    private function sync(): SyncRun
    {
        return app(CustomerSyncService::class)->run(null, 'cli');
    }

    public function test_sync_creates_customers_and_grades(): void
    {
        $run = $this->sync();

        $this->assertSame(SyncRun::STATUS_SUCCESS, $run->status);
        $this->assertSame(2, $run->customers_seen);
        $this->assertSame(2, $run->customers_created);
        $this->assertSame(3, $run->grades_synced);
        $this->assertSame(3, Grade::count());

        $ali = Customer::where('external_id', 500)->firstOrFail();
        $this->assertSame('علی', $ali->first_name);
        $this->assertSame('09120000000', $ali->phone);
        $this->assertSame(3, $ali->grade_id);
        $this->assertSame(Customer::SOURCE_CRM, $ali->source);
        $this->assertSame(Status::defaultId(), $ali->status_id, 'مشتری تازه باید وضعیت پیش‌فرض بگیرد');

        // شماره‌ی +98 نرمال شده است
        $this->assertSame('09121111111', Customer::where('external_id', 501)->value('phone'));
    }

    public function test_grade_zero_means_no_grade_and_accounting_code_is_saved(): void
    {
        $this->fakeCrm([
            ['customerId' => 900, 'firstName' => 'الف', 'lastName' => 'ب', 'phoneNumber' => '09120000900', 'customerGradeId' => 0, 'accountingCode' => 'C-100'],
        ]);

        $this->sync();

        $customer = Customer::where('external_id', 900)->firstOrFail();
        $this->assertNull($customer->grade_id);
        $this->assertSame('C-100', $customer->accounting_ref);
    }

    public function test_documented_legacy_field_names_are_still_accepted(): void
    {
        $this->fakeCrm([
            ['userId' => 901, 'firstName' => 'قدیمی', 'lastName' => 'فرمت', 'phoneNumber' => '09120000901', 'customerGradeID' => 2],
        ]);

        $this->sync();

        $customer = Customer::where('external_id', 901)->firstOrFail();
        $this->assertSame(2, $customer->grade_id);
    }

    public function test_sync_never_overwrites_local_fields(): void
    {
        $agent = User::factory()->agent()->create();
        $status = Status::create(['name' => 'علاقه‌مند', 'color' => '#8b5cf6']);

        $customer = Customer::factory()->fromCrm(500)->create([
            'first_name' => 'قدیمی',
            'last_name' => 'قدیمی',
            'phone' => '09120000000',
            'grade_id' => 1,
            'status_id' => $status->id,
            'assigned_to' => $agent->id,
            'wants_visit' => true,
            'wants_link' => true,
            'do_not_contact' => true,
            'next_followup_at' => now()->addDay(),
        ]);

        $this->sync();
        $customer->refresh();

        // فیلدهای سینک‌شده آپدیت می‌شوند
        $this->assertSame('علی', $customer->first_name);
        $this->assertSame('احمدی', $customer->last_name);
        $this->assertSame(3, $customer->grade_id);

        // فیلدهای محلی دست‌نخورده می‌مانند
        $this->assertSame($status->id, $customer->status_id);
        $this->assertSame($agent->id, $customer->assigned_to);
        $this->assertTrue($customer->wants_visit);
        $this->assertTrue($customer->wants_link);
        $this->assertTrue($customer->do_not_contact);
        $this->assertNotNull($customer->next_followup_at);
    }

    public function test_second_sync_is_idempotent(): void
    {
        $this->sync();
        $run = $this->sync();

        $this->assertSame(2, Customer::count());
        $this->assertSame(0, $run->customers_created);
        $this->assertSame(0, $run->customers_updated);
    }

    public function test_invalid_phones_are_skipped_but_known_customers_stay(): void
    {
        $this->sync(); // علی و سارا ساخته می‌شوند

        $this->fakeCrm([
            $this->row(500, 'علی', 'احمدی', 'خراب', 3),        // موجود، شماره‌ی جدید نامعتبر
            $this->row(502, 'بی‌شماره', 'نمونه', null, null),   // جدید و بدون شماره
            $this->row(501, 'سارا', 'رضایی', '09121111111', 1),
        ]);

        $run = $this->sync();

        $this->assertSame(1, $run->skipped_invalid);
        $this->assertSame(0, $run->customers_created);
        $this->assertNull(Customer::where('external_id', 502)->first());
        $this->assertSame('09120000000', Customer::where('external_id', 500)->value('phone'), 'شماره‌ی قبلی نباید پاک شود');
        $this->assertFalse(Customer::where('external_id', 500)->value('missing_from_source'));
    }

    public function test_phone_owned_by_another_crm_customer_is_a_conflict(): void
    {
        $this->sync();

        $this->fakeCrm([
            $this->row(500, 'علی', 'احمدی', '09120000000', 3),
            $this->row(777, 'مزاحم', 'شماره', '09120000000', 1),
        ]);

        $run = $this->sync();

        $this->assertSame(1, $run->skipped_conflict);
        $this->assertNull(Customer::where('external_id', 777)->first());
        $this->assertSame(1, Customer::where('phone', '09120000000')->count());
    }

    public function test_manual_customer_with_same_phone_is_linked_not_duplicated(): void
    {
        $agent = User::factory()->agent()->create();
        $manual = Customer::factory()->create([
            'phone' => '09120000000',
            'source' => Customer::SOURCE_IMPORT,
            'assigned_to' => $agent->id,
        ]);

        $this->sync();
        $manual->refresh();

        $this->assertSame(500, $manual->external_id);
        $this->assertSame($agent->id, $manual->assigned_to, 'کارشناس نباید پاک شود');
        $this->assertSame(Customer::SOURCE_IMPORT, $manual->source);
        $this->assertSame(1, Customer::where('phone', '09120000000')->count());
    }

    public function test_customers_missing_from_crm_are_flagged_and_restored(): void
    {
        $this->sync();

        $this->fakeCrm([$this->row(500, 'علی', 'احمدی', '09120000000', 3)]);
        $run = $this->sync();

        $this->assertSame(1, $run->marked_missing);
        $this->assertTrue((bool) Customer::where('external_id', 501)->value('missing_from_source'));
        $this->assertSame(2, Customer::count(), 'مشتری حذف نمی‌شود، فقط علامت می‌خورد');

        $this->fakeCrm([
            $this->row(500, 'علی', 'احمدی', '09120000000', 3),
            $this->row(501, 'سارا', 'رضایی', '09121111111', 1),
        ]);
        $this->sync();

        $this->assertFalse((bool) Customer::where('external_id', 501)->value('missing_from_source'));
    }

    public function test_empty_crm_response_does_not_flag_everyone_missing(): void
    {
        $this->sync();

        $this->fakeCrm([]);
        $run = $this->sync();

        $this->assertSame(0, $run->marked_missing);
        $this->assertSame(0, Customer::where('missing_from_source', true)->count());
    }

    public function test_sync_follows_pagination(): void
    {
        config(['crm.page_size' => 2]);

        $this->fakeCrm([
            $this->row(1, 'الف', 'یک', '09120000001', 1),
            $this->row(2, 'ب', 'دو', '09120000002', 1),
            $this->row(3, 'ج', 'سه', '09120000003', 1),
        ]);

        $run = $this->sync();

        $this->assertSame(3, $run->customers_created);
        $this->assertSame(3, Customer::count());
    }

    public function test_token_is_reused_between_runs(): void
    {
        $this->sync();
        $this->sync();

        $tokenRequests = Http::recorded(fn (Request $r) => str_contains($r->url(), 'auth/token'))->count();

        $this->assertSame(1, $tokenRequests, 'توکن باید از کش استفاده شود تا توکن قبلی باطل نشود');
    }

    public function test_expired_token_is_refreshed_once_after_401(): void
    {
        $this->customersFailures = [401];

        $run = $this->sync();

        $this->assertSame(SyncRun::STATUS_SUCCESS, $run->status);
        $this->assertSame(2, $run->customers_created);
        $this->assertSame(2, $this->tokenCounter, 'یک توکن اول + یک تمدید بعد از ۴۰۱');
    }

    public function test_api_failure_marks_run_failed_and_keeps_data(): void
    {
        $this->sync();

        $this->customersAlwaysFail = 500;

        try {
            $this->sync();
            $this->fail('باید CrmApiException پرتاب می‌شد');
        } catch (CrmApiException) {
            // انتظار می‌رفت
        }

        $run = SyncRun::latest('id')->first();
        $this->assertSame(SyncRun::STATUS_FAILED, $run->status);
        $this->assertNotEmpty($run->error);
        $this->assertStringNotContainsString('dsk_test_key', (string) $run->error, 'کلید API نباید در خطا درز کند');
        $this->assertSame(2, Customer::count());
    }

    public function test_missing_api_key_fails_with_clear_error(): void
    {
        config(['crm.api_key' => null]);
        Cache::flush();

        $this->expectException(CrmApiException::class);
        $this->sync();
    }

    public function test_concurrent_sync_is_blocked(): void
    {
        $lock = Cache::lock('crm.sync', 60);
        $this->assertTrue($lock->get());

        try {
            $this->expectException(SyncAlreadyRunningException::class);
            $this->sync();
        } finally {
            $lock->release();
        }
    }

    public function test_admin_can_trigger_sync_over_http_and_agent_cannot(): void
    {
        $admin = User::factory()->admin()->create();
        $agent = User::factory()->agent()->create();

        $this->actingAs($agent)->postJson(route('admin.imports.sync'))->assertForbidden();

        $this->actingAs($admin)
            ->postJson(route('admin.imports.sync'))
            ->assertOk()
            ->assertJson(['ok' => true])
            ->assertJsonPath('data.customers_created', 2);
    }

    public function test_http_sync_reports_clean_error_when_crm_is_down(): void
    {
        $admin = User::factory()->admin()->create();
        $this->customersAlwaysFail = 500;

        $this->actingAs($admin)
            ->postJson(route('admin.imports.sync'))
            ->assertStatus(502)
            ->assertJson(['ok' => false]);
    }
}
