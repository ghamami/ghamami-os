<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('message_templates', 'provider_pattern_args')) {
            Schema::table('message_templates', function (Blueprint $table) {
                $table->string('provider_pattern_args')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('message_templates', 'provider_pattern_args')) {
            Schema::table('message_templates', function (Blueprint $table) {
                $table->dropColumn('provider_pattern_args');
            });
        }
    }
};
