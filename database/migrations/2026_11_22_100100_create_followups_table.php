<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('followups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('due_at');
            $table->string('note', 255)->nullable();
            $table->timestamp('done_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'done_at', 'due_at']);
            $table->index(['customer_id', 'done_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('followups');
    }
};
