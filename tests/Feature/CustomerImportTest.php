<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Grade;
use App\Models\ImportBatch;
use App\Models\Status;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');

        Status::create(['name' => 'جدید', 'color' => '#6366f1', 'is_default' => true]);
        $this->admin = User::factory()->admin()->create();
    }

    /** @param array<int, string> $lines */
    private function csv(array $lines, string $name = 'customers.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, implode("\n", $lines));
    }

    /** @return array<string, mixed> داده‌ی پاسخ آپلود */
    private function upload(UploadedFile $file): array
    {
        $response = $this->actingAs($this->admin)
            ->post(route('admin.imports.upload'), ['file' => $file], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJson(['ok' => true]);

        return $response->json('data');
    }

    /** فایل نمونه با ۵ ردیف: ۲ جدید، ۱ تکراری در فایل، ۱ موجود در دیتابیس، ۱ نامعتبر */
    private function sampleFile(): UploadedFile
    {
        return $this->csv([
            'نام,نام خانوادگی,شماره موبایل',
            'علی,احمدی,09120000000',   // از قبل در دیتابیس هست
            'سارا,رضایی,۰۹۱۲۱۱۱۱۱۱۱',  // جدید (رقم فارسی)
            'مریم,کریمی,09121111111',  // تکراری با سطر قبل
            'رضا,نوری,0912',           // نامعتبر
            'زهرا,موسوی,09123333333',  // جدید
        ]);
    }

    private function mapping(): array
    {
        return ['phone' => 2, 'first_name' => 0, 'last_name' => 1, 'full_name' => null, 'grade' => null];
    }

    public function test_upload_reads_headers_and_guesses_the_mapping(): void
    {
        $data = $this->upload($this->csv([
            'نام,نام خانوادگی,شماره موبایل,گرید',
            'علی,احمدی,09120000000,A',
            'سارا,رضایی,۰۹۱۲۱۱۱۱۱۱۱,B',
        ]));

        $this->assertCount(4, $data['headers']);
        $this->assertSame(2, $data['total_rows']);
        $this->assertSame(2, $data['guess']['phone']);
        $this->assertSame(0, $data['guess']['first_name']);
        $this->assertSame(1, $data['guess']['last_name']);
        $this->assertSame(3, $data['guess']['grade']);
    }

    public function test_preview_classifies_every_row(): void
    {
        Customer::factory()->create(['phone' => '09120000000']);

        $batchId = $this->upload($this->sampleFile())['batch_id'];

        $this->actingAs($this->admin)
            ->postJson(route('admin.imports.preview', $batchId), $this->mapping())
            ->assertOk()
            ->assertJsonPath('data.counts.total', 5)
            ->assertJsonPath('data.counts.new', 2)
            ->assertJsonPath('data.counts.duplicates', 2)
            ->assertJsonPath('data.counts.invalid', 1);

        $this->assertSame(1, Customer::count(), 'پیش‌نمایش نباید چیزی ذخیره کند');
    }

    public function test_confirm_imports_only_new_rows_and_writes_a_report(): void
    {
        $existing = Customer::factory()->create(['phone' => '09120000000', 'first_name' => 'اصلی']);

        $batchId = $this->upload($this->sampleFile())['batch_id'];
        $path = ImportBatch::findOrFail($batchId)->path;

        $this->actingAs($this->admin)
            ->postJson(route('admin.imports.confirm', $batchId), $this->mapping())
            ->assertOk()
            ->assertJsonPath('data.created', 2)
            ->assertJsonPath('data.duplicates', 2)
            ->assertJsonPath('data.invalid', 1);

        $this->assertSame(3, Customer::count());
        $this->assertSame('اصلی', $existing->fresh()->first_name, 'مشتری موجود نباید عوض شود');

        $new = Customer::where('phone', '09121111111')->firstOrFail();
        $this->assertSame('سارا', $new->first_name);
        $this->assertSame(Customer::SOURCE_IMPORT, $new->source);
        $this->assertSame(Status::defaultId(), $new->status_id);

        $batch = ImportBatch::findOrFail($batchId);
        $this->assertTrue($batch->isCompleted());
        $this->assertNotNull($batch->report_path);
        Storage::disk('local')->assertExists($batch->report_path);
        Storage::disk('local')->assertMissing($path); // فایل خام پاک شده

        $this->actingAs($this->admin)->get(route('admin.imports.report', $batchId))->assertOk();
    }

    public function test_confirming_twice_is_rejected(): void
    {
        $batchId = $this->upload($this->sampleFile())['batch_id'];

        $this->actingAs($this->admin)->postJson(route('admin.imports.confirm', $batchId), $this->mapping())->assertOk();
        $this->actingAs($this->admin)->postJson(route('admin.imports.confirm', $batchId), $this->mapping())->assertStatus(409);

        $this->assertSame(3, Customer::count());
    }

    public function test_full_name_is_split_and_grade_title_is_resolved(): void
    {
        Grade::create(['id' => 1, 'title' => 'A+']);

        $batchId = $this->upload($this->csv([
            'نام کامل,موبایل,گرید',
            'علی اکبر احمدی,09125550000,A+',
        ]))['batch_id'];

        $this->actingAs($this->admin)
            ->postJson(route('admin.imports.confirm', $batchId), ['phone' => 1, 'first_name' => null, 'last_name' => null, 'full_name' => 0, 'grade' => 2])
            ->assertOk()
            ->assertJsonPath('data.created', 1);

        $customer = Customer::where('phone', '09125550000')->firstOrFail();
        $this->assertSame('علی اکبر', $customer->first_name);
        $this->assertSame('احمدی', $customer->last_name);
        $this->assertSame(1, $customer->grade_id);
    }

    public function test_semicolon_delimited_file_is_supported(): void
    {
        $data = $this->upload($this->csv([
            'نام;موبایل',
            'علی;09120000000',
        ]));

        $this->assertSame(['نام', 'موبایل'], $data['headers']);
    }

    public function test_file_with_only_a_header_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.imports.upload'), ['file' => $this->csv(['نام,موبایل'])], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);
    }

    public function test_mapping_column_out_of_range_is_rejected(): void
    {
        $batchId = $this->upload($this->sampleFile())['batch_id'];

        $this->actingAs($this->admin)
            ->postJson(route('admin.imports.preview', $batchId), ['phone' => 9])
            ->assertStatus(422);
    }

    public function test_agent_cannot_use_import_endpoints(): void
    {
        $agent = User::factory()->agent()->create();

        $this->actingAs($agent)
            ->post(route('admin.imports.upload'), ['file' => $this->sampleFile()], ['Accept' => 'application/json'])
            ->assertForbidden();
    }

    public function test_xlsx_with_numeric_phone_cells_is_supported(): void
    {
        if (! class_exists(\OpenSpout\Writer\XLSX\Writer::class) || ! extension_loaded('zip')) {
            $this->markTestSkipped('openspout/openspout یا افزونه‌ی zip نصب نیست.');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'pgr').'.xlsx';
        $writer = new \OpenSpout\Writer\XLSX\Writer();
        $writer->openToFile($tmp);
        $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(['نام', 'موبایل']));
        $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(['علی', 9121234567]));   // صفر اول افتاده
        $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(['سارا', '09127654321']));
        $writer->close();

        $file = UploadedFile::fake()->createWithContent('customers.xlsx', (string) file_get_contents($tmp));
        @unlink($tmp);

        $data = $this->upload($file);
        $this->assertSame(2, $data['total_rows']);
        $this->assertSame(1, $data['guess']['phone']);

        $this->actingAs($this->admin)
            ->postJson(route('admin.imports.confirm', $data['batch_id']), ['phone' => 1, 'first_name' => 0, 'last_name' => null, 'full_name' => null, 'grade' => null])
            ->assertOk()
            ->assertJsonPath('data.created', 2);

        $this->assertNotNull(Customer::where('phone', '09121234567')->first());
        $this->assertNotNull(Customer::where('phone', '09127654321')->first());
    }
}
