<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\KeranjangItemRequest;
use App\Models\Customer;
use App\Models\Keranjang;
use App\Models\KeranjangItem;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\PesananItem;
use App\Models\PesananLog;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use App\Models\Warung;
use App\Services\NomorAntrianService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KeranjangController extends Controller
{
    private function getCustomerId(): int
    {
        return Auth::user()->customer->id;
    }

    private function getKeranjang(): Keranjang
    {
        return Keranjang::firstOrCreate([
            'customer_id' => $this->getCustomerId(),
        ]);
    }

    public function add(KeranjangItemRequest $request, Menu $menu)
    {
        $jumlah = (int) $request->validated()['jumlah'];
        $keranjang = $this->getKeranjang();

        try {
            DB::transaction(function () use ($keranjang, $menu, $jumlah) {
                // Lock menu agar cek stok & penambahan keranjang konsisten
                // walau ada customer lain yang checkout bersamaan.
                $menu = Menu::whereKey($menu->id)->lockForUpdate()->first();

                if (! $menu || ! $menu->ketersediaan) {
                    throw new \RuntimeException('Menu ini sedang tidak tersedia.');
                }

                // Keranjang hanya boleh berisi menu dari satu warung yang sama.
                $itemWarungLain = KeranjangItem::where('keranjang_id', $keranjang->id)
                    ->whereHas('menu', fn ($q) => $q->where('warung_id', '!=', $menu->warung_id))
                    ->with('menu.warung')
                    ->first();

                if ($itemWarungLain) {
                    $namaWarung = $itemWarungLain->menu?->warung?->nama_warung ?? 'warung lain';

                    throw new \RuntimeException("Keranjang Anda berisi menu dari {$namaWarung}. Selesaikan atau kosongkan keranjang dulu sebelum memesan dari warung ini.");
                }

                // Cegah quantity keranjang melebihi stok yang tersedia.
                $sisaStok = max($menu->stok - $this->jumlahDiKeranjang($keranjang->id, $menu->id), 0);

                if ($jumlah > $sisaStok) {
                    throw new \RuntimeException("Stok {$menu->nama_menu} tersisa {$sisaStok}. Tidak dapat menambah {$jumlah}.");
                }

                $existingItem = KeranjangItem::where('keranjang_id', $keranjang->id)
                    ->where('menu_id', $menu->id)
                    ->lockForUpdate()
                    ->first();

                if ($existingItem) {
                    $existingItem->jumlah += $jumlah;
                    $existingItem->subtotal = $existingItem->jumlah * $menu->harga;
                    $existingItem->save();
                } else {
                    KeranjangItem::create([
                        'keranjang_id' => $keranjang->id,
                        'menu_id' => $menu->id,
                        'jumlah' => $jumlah,
                        'subtotal' => $jumlah * $menu->harga,
                    ]);
                }
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "{$menu->nama_menu} ditambahkan ke keranjang.");
    }

    public function update(KeranjangItemRequest $request, KeranjangItem $item)
    {
        $keranjang = $this->getKeranjang();

        if ($item->keranjang_id !== $keranjang->id) {
            abort(403);
        }

        $jumlah = (int) $request->validated()['jumlah'];
        $menu = $item->menu;

        if (! $menu || ! $menu->ketersediaan) {
            return back()->with('error', 'Menu tidak tersedia.');
        }

        if ($jumlah > $menu->stok) {
            return back()->with('error', "Stok {$menu->nama_menu} hanya {$menu->stok}.");
        }

        $item->jumlah = $jumlah;
        $item->subtotal = $jumlah * $menu->harga;
        $item->save();

        return back()->with('success', 'Jumlah diperbarui.');
    }

    public function remove(KeranjangItem $item)
    {
        $keranjang = $this->getKeranjang();

        if ($item->keranjang_id !== $keranjang->id) {
            abort(403);
        }

        $item->delete();

        return back()->with('success', 'Item dihapus dari keranjang.');
    }

    public function checkout(CheckoutRequest $request)
    {
        $customerId = $this->getCustomerId();
        $metodeBayar = $request->validated('metode_bayar');
        $catatan = $request->validated('catatan');
        $kodeVoucher = $request->validated('kode_voucher');

        try {
            $pesanan = DB::transaction(function () use ($customerId, $metodeBayar, $catatan, $kodeVoucher) {
                // Lock keranjang agar tidak ada perubahan bersamaan.
                $keranjang = Keranjang::where('customer_id', $customerId)
                    ->lockForUpdate()
                    ->first();

                $items = $keranjang
                    ? KeranjangItem::where('keranjang_id', $keranjang->id)
                        ->lockForUpdate()
                        ->get()
                    : collect();

                if ($items->isEmpty()) {
                    throw new \RuntimeException('Keranjang Anda kosong.');
                }

                // Lock baris menu (SELECT ... FOR UPDATE) supaya decrement stok
                // dan validasi ketersediaan bersifat atomik -> mencegah oversell.
                $menuIds = $items->pluck('menu_id')->all();
                $menus = Menu::whereIn('id', $menuIds)->lockForUpdate()->get()->keyBy('id');

                $totalHarga = 0;
                $barisPesanan = [];

                foreach ($items as $item) {
                    $menu = $menus->get($item->menu_id);

                    if (! $menu || ! $menu->ketersediaan) {
                        throw new \RuntimeException('Menu '.($menu?->nama_menu ?? 'tidak ditemukan').' tidak tersedia.');
                    }

                    if ($menu->stok < $item->jumlah) {
                        throw new \RuntimeException("Stok {$menu->nama_menu} tidak cukup (tersisa {$menu->stok}).");
                    }

                    $harga = $menu->harga;
                    $subtotal = $harga * $item->jumlah;
                    $totalHarga += $subtotal;

                    $barisPesanan[] = [
                        'menu' => $menu,
                        'jumlah' => $item->jumlah,
                        'harga' => $harga,
                        'subtotal' => $subtotal,
                    ];
                }

                // Semua item harus dari warung yang sama agar antrian jelas.
                $warungIds = collect($barisPesanan)->pluck('menu.warung_id')->unique();
                if ($warungIds->count() > 1) {
                    throw new \RuntimeException('Pesanan hanya boleh berisi menu dari satu warung. Pisahkan pesanan Anda.');
                }

                $warungId = $warungIds->first();
                $warung = $warungId ? Warung::find($warungId) : null;

                // ---- Voucher diskon ----
                // Dihitung penuh di server; input customer hanya kode voucher.
                $subtotalHarga = (float) $totalHarga;
                $voucher = null;
                $diskon = 0.0;

                if ($kodeVoucher) {
                    $voucher = Voucher::where('kode', $kodeVoucher)
                        ->lockForUpdate()
                        ->first();

                    if (! $voucher) {
                        throw new \RuntimeException('Kode voucher tidak ditemukan.');
                    }

                    if (! $voucher->aktif) {
                        throw new \RuntimeException('Voucher ini sedang tidak aktif.');
                    }

                    if ($voucher->mulai_at && $voucher->mulai_at->isFuture()) {
                        throw new \RuntimeException('Voucher belum bisa dipakai (periode belum mulai).');
                    }

                    if ($voucher->berakhir_at && $voucher->berakhir_at->isPast()) {
                        throw new \RuntimeException('Voucher sudah kedaluwarsa.');
                    }

                    if ($subtotalHarga < (float) $voucher->min_belanja) {
                        throw new \RuntimeException(
                            'Minimum belanja untuk voucher ini Rp '.number_format((float) $voucher->min_belanja, 0, ',', '.').'.'
                        );
                    }

                    if (! $voucher->masihAdaKuota()) {
                        throw new \RuntimeException('Kuota voucher sudah habis.');
                    }

                    if (VoucherUsage::where('voucher_id', $voucher->id)
                        ->where('customer_id', $customerId)
                        ->exists()) {
                        throw new \RuntimeException('Anda sudah pernah memakai voucher ini.');
                    }

                    $diskon = (float) $voucher->hitungDiskon($subtotalHarga);

                    if ($diskon <= 0) {
                        throw new \RuntimeException('Voucher tidak menghasilkan potongan untuk pesanan ini.');
                    }
                }

                $totalHarga = max(0, $subtotalHarga - $diskon);

                $antrian = $warung
                    ? app(NomorAntrianService::class)->generate($warung)
                    : null;

                // Snapshot identitas customer saat pesanan dibuat supaya
                // riwayat pesanan/struk tidak berubah bila data customer diedit.
                $customer = Customer::where('id', $customerId)->lockForUpdate()->first();

                if ($metodeBayar === 'deposit') {
                    $saldo = (float) ($customer?->saldo ?? 0);
                    if ($saldo < (float) $totalHarga) {
                        throw new \RuntimeException(
                            'Saldo deposit tidak cukup (saldo: Rp '.number_format($saldo, 0, ',', '.').', total: Rp '.number_format((float) $totalHarga, 0, ',', '.').').'
                        );
                    }
                }

                $statusBayar = $metodeBayar === 'deposit' ? Pesanan::BAYAR_LUNAS : Pesanan::BAYAR_BELUM;

                $pesanan = Pesanan::create([
                    'customer_id' => $customerId,
                    'nama_customer_snapshot' => $customer?->nama,
                    'nim_snapshot' => $customer?->nim,
                    'warung_id' => $warungId,
                    'nomor_pesanan' => $this->generateNomorPesanan(),
                    'nomor_antrian' => $antrian,
                    'tanggal' => now(),
                    'total_harga' => $totalHarga,
                    'diskon' => $diskon,
                    'voucher_id' => $voucher?->id,
                    'status' => Pesanan::STATUS_MENUNGGU,
                    'metode_bayar' => $metodeBayar,
                    'status_bayar' => $statusBayar,
                    // Kode verifikasi manual untuk QRIS (dicocokkan kasir).
                    'kode_bayar' => $metodeBayar === 'qris'
                        ? str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT)
                        : null,
                ]);

                if ($metodeBayar === 'deposit' && $customer) {
                    $customer->decrement('saldo', $totalHarga);
                }

                if ($voucher) {
                    VoucherUsage::create([
                        'voucher_id' => $voucher->id,
                        'customer_id' => $customerId,
                        'pesanan_id' => $pesanan->id,
                        'diskon' => $diskon,
                    ]);
                }

                foreach ($barisPesanan as $baris) {
                    PesananItem::create([
                        'pesanan_id' => $pesanan->id,
                        'menu_id' => $baris['menu']->id,
                        'nama_menu_snapshot' => $baris['menu']->nama_menu,
                        'jumlah' => $baris['jumlah'],
                        'harga' => $baris['harga'],
                        'harga_snapshot' => $baris['harga'],
                        'subtotal' => $baris['subtotal'],
                    ]);

                    // Decrement stok secara atomik.
                    $baris['menu']->decrement('stok', $baris['jumlah']);

                    if ($baris['menu']->fresh()->stok <= 0) {
                        $baris['menu']->update(['ketersediaan' => false]);
                    }
                }

                $catatanLog = "Pesanan dibuat oleh customer. Metode bayar: {$metodeBayar}.";
                if ($voucher && $diskon > 0) {
                    $catatanLog .= " Voucher {$voucher->kode} dipakai, potongan Rp ".number_format($diskon, 0, ',', '.').'.';
                }
                if ($metodeBayar === 'deposit') {
                    $catatanLog .= ' Saldo deposit terpotong Rp '.number_format((float) $totalHarga, 0, ',', '.').'.';
                }
                if ($catatan) {
                    $catatanLog .= " Catatan: {$catatan}";
                }

                PesananLog::create([
                    'pesanan_id' => $pesanan->id,
                    'user_id' => Auth::id(),
                    'dari_status' => null,
                    'ke_status' => Pesanan::STATUS_MENUNGGU,
                    'catatan' => $catatanLog,
                ]);

                // Kosongkan keranjang.
                KeranjangItem::where('keranjang_id', $keranjang->id)->delete();

                return $pesanan;
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('customer.orders.index')
            ->with('success', "Pesanan {$pesanan->nomor_pesanan} berhasil dibuat! Silakan tunggu konfirmasi kasir.");
    }

    /**
     * Nomor pesanan unik dengan sequence harian: NRG-YYYYMMDD-0001.
     */
    private function generateNomorPesanan(): string
    {
        $prefix = 'NRG-'.now()->format('Ymd').'-';

        $nomorTerakhir = Pesanan::where('nomor_pesanan', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('nomor_pesanan')
            ->value('nomor_pesanan');

        $urutan = 1;
        if ($nomorTerakhir && preg_match('/(\d{4})$/', $nomorTerakhir, $m)) {
            $urutan = ((int) $m[1]) + 1;
        }

        // Retry bila ternyata bentrok (race antar transaksi / format lama).
        for ($i = 0; $i < 10; $i++) {
            $kandidat = $prefix.str_pad((string) ($urutan + $i), 4, '0', STR_PAD_LEFT);

            if (! Pesanan::where('nomor_pesanan', $kandidat)->exists()) {
                return $kandidat;
            }
        }

        return $prefix.now()->format('His').random_int(10, 99);
    }

    private function jumlahDiKeranjang(int $keranjangId, int $menuId): int
    {
        return (int) KeranjangItem::where('keranjang_id', $keranjangId)
            ->where('menu_id', $menuId)
            ->sum('jumlah');
    }
}
