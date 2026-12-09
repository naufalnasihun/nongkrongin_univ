<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\PesananLog;
use App\Models\VoucherUsage;
use Illuminate\Support\Facades\DB;

/**
 * Operasi lintas-tabel untuk pesanan: pembatalan, pengembalian stok,
 * dan refund saldo deposit. Dipakai oleh kasir maupun customer agar
 * aturannya konsisten di semua jalur.
 */
class PesananService
{
    /**
     * Batalkan pesanan secara atomik.
     *
     * - Stok menu yang sudah terpotong dikembalikan.
     * - Bila sudah lunas via deposit, saldo customer dikembalikan.
     * - Status pesanan & status bayar menjadi "Dibatalkan".
     *
     * @throws \RuntimeException bila pesanan tidak boleh dibatalkan.
     */
    public function batalkan(
        Pesanan $pesanan,
        string $alasan,
        ?int $userId = null,
        ?int $kasirId = null,
        bool $customerInitiated = false,
    ): Pesanan {
        return DB::transaction(function () use ($pesanan, $alasan, $userId, $kasirId, $customerInitiated) {
            $pesanan = Pesanan::whereKey($pesanan->id)->lockForUpdate()->firstOrFail();
            $statusLama = $pesanan->status;

            if ($statusLama === Pesanan::STATUS_DIBATALKAN) {
                throw new \RuntimeException('Pesanan ini sudah dibatalkan.');
            }

            if ($pesanan->isFinal()) {
                throw new \RuntimeException("Pesanan berstatus '{$statusLama}' tidak dapat dibatalkan.");
            }

            // Aturan khusus customer: hanya boleh saat masih Menunggu dan
            // tidak boleh membatalkan pembayaran tunai/QRIS yang sudah lunas
            // karena refund uang harus diproses manual oleh kasir.
            if ($customerInitiated && $statusLama !== Pesanan::STATUS_MENUNGGU) {
                throw new \RuntimeException('Pesanan hanya bisa dibatalkan selama masih menunggu konfirmasi kasir.');
            }

            if ($customerInitiated
                && $pesanan->status_bayar === Pesanan::BAYAR_LUNAS
                && $pesanan->metode_bayar !== 'deposit') {
                throw new \RuntimeException('Pesanan sudah dibayar. Hubungi kasir untuk pembatalan dan pengembalian dana.');
            }

            // 1) Kembalikan stok menu.
            foreach ($pesanan->items()->get() as $item) {
                if (! $item->menu_id) {
                    continue;
                }

                $menu = Menu::whereKey($item->menu_id)->lockForUpdate()->first();
                if (! $menu) {
                    continue;
                }

                $menu->increment('stok', $item->jumlah);

                if (! $menu->ketersediaan && $menu->stok > 0) {
                    $menu->update(['ketersediaan' => true]);
                }
            }

            // 2) Kembalikan pemakaian voucher agar kuota & hak pakai customer pulih.
            $catatanVoucher = '';
            if ($pesanan->voucher_id) {
                $usage = VoucherUsage::where('pesanan_id', $pesanan->id)
                    ->lockForUpdate()
                    ->first();

                if ($usage) {
                    $kode = $usage->voucher?->kode;
                    $usage->delete();
                    $catatanVoucher = ' Pemakaian voucher'.($kode ? " {$kode}" : '').' dikembalikan.';
                }
            }

            // 3) Refund saldo bila sudah lunas via deposit.
            $catatanRefund = '';
            if ($pesanan->metode_bayar === 'deposit'
                && $pesanan->status_bayar === Pesanan::BAYAR_LUNAS
                && $pesanan->customer) {
                $customer = $pesanan->customer()->lockForUpdate()->first();
                if ($customer) {
                    $customer->increment('saldo', $pesanan->total_harga);
                    $catatanRefund = ' Saldo deposit dikembalikan Rp '
                        .number_format((float) $pesanan->total_harga, 0, ',', '.').'.';
                }
            }

            // 4) Tarik poin bila pernah diberikan (defensif; normalnya poin
            // baru diberikan saat pesanan Selesai dan Selesai tidak bisa batal).
            $catatanPoin = '';
            $updateData = [
                'status' => Pesanan::STATUS_DIBATALKAN,
                'status_bayar' => Pesanan::BAYAR_DIBATALKAN,
                'kasir_id' => $kasirId ?? $pesanan->kasir_id,
            ];

            if ($pesanan->poin_diberikan && $pesanan->poin_didapat > 0) {
                $customer = $pesanan->customer()->lockForUpdate()->first();
                if ($customer) {
                    $customer->poin = max(0, (int) $customer->poin - (int) $pesanan->poin_didapat);
                    $customer->save();
                    $catatanPoin = ' Poin loyalitas '.$pesanan->poin_didapat.' ditarik kembali.';
                }

                $updateData['poin_diberikan'] = false;
            }

            // 5) Update status + audit log.
            $pesanan->update($updateData);

            PesananLog::create([
                'pesanan_id' => $pesanan->id,
                'user_id' => $userId,
                'dari_status' => $statusLama,
                'ke_status' => Pesanan::STATUS_DIBATALKAN,
                'catatan' => trim($alasan).$catatanVoucher.$catatanRefund.$catatanPoin,
            ]);

            return $pesanan;
        });
    }
}
