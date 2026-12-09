<?php

namespace Database\Seeders;

use App\Models\Voucher;
use Illuminate\Database\Seeder;

class VoucherSeeder extends Seeder
{
    public function run(): void
    {
        Voucher::updateOrCreate(
            ['kode' => 'HEMAT10'],
            [
                'nama' => 'Diskon 10% (maks Rp 5.000)',
                'tipe' => Voucher::TIPE_PERSEN,
                'nilai' => 10,
                'min_belanja' => 15000,
                'maks_diskon' => 5000,
                'kuota' => null,
                'aktif' => true,
            ]
        );

        Voucher::updateOrCreate(
            ['kode' => 'MAHASISWA5K'],
            [
                'nama' => 'Potongan Rp 5.000',
                'tipe' => Voucher::TIPE_NOMINAL,
                'nilai' => 5000,
                'min_belanja' => 20000,
                'maks_diskon' => null,
                'kuota' => 100,
                'aktif' => true,
            ]
        );
    }
}
