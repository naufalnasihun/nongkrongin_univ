@php
    $isEdit = isset($voucher);
    $action = $isEdit ? route('admin.vouchers.update', $voucher) : route('admin.vouchers.store');
    $mulai = old('mulai_at', optional($voucher->mulai_at ?? null)->format('Y-m-d\TH:i'));
    $berakhir = old('berakhir_at', optional($voucher->berakhir_at ?? null)->format('Y-m-d\TH:i'));
@endphp

<form action="{{ $action }}" method="POST" class="space-y-5">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="kode" class="label">Kode Voucher <span class="text-red-500">*</span></label>
            <input type="text" id="kode" name="kode" required maxlength="40"
                   value="{{ old('kode', $voucher->kode ?? '') }}"
                   placeholder="CONTOH: HEMAT10"
                   class="input-field font-mono uppercase tracking-wide">
            <p class="text-xs text-gray-400 mt-1">Huruf/angka tanpa spasi. Customer memasukkan kode ini saat checkout.</p>
        </div>

        <div>
            <label for="nama" class="label">Nama Voucher <span class="text-red-500">*</span></label>
            <input type="text" id="nama" name="nama" required maxlength="120"
                   value="{{ old('nama', $voucher->nama ?? '') }}"
                   placeholder="Contoh: Diskon Mahasiswa Baru"
                   class="input-field">
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="tipe" class="label">Tipe Diskon <span class="text-red-500">*</span></label>
            <select id="tipe" name="tipe" class="input-field" required>
                <option value="nominal" @selected(old('tipe', $voucher->tipe ?? 'nominal') === 'nominal')>Nominal (Rp)</option>
                <option value="persen" @selected(old('tipe', $voucher->tipe ?? 'nominal') === 'persen')>Persen (%)</option>
            </select>
        </div>

        <div>
            <label for="nilai" class="label">Nilai Diskon <span class="text-red-500">*</span></label>
            <input type="number" id="nilai" name="nilai" required min="0" step="0.01"
                   value="{{ old('nilai', $voucher->nilai ?? '') }}"
                   placeholder="Contoh: 10000 atau 10"
                   class="input-field">
            <p class="text-xs text-gray-400 mt-1">Jika tipe persen, isi 1–100.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label for="min_belanja" class="label">Minimum Belanja</label>
            <input type="number" id="min_belanja" name="min_belanja" min="0" step="0.01"
                   value="{{ old('min_belanja', $voucher->min_belanja ?? 0) }}"
                   class="input-field">
        </div>

        <div>
            <label for="maks_diskon" class="label">Maks. Diskon (opsional)</label>
            <input type="number" id="maks_diskon" name="maks_diskon" min="0" step="0.01"
                   value="{{ old('maks_diskon', $voucher->maks_diskon ?? '') }}"
                   placeholder="Batas maksimal potongan"
                   class="input-field">
        </div>

        <div>
            <label for="kuota" class="label">Kuota (opsional)</label>
            <input type="number" id="kuota" name="kuota" min="1" step="1"
                   value="{{ old('kuota', $voucher->kuota ?? '') }}"
                   placeholder="Kosongkan = tanpa batas"
                   class="input-field">
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="mulai_at" class="label">Mulai Berlaku (opsional)</label>
            <input type="datetime-local" id="mulai_at" name="mulai_at" value="{{ $mulai }}" class="input-field">
        </div>

        <div>
            <label for="berakhir_at" class="label">Berakhir (opsional)</label>
            <input type="datetime-local" id="berakhir_at" name="berakhir_at" value="{{ $berakhir }}" class="input-field">
        </div>
    </div>

    <label class="flex items-center gap-3 px-4 py-3 rounded-xl border border-gray-200 bg-gray-50/60 cursor-pointer">
        <input type="checkbox" name="aktif" value="1" @checked(old('aktif', $voucher->aktif ?? true))
               class="w-4 h-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
        <span>
            <span class="block text-sm font-medium text-gray-800">Voucher aktif</span>
            <span class="block text-xs text-gray-500">Voucher nonaktif tidak bisa dipakai customer.</span>
        </span>
    </label>

    <div class="flex gap-3 pt-4">
        <button type="submit" class="btn-primary flex-1">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Voucher' }}
        </button>
        <a href="{{ route('admin.vouchers.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>
