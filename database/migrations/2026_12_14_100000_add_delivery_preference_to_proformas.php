<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proformas', function (Blueprint $table) {
            // CRM-owned values: future site/sekan syncs must leave these untouched.
            $table->string('delivery_preference', 16)
                ->default('unknown')
                ->after('customer_mobile');
            $table->dateTime('delivery_preference_at')
                ->nullable()
                ->after('delivery_preference');
            $table->string('delivery_preference_by', 16)
                ->nullable()
                ->after('delivery_preference_at');
        });
    }

    public function down(): void
    {
        Schema::table('proformas', function (Blueprint $table) {
            $table->dropColumn([
                'delivery_preference',
                'delivery_preference_at',
                'delivery_preference_by',
            ]);
        });
    }
};
