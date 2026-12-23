<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AddProviderPatternArgsMigrationTest extends TestCase
{
    private string $originalConnection;

    private string $testConnection = 'provider_pattern_migration_test';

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

    public function test_up_adds_args_to_legacy_schema_without_changing_pattern_id(): void
    {
        Schema::create('message_templates', function (Blueprint $table) {
            $table->id();
            $table->string('provider_pattern_id', 100)->nullable();
        });

        DB::table('message_templates')->insert([
            'provider_pattern_id' => 'legacy-body',
        ]);

        $this->migration()->up();

        $this->assertTrue(Schema::hasColumn('message_templates', 'provider_pattern_id'));
        $this->assertTrue(Schema::hasColumn('message_templates', 'provider_pattern_args'));
        $this->assertSame(
            'legacy-body',
            DB::table('message_templates')->value('provider_pattern_id'),
        );
        $this->assertNull(DB::table('message_templates')->value('provider_pattern_args'));
    }

    public function test_up_leaves_schema_and_values_unchanged_when_both_columns_exist(): void
    {
        Schema::create('message_templates', function (Blueprint $table) {
            $table->id();
            $table->string('provider_pattern_id', 100)->nullable();
            $table->string('provider_pattern_args')->nullable();
        });

        DB::table('message_templates')->insert([
            'provider_pattern_id' => 'existing-body',
            'provider_pattern_args' => 'number,status',
        ]);

        $columnsBefore = Schema::getColumnListing('message_templates');

        $this->migration()->up();

        $this->assertSame($columnsBefore, Schema::getColumnListing('message_templates'));
        $this->assertSame('existing-body', DB::table('message_templates')->value('provider_pattern_id'));
        $this->assertSame('number,status', DB::table('message_templates')->value('provider_pattern_args'));
    }

    public function test_down_drops_only_args_and_preserves_pattern_id(): void
    {
        Schema::create('message_templates', function (Blueprint $table) {
            $table->id();
            $table->string('provider_pattern_id', 100)->nullable();
        });

        DB::table('message_templates')->insert([
            'provider_pattern_id' => 'keep-this-body',
        ]);

        $migration = $this->migration();
        $migration->up();
        $migration->down();

        $this->assertFalse(Schema::hasColumn('message_templates', 'provider_pattern_args'));
        $this->assertTrue(Schema::hasColumn('message_templates', 'provider_pattern_id'));
        $this->assertSame('keep-this-body', DB::table('message_templates')->value('provider_pattern_id'));
    }

    public function test_down_is_safe_when_args_column_is_absent(): void
    {
        Schema::create('message_templates', function (Blueprint $table) {
            $table->id();
            $table->string('provider_pattern_id', 100)->nullable();
        });

        $this->migration()->down();

        $this->assertTrue(Schema::hasColumn('message_templates', 'provider_pattern_id'));
        $this->assertFalse(Schema::hasColumn('message_templates', 'provider_pattern_args'));
    }

    private function migration(): object
    {
        return require database_path(
            'migrations/2026_12_14_100500_add_provider_pattern_args_to_message_templates.php'
        );
    }
}
