<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_templates', function (Blueprint $table) {
            $table->id();
            $table->string('title', 100);
            $table->text('body'); // متغیرها: {name} {first_name} {link}
            // «site_link» = قالبی که دکمه‌ی «ارسال لینک سایت» استفاده می‌کند (فقط یکی)
            $table->string('purpose', 20)->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_templates');
    }
};
