<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Endpoint polling untuk customer: memantau perubahan status pesanan aktif.
 *
 * Dipakai halaman "Pesanan Saya" agar customer dapat notifikasi (toast)
 * ketika pesanan mulai diproses, siap diambil, atau selesai.
 */
class CustomerPollingController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $customer = Auth::user()?->customer;

        if (! $customer) {
            return response()->json(['aktif' => [], 'counts' => ['aktif' => 0, 'siap' => 0]], 403);
        }

        $aktif = Pesanan::where('customer_id', $customer->id)
            ->whereNotIn('status', [Pesanan::STATUS_SELESAI, Pesanan::STATUS_DIBATALKAN])
            ->orderBy('id')
            ->get(['id', 'nomor_pesanan', 'status', 'status_bayar', 'nomor_antrian', 'total_harga', 'updated_at'])
            ->map(fn (Pesanan $p) => [
                'id' => $p->id,
                'nomor_pesanan' => $p->nomor_pesanan,
                'status' => $p->status,
                'status_bayar' => $p->status_bayar,
                'nomor_antrian' => $p->nomor_antrian,
                'total' => (float) $p->total_harga,
                'updated_at' => $p->updated_at?->toIso8601String(),
            ]);

        return response()->json([
            'aktif' => $aktif,
            'counts' => [
                'aktif' => $aktif->count(),
                'siap' => $aktif->where('status', Pesanan::STATUS_SIAP)->count(),
            ],
            'server_time' => now()->format('H:i:s'),
        ]);
    }
}
