<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\Kantin;
use App\Models\Kasir;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\PesananItem;
use App\Models\User;
use App\Models\Warung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pembatalan pesanan (customer & kasir), refund deposit, dan verifikasi QRIS.
 */
class PesananCancelTest extends TestCase
{
    use RefreshDatabase;

    private User $customerUser;

    private Customer $customer;

    private User $kasirUser;

    private Warung $warung;

    private Menu $menu;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customerUser = User::factory()->create();
        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'nim' => '77778888',
            'nama' => 'Customer Cancel',
            'kelas' => 'A',
            'saldo' => 0,
        ]);

        $kasir = User::factory()->create();
        Kasir::create(['user_id' => $kasir->id, 'id_kasir' => 'KSR-CXL', 'nama' => 'Kasir Cancel']);
        $this->kasirUser = $kasir->fresh();

        $this->warung = Warung::create([
            'kantin_id' => Kantin::create(['nama_kantin' => 'Kantin Cancel'])->id,
            'nama_warung' => 'Warung Cancel',
        ]);

        $this->menu = Menu::create([
            'warung_id' => $this->warung->id,
            'nama_menu' => 'Menu Cancel',
            'kategori' => 'makanan',
            'harga' => 10000,
            'stok' => 8,
            'ketersediaan' => true,
        ]);
    }

    private function buatPesanan(string $status = 'Menunggu', string $metode = 'cash'): Pesanan
    {
        $pesanan = Pesanan::create([
            'customer_id' => $this->customer->id,
            'nama_customer_snapshot' => $this->customer->nama,
            'nim_snapshot' => $this->customer->nim,
            'warung_id' => $this->warung->id,
            'nomor_pesanan' => 'NRG-CXL-'.random_int(1000, 9999),
            'nomor_antrian' => 'A-001',
            'tanggal' => now(),
            'total_harga' => 20000,
            'status' => $status,
            'metode_bayar' => $metode,
            'status_bayar' => 'Belum Bayar',
        ]);

        PesananItem::create([
            'pesanan_id' => $pesanan->id,
            'menu_id' => $this->menu->id,
            'nama_menu_snapshot' => 'Menu Cancel',
            'jumlah' => 2,
            'harga' => 10000,
            'harga_snapshot' => 10000,
            'subtotal' => 20000,
        ]);

        return $pesanan;
    }

    public function test_customer_bisa_batalkan_dan_stok_kembali(): void
    {
        $pesanan = $this->buatPesanan();

        $this->actingAs($this->customerUser)
            ->patch(route('customer.orders.cancel', $pesanan))
            ->assertSessionHas('success');

        $this->assertSame(Pesanan::STATUS_DIBATALKAN, $pesanan->fresh()->status);
        $this->assertSame(10, $this->menu->fresh()->stok, 'Stok +2 harus kembali.');
    }

    public function test_customer_tidak_bisa_batalkan_setelah_diproses(): void
    {
        $pesanan = $this->buatPesanan(status: 'Diproses');

        $this->actingAs($this->customerUser)
            ->patch(route('customer.orders.cancel', $pesanan))
            ->assertSessionHas('error');

        $this->assertSame('Diproses', $pesanan->fresh()->status);
    }

    public function test_customer_tidak_bisa_batalkan_pesanan_tunai_yang_sudah_lunas(): void
    {
        $pesanan = $this->buatPesanan();
        $pesanan->update(['metode_bayar' => 'cash', 'status_bayar' => Pesanan::BAYAR_LUNAS]);

        $this->actingAs($this->customerUser)
            ->patch(route('customer.orders.cancel', $pesanan))
            ->assertSessionHas('error');

        $this->assertSame(Pesanan::STATUS_MENUNGGU, $pesanan->fresh()->status);
        $this->assertSame(8, $this->menu->fresh()->stok, 'Stok tidak boleh berubah.');
    }

    public function test_customer_tidak_bisa_batalkan_pesanan_orang_lain(): void
    {
        $pesanan = $this->buatPesanan();
        $lain = User::factory()->create();
        Customer::create(['user_id' => $lain->id, 'nim' => '99990000', 'nama' => 'Lain', 'kelas' => 'B']);

        $this->actingAs($lain->fresh())
            ->patch(route('customer.orders.cancel', $pesanan))
            ->assertForbidden();
    }

    public function test_batal_pesanan_deposit_mengembalikan_saldo(): void
    {
        $this->customer->update(['saldo' => 50000]);
        $pesanan = $this->buatPesanan();
        $pesanan->update(['metode_bayar' => 'deposit', 'status_bayar' => Pesanan::BAYAR_LUNAS]);
        $this->customer->update(['saldo' => 30000]); // sudah terpotong 20rb

        $this->actingAs($this->customerUser)
            ->patch(route('customer.orders.cancel', $pesanan))
            ->assertSessionHas('success');

        $this->assertEquals(50000, (float) $this->customer->fresh()->saldo, 'Saldo 20rb harus dikembalikan.');
        $this->assertSame(Pesanan::BAYAR_DIBATALKAN, $pesanan->fresh()->status_bayar);
    }

    public function test_kasir_batal_pesanan_deposit_refund_saldo(): void
    {
        $this->customer->update(['saldo' => 50000]);
        $pesanan = $this->buatPesanan(status: 'Diproses');
        $pesanan->update(['metode_bayar' => 'deposit', 'status_bayar' => Pesanan::BAYAR_LUNAS]);
        $this->customer->update(['saldo' => 30000]);

        $this->actingAs($this->kasirUser)
            ->patch(route('kasir.orders.status', $pesanan), ['status' => 'Dibatalkan'])
            ->assertSessionHas('success');

        $this->assertEquals(50000, (float) $this->customer->fresh()->saldo);
        $this->assertSame(Pesanan::STATUS_DIBATALKAN, $pesanan->fresh()->status);
        $this->assertSame(10, $this->menu->fresh()->stok);
    }

    public function test_checkout_qris_membuat_kode_bayar(): void
    {
        $this->actingAs($this->customerUser)
            ->post(route('customer.cart.add', $this->menu), ['jumlah' => 1]);

        $this->actingAs($this->customerUser)
            ->post(route('customer.checkout'), ['metode_bayar' => 'qris'])
            ->assertRedirect(route('customer.orders.index'));

        $pesanan = Pesanan::first();
        $this->assertMatchesRegularExpression('/^\d{4}$/', (string) $pesanan->kode_bayar);
    }

    public function test_kasir_harus_masukkan_kode_qris_yang_benar(): void
    {
        $pesanan = $this->buatPesanan(metode: 'qris');
        $pesanan->update(['kode_bayar' => '1234']);

        $this->actingAs($this->kasirUser)
            ->patch(route('kasir.orders.paid', $pesanan), ['metode_bayar' => 'qris', 'kode_bayar' => '9999'])
            ->assertSessionHas('error');

        $this->assertSame('Belum Bayar', $pesanan->fresh()->status_bayar);

        $this->actingAs($this->kasirUser)
            ->patch(route('kasir.orders.paid', $pesanan), ['metode_bayar' => 'qris', 'kode_bayar' => '1234'])
            ->assertSessionHas('success');

        $this->assertSame(Pesanan::BAYAR_LUNAS, $pesanan->fresh()->status_bayar);
    }

    public function test_admin_bisa_batalkan_pesanan_dan_refund(): void
    {
        $adminUser = User::factory()->create();
        Admin::create([
            'user_id' => $adminUser->id,
            'id_admin' => 'ADM-CXL',
            'nama' => 'Admin Cancel',
        ]);

        $this->customer->update(['saldo' => 50000]);
        $pesanan = $this->buatPesanan(status: 'Siap Diambil');
        $pesanan->update(['metode_bayar' => 'deposit', 'status_bayar' => Pesanan::BAYAR_LUNAS]);
        $this->customer->update(['saldo' => 30000]);

        $this->actingAs($adminUser->fresh())
            ->patch(route('admin.orders.cancel', $pesanan))
            ->assertSessionHas('success');

        $this->assertSame(Pesanan::STATUS_DIBATALKAN, $pesanan->fresh()->status);
        $this->assertEquals(50000, (float) $this->customer->fresh()->saldo);
        $this->assertSame(10, $this->menu->fresh()->stok);
    }

    public function test_polling_customer_mengembalikan_pesanan_aktif_saja(): void
    {
        $aktif = $this->buatPesanan(status: 'Diproses');
        $selesai = $this->buatPesanan(status: 'Selesai');

        $resp = $this->actingAs($this->customerUser)
            ->getJson(route('customer.polling'))
            ->assertOk()
            ->assertJsonPath('counts.aktif', 1)
            ->assertJsonPath('aktif.0.id', $aktif->id)
            ->assertJsonPath('aktif.0.status', 'Diproses')
            ->assertJsonPath('aktif.0.nomor_pesanan', $aktif->nomor_pesanan);

        $this->assertNotContains($selesai->id, array_column($resp->json('aktif'), 'id'));
    }

    public function test_polling_customer_menolak_role_lain(): void
    {
        $this->actingAs($this->kasirUser)
            ->get(route('customer.polling'))
            ->assertRedirect(route('kasir.dashboard'));
    }
}
