<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('message_templates', function (Blueprint $table) {
            $table->string('provider_pattern_id', 100)->nullable(); // bodyId در پنل ملی‌پیامک
            $table->string('provider_pattern_args')->nullable(); // ترتیب متغیرها، مثل number,link
        });
    }

    public function down(): void
    {
        Schema::table('message_templates', function (Blueprint $table) {
            $table->dropColumn(['provider_pattern_id', 'provider_pattern_args']);
        });
    }
};
