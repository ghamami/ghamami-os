<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->string('subject_type', 100)->nullable()->after('customer_id');
            $table->unsignedBigInteger('subject_id')->nullable()->after('subject_type');
            $table->string('ip_address', 45)->nullable()->after('subject_id');
            $table->json('before_value')->nullable()->after('new_value');
            $table->json('after_value')->nullable()->after('before_value');
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex(['subject_type', 'subject_id']);
            $table->dropColumn([
                'subject_type',
                'subject_id',
                'ip_address',
                'before_value',
                'after_value',
            ]);
        });
    }
};
