@extends('layouts.customer')

@section('title', 'Dashboard')

@section('content')

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <div class="lg:col-span-2 space-y-6">

        <div class="card p-6 bg-gradient-to-br from-emerald-600 to-emerald-700 text-white relative overflow-hidden">
            <div class="absolute -right-6 -top-6 text-8xl opacity-10 select-none animate-float">🍔</div>
            <p class="text-emerald-100 text-sm relative">Selamat datang,</p>
            <h2 class="text-2xl font-bold mt-1 relative">{{ $customer->nama }} 👋</h2>
            <div class="flex flex-wrap items-center gap-2 mt-2 relative">
                @if ($customer->nim)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 backdrop-blur text-xs font-medium text-white">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 012-2h0a2 2 0 012 2v1m-4 0h4"/></svg>
                        NIM: {{ $customer->nim }}
                    </span>
                @endif
                @if ($customer->kelas)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 backdrop-blur text-xs font-medium text-white">
                        Kelas {{ $customer->kelas }}
                    </span>
                @endif
            </div>
            <p class="text-emerald-100 text-sm mt-3 relative">Pesan makanan kantin favoritmu tanpa antre. Cepat, praktis, dan nikmat!</p>
        </div>

        @if (! $warungAktif)
            {{-- LANGKAH 1: pilih warung dulu (menu belum ditampilkan) --}}
            <div class="card p-5 bg-gradient-to-br from-emerald-50 to-white border border-emerald-100">
                <h3 class="font-bold text-gray-900 flex items-center gap-2">
                    <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    Pilih Warung Dulu
                </h3>
                <p class="text-sm text-gray-600 mt-1">Satu pesanan hanya bisa berisi menu dari <b>satu warung yang sama</b>. Pilih warung untuk melihat menunya.</p>
            </div>

            @if ($warungKeranjang)
                <div class="card p-4 border-l-4 border-amber-400 bg-amber-50/60">
                    <p class="text-sm text-amber-800">
                        🛒 Keranjangmu saat ini berisi menu dari <b>{{ $warungKeranjang->nama_warung }}</b>. Selesaikan pesanan itu dulu, atau kosongkan keranjang sebelum memesan dari warung lain.
                    </p>
                </div>
            @endif

            @forelse ($kantins as $kantin)
                <div class="card p-5">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="font-semibold text-gray-900 flex items-center gap-2">
                            <span class="text-lg">🏢</span> {{ $kantin->nama_kantin }}
                        </h4>
                        <span class="text-xs text-gray-400">{{ $kantin->warungs->count() }} warung</span>
                    </div>

                    @if ($kantin->warungs->isEmpty())
                        <p class="text-sm text-gray-400">Belum ada warung di kantin ini.</p>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach ($kantin->warungs as $warung)
                                <a href="{{ route('customer.dashboard', ['warung_id' => $warung->id]) }}"
                                   class="group flex items-center gap-3 p-3 rounded-xl border border-gray-200 bg-white hover:border-emerald-300 hover:bg-emerald-50/50 transition-all">
                                    <div class="w-11 h-11 rounded-lg bg-gradient-to-br from-emerald-500 to-emerald-700 text-white flex items-center justify-center text-lg flex-shrink-0 shadow-sm shadow-emerald-600/20">🏪</div>
                                    <div class="min-w-0 flex-1">
                                        <p class="font-semibold text-gray-900 text-sm truncate">{{ $warung->nama_warung }}</p>
                                        <p class="text-xs text-gray-500 truncate">{{ $warung->deskripsi ?? 'Warung kantin' }}</p>
                                        <p class="text-xs text-emerald-700 font-medium mt-0.5">{{ $warung->menu_tersedia_count }} menu tersedia</p>
                                    </div>
                                    <svg class="w-5 h-5 text-gray-300 group-hover:text-emerald-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="card p-12 text-center">
                    <div class="text-5xl mb-4">🏪</div>
                    <p class="text-gray-500">Belum ada warung yang tersedia saat ini.</p>
                </div>
            @endforelse
        @else
            {{-- LANGKAH 2: menu warung terpilih --}}
            <div class="card p-4 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-emerald-500 to-emerald-700 text-white flex items-center justify-center text-xl flex-shrink-0 shadow-sm shadow-emerald-600/20">🏪</div>
                    <div class="min-w-0">
                        <p class="font-bold text-gray-900 truncate">{{ $warungAktif->nama_warung }}</p>
                        <p class="text-xs text-gray-500 truncate">{{ $warungAktif->kantin?->nama_kantin }}</p>
                    </div>
                </div>
                <a href="{{ route('customer.dashboard') }}" class="btn-outline py-2 text-sm whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                    Ganti Warung
                </a>
            </div>

            @if ($warungKeranjang && $warungKeranjang->id !== $warungAktif->id)
                <div class="card p-4 border-l-4 border-amber-400 bg-amber-50/60">
                    <p class="text-sm text-amber-800">
                        🛒 Keranjangmu berisi menu dari <b>{{ $warungKeranjang->nama_warung }}</b>. Selesaikan atau kosongkan keranjang dulu agar bisa memesan dari warung ini.
                    </p>
                </div>
            @endif

            {{-- Pencarian & filter kategori/harga --}}
            <form method="GET" class="card p-4">
                <input type="hidden" name="warung_id" value="{{ $warungAktif->id }}">

            <div class="flex flex-col sm:flex-row gap-3 mb-3">
                <div class="flex-1">
                    <div class="relative">
                        <svg class="w-5 h-5 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari makanan atau minuman..." class="input-field pl-10">
                    </div>
                </div>
                <select name="sort" class="input-field sm:w-44" onchange="this.form.submit()">
                    <option value="">Terbaru</option>
                    <option value="termurah" {{ request('sort') === 'termurah' ? 'selected' : '' }}>Termurah</option>
                    <option value="termahal" {{ request('sort') === 'termahal' ? 'selected' : '' }}>Termahal</option>
                </select>
                <button type="submit" class="btn-primary sm:w-auto">Cari</button>
            </div>
            <div class="flex gap-2 overflow-x-auto">
                @php
                    $ikonKategori = [
                        'makanan' => '🍛 Makanan',
                        'minuman' => '🥤 Minuman',
                        'snack' => '🍟 Snack',
                        'dessert' => '🍰 Dessert',
                    ];
                @endphp
                <a href="{{ route('customer.dashboard', request()->except('kategori')) }}" class="btn-outline whitespace-nowrap py-2 {{ !request('kategori') ? 'bg-emerald-600 text-white border-emerald-600' : '' }}">Semua</a>
                @foreach (\App\Models\Menu::KATEGORI as $value => $label)
                    <a href="{{ route('customer.dashboard', array_merge(request()->except('kategori'), ['kategori' => $value])) }}" class="btn-outline whitespace-nowrap py-2 {{ request('kategori') === $value ? 'bg-emerald-600 text-white border-emerald-600' : '' }}">{{ $ikonKategori[$value] ?? $label }}</a>
                @endforeach
            </div>
        </form>

        @if ($menus->isEmpty())
            <div class="card p-12 text-center">
                <div class="text-5xl mb-4">🍽️</div>
                <p class="text-gray-500">Belum ada menu yang tersedia di warung ini.</p>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach ($menus as $menu)
                    <div class="card overflow-hidden hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300 group">
                        <div class="aspect-video bg-cream flex items-center justify-center overflow-hidden relative">
                            @if ($menu->foto)
                                <img src="{{ asset('storage/' . $menu->foto) }}" alt="{{ $menu->nama_menu }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            @else
                                <span class="text-5xl">🍽️</span>
                            @endif
                            @if ($menu->stok <= 5)
                                <span class="absolute top-2 right-2 badge bg-amber-500 text-white shadow-sm">Sisa {{ $menu->stok }}</span>
                            @else
                                <span class="absolute top-2 right-2 badge-tersedia shadow-sm">Stok {{ $menu->stok }}</span>
                            @endif
                        </div>
                        <div class="p-4">
                            <div class="flex items-start justify-between gap-2">
                                <h4 class="font-semibold text-gray-900">{{ $menu->nama_menu }}</h4>
                                <span class="text-[10px] uppercase tracking-wide font-semibold text-gray-400 flex-shrink-0">{{ $menu->labelKategori() }}</span>
                            </div>
                            @if ($menu->deskripsi)
                                <p class="text-xs text-gray-500 mt-1 line-clamp-2 min-h-[2rem]">{{ $menu->deskripsi }}</p>
                            @else
                                <p class="text-xs text-gray-500 mt-1 line-clamp-2 min-h-[2rem]">Menu spesial {{ $warungAktif->nama_warung }}.</p>
                            @endif
                            <div class="flex items-center justify-between mt-3">
                                <p class="text-lg font-bold text-emerald-700">Rp {{ number_format($menu->harga, 0, ',', '.') }}</p>
                                <form action="{{ route('customer.cart.add', $menu) }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="jumlah" value="1">
                                    <button type="submit" class="btn-primary py-1.5 px-3 text-xs {{ $menu->stok < 1 ? 'opacity-50 cursor-not-allowed' : '' }}" {{ $menu->stok < 1 ? 'disabled' : '' }}>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                        Tambah
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-4">
                {{ $menus->links() }}
            </div>
        @endif
        @endif
    </div>

    <div class="lg:col-span-1">
        <div class="sticky top-20">
            <div class="card p-5" id="cartPanel">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-gray-900 flex items-center gap-2">
                        <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        Keranjang
                    </h3>
                    @if ($jumlahItem > 0)
                        <span class="badge-emerald bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full text-xs font-medium">{{ $jumlahItem }} item</span>
                    @endif
                </div>

                @if ($warungKeranjang)
                    <div class="flex items-center gap-2 px-3 py-2 mb-3 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-medium">
                        <span>🏪</span>
                        <span class="truncate">Warung: {{ $warungKeranjang->nama_warung }}</span>
                    </div>
                @endif

                @if ($items->isEmpty())
                    <div class="text-center py-8">
                        <div class="text-4xl mb-2">🛒</div>
                        <p class="text-sm text-gray-400">Keranjang masih kosong</p>
                        <p class="text-xs text-gray-400 mt-1">Tambahkan menu untuk memulai pesanan</p>
                    </div>
                @else
                    <div class="space-y-3 max-h-72 overflow-y-auto mb-4">
                        @foreach ($items as $item)
                            <div class="flex items-center gap-3 pb-3 border-b border-gray-50 last:border-0">
                                <div class="w-12 h-12 rounded-lg bg-cream flex items-center justify-center flex-shrink-0 overflow-hidden">
                                    @if ($item->menu?->foto)
                                        <img src="{{ asset('storage/' . $item->menu->foto) }}" alt="{{ $item->menu->nama_menu }}" class="w-full h-full object-cover">
                                    @else
                                        <span class="text-xl">🍽️</span>
                                    @endif
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900 truncate">{{ $item->menu?->nama_menu ?? '(menu dihapus)' }}</p>
                                    <p class="text-xs text-gray-500">Rp {{ number_format($item->menu?->harga ?? 0, 0, ',', '.') }}</p>
                                </div>
                                <div class="flex flex-col items-end gap-1">
                                    <form action="{{ route('customer.cart.update', $item) }}" method="POST" class="flex items-center gap-1">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" name="jumlah" value="{{ $item->jumlah - 1 }}" class="w-6 h-6 rounded-md bg-gray-100 text-gray-600 hover:bg-gray-200 flex items-center justify-center text-sm" {{ $item->jumlah <= 1 ? 'disabled' : '' }}>−</button>
                                        <span class="w-6 text-center text-sm font-medium">{{ $item->jumlah }}</span>
                                        <button type="submit" name="jumlah" value="{{ $item->jumlah + 1 }}" class="w-6 h-6 rounded-md bg-gray-100 text-gray-600 hover:bg-gray-200 flex items-center justify-center text-sm">+</button>
                                    </form>
                                    <form action="{{ route('customer.cart.remove', $item) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-red-500 hover:text-red-700">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="border-t border-gray-100 pt-4">
                        <div class="flex items-center justify-between mb-4">
                            <span class="text-gray-600">Total</span>
                            <span class="text-xl font-bold text-emerald-700">Rp {{ number_format($totalKeranjang, 0, ',', '.') }}</span>
                        </div>

                        <form action="{{ route('customer.checkout') }}" method="POST" id="checkoutForm">
                            @csrf

                            {{-- Kode voucher opsional, divalidasi & dihitung di server --}}
                            <label class="block mb-3">
                                <span class="text-xs font-medium text-gray-600">Kode Voucher (opsional)</span>
                                <input type="text" name="kode_voucher" value="{{ old('kode_voucher') }}"
                                       maxlength="40" autocomplete="off"
                                       placeholder="Contoh: HEMAT10"
                                       class="input-field mt-1 text-sm font-mono uppercase tracking-wide">
                                <span class="block text-[11px] text-gray-400 mt-1">Diskon dihitung otomatis saat checkout.</span>
                            </label>

                            @error('kode_voucher')
                                <p class="text-xs text-red-600 mb-2">{{ $message }}</p>
                            @enderror

                            {{-- Pilihan metode pembayaran --}}
                            <p class="text-sm font-semibold text-gray-800 mb-2">Metode Pembayaran</p>
                            <div class="grid grid-cols-3 gap-2 mb-3">
                                @php
                                    $metodeIcons = ['cash' => '💵', 'qris' => '📱', 'deposit' => '💳'];
                                    $metodeDesc = ['cash' => 'Tunai', 'qris' => 'QRIS', 'deposit' => 'Deposit'];
                                @endphp
                                @foreach (\App\Models\Pesanan::METODE_BAYAR as $key => $label)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="metode_bayar" value="{{ $key }}" class="peer sr-only metode-radio"
                                               {{ old('metode_bayar', 'cash') === $key ? 'checked' : '' }} required>
                                        <div class="flex flex-col items-center gap-1 px-2 py-3 rounded-xl border-2 border-gray-200 bg-white text-gray-500 transition-all duration-200
                                                    peer-checked:border-emerald-500 peer-checked:bg-emerald-50 peer-checked:text-emerald-700 peer-checked:shadow-md peer-checked:shadow-emerald-500/15 peer-checked:-translate-y-0.5 peer-checked:ring-2 peer-checked:ring-emerald-100">
                                            <span class="text-xl transition-transform duration-200 peer-checked:scale-110">{{ $metodeIcons[$key] ?? '💰' }}</span>
                                            <span class="text-xs font-semibold">{{ $metodeDesc[$key] ?? $label }}</span>
                                        </div>
                                    </label>
                                @endforeach
                            </div>

                            {{-- Info metode terpilih --}}
                            <div class="text-xs text-gray-500 bg-gray-50/80 rounded-xl p-2.5 mb-3 space-y-2">
                                <div data-info="cash" class="hidden">
                                    Bayar <b>tunai</b> di kasir saat mengambil pesanan. Status pembayaran dikonfirmasi kasir.
                                </div>
                                <div data-info="qris" class="hidden">
                                    <p>Scan <b>QRIS</b> untuk bayar, lalu tunjukkan bukti bayar ke kasir saat pengambilan.</p>
                                    <div class="mt-2 flex flex-col items-center gap-2 rounded-xl border border-amber-200 bg-gradient-to-br from-amber-50 via-white to-amber-50/70 p-3">
                                        @php
                                            $qrisPayload = rawurlencode('NONGKRONGIN-UNIV|QRIS|TOTAL='.$totalKeranjang);
                                            $qrisQrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&margin=10&data='.$qrisPayload;
                                            $qrisImageUrl = \App\Support\Qris::url();
                                        @endphp
                                        <div class="qr-frame">
                                            @if ($qrisImageUrl)
                                                <img src="{{ $qrisImageUrl }}" alt="QRIS Nongkrongin Univ" class="w-40 h-40 object-contain rounded-lg bg-white">
                                            @else
                                                <img src="{{ $qrisQrUrl }}" alt="QR QRIS" class="w-40 h-40 object-contain rounded-lg bg-white" loading="lazy">
                                            @endif
                                        </div>
                                        @if ($qrisImageUrl)
                                            <a href="{{ $qrisImageUrl }}" download class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-emerald-700 hover:bg-emerald-50">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/></svg>
                                                Download QRIS
                                            </a>
                                        @endif
                                        <p class="text-[11px] text-gray-500 text-center">QRIS Nongkrongin Univ</p>
                                        <p class="text-sm font-semibold text-emerald-700">Total: Rp {{ number_format($totalKeranjang, 0, ',', '.') }}</p>
                                        <p class="text-[11px] text-amber-700 bg-amber-50 border border-amber-100 rounded-md px-2 py-1 text-center">
                                            Total di atas belum termasuk voucher. Setelah checkout, total final dan kode verifikasi 4 digit muncul di halaman pesanan.
                                        </p>
                                    </div>
                                </div>
                                <div data-info="deposit" class="hidden">
                                    Saldo <b>deposit</b> dipotong otomatis saat checkout. Pastikan saldo cukup.
                                    <p class="mt-1">Saldo Anda: <b>Rp {{ number_format((float) $customer->saldo, 0, ',', '.') }}</b></p>
                                </div>
                            </div>
                            {{-- Catatan opsional --}}
                            <label class="block mb-3">
                                <span class="text-xs font-medium text-gray-600">Catatan (opsional)</span>
                                <textarea name="catatan" rows="2" maxlength="255"
                                          class="input-field mt-1 text-sm resize-none"
                                          placeholder="Contoh: tanpa sambal, extra pedas...">{{ old('catatan') }}</textarea>
                            </label>

                            @error('metode_bayar')
                                <p class="text-xs text-red-600 mb-2">{{ $message }}</p>
                            @enderror

                            <button type="submit" class="btn-primary w-full">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                                Checkout Pesanan
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

