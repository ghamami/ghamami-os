<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Proforma;
use App\Models\ProformaItem;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SekanProformaSchemaTest extends TestCase
{
    private string $originalConnection;

    private string $testConnection = 'sekan_schema_test';

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalConnection = DB::getDefaultConnection();

        config([
            "database.connections.{$this->testConnection}" => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);

        DB::purge($this->testConnection);
        DB::setDefaultConnection($this->testConnection);
    }

    protected function tearDown(): void
    {
        DB::setDefaultConnection($this->originalConnection);
        DB::purge($this->testConnection);

        parent::tearDown();
    }

    public function test_customer_migration_adds_nullable_unique_sekan_bid_without_changing_other_columns(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('external_id')->nullable()->unique();
            $table->string('accounting_ref', 50)->nullable();
        });

        $this->customerMigration()->up();

        $columns = collect(Schema::getColumns('customers'))->keyBy('name');
        // SQLite reports BIGINT using its integer affinity.
        $this->assertSame('integer', strtolower($columns['sekan_bid']['type_name']));
        $this->assertTrue($columns['sekan_bid']['nullable']);
        $this->assertTrue(Schema::hasColumn('customers', 'external_id'));
        $this->assertTrue(Schema::hasColumn('customers', 'accounting_ref'));

        $this->assertTrue(collect(Schema::getIndexes('customers'))->contains(
            fn (array $index) => $index['unique'] && $index['columns'] === ['sekan_bid'],
        ));
    }

    public function test_proforma_items_migration_preserves_source_fields_and_constraints(): void
    {
        Schema::create('proformas', function (Blueprint $table) {
            $table->id();
        });

        $this->itemsMigration()->up();

        $expectedColumns = [
            'id', 'proforma_id', 'sekan_line_id', 'sekan_sh_factor',
            'product_code', 'product_name', 'quantity', 'unit', 'unit_quantity',
            'unit_price', 'discount', 'discount1', 'discount2', 'discount_n',
            'discount3', 'tax_percentage_avarez', 'tax_percentage_tax',
            'line_total', 'notes', 'type', 'number2', 'number3', 'weight',
            'created_at', 'updated_at',
        ];
        $this->assertSame($expectedColumns, Schema::getColumnListing('proforma_items'));

        $indexes = collect(Schema::getIndexes('proforma_items'));
        $this->assertTrue($indexes->contains(
            fn (array $index) => $index['unique'] && $index['columns'] === ['sekan_line_id'],
        ));
        $this->assertTrue($indexes->contains(
            fn (array $index) => $index['columns'] === ['proforma_id'],
        ));

        $foreignKeys = collect(Schema::getForeignKeys('proforma_items'));
        $this->assertTrue($foreignKeys->contains(
            fn (array $foreignKey) => $foreignKey['columns'] === ['proforma_id']
                && $foreignKey['foreign_table'] === 'proformas'
                && $foreignKey['foreign_columns'] === ['id']
                && strtolower($foreignKey['on_delete']) === 'cascade',
        ));
    }

    public function test_sqlite_uses_numeric_affinity_and_migration_keeps_source_decimal_precision(): void
    {
        Schema::create('proformas', function (Blueprint $table) {
            $table->id();
        });
        $this->itemsMigration()->up();

        foreach ([
            'unit_quantity',
            'unit_price',
            'discount',
            'discount1',
            'discount2',
            'discount_n',
            'discount3',
            'tax_percentage_avarez',
            'tax_percentage_tax',
            'line_total',
            'weight',
        ] as $column) {
            $this->assertSame('numeric', strtolower(Schema::getColumnType(
                'proforma_items',
                $column,
                true,
            )));
        }

        $migrationSource = file_get_contents(database_path(
            'migrations/2026_12_17_100100_create_proforma_items_table.php',
        ));
        foreach (['unit_price', 'discount', 'line_total', 'weight'] as $column) {
            $this->assertStringContainsString(
                "\$table->decimal('{$column}', 17, 0)",
                $migrationSource,
            );
        }
        foreach (['unit_quantity', 'tax_percentage_avarez', 'tax_percentage_tax'] as $column) {
            $this->assertStringContainsString(
                "\$table->decimal('{$column}', 9, 0)",
                $migrationSource,
            );
        }
    }

    public function test_model_relations_and_customer_sekan_bid_scope_are_defined(): void
    {
        $items = (new Proforma)->items();
        $this->assertInstanceOf(ProformaItem::class, $items->getRelated());
        $this->assertSame('proforma_id', $items->getForeignKeyName());

        $proforma = (new ProformaItem)->proforma();
        $this->assertInstanceOf(Proforma::class, $proforma->getRelated());
        $this->assertSame('proforma_id', $proforma->getForeignKeyName());

        $query = Customer::query()->bySekanBid('9223372036854775807');
        $this->assertStringContainsString('sekan_bid', $query->toSql());
        $this->assertSame(['9223372036854775807'], $query->getBindings());
        $this->assertContains('sekan_bid', (new Customer)->getFillable());
    }

    private function customerMigration(): object
    {
        return require database_path('migrations/2026_12_17_100000_add_sekan_bid_to_customers.php');
    }

    private function itemsMigration(): object
    {
        return require database_path('migrations/2026_12_17_100100_create_proforma_items_table.php');
    }
}
