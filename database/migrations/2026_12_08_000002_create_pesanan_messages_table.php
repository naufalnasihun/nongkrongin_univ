<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chat per pesanan antara customer dan kasir.
 * Semua pesan disimpan di database (bukan hanya sesi browser).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pesanan_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanans')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('peran', 20); // customer | kasir | admin
            $table->text('pesan');
            $table->timestamp('dibaca_at')->nullable();
            $table->timestamps();

            $table->index(['pesanan_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan_messages');
    }
};