@if ($jumlahItem > 0)
    {{-- Tombol keranjang mengambang untuk mobile --}}
    <button type="button" id="cartFab"
            class="lg:hidden fixed bottom-20 right-4 z-40 flex items-center gap-3 pl-4 pr-5 py-3 rounded-2xl bg-emerald-600 text-white shadow-lg shadow-emerald-600/40 active:scale-95 transition-transform">
        <span class="relative">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            <span class="absolute -top-2 -right-2 min-w-[18px] h-[18px] px-1 rounded-full bg-white text-emerald-700 text-[10px] font-bold flex items-center justify-center">{{ $jumlahItem }}</span>
        </span>
        <span class="text-sm font-semibold">Rp {{ number_format($totalKeranjang, 0, ',', '.') }}</span>
    </button>
@endif

<script>
    // Scroll ke panel keranjang saat tombol mengambang ditekan (mobile).
    document.getElementById('cartFab')?.addEventListener('click', () => {
        document.getElementById('cartPanel')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });

    // Toggle info metode pembayaran di form checkout.
    (function () {
        const radios = document.querySelectorAll('.metode-radio');
        const infos = document.querySelectorAll('[data-info]');
        function sync() {
            const picked = document.querySelector('.metode-radio:checked')?.value;
            infos.forEach((el) => el.classList.toggle('hidden', el.dataset.info !== picked));
        }
        radios.forEach((r) => r.addEventListener('change', sync));
        sync();
    })();
</script>

@endsection
