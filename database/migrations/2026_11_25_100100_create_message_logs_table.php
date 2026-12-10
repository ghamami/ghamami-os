<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // به ازای هر کانال و هر مشتری یک رکورد
        Schema::create('message_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('message_templates')->nullOnDelete();
            $table->string('channel', 12);                 // sms | rubika
            $table->text('body');
            $table->string('status', 12)->default('queued'); // queued | sent | failed
            $table->string('provider_ref', 60)->nullable();  // شناسه‌ی ارسال نزد ارائه‌دهنده
            $table->string('error', 255)->nullable();        // پیام فارسی خطا
            $table->timestamps();

            $table->index(['customer_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
            $table->index(['channel', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_logs');
    }
};
