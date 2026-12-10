<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // یادداشت تماس به دو بخش «صحبت‌های مشتری» و «صحبت‌های کارشناس» تفکیک می‌شود.
        // ستون قدیمی note دست‌نخورده می‌ماند تا داده‌های قبلی از بین نروند.
        Schema::table('call_logs', function (Blueprint $table) {
            $table->text('customer_note')->nullable();
            $table->text('agent_note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('call_logs', function (Blueprint $table) {
            $table->dropColumn(['customer_note', 'agent_note']);
        });
    }
};
