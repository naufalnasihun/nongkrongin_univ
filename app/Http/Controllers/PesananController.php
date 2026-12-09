<?php

namespace App\Http\Controllers;

use App\Models\Kantin;
use App\Models\Keranjang;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\PesananLog;
use App\Models\Warung;
use App\Services\PesananService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PesananController extends Controller
{
    public function adminIndex(Request $request)
    {
        // Eager-load warung & kantin agar kolom "Lokasi" tidak N+1.
        $query = Pesanan::with(['customer', 'warung.kantin', 'items.menu.warung.kantin'])->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            // Dikelompokkan dalam closure supaya tidak "bocor" ke filter lain
            // (tanpa grouping, orWhere akan membatalkan kondisi status).
            $query->where(function ($q) use ($search) {
                $q->where('nomor_pesanan', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('nama', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('status_bayar')) {
            $query->where('status_bayar', $request->status_bayar);
        }

        $pesanans = $query->paginate(15)->withQueryString();

        return view('admin.orders.index', compact('pesanans'));
    }

    public function customerDashboard(Request $request)
    {
        $customer = Auth::user()->customer;

        // Menu hanya ditampilkan SETELAH customer memilih warung, supaya
        // pesanan selalu berasal dari satu warung (sesuai aturan checkout).
        $warungAktif = $request->filled('warung_id')
            ? Warung::with('kantin')->find($request->warung_id)
            : null;

        $menus = null;

        if ($warungAktif) {
            $query = Menu::with('warung.kantin')
                ->tersedia()
                ->where('warung_id', $warungAktif->id);

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where('nama_menu', 'like', "%{$search}%");
            }

            // Filter kategori berbasis kolom enum (bukan lagi string-match nama menu).
            if ($request->filled('kategori')) {
                $query->kategori($request->kategori);
            }

            // Filter rentang harga.
            if ($request->filled('harga_min')) {
                $query->where('harga', '>=', (int) $request->harga_min);
            }

            if ($request->filled('harga_max')) {
                $query->where('harga', '<=', (int) $request->harga_max);
            }

            // Urutan.
            $sort = $request->input('sort');
            match ($sort) {
                'termurah' => $query->orderBy('harga'),
                'termahal' => $query->orderByDesc('harga'),
                default => $query->latest(),
            };

            $menus = $query->paginate(12)->withQueryString();
        }

        $keranjang = Keranjang::where('customer_id', $customer->id)
            ->with('items.menu.warung')
            ->first();

        $items = $keranjang?->items ?? collect();
        $totalKeranjang = $items->sum('subtotal');
        $jumlahItem = $items->sum('jumlah');

        // Warung asal isi keranjang (untuk info & penjagaan aturan satu warung).
        $warungKeranjang = $items->first()?->menu?->warung;

        // Daftar kantin + warungnya (beserta jumlah menu tersedia) untuk langkah pemilihan.
        $kantins = Kantin::with(['warungs' => fn ($q) => $q
            ->withCount(['menus as menu_tersedia_count' => fn ($m) => $m->tersedia()])
            ->orderBy('nama_warung')])
            ->orderBy('nama_kantin')
            ->get();

        return view('customer.dashboard', compact(
            'menus',
            'items',
            'totalKeranjang',
            'jumlahItem',
            'customer',
            'kantins',
            'warungAktif',
            'warungKeranjang'
        ));
    }

    public function customerOrders(Request $request)
    {
        $customerId = Auth::user()->customer->id;

        $query = Pesanan::where('customer_id', $customerId)
            ->with('items.menu.warung.kantin');

        // Filter status pesanan.
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter status pembayaran.
        if ($request->filled('bayar')) {
            $query->where('status_bayar', $request->bayar);
        }

        // Pencarian nomor pesanan.
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('nomor_pesanan', 'like', "%{$search}%");
        }

        // Rentang tanggal.
        if ($request->filled('dari')) {
            $query->whereDate('tanggal', '>=', $request->dari);
        }
        if ($request->filled('sampai')) {
            $query->whereDate('tanggal', '<=', $request->sampai);
        }

        $pesanans = $query->latest()->paginate(10)->withQueryString();

        $statuses = [
            Pesanan::STATUS_MENUNGGU,
            Pesanan::STATUS_DIPROSES,
            Pesanan::STATUS_SIAP,
            Pesanan::STATUS_SELESAI,
            Pesanan::STATUS_DIBATALKAN,
        ];

        return view('customer.orders', compact('pesanans', 'statuses'));
    }

    /**
     * Struk versi cetak untuk customer (hanya pesanan miliknya).
     */
    public function struk(Pesanan $pesanan)
    {
        $this->pastikanMilikCustomer($pesanan);

        $pesanan->load(['customer', 'kasir', 'items', 'warung.kantin']);

        return view('kasir.struk', compact('pesanan'));
    }

    /**
     * Struk PDF untuk customer (hanya pesanan miliknya).
     */
    public function strukPdf(Pesanan $pesanan)
    {
        $this->pastikanMilikCustomer($pesanan);

        $pesanan->load(['customer', 'kasir', 'items', 'warung.kantin']);

        $pdf = Pdf::loadView('kasir.struk-pdf', [
            'pesanan' => $pesanan,
        ])->setPaper([0, 0, 226.77, 600], 'portrait');

        return $pdf->download("struk-{$pesanan->nomor_pesanan}.pdf");
    }

    /**
     * Upload bukti bayar untuk pesanan QRIS. Kasir melihat gambar ini
     * sebelum menandai pesanan lunas.
     */
    public function uploadBukti(Request $request, Pesanan $pesanan)
    {
        $this->pastikanMilikCustomer($pesanan);

        if ($pesanan->metode_bayar !== 'qris') {
            return back()->with('error', 'Upload bukti bayar hanya untuk pesanan QRIS.');
        }

        if ($pesanan->status_bayar === Pesanan::BAYAR_LUNAS) {
            return back()->with('error', 'Pesanan ini sudah lunas.');
        }

        if ($pesanan->isFinal()) {
            return back()->with('error', 'Pesanan sudah final, bukti bayar tidak bisa diubah.');
        }

        $request->validate([
            'bukti_bayar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'bukti_bayar.required' => 'Pilih foto bukti bayar terlebih dahulu.',
            'bukti_bayar.image' => 'File harus berupa gambar.',
            'bukti_bayar.mimes' => 'Format gambar harus JPG, PNG, atau WEBP.',
            'bukti_bayar.max' => 'Ukuran gambar maksimal 2 MB.',
        ]);

        if ($pesanan->bukti_bayar) {
            Storage::disk('public')->delete($pesanan->bukti_bayar);
        }

        $path = $request->file('bukti_bayar')->store('bukti-bayar', 'public');

        $pesanan->update(['bukti_bayar' => $path]);

        PesananLog::create([
            'pesanan_id' => $pesanan->id,
            'user_id' => Auth::id(),
            'dari_status' => $pesanan->status,
            'ke_status' => $pesanan->status,
            'catatan' => 'Customer mengunggah bukti pembayaran QRIS.',
        ]);

        return back()->with('success', 'Bukti bayar berhasil diunggah. Kasir akan memverifikasi.');
    }

    private function pastikanMilikCustomer(Pesanan $pesanan): void
    {
        if ($pesanan->customer_id !== Auth::user()->customer->id) {
            abort(403, 'Anda tidak berhak melihat pesanan ini.');
        }
    }

    /**
     * Customer membatalkan pesanannya sendiri selama masih "Menunggu".
     * Stok dikembalikan; saldo deposit (bila sudah terpotong) di-refund.
     */
    public function cancel(Pesanan $pesanan, PesananService $pesananService)
    {
        $this->pastikanMilikCustomer($pesanan);

        if ($pesanan->status !== Pesanan::STATUS_MENUNGGU) {
            return back()->with('error', 'Pesanan hanya bisa dibatalkan selama masih menunggu konfirmasi kasir.');
        }

        // Pembayaran tunai/QRIS tidak punya saldo yang bisa direfund otomatis.
        // Arahkan customer ke kasir agar pengembalian uang diproses manual.
        if ($pesanan->status_bayar === Pesanan::BAYAR_LUNAS && $pesanan->metode_bayar !== 'deposit') {
            return back()->with('error', 'Pesanan sudah dibayar. Hubungi kasir untuk pembatalan dan pengembalian dana.');
        }

        try {
            $pesananService->batalkan($pesanan, 'Dibatalkan oleh customer.', Auth::id(), null, true);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pesanan {$pesanan->nomor_pesanan} dibatalkan. Stok & saldo (bila ada) sudah dikembalikan.");
    }

    /**
     * Admin membatalkan pesanan secara paksa (mis. pesanan bermasalah).
     * Aturan restock & refund sama persis dengan pembatalan kasir/customer.
     */
    public function adminCancel(Pesanan $pesanan, PesananService $pesananService)
    {
        try {
            $pesananService->batalkan($pesanan, 'Dibatalkan oleh admin.', Auth::id());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Pesanan {$pesanan->nomor_pesanan} dibatalkan admin. Stok & saldo (bila ada) sudah dikembalikan.");
    }
}
