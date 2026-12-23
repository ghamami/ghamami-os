<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Grade;
use App\Models\MessageTemplate;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManualCustomerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Status::create(['name' => 'جدید', 'color' => '#6366f1', 'is_default' => true]);
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_can_create_a_single_customer_manually(): void
    {
        Grade::create(['id' => 1, 'title' => 'A+']);
        $agent = User::factory()->agent()->create();

        $this->actingAs($this->admin)
            ->postJson(route('admin.imports.manual.single'), [
                'phone' => '۰۹۱۲-۱۲۳-۴۵۶۷',
                'first_name' => 'علی',
                'last_name' => 'احمدی',
                'accounting_ref' => 'C-42',
                'grade_id' => 1,
                'agent_id' => $agent->id,
            ])
            ->assertCreated()
            ->assertJson(['ok' => true])
            ->assertJsonPath('data.customer.phone', '09121234567');

        $customer = Customer::where('phone', '09121234567')->firstOrFail();
        $this->assertSame(Customer::SOURCE_MANUAL, $customer->source);
        $this->assertSame($agent->id, $customer->assigned_to);
        $this->assertSame(Status::defaultId(), $customer->status_id);
        $this->assertSame(1, $customer->grade_id);
        $this->assertSame('C-42', $customer->accounting_ref);
        $this->assertSame(1, ActivityLog::where('action', 'assigned')->where('customer_id', $customer->id)->count());
    }

    public function test_single_manual_entry_rejects_duplicate_and_invalid_phone(): void
    {
        Customer::factory()->create(['phone' => '09120001111']);

        $this->actingAs($this->admin)
            ->postJson(route('admin.imports.manual.single'), ['phone' => '09120001111'])
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['errors' => ['phone']]]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.imports.manual.single'), ['phone' => '12345'])
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['errors' => ['phone']]]);
    }

    public function test_admin_can_add_bulk_manual_numbers_with_various_formats(): void
    {
        Customer::factory()->create(['phone' => '09120000001']);
        $agent = User::factory()->agent()->create();

        $lines = implode("\n", [
            '09120000001',                   // تکراری با دیتابیس
            '۰۹۱۲۰۰۰۲۲۲۲، سارا رضایی',        // جدید با کامای فارسی
            'علی اکبر نوری - 09120003333',   // جدید با خط تیره
            '09120002222',                   // تکراری داخل متن
            'شماره اشتباه',                  // نامعتبر
            '09120004444, 09120005555',      // دو شماره در یک خط
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.imports.manual.bulk'), [
                'lines' => $lines,
                'agent_id' => $agent->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.created', 4)
            ->assertJsonPath('data.duplicates', 2)
            ->assertJsonPath('data.invalid', 1);

        $sara = Customer::where('phone', '09120002222')->firstOrFail();
        $this->assertSame('سارا', $sara->first_name);
        $this->assertSame('رضایی', $sara->last_name);
        $this->assertSame($agent->id, $sara->assigned_to);
        $this->assertSame(Customer::SOURCE_MANUAL, $sara->source);

        $ali = Customer::where('phone', '09120003333')->firstOrFail();
        $this->assertSame('علی اکبر', $ali->first_name);
        $this->assertSame('نوری', $ali->last_name);

        $this->assertNotNull(Customer::where('phone', '09120004444')->first());
        $this->assertNotNull(Customer::where('phone', '09120005555')->first());
        $this->assertSame(4, ActivityLog::where('action', 'assigned')->count());
    }

    public function test_bulk_manual_entry_accepts_formatted_phone_only(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('admin.imports.manual.bulk'), [
                'lines' => implode("\n", [
                    '۰۹۱۲-۰۰۰-۱۱۱۱',
                    '+989120002222',
                ]),
            ])
            ->assertCreated()
            ->assertJsonPath('data.created', 2)
            ->assertJsonPath('data.invalid', 0);

        $this->assertDatabaseHas('customers', ['phone' => '09120001111']);
        $this->assertDatabaseHas('customers', ['phone' => '09120002222']);
    }

    public function test_bulk_manual_entry_preserves_name_when_line_contains_phone(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('admin.imports.manual.bulk'), [
                'lines' => 'علی احمدی 09120003333',
            ])
            ->assertCreated()
            ->assertJsonPath('data.created', 1);

        $customer = Customer::where('phone', '09120003333')->firstOrFail();

        $this->assertSame('علی', $customer->first_name);
        $this->assertSame('احمدی', $customer->last_name);
    }

    public function test_agent_cannot_use_manual_import_endpoints(): void
    {
        $agent = User::factory()->agent()->create();

        $this->actingAs($agent)->postJson(route('admin.imports.manual.single'), ['phone' => '09121234567'])->assertForbidden();
        $this->actingAs($agent)->postJson(route('admin.imports.manual.bulk'), ['lines' => '09121234567'])->assertForbidden();
    }

    public function test_edit_buttons_on_users_statuses_and_templates_compile_without_raw_js_directive(): void
    {
        MessageTemplate::create(['title' => 'تست', 'body' => "سلام {name}\nلینک: {link}", 'purpose' => MessageTemplate::PURPOSE_SITE_LINK]);

        foreach (['admin.users', 'admin.statuses', 'admin.templates'] as $routeName) {
            $response = $this->actingAs($this->admin)->get(route($routeName))->assertOk();
            $response->assertDontSee('@js(', false);
            $response->assertSee('data-item=', false);
        }
    }
}
