<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Voucher diskon checkout + pencatatan pemakaian.
 *
 * Satu customer hanya boleh memakai voucher yang sama satu kali.
 * Kuota voucher dihitung dari jumlah baris voucher_usages.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 40)->unique();
            $table->string('nama', 120);
            $table->string('tipe', 20)->default('nominal'); // nominal | persen
            $table->decimal('nilai', 12, 2);
            $table->decimal('min_belanja', 12, 2)->default(0);
            $table->decimal('maks_diskon', 12, 2)->nullable();
            $table->unsignedInteger('kuota')->nullable();
            $table->boolean('aktif')->default(true);
            $table->dateTime('mulai_at')->nullable();
            $table->dateTime('berakhir_at')->nullable();
            $table->timestamps();
        });

        Schema::create('voucher_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained('vouchers')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('pesanan_id')->nullable()->constrained('pesanans')->nullOnDelete();
            $table->decimal('diskon', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['voucher_id', 'customer_id']);
            $table->unique('pesanan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voucher_usages');
        Schema::dropIfExists('vouchers');
    }
};
