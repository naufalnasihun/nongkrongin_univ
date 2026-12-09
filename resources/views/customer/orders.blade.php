@extends('layouts.customer')

@section('title', 'Pesanan Saya')

@section('content')

<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Pesanan Saya</h2>
        <p class="text-sm text-gray-500 mt-1 flex items-center gap-2 flex-wrap">
            Lacak status pesanan Anda di sini.
            <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-100 px-2 py-0.5 rounded-full">
                <span class="status-dot text-emerald-500"></span>
                Live
            </span>
        </p>
    </div>
    <a href="{{ route('customer.dashboard') }}" class="btn-outline">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kembali ke Menu
    </a>
</div>

{{-- Filter riwayat pesanan --}}
<form method="GET" class="card p-4 mb-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 sm:items-end">
        <div class="lg:col-span-2">
            <label class="label">Cari No. Pesanan</label>
            <input type="text" name="search" value="{{ request('search') }}" class="input-field" placeholder="Contoh: ORD-2026...">
        </div>
        <div>
            <label class="label">Status</label>
            <select name="status" class="input-field">
                <option value="">Semua Status</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ $s }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Pembayaran</label>
            <select name="bayar" class="input-field">
                <option value="">Semua</option>
                <option value="{{ \App\Models\Pesanan::BAYAR_BELUM }}" {{ request('bayar') === \App\Models\Pesanan::BAYAR_BELUM ? 'selected' : '' }}>Belum Bayar</option>
                <option value="{{ \App\Models\Pesanan::BAYAR_LUNAS }}" {{ request('bayar') === \App\Models\Pesanan::BAYAR_LUNAS ? 'selected' : '' }}>Lunas</option>
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary flex-1">Filter</button>
            @if (request()->hasAny(['search', 'status', 'bayar', 'dari', 'sampai']))
                <a href="{{ route('customer.orders.index') }}" class="btn-secondary">Reset</a>
            @endif
        </div>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-3 sm:items-end">
        <div>
            <label class="label">Dari Tanggal</label>
            <input type="date" name="dari" value="{{ request('dari') }}" class="input-field">
        </div>
        <div>
            <label class="label">Sampai Tanggal</label>
            <input type="date" name="sampai" value="{{ request('sampai') }}" class="input-field">
        </div>
    </div>
</form>

@php
    $adaFilter = request()->hasAny(['search', 'status', 'bayar', 'dari', 'sampai']);
@endphp

{{-- Polling status pesanan aktif: toast + refresh otomatis saat status berubah. --}}
<div id="customer-polling"
     data-url="{{ route('customer.polling') }}"
     data-interval="10000"
     data-auto-refresh="on"
     hidden></div>

@if ($pesanans->isEmpty())
    <div class="card p-12 text-center">
        <div class="text-5xl mb-4">{{ $adaFilter ? '🔍' : '📋' }}</div>
        <p class="text-gray-500 font-medium">{{ $adaFilter ? 'Tidak ada pesanan yang cocok' : 'Belum ada pesanan' }}</p>
        <p class="text-sm text-gray-400 mt-1">{{ $adaFilter ? 'Coba ubah filter pencarian Anda.' : 'Yuk, pesan makanan favoritmu sekarang!' }}</p>
        @if ($adaFilter)
            <a href="{{ route('customer.orders.index') }}" class="btn-secondary mt-6">Reset Filter</a>
        @else
            <a href="{{ route('customer.dashboard') }}" class="btn-primary mt-6">Lihat Menu</a>
        @endif
    </div>
