<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Models\PesananMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Chat per pesanan antara customer dan kasir.
 *
 * Semua pesan tersimpan di tabel `pesanan_messages`, jadi riwayat
 * komunikasi tetap ada walau halaman ditutup atau browser di-refresh.
 */
class PesananChatController extends Controller
{
    public function index(Pesanan $pesanan): JsonResponse
    {
        $user = Auth::user();
        $this->pastikanPeserta($pesanan);

        // Tandai pesan lawan bicara sudah dibaca.
        $pesanan->messages()
            ->where('peran', '!=', $this->peranUser($user))
            ->whereNull('dibaca_at')
            ->update(['dibaca_at' => now()]);

        $messages = $pesanan->messages()
            ->with('user:id,name')
            ->get()
            ->map(fn (PesananMessage $m) => $this->formatPesan($m));

        return response()->json([
            'messages' => $messages,
            'pesanan' => [
                'id' => $pesanan->id,
                'nomor_pesanan' => $pesanan->nomor_pesanan,
                'status' => $pesanan->status,
            ],
        ]);
    }

    public function store(Request $request, Pesanan $pesanan): JsonResponse
    {
        $this->pastikanPeserta($pesanan);

        $validated = $request->validate([
            'pesan' => ['required', 'string', 'max:1000'],
        ], [
            'pesan.required' => 'Tulis pesan terlebih dahulu.',
            'pesan.max' => 'Pesan maksimal 1000 karakter.',
        ]);

        $pesan = $pesanan->messages()->create([
            'user_id' => Auth::id(),
            'peran' => $this->peranUser(Auth::user()),
            'pesan' => trim($validated['pesan']),
        ]);

        $pesan->load('user:id,name');

        return response()->json([
            'message' => $this->formatPesan($pesan),
        ], 201);
    }

    private function pastikanPeserta(Pesanan $pesanan): void
    {
        $user = Auth::user();

        if ($user?->customer && $pesanan->customer_id === $user->customer->id) {
            return;
        }

        if ($user?->kasir || $user?->admin) {
            return;
        }

        abort(403, 'Anda tidak berhak mengakses chat pesanan ini.');
    }

    private function peranUser($user): string
    {
        if ($user?->customer) {
            return PesananMessage::PERAN_CUSTOMER;
        }

        if ($user?->kasir) {
            return PesananMessage::PERAN_KASIR;
        }

        return PesananMessage::PERAN_ADMIN;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatPesan(PesananMessage $pesan): array
    {
        $sayaSendiri = $pesan->user_id === Auth::id();

        return [
            'id' => $pesan->id,
            'peran' => $pesan->peran,
            'nama' => $pesan->nama_pengirim,
            'pesan' => $pesan->pesan,
            'milik_saya' => $sayaSendiri,
            'waktu' => $pesan->created_at?->format('H:i'),
            'tanggal' => $pesan->created_at?->format('d M Y'),
        ];
    }
}
