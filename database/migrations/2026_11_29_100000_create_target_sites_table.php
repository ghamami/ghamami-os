<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('target_sites', function (Blueprint $table) {
            $table->id();
            $table->string('title', 100);
            $table->string('url', 255)->unique();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        DB::table('target_sites')->insertOrIgnore([
            [
                'title' => 'فروشگاه اصلی (ghamami24)',
                'url' => 'https://ghamami24.ir',
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('target_sites');
    }
};
