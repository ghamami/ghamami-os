<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proformas', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('fiscal_year');
            $table->string('number', 30);
            $table->string('external_id')->nullable()->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name', 201)->nullable();
            $table->string('customer_mobile', 30)->nullable();
            $table->string('source', 30)->default('manual');
            $table->string('status', 20)->default('pending');
            $table->unsignedBigInteger('total_before_discount')->nullable();
            $table->dateTime('registered_at');
            $table->dateTime('due_at')->nullable();
            $table->dateTime('warehouse_at')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancellation_reason', 500)->nullable();
            $table->text('note')->nullable();
            $table->string('previous_status', 20)->nullable();
            $table->string('previous_cancellation_reason', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['fiscal_year', 'number']);
            $table->index(['status', 'registered_at']);
            $table->index(['status', 'due_at']);
            $table->index(['source', 'registered_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proformas');
    }
};