@else
    <div class="space-y-4">
        @foreach ($pesanans as $pesanan)
            @php
                $steps = ['Menunggu', 'Diproses', 'Siap Diambil', 'Selesai'];
                $currentStep = array_search($pesanan->status, $steps);
                $badgeClass = match($pesanan->status) {
                    'Diproses' => 'badge-diproses',
                    'Siap Diambil' => 'badge-siap',
                    'Selesai' => 'badge-selesai',
                    default => 'badge-menunggu',
                };
                $stepIcons = ['⏳', '👨‍🍳', '✅', '🎉'];
            @endphp

            <div class="card order-card p-5 sm:p-6"
                 data-order-id="{{ $pesanan->id }}"
                 data-order-status="{{ $pesanan->status }}"
                 @if (! $pesanan->isFinal()) data-order-active="1" @endif>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 pb-4 border-b border-gray-100">
                    <div>
                        <div class="flex items-center gap-3 flex-wrap">
                            <h3 class="font-bold text-gray-900">{{ $pesanan->nomor_pesanan }}</h3>
                            <span class="badge {{ $badgeClass }}">
                                @if (! $pesanan->isFinal())
                                    <span class="status-dot"></span>
                                @endif
                                {{ $pesanan->status }}
                            </span>
                            @if ($pesanan->nomor_antrian)
                                <span class="badge bg-emerald-600 text-white">Antrian {{ $pesanan->nomor_antrian }}</span>
                            @endif
                        </div>
                        <p class="text-sm text-gray-500 mt-1">{{ $pesanan->tanggal->format('d M Y, H:i') }}</p>
                    </div>
                    <div class="text-left sm:text-right">
                        @if ($pesanan->diskon > 0)
                            <p class="text-xs text-gray-500">Diskon voucher
                                <span class="font-semibold text-emerald-600">−Rp {{ number_format($pesanan->diskon, 0, ',', '.') }}</span>
                            </p>
                        @endif
                        <p class="text-xs text-gray-500">Total</p>
                        <p class="text-lg font-bold text-emerald-700">Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}</p>
                        <p class="text-xs {{ $pesanan->status_bayar === \App\Models\Pesanan::BAYAR_LUNAS ? 'text-emerald-600' : 'text-amber-600' }} font-medium">{{ $pesanan->status_bayar }}</p>
                        <p class="text-xs text-gray-500 mt-1">{{ \App\Models\Pesanan::METODE_BAYAR[$pesanan->metode_bayar] ?? ucfirst((string) $pesanan->metode_bayar) }}</p>
                    </div>
                </div>

                @if ($pesanan->metode_bayar === 'qris' && $pesanan->status_bayar !== \App\Models\Pesanan::BAYAR_LUNAS && !$pesanan->isFinal())
                    <div class="mb-4 p-4 rounded-2xl border border-amber-200 bg-gradient-to-br from-amber-50 via-white to-amber-50/70">
                        <div class="flex flex-col sm:flex-row gap-4 items-start sm:items-center">
                            <div class="flex-shrink-0">
                                @php
                                    $qrisStatic = \App\Support\Qris::url();
                                    $qrisPayload = rawurlencode('NONGKRONGIN-UNIV|QRIS|PESANAN='.$pesanan->nomor_pesanan.'|TOTAL='.$pesanan->total_harga.'|KODE='.($pesanan->kode_bayar ?? '-'));
                                    $qrisQrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&margin=10&data='.$qrisPayload;
                                @endphp
                                <div class="qr-frame">
                                    @if ($qrisStatic)
                                        <img src="{{ $qrisStatic }}" alt="QRIS" class="w-28 h-28 object-contain rounded-lg bg-white">
                                    @else
                                        <img src="{{ $qrisQrUrl }}" alt="QR QRIS" class="w-28 h-28 object-contain rounded-lg bg-white" loading="lazy">
                                    @endif
                                </div>
                                @if ($qrisStatic)
                                    <a href="{{ $qrisStatic }}" download class="mt-2 inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-emerald-700 hover:bg-emerald-50">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/></svg>
                                        Download QRIS
                                    </a>
                                @endif
                            </div>
                            <div class="text-sm min-w-0">
                                <p class="font-semibold text-amber-900 flex items-center gap-2">
                                    <span class="status-dot text-amber-500"></span>
                                    Menunggu pembayaran QRIS
                                </p>
                                <p class="text-amber-800 mt-1">Scan QR, bayar <b>Rp {{ number_format($pesanan->total_harga, 0, ',', '.') }}</b>, lalu tunjukkan bukti ke kasir.</p>
                                @if ($pesanan->kode_bayar)
                                    <button type="button" data-copy="{{ $pesanan->kode_bayar }}"
                                            class="copy-chip mt-2.5"
                                            title="Klik untuk menyalin kode">
                                        <span class="text-xs font-medium">Kode bayar</span>
                                        <span class="font-mono text-lg font-bold tracking-[0.25em]">{{ $pesanan->kode_bayar }}</span>
                                        <svg class="w-4 h-4 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                    </button>
                                @endif
                                <p class="text-xs text-amber-700 mt-1.5">Klik kode untuk menyalin, lalu tunjukkan ke kasir untuk verifikasi.</p>
                            </div>
                        </div>

                        {{-- Upload bukti bayar QRIS --}}
                        <div class="mt-3 pt-3 border-t border-amber-100">
                            @if ($pesanan->bukti_bayar)
                                <div class="flex items-start gap-3 mb-3">
                                    <a href="{{ asset('storage/'.$pesanan->bukti_bayar) }}" target="_blank"
                                       class="flex-shrink-0 rounded-lg overflow-hidden border border-emerald-200 bg-white p-1">
                                        <img src="{{ asset('storage/'.$pesanan->bukti_bayar) }}" alt="Bukti bayar"
                                             class="w-16 h-16 object-cover rounded">
                                    </a>
                                    <div class="text-xs text-gray-600">
                                        <p class="font-semibold text-emerald-700">Bukti bayar sudah diunggah</p>
                                        <p>Kasir akan memverifikasi pembayaran QRIS kamu.</p>
                                        <a href="{{ asset('storage/'.$pesanan->bukti_bayar) }}" target="_blank" class="text-emerald-700 underline">Lihat gambar</a>
                                    </div>
                                </div>
                            @endif

                            <form action="{{ route('customer.orders.bukti', $pesanan) }}" method="POST"
                                  enctype="multipart/form-data" class="space-y-2">
                                @csrf
                                <label class="block text-xs font-medium text-amber-900">
                                    {{ $pesanan->bukti_bayar ? 'Ganti bukti bayar' : 'Upload bukti bayar' }}
                                </label>
                                <input type="file" name="bukti_bayar" accept="image/jpeg,image/png,image/webp" required
                                       class="block w-full text-xs text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
                                <button type="submit" class="btn-secondary py-1.5 px-3 text-xs">
                                    ⬆️ Kirim Bukti Bayar
                                </button>
                                @error('bukti_bayar')
                                    <p class="text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </form>
                        </div>
                    </div>
                @endif

                @if ($pesanan->metode_bayar === 'deposit' && $pesanan->status_bayar === \App\Models\Pesanan::BAYAR_LUNAS)
                    <div class="mb-4 px-3 py-2 rounded-lg bg-emerald-50 border border-emerald-100 text-xs text-emerald-800">
                        Dibayar otomatis dari saldo deposit.
                    </div>
                @endif

                @if ($pesanan->status === \App\Models\Pesanan::STATUS_DIBATALKAN)
                    <div class="mb-4 flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3">
                        <svg class="w-5 h-5 text-red-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <div>
                            <p class="text-sm font-semibold text-red-800">Pesanan dibatalkan</p>
                            <p class="text-xs text-red-700">Stok dan saldo deposit (bila ada) sudah dikembalikan.</p>
                        </div>
                    </div>
                @else
                <div class="mb-4">
                    <div class="flex items-center justify-between">
                        @foreach ($steps as $i => $step)
                            <div class="flex items-center flex-1">
                                <div class="flex flex-col items-center relative z-10">
                                    <div class="timeline-dot w-9 h-9 rounded-full flex items-center justify-center text-sm font-medium border-2 {{ $i <= $currentStep ? 'bg-gradient-to-br from-emerald-500 to-emerald-700 text-white border-emerald-500 shadow-md shadow-emerald-500/30' : 'bg-white text-gray-400 border-gray-200' }} {{ $i === $currentStep ? 'is-current' : '' }}">
                                        {{ $i <= $currentStep ? $stepIcons[$i] : $i + 1 }}
                                    </div>
                                    <span class="text-xs mt-1.5 text-center {{ $i <= $currentStep ? 'text-emerald-700 font-semibold' : 'text-gray-400' }} hidden sm:block">{{ $step }}</span>
                                </div>
                                @if ($i < 3)
                                    <div class="timeline-line flex-1 h-1 mx-1.5 {{ $i < $currentStep ? 'bg-emerald-200 is-done' : 'bg-gray-200' }}"></div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <div class="space-y-2">
                    @foreach ($pesanan->items as $item)
                        <div class="item-row flex items-center justify-between text-sm rounded-lg px-2 py-1.5 -mx-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <div class="min-w-0">
                                    <span class="text-gray-700">{{ $item->nama_menu }}</span>
                                    @if ($item->menu?->warung)
                                        <p class="text-xs text-emerald-700 font-medium truncate">{{ $item->menu->warung->nama_warung }} · {{ $item->menu->warung->kantin->nama_kantin }}</p>
                                    @endif
                                </div>
                                <span class="text-gray-400 flex-shrink-0">×{{ $item->jumlah }}</span>
                            </div>
                            <span class="text-gray-700 flex-shrink-0 ml-2">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-wrap gap-2 mt-4 pt-3 border-t border-gray-50">
                    <button type="button"
                            data-chat-open
                            data-chat-url="{{ route('customer.orders.chat', $pesanan) }}"
                            data-chat-store="{{ route('customer.orders.chat.store', $pesanan) }}"
                            data-chat-order="{{ $pesanan->nomor_pesanan }}"
                            class="btn-secondary py-1.5 px-3 text-xs">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M21 12c0 4.418-4.03 8-9 8a9.86 9.86 0 01-4-.84L3 20l1.395-3.72A7.92 7.92 0 013 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                        Chat Kasir
                    </button>
                    @if ($pesanan->status === \App\Models\Pesanan::STATUS_MENUNGGU)
                        <form action="{{ route('customer.orders.cancel', $pesanan) }}" method="POST" data-confirm="Batalkan pesanan ini? Stok akan dikembalikan.">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn-danger py-1.5 px-3 text-xs">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                Batalkan Pesanan
                            </button>
                        </form>
                    @endif
                    <a href="{{ route('customer.orders.struk', $pesanan) }}" target="_blank" class="btn-outline py-1.5 px-3 text-xs">🖨️ Lihat Struk</a>
                    <a href="{{ route('customer.orders.struk.pdf', $pesanan) }}" class="btn-secondary py-1.5 px-3 text-xs">⬇️ PDF</a>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-6">
        {{ $pesanans->links() }}
    </div>
