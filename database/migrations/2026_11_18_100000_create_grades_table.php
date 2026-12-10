<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // شناسه همان شناسه‌ی گرید در سی‌آرام است (auto-increment ندارد)
        Schema::create('grades', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->string('title', 100);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grades');
    }
};
