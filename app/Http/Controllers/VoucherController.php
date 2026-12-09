<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VoucherController extends Controller
{
    public function index()
    {
        $vouchers = Voucher::withCount('usages')
            ->latest()
            ->paginate(15);

        return view('admin.vouchers.index', compact('vouchers'));
    }

    public function create()
    {
        return view('admin.vouchers.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);

        Voucher::create($validated);

        return redirect()
            ->route('admin.vouchers.index')
            ->with('success', "Voucher {$validated['kode']} berhasil ditambahkan.");
    }

    public function edit(Voucher $voucher)
    {
        return view('admin.vouchers.edit', compact('voucher'));
    }

    public function update(Request $request, Voucher $voucher)
    {
        $validated = $this->validated($request, $voucher);

        $voucher->update($validated);

        return redirect()
            ->route('admin.vouchers.index')
            ->with('success', "Voucher {$voucher->kode} berhasil diperbarui.");
    }

    public function destroy(Voucher $voucher)
    {
        if ($voucher->usages()->exists()) {
            return back()->with('error', 'Voucher sudah pernah dipakai, tidak boleh dihapus. Nonaktifkan saja.');
        }

        $voucher->delete();

        return back()->with('success', 'Voucher berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Voucher $voucher = null): array
    {
        $request->merge([
            'kode' => strtoupper(trim((string) $request->input('kode'))),
        ]);

        $validated = $request->validate([
            'kode' => [
                'required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('vouchers', 'kode')->ignore($voucher?->id),
            ],
            'nama' => ['required', 'string', 'max:120'],
            'tipe' => ['required', Rule::in(Voucher::TIPES)],
            'nilai' => array_merge(
                ['required', 'numeric', 'gt:0'],
                $request->input('tipe') === Voucher::TIPE_PERSEN ? ['max:100'] : []
            ),
            'min_belanja' => ['nullable', 'numeric', 'min:0'],
            'maks_diskon' => ['nullable', 'numeric', 'min:0'],
            'kuota' => ['nullable', 'integer', 'min:1'],
            'aktif' => ['nullable', 'boolean'],
            'mulai_at' => ['nullable', 'date'],
            'berakhir_at' => ['nullable', 'date', 'after_or_equal:mulai_at'],
        ], [
            'kode.regex' => 'Kode hanya boleh huruf, angka, strip, dan garis bawah.',
            'kode.unique' => 'Kode voucher sudah dipakai.',
            'nilai.gt' => 'Nilai diskon harus lebih dari 0.',
            'nilai.max' => 'Diskon persen maksimal 100.',
            'berakhir_at.after_or_equal' => 'Tanggal berakhir tidak boleh sebelum tanggal mulai.',
        ]);

        $validated['aktif'] = $request->boolean('aktif');
        $validated['min_belanja'] = $validated['min_belanja'] ?? 0;
        $validated['maks_diskon'] = $validated['maks_diskon'] ?? null;

        return $validated;
    }
}