@endif

{{-- Modal chat customer <-> kasir --}}
<div id="chatModal" class="hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4">
    <div class="absolute inset-0 bg-gray-900/50 backdrop-blur-sm" data-chat-close></div>

    <div class="relative w-full sm:max-w-lg bg-white rounded-t-3xl sm:rounded-3xl shadow-2xl overflow-hidden animate-fade-in-up">
        <div class="flex items-center justify-between px-4 sm:px-5 py-3.5 border-b border-gray-100">
            <div class="min-w-0">
                <p class="text-sm font-bold text-gray-900 flex items-center gap-2">
                    <span class="status-dot text-emerald-500"></span>
                    Chat Pesanan
                </p>
                <p class="text-xs text-gray-500 truncate" data-chat-title>Pilih pesanan</p>
            </div>
            <button type="button" data-chat-close
                    class="p-2 -m-1 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition-colors"
                    aria-label="Tutup chat">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="p-4" data-chat-panel>
            <div class="chat-messages" data-chat-messages></div>
            <form class="chat-form" data-chat-form>
                @csrf
                <input type="text" data-chat-input maxlength="1000" autocomplete="off"
                       placeholder="Tanya kasir soal pesananmu...">
                <button type="submit" class="btn-primary py-2 px-3 text-xs flex-shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                    Kirim
                </button>
            </form>
            <p class="text-[11px] text-gray-400 mt-2">Pesan tersimpan di database dan bisa dibalas kasir kapan saja.</p>
        </div>
    </div>
</div>

@endsection
