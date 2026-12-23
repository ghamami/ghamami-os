<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proforma_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proforma_id')
                ->index()
                ->constrained()
                ->cascadeOnDelete();

            // FPreFactor.IdPre is the source table's global primary key.
            $table->bigInteger('sekan_line_id')->unique();

            // FPreFactor.ShFactor is retained as a source-side join value, not an FK.
            $table->double('sekan_sh_factor')->nullable();
            $table->bigInteger('product_code')->nullable(); // KalaCode
            $table->string('product_name', 100)->nullable(); // KalaName
            $table->double('quantity')->nullable(); // number
            $table->string('unit', 100)->nullable(); // vahed
            $table->decimal('unit_quantity', 9, 0)->nullable(); // Shvahed
            $table->decimal('unit_price', 17, 0)->nullable(); // Fi
            $table->decimal('discount', 17, 0)->nullable(); // Takhfif
            $table->decimal('discount1', 17, 0)->nullable(); // Takhfif1
            $table->decimal('discount2', 17, 0)->nullable(); // Takhfif2
            $table->decimal('discount_n', 17, 0)->nullable(); // TakhfifN
            $table->decimal('discount3', 17, 0)->nullable(); // Takhfif3
            $table->decimal('tax_percentage_avarez', 9, 0)->nullable(); // DarsadAvarez
            $table->decimal('tax_percentage_tax', 9, 0)->nullable(); // DarsadTax
            $table->decimal('line_total', 17, 0)->nullable(); // Jam, without inferred formula
            $table->string('notes', 100)->nullable(); // Tozihat
            $table->string('type', 100)->nullable(); // Type
            $table->double('number2')->nullable(); // Number2
            $table->double('number3')->nullable(); // Number3
            $table->decimal('weight', 17, 0)->nullable(); // Vazn

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proforma_items');
    }
};
