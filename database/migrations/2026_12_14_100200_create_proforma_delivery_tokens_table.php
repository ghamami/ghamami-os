<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proforma_delivery_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proforma_id')
                ->constrained()
                ->cascadeOnDelete();
            // Store only the SHA-256 hash; the plaintext token is never persisted.
            $table->char('token_hash', 64)->unique();
            $table->dateTime('expires_at');
            $table->dateTime('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['proforma_id', 'revoked_at']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proforma_delivery_tokens');
    }
};
