<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Poin loyalitas customer + bukti bayar QRIS + relasi voucher pada pesanan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->integer('poin')->default(0)->after('saldo');
        });

        Schema::table('pesanans', function (Blueprint $table) {
            $table->foreignId('voucher_id')->nullable()->after('warung_id')
                ->constrained('vouchers')->nullOnDelete();
            $table->decimal('diskon', 12, 2)->default(0)->after('total_harga');
            $table->boolean('poin_diberikan')->default(false)->after('diskon');
            $table->integer('poin_didapat')->default(0)->after('poin_diberikan');
            $table->string('bukti_bayar')->nullable()->after('kode_bayar');
        });
    }

    public function down(): void
    {
        Schema::table('pesanans', function (Blueprint $table) {
            $table->dropForeign(['voucher_id']);
            $table->dropColumn(['voucher_id', 'diskon', 'poin_diberikan', 'poin_didapat', 'bukti_bayar']);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('poin');
        });
    }
};
