<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();

            // ── فیلدهای سینک‌شده از سی‌آرام (فقط سینک آن‌ها را عوض می‌کند) ──
            $table->unsignedBigInteger('external_id')->nullable()->unique();
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('phone', 11)->unique();
            $table->string('accounting_ref', 50)->nullable();
            $table->unsignedInteger('grade_id')->nullable()->index();

            // ── فیلدهای محلی (مال پیگیر؛ سینک هرگز دست نمی‌زند) ──
            $table->string('source', 20)->default('manual')->index(); // crm | import | manual
            $table->foreignId('status_id')->nullable()->constrained('statuses')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('claimed_at')->nullable();
            $table->boolean('wants_visit')->default(false);
            $table->boolean('wants_link')->default(false);
            $table->boolean('do_not_contact')->default(false);
            $table->timestamp('next_followup_at')->nullable()->index();
            $table->timestamp('last_contacted_at')->nullable()->index();
            $table->foreignId('locked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('locked_at')->nullable();

            // ── وضعیت همگام‌سازی ──
            $table->boolean('missing_from_source')->default(false)->index();
            $table->unsignedBigInteger('sync_run_id')->nullable()->index();
            $table->timestamp('synced_at')->nullable();

            $table->timestamps();

            $table->index(['assigned_to', 'status_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
