<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kode verifikasi pembayaran manual (khusus QRIS).
 *
 * Karena belum terhubung payment gateway, QRIS diverifikasi manual oleh
 * kasir. Kode 4 digit dicetak di halaman pesanan customer dan harus
 * dicocokkan kasir sebelum pesanan ditandai lunas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanans', function (Blueprint $table) {
            $table->string('kode_bayar', 8)->nullable()->after('status_bayar');
        });
    }

    public function down(): void
    {
        Schema::table('pesanans', function (Blueprint $table) {
            $table->dropColumn('kode_bayar');
        });
    }
};
