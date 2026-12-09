@extends('layouts.admin')

@section('title', 'Edit Voucher')
@section('page-title', 'Edit Voucher')

@section('content')

<div class="max-w-3xl mx-auto">
    <a href="{{ route('admin.vouchers.index') }}" class="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-emerald-600 mb-6">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        Kembali ke daftar voucher
    </a>

    <div class="card p-6 sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-6">
            <div>
                <h3 class="text-lg font-bold text-gray-900 mb-1">Edit Voucher {{ $voucher->kode }}</h3>
                <p class="text-sm text-gray-500">Sudah dipakai {{ $voucher->usages()->count() }} kali.</p>
            </div>
            <span class="badge {{ $voucher->aktif ? 'badge-selesai' : 'badge-habis' }}">
                {{ $voucher->aktif ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>

        @if ($errors->any())
            <div class="alert-error mb-6">
                <svg class="w-5 h-5 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div>
                    <p class="font-medium">Perbaiki kesalahan berikut:</p>
                    <ul class="text-sm mt-1 list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @include('admin.vouchers._form')
    </div>
</div>

@endsection
