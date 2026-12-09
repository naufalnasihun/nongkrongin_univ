<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Kantin;
use App\Models\Kasir;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use App\Models\Warung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PoinDanBuktiBayarTest extends TestCase
{
    use RefreshDatabase;

    private User $customerUser;

    private Customer $customer;

    private User $kasirUser;

    private Warung $warung;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customerUser = User::factory()->create();
        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'nim' => '66660001',
            'nama' => 'Customer Poin',
            'kelas' => 'A',
        ]);

        $kasirUser = User::factory()->create();
        Kasir::create(['user_id' => $kasirUser->id, 'id_kasir' => 'KSR-POIN', 'nama' => 'Kasir Poin']);
        $this->kasirUser = $kasirUser->fresh();

        $this->warung = Warung::create([
            'kantin_id' => Kantin::create(['nama_kantin' => 'Kantin Poin'])->id,
            'nama_warung' => 'Warung Poin',
        ]);

        Menu::create([
            'warung_id' => $this->warung->id,
            'nama_menu' => 'Menu Poin',
            'kategori' => 'makanan',
            'harga' => 10000,
            'stok' => 50,
            'ketersediaan' => true,
        ]);
    }

    private function buatPesanan(
        int $total = 15500,
        string $status = Pesanan::STATUS_SIAP,
        string $statusBayar = Pesanan::BAYAR_LUNAS,
        string $metode = 'cash',
    ): Pesanan {
        return Pesanan::create([
            'customer_id' => $this->customer->id,
            'nama_customer_snapshot' => $this->customer->nama,
            'nim_snapshot' => $this->customer->nim,
            'warung_id' => $this->warung->id,
            'nomor_pesanan' => 'NRG-POIN-'.str_pad((string) (Pesanan::count() + 1), 4, '0', STR_PAD_LEFT),
            'tanggal' => now(),
            'total_harga' => $total,
            'status' => $status,
            'metode_bayar' => $metode,
            'status_bayar' => $statusBayar,
        ]);
    }

    public function test_poin_diberikan_sekali_saat_pesanan_selesai(): void
    {
        $pesanan = $this->buatPesanan(total: 15500);

        $this->actingAs($this->kasirUser)
            ->patch(route('kasir.orders.status', $pesanan), ['status' => Pesanan::STATUS_SELESAI])
            ->assertSessionHas('success');

        $pesanan->refresh();
        $this->assertSame(Pesanan::STATUS_SELESAI, $pesanan->status);
        $this->assertTrue($pesanan->poin_diberikan);
        $this->assertSame(15, $pesanan->poin_didapat);
        $this->assertSame(15, (int) $this->customer->fresh()->poin);

        // Request kedua tidak menambah poin lagi.
        $this->actingAs($this->kasirUser)
            ->patch(route('kasir.orders.status', $pesanan), ['status' => Pesanan::STATUS_SELESAI])
            ->assertSessionHas('error');

        $this->assertSame(15, (int) $this->customer->fresh()->poin);
    }

    public function test_customer_bisa_upload_bukti_bayar_qris(): void
    {
        Storage::fake('public');

        $pesanan = $this->buatPesanan(
            total: 18000,
            status: Pesanan::STATUS_MENUNGGU,
            statusBayar: Pesanan::BAYAR_BELUM,
            metode: 'qris',
        );

        $file = UploadedFile::fake()->image('bukti.jpg', 300, 300);

        $this->actingAs($this->customerUser)
            ->post(route('customer.orders.bukti', $pesanan), ['bukti_bayar' => $file])
            ->assertSessionHas('success');

        $pesanan->refresh();

        $this->assertNotNull($pesanan->bukti_bayar);
        Storage::disk('public')->assertExists($pesanan->bukti_bayar);

        // Kasir bisa melihat bukti sebelum menandai lunas.
        $this->actingAs($this->kasirUser)
            ->get(route('kasir.orders.show', $pesanan))
            ->assertOk()
            ->assertSee('Bukti bayar dari customer');
    }

    public function test_customer_lain_tidak_bisa_upload_bukti_pesanan_orang(): void
    {
        Storage::fake('public');

        $pesanan = $this->buatPesanan(
            status: Pesanan::STATUS_MENUNGGU,
            statusBayar: Pesanan::BAYAR_BELUM,
            metode: 'qris',
        );

        $lain = User::factory()->create();
        Customer::create(['user_id' => $lain->id, 'nim' => '66660002', 'nama' => 'Orang Lain', 'kelas' => 'B']);

        $this->actingAs($lain->fresh())
            ->post(route('customer.orders.bukti', $pesanan), [
                'bukti_bayar' => UploadedFile::fake()->image('bukti.jpg'),
            ])
            ->assertForbidden();

        $this->assertNull($pesanan->fresh()->bukti_bayar);
    }
}
