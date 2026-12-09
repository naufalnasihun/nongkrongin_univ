@extends('layouts.admin')

@section('title', 'Voucher Diskon')
@section('page-title', 'Voucher Diskon')

@section('content')

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h3 class="text-xl font-bold text-gray-900">Daftar Voucher</h3>
        <p class="text-sm text-gray-500 mt-1">Buat kode promo untuk potongan harga pesanan customer.</p>
    </div>
    <a href="{{ route('admin.vouchers.create') }}" class="btn-primary">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
        Tambah Voucher
    </a>
</div>

@if ($vouchers->isEmpty())
    <div class="card p-12 text-center">
        <div class="text-5xl mb-4">🎟️</div>
        <p class="text-gray-500">Belum ada voucher. Klik "Tambah Voucher" untuk membuat promo pertama.</p>
    </div>
@else
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50/80 text-left text-xs uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Diskon</th>
                        <th class="px-4 py-3">Min. Belanja</th>
                        <th class="px-4 py-3">Pemakaian</th>
                        <th class="px-4 py-3">Periode</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($vouchers as $voucher)
                        <tr class="hover:bg-emerald-50/40 transition-colors">
                            <td class="px-4 py-3">
                                <p class="font-mono font-bold text-gray-900">{{ $voucher->kode }}</p>
                                <p class="text-xs text-gray-500">{{ $voucher->nama }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="font-semibold text-emerald-700">
                                    @if ($voucher->tipe === \App\Models\Voucher::TIPE_PERSEN)
                                        {{ rtrim(rtrim(number_format((float) $voucher->nilai, 2, ',', '.'), '0'), ',') }}%
                                    @else
                                        Rp {{ number_format((float) $voucher->nilai, 0, ',', '.') }}
                                    @endif
                                </span>
                                @if ($voucher->maks_diskon)
                                    <p class="text-xs text-gray-500">maks Rp {{ number_format((float) $voucher->maks_diskon, 0, ',', '.') }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-700">
                                Rp {{ number_format((float) $voucher->min_belanja, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3">
                                <span class="font-medium text-gray-800">{{ $voucher->usages_count }}</span>
                                <span class="text-gray-400">/ {{ $voucher->kuota ?? '∞' }}</span>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600">
                                @if ($voucher->mulai_at || $voucher->berakhir_at)
                                    {{ optional($voucher->mulai_at)->format('d M Y') ?? '—' }}
                                    <span class="text-gray-400">s/d</span>
                                    {{ optional($voucher->berakhir_at)->format('d M Y') ?? '—' }}
                                @else
                                    <span class="text-gray-400">Tanpa batas</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="badge {{ $voucher->aktif ? 'badge-selesai' : 'badge-habis' }}">
                                    {{ $voucher->aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.vouchers.edit', $voucher) }}" class="btn-outline py-1.5 px-3 text-xs">Edit</a>
                                    <form action="{{ route('admin.vouchers.destroy', $voucher) }}" method="POST"
                                          data-confirm="Hapus voucher {{ $voucher->kode }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger py-1.5 px-3 text-xs">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">{{ $vouchers->links() }}</div>
@endif

@endsection
