<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_runs', function (Blueprint $table) {
            $table->id();
            $table->string('trigger_type', 20)->default('manual'); // manual | schedule | cli
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('running'); // running | success | failed
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('customers_seen')->default(0);
            $table->unsignedInteger('customers_created')->default(0);
            $table->unsignedInteger('customers_updated')->default(0);
            $table->unsignedInteger('skipped_invalid')->default(0);
            $table->unsignedInteger('skipped_conflict')->default(0);
            $table->unsignedInteger('marked_missing')->default(0);
            $table->unsignedInteger('grades_synced')->default(0);
            $table->text('error')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('started_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_runs');
    }
};
