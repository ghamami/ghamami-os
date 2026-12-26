<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Proforma;
use App\Models\ProformaNotification;
use App\Services\AppSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SekanPreInvoiceApiTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/integrations/sekan/pre-invoices';

    private const TOKEN = 'test-only-sekan-api-token';

    protected function setUp(): void
    {
        parent::setUp();

        AppSettings::clearCache();
        config([
            'sekan.api_token' => self::TOKEN,
            'proformas.sms_enabled' => false,
            'proformas.sms_test_mode' => true,
            'proformas.sms_test_numbers' => '',
        ]);
        Http::fake();
        Queue::fake();
    }

    public function test_it_creates_a_proforma_and_all_source_items_with_existing_lifecycle(): void
    {
        $customer = $this->customer();
        $payload = $this->payload();

        $this->postJson(self::ENDPOINT, $payload, ['Authorization' => 'Bearer '.self::TOKEN])
            ->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.external_id', 'sekan-1405-98421')
            ->assertJsonPath('data.duplicate', false);

        $proforma = Proforma::query()->where('external_id', 'sekan-1405-98421')->firstOrFail();
        $this->assertSame(Proforma::SOURCE_SEKAN, $proforma->source);
        $this->assertSame($customer->id, $proforma->customer_id);
        $this->assertSame($customer->phone, $proforma->customer_mobile);
        $this->assertSame('1405123.5', $proforma->number);
        $this->assertSame('98765432101234567', (string) DB::table('proformas')
            ->where('id', $proforma->id)
            ->value('total_before_discount'));
        $this->assertSame('2026-05-08', $proforma->registered_at->format('Y-m-d'));
        $this->assertSame(1, $proforma->items()->count());
        $this->assertSame('882001', (string) $proforma->items()->firstOrFail()->getRawOriginal('sekan_line_id'));
        $this->assertSame('98765432101234567', (string) $proforma->items()->firstOrFail()->getRawOriginal('unit_price'));
        $this->assertSame(
            '98765432101234567',
            (string) $proforma->items()->firstOrFail()->getRawOriginal('line_total'),
        );

        // The normal Proforma lifecycle remains active, but CRM settings keep SMS disabled.
        $this->assertDatabaseCount('proforma_delivery_tokens', 1);
        $this->assertDatabaseHas('proforma_notifications', [
            'proforma_id' => $proforma->id,
            'type' => 'proforma_registered',
            'status' => ProformaNotification::STATUS_SKIPPED,
            'error_code' => 'sms_disabled',
        ]);
        $this->assertDatabaseCount('customers', 1);
        Http::assertNothingSent();
        Queue::assertNothingPushed();
    }

    public function test_seen_at_is_used_as_registered_at_for_sekan_preinvoice(): void
    {
        $this->customer();

        $payload = $this->payload();
        $payload['seen_at'] = '2026-05-08T08:30:45.123Z';

        $this->postJson(self::ENDPOINT, $payload, ['Authorization' => 'Bearer '.self::TOKEN])
            ->assertCreated();

        $proforma = Proforma::query()
            ->where('external_id', 'sekan-1405-98421')
            ->firstOrFail();

        $this->assertSame(
            '2026-05-08 08:30:45',
            $proforma->registered_at->copy()->utc()->format('Y-m-d H:i:s'),
        );
    }

    public function test_seen_at_is_preserved_on_retry_and_changed_timestamp_returns_conflict(): void
    {
        $this->customer();

        $payload = $this->payload();
        $payload['seen_at'] = '2026-05-08T08:30:45.123Z';

        $this->postJson(self::ENDPOINT, $payload, ['Authorization' => 'Bearer '.self::TOKEN])
            ->assertCreated();

        $originalRegisteredAt = DB::table('proformas')
            ->where('external_id', 'sekan-1405-98421')
            ->value('registered_at');

        $this->postJson(self::ENDPOINT, $payload, ['Authorization' => 'Bearer '.self::TOKEN])
            ->assertOk()
            ->assertJsonPath('data.duplicate', true);

        $changed = $payload;
        $changed['seen_at'] = '2026-05-08T08:31:45.123Z';

        $this->postJson(self::ENDPOINT, $changed, ['Authorization' => 'Bearer '.self::TOKEN])
            ->assertStatus(409);

        $this->assertSame(
            $originalRegisteredAt,
            DB::table('proformas')
                ->where('external_id', 'sekan-1405-98421')
                ->value('registered_at'),
        );
    }

    public function test_invalid_seen_at_is_rejected_before_writes(): void
    {
        $this->customer();

        $payload = $this->payload();
        $payload['seen_at'] = '2026-02-31T08:30:45.000Z';

        $response = $this->postJson(
            self::ENDPOINT,
            $payload,
            ['Authorization' => 'Bearer '.self::TOKEN],
        )->assertUnprocessable();

        $this->assertArrayHasKey('seen_at', $response->json('data.errors'));
        $this->assertDatabaseCount('proformas', 0);
        $this->assertDatabaseCount('proforma_items', 0);
    }
    public function test_endpoint_requires_the_sekan_bearer_token(): void
    {
        $this->postJson(self::ENDPOINT, $this->payload())
            ->assertUnauthorized()
            ->assertJsonPath('ok', false);

        $this->assertDatabaseCount('proformas', 0);
    }

    public function test_equivalent_retry_returns_duplicate_without_updates_or_extra_side_effects(): void
    {
        $this->customer();
        $payload = $this->payload();

        $this->postJson(self::ENDPOINT, $payload, ['Authorization' => 'Bearer '.self::TOKEN])->assertCreated();
        $proforma = Proforma::query()->where('external_id', 'sekan-1405-98421')->firstOrFail();
        $createdAt = $proforma->created_at;
        $equivalent = $payload;
        $equivalent['PreFactor']['ShFactor'] = 1405123.5;
        $equivalent['items'][0]['ShFactor'] = 1405123.5;

        $this->postJson(self::ENDPOINT, $equivalent, ['Authorization' => 'Bearer '.self::TOKEN])
            ->assertOk()
            ->assertJsonPath('data.duplicate', true)
            ->assertJsonPath('data.id', $proforma->id);

        $this->assertSame(1, Proforma::query()->where('external_id', 'sekan-1405-98421')->count());
        $this->assertSame(1, $proforma->items()->count());
        $this->assertDatabaseCount('proforma_delivery_tokens', 1);
        $this->assertDatabaseCount('proforma_notifications', 1);
        $this->assertSame($createdAt->toISOString(), $proforma->fresh()->created_at->toISOString());
        Http::assertNothingSent();
        Queue::assertNothingPushed();
    }

    public function test_same_external_id_with_different_payload_returns_conflict_without_update(): void
    {
        $this->customer();
        $payload = $this->payload();
        $this->postJson(self::ENDPOINT, $payload, ['Authorization' => 'Bearer '.self::TOKEN])->assertCreated();

        $changed = $payload;
        $changed['PreFactor']['jameKol'] = '7654321';

        $this->postJson(self::ENDPOINT, $changed, ['Authorization' => 'Bearer '.self::TOKEN])
            ->assertStatus(409);

        $this->assertSame(
            '98765432101234567',
            (string) DB::table('proformas')->where('external_id', 'sekan-1405-98421')->value('total_before_discount'),
        );
        $this->assertSame(1, Proforma::query()->count());
        $this->assertSame(1, DB::table('proforma_items')->count());
        $this->assertDatabaseCount('proforma_delivery_tokens', 1);
        Http::assertNothingSent();
    }

    public function test_invalid_customer_phone_is_sent_for_review_without_creating_data(): void
    {
        $payload = $this->payload();
        $payload['customer']['Tel1'] = null;

        $this->postJson(self::ENDPOINT, $payload, ['Authorization' => 'Bearer '.self::TOKEN])
            ->assertStatus(409)
            ->assertJsonPath('ok', false);

        $this->assertDatabaseCount('customers', 0);
        $this->assertDatabaseCount('proformas', 0);
        $this->assertDatabaseCount('proforma_items', 0);
        $this->assertDatabaseCount('proforma_delivery_tokens', 0);
        Http::assertNothingSent();
    }

    public function test_it_creates_a_new_sekan_customer_when_phone_is_valid_and_unused(): void
    {
        $payload = $this->payload();
        $payload['customer']['Tel1'] = '09121112222';
        $payload['customer']['Nme'] = 'مشتری تازه سکان';

        $this->postJson(self::ENDPOINT, $payload, ['Authorization' => 'Bearer '.self::TOKEN])
            ->assertCreated();

        $customer = Customer::query()->where('sekan_bid', 45012)->firstOrFail();

        $this->assertSame('09121112222', $customer->phone);
        $this->assertSame('مشتری تازه سکان', $customer->first_name);
        $this->assertNull($customer->last_name);
        $this->assertSame(Customer::SOURCE_SEKAN, $customer->source);
        $this->assertDatabaseHas('proformas', [
            'external_id' => 'sekan-1405-98421',
            'customer_id' => $customer->id,
        ]);
    }

    public function test_it_links_existing_customer_by_phone_without_overwriting_crm_fields(): void
    {
        $customer = Customer::factory()->create([
            'sekan_bid' => null,
            'phone' => '09120000000',
            'first_name' => 'نام حفظ‌شده',
            'last_name' => 'نام خانوادگی حفظ‌شده',
            'source' => Customer::SOURCE_MANUAL,
            'do_not_contact' => true,
            'wants_visit' => true,
            'wants_link' => true,
        ]);

        $this->postJson(self::ENDPOINT, $this->payload(), ['Authorization' => 'Bearer '.self::TOKEN])
            ->assertCreated();

        $customer->refresh();

        $this->assertSame(45012, (int) $customer->sekan_bid);
        $this->assertSame('نام حفظ‌شده', $customer->first_name);
        $this->assertSame('نام خانوادگی حفظ‌شده', $customer->last_name);
        $this->assertSame(Customer::SOURCE_MANUAL, $customer->source);
        $this->assertTrue($customer->do_not_contact);
        $this->assertTrue($customer->wants_visit);
        $this->assertTrue($customer->wants_link);
        $this->assertDatabaseHas('proformas', ['customer_id' => $customer->id]);
    }

    public function test_phone_owned_by_different_sekan_bid_returns_conflict_without_writes(): void
    {
        Customer::factory()->create([
            'sekan_bid' => 77777,
            'phone' => '09120000000',
        ]);

        $this->postJson(self::ENDPOINT, $this->payload(), ['Authorization' => 'Bearer '.self::TOKEN])
            ->assertStatus(409)
            ->assertJsonPath('ok', false);

        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseCount('proformas', 0);
        $this->assertDatabaseCount('proforma_items', 0);
        $this->assertDatabaseCount('proforma_delivery_tokens', 0);
    }

    public function test_invalid_fields_and_mismatched_sh_factor_are_rejected_before_writes(): void
    {
        $this->customer();
        $payload = $this->payload();
        $payload['PreFactor']['DatePre'] = null;
        $payload['items'][0]['ShFactor'] = '1405124';

        $invalid = $this->postJson(self::ENDPOINT, $payload, ['Authorization' => 'Bearer '.self::TOKEN])
            ->assertUnprocessable()
            ->assertJsonPath('ok', false);
        $this->assertArrayHasKey('PreFactor.DatePre', $invalid->json('data.errors'));

        $payload = $this->payload();
        $payload['items'][0]['ShFactor'] = '1405124';
        $mismatch = $this->postJson(self::ENDPOINT, $payload, ['Authorization' => 'Bearer '.self::TOKEN])
            ->assertUnprocessable();
        $this->assertArrayHasKey('items.0.ShFactor', $mismatch->json('data.errors'));

        $this->assertDatabaseCount('proformas', 0);
        $this->assertDatabaseCount('proforma_items', 0);
        $this->assertDatabaseCount('proforma_delivery_tokens', 0);
        Http::assertNothingSent();
    }

    public function test_unique_line_and_proforma_number_collisions_return_conflict(): void
    {
        $this->customer();
        $first = $this->payload();
        $this->postJson(self::ENDPOINT, $first, ['Authorization' => 'Bearer '.self::TOKEN])->assertCreated();

        $lineCollision = $this->payload();
        $lineCollision['PreFactor']['IdPre'] = '98422';
        $lineCollision['PreFactor']['ShFactor'] = '1405124';
        $lineCollision['items'][0]['ShFactor'] = '1405124';
        $this->postJson(self::ENDPOINT, $lineCollision, ['Authorization' => 'Bearer '.self::TOKEN])
            ->assertStatus(409);

        $numberCollision = $this->payload();
        $numberCollision['PreFactor']['IdPre'] = '98423';
        $this->postJson(self::ENDPOINT, $numberCollision, ['Authorization' => 'Bearer '.self::TOKEN])
            ->assertStatus(409);

        $this->assertSame(1, Proforma::query()->count());
        $this->assertSame(1, DB::table('proforma_items')->count());
        $this->assertDatabaseCount('proforma_delivery_tokens', 1);
        Http::assertNothingSent();
    }

    public function test_item_insert_failure_rolls_back_header_items_and_created_lifecycle(): void
    {
        DB::statement(
            "CREATE TRIGGER reject_sekan_item BEFORE INSERT ON proforma_items
             BEGIN SELECT RAISE(ABORT, 'intentional test failure'); END",
        );

        $this->postJson(self::ENDPOINT, $this->payload(), ['Authorization' => 'Bearer '.self::TOKEN])
            ->assertStatus(500)
            ->assertJsonPath('ok', false)
            ->assertJsonMissing(['sql' => 'intentional test failure']);

        $this->assertDatabaseCount('customers', 0);
        $this->assertDatabaseCount('proformas', 0);
        $this->assertDatabaseCount('proforma_items', 0);
        $this->assertDatabaseCount('proforma_delivery_tokens', 0);
        $this->assertDatabaseCount('proforma_notifications', 0);
        Http::assertNothingSent();
        Queue::assertNothingPushed();
    }

    private function customer(): Customer
    {
        return Customer::factory()->create([
            'sekan_bid' => '45012',
            'phone' => '09120000000',
        ]);
    }

    private function payload(): array
    {
        return [
            'fiscal_year' => 1405,
            'PreFactor' => [
                'IdPre' => '98421',
                'ShFactor' => '1405123.500',
                'Bid' => '45012',
                'jameKol' => '98765432101234567',
                'DatePre' => '2026-05-08',
                'NameKharidar' => 'مشتری نمونه',
                'Tozihat' => 'توضیح سربرگ',
            ],
            'customer' => [
                'Bid' => '45012',
                'Nme' => 'مشتری نمونه',
                'Tel1' => '09120000000',
            ],
            'items' => [[
                'IdPre' => '882001',
                'ShFactor' => '1405123.5',
                'KalaName' => 'کالای نمونه',
                'KalaCode' => '70021',
                'number' => '2.5',
                'vahed' => 'عدد',
                'Shvahed' => '1',
                'Fi' => '98765432101234567',
                'Takhfif' => '0',
                'Jam' => '98765432101234567',
                'DarsadAvarez' => '0',
                'DarsadTax' => '0',
                'Tozihat' => 'توضیح ردیف',
                'Type' => 'کالا',
                'Number2' => '2.0',
                'Number3' => null,
                'Takhfif1' => null,
                'Takhfif2' => null,
                'TakhfifN' => null,
                'Vazn' => '0',
                'Takhfif3' => null,
            ]],
        ];
    }
}
