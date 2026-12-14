<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proforma_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proforma_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->string('type', 40);
            // pending | sending | sent | failed | skipped
            $table->string('status', 16)->default('pending');
            $table->string('provider_ref', 100)->nullable();
            $table->text('error')->nullable();
            // Examples: sms_disabled | demo | test_mode | invalid_number
            $table->string('error_code', 50)->nullable();
            $table->boolean('retryable')->default(false);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('claimed_at')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['proforma_id', 'type']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proforma_notifications');
    }
};
