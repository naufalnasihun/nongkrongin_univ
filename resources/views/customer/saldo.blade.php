@extends('layouts.customer')

@section('title', 'Saldo & Top-Up')

@section('content')

<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-900">Saldo & Top-Up</h2>
    <p class="text-sm text-gray-500 mt-1">Isi saldo untuk bayar pesanan lebih cepat tanpa uang tunai.</p>
</div>

@if (session('error'))
    <div class="alert-error mb-6"><span>{{ session('error') }}</span></div>
@endif
@if (session('success'))
    <div class="alert-success mb-6"><span>{{ session('success') }}</span></div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    {{-- Kartu saldo --}}
    <div class="lg:col-span-1">
        <div class="rounded-2xl p-6 bg-gradient-to-br from-emerald-500 to-emerald-700 text-white shadow-lg shadow-emerald-600/20">
            <p class="text-sm text-emerald-50/90">Saldo Aktif</p>
            <p class="text-3xl font-bold mt-2">Rp {{ number_format((float) $customer->saldo, 0, ',', '.') }}</p>
            <div class="mt-4 pt-4 border-t border-white/20 text-xs text-emerald-50/90 space-y-1">
                <p>{{ $customer->nama }} · {{ $customer->nim }}</p>
                <p class="flex items-center justify-between">
                    <span>Poin loyalitas</span>
                    <span class="font-bold text-white">{{ number_format((int) $customer->poin, 0, ',', '.') }} poin</span>
                </p>
                <p class="text-[11px] text-emerald-50/70">Dapat 1 poin per Rp 1.000 pesanan yang selesai.</p>
            </div>
        </div>

        {{-- Form top-up --}}
        <div class="card p-5 mt-6">
            <h4 class="font-bold text-gray-900 mb-1">Ajukan Top-Up</h4>
            <p class="text-xs text-gray-500 mb-4">Bayar via QRIS/tunai lalu konfirmasi ke kasir.</p>

            <form action="{{ route('customer.saldo.topup') }}" method="POST" class="space-y-3">
                @csrf

                <div>
                    <label class="label">Jumlah (Rp)</label>
                    <input type="number" name="jumlah" min="1000" max="2000000" step="1000"
                           value="{{ old('jumlah') }}" class="input-field" placeholder="50000" required>
                    @error('jumlah') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Nominal cepat --}}
                <div class="flex flex-wrap gap-2">
                    @foreach ([20000, 50000, 100000] as $nominal)
                        <button type="button" onclick="document.querySelector('[name=jumlah]').value = {{ $nominal }}"
                                class="px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-emerald-50 hover:text-emerald-700 text-xs font-medium transition-colors">
                            Rp {{ number_format($nominal, 0, ',', '.') }}
                        </button>
                    @endforeach
                </div>

                <div>
                    <label class="label">Metode</label>
                    <select name="metode" id="metodeTopup" class="input-field" required>
                        <option value="qris" {{ old('metode', 'qris') === 'qris' ? 'selected' : '' }}>QRIS</option>
                        <option value="cash" {{ old('metode') === 'cash' ? 'selected' : '' }}>Tunai (di kasir)</option>
                        <option value="transfer" {{ old('metode') === 'transfer' ? 'selected' : '' }}>Transfer</option>
                    </select>
                    @error('metode') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div id="qrisTopupBox" class="hidden rounded-2xl border border-amber-200 bg-gradient-to-br from-amber-50 via-white to-amber-50/70 p-3">
                    <p class="text-xs text-gray-600 mb-2">Scan QRIS lalu kirim pengajuan. Kasir akan konfirmasi setelah pembayaran diterima.</p>
                    <div class="flex flex-col items-center gap-2">
                        @php
                            $qrisStatic = \App\Support\Qris::url();
                        @endphp
                        <div class="qr-frame">
                            @if ($qrisStatic)
                                <img src="{{ $qrisStatic }}" alt="QRIS Nongkrongin Univ" class="w-40 h-40 object-contain rounded-lg bg-white">
                            @else
                                <img id="qrisTopupImg" src="" alt="QR QRIS Topup" class="w-40 h-40 object-contain rounded-lg bg-white" loading="lazy">
                            @endif
                        </div>
                        @if ($qrisStatic)
                            <a href="{{ $qrisStatic }}" download class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-emerald-700 hover:bg-emerald-50">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/></svg>
                                Download QRIS
                            </a>
                        @endif
                        <p class="text-[11px] text-gray-500">QRIS Nongkrongin Univ</p>
                        <p id="qrisTopupNominal" class="text-sm font-semibold text-emerald-700"></p>
                        <p class="text-[11px] text-amber-700 bg-amber-50 border border-amber-100 rounded-md px-2 py-1 text-center">
                            Verifikasi manual oleh kasir (belum gateway otomatis).
                        </p>
                    </div>
                </div>

                <div>
                    <label class="label">Catatan (opsional)</label>
                    <input type="text" name="catatan" value="{{ old('catatan') }}" maxlength="255" class="input-field" placeholder="Contoh: transfer BCA a.n. Budi">
                </div>

                <button type="submit" class="btn-primary w-full">Kirim Pengajuan</button>
            </form>
        </div>
    </div>

    {{-- Riwayat top-up --}}
    <div class="lg:col-span-2">
        <div class="card p-5">
            <h4 class="font-bold text-gray-900 mb-4">Riwayat Top-Up</h4>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-gray-500 border-b border-gray-100">
                            <th class="py-2 pr-3">Tanggal</th>
                            <th class="py-2 pr-3">Jumlah</th>
                            <th class="py-2 pr-3">Metode</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2">Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($topups as $t)
                            @php
                                $badge = match($t->status) {
                                    'Disetujui' => 'badge-tersedia',
                                    'Ditolak' => 'badge-habis',
                                    default => 'badge-menunggu',
                                };
                            @endphp
                            <tr class="border-b border-gray-50">
                                <td class="py-2 pr-3 text-gray-500">{{ $t->created_at->format('d M Y H:i') }}</td>
                                <td class="py-2 pr-3 font-semibold text-gray-800">Rp {{ number_format((float) $t->jumlah, 0, ',', '.') }}</td>
                                <td class="py-2 pr-3 text-gray-600">{{ \App\Models\Topup::METODE[$t->metode] ?? $t->metode }}</td>
                                <td class="py-2 pr-3"><span class="badge {{ $badge }}">{{ $t->status }}</span></td>
                                <td class="py-2 text-gray-500 text-xs">{{ $t->catatan ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-8 text-center text-gray-400">Belum ada riwayat top-up.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $topups->links() }}</div>
        </div>
    </div>
</div>

<script>
(() => {
    const metode = document.getElementById('metodeTopup');
    const box = document.getElementById('qrisTopupBox');
    const jumlah = document.querySelector('[name=jumlah]');
    const img = document.getElementById('qrisTopupImg');
    const nominal = document.getElementById('qrisTopupNominal');
    if (!metode || !box) return;

    function syncQris() {
        const isQris = metode.value === 'qris';
        box.classList.toggle('hidden', !isQris);
        const val = Number(jumlah?.value || 0);
        if (nominal) {
            nominal.textContent = val > 0 ? 'Nominal: Rp ' + val.toLocaleString('id-ID') : 'Masukkan nominal top-up';
        }
        if (img && isQris) {
            const payload = encodeURIComponent('NONGKRONGIN-UNIV|TOPUP|NOMINAL=' + (val > 0 ? val : 0));
            img.src = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&margin=10&data=' + payload;
        }
    }

    metode.addEventListener('change', syncQris);
    jumlah?.addEventListener('input', syncQris);
    document.querySelectorAll('button[onclick*="[name=jumlah]"]').forEach((btn) => {
        btn.addEventListener('click', () => setTimeout(syncQris, 0));
    });
    syncQris();
})();
</script>

@endsection