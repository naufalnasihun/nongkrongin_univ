<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Customer;
use App\Models\Kantin;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use App\Models\Warung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoucherCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function buatCustomer(string $nim = '55550001'): User
    {
        $user = User::factory()->create();

        Customer::create([
            'user_id' => $user->id,
            'nim' => $nim,
            'nama' => 'Customer Voucher',
            'kelas' => 'A',
        ]);

        return $user->fresh();
    }

    private function buatMenu(int $harga = 10000, int $stok = 20): Menu
    {
        $warung = Warung::create([
            'kantin_id' => Kantin::create(['nama_kantin' => 'Kantin Voucher'])->id,
            'nama_warung' => 'Warung Voucher',
        ]);

        return Menu::create([
            'warung_id' => $warung->id,
            'nama_menu' => 'Menu Voucher',
            'kategori' => 'makanan',
            'harga' => $harga,
            'stok' => $stok,
            'ketersediaan' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function buatVoucher(array $overrides = []): Voucher
    {
        return Voucher::create(array_merge([
            'kode' => 'HEMAT10',
            'nama' => 'Diskon 10 Persen',
            'tipe' => Voucher::TIPE_PERSEN,
            'nilai' => 10,
            'min_belanja' => 0,
            'maks_diskon' => 5000,
            'kuota' => 5,
            'aktif' => true,
        ], $overrides));
    }

    public function test_admin_bisa_membuat_dan_melihat_voucher(): void
    {
        $adminUser = User::factory()->create();
        Admin::create(['user_id' => $adminUser->id, 'id_admin' => 'ADM-VCR', 'nama' => 'Admin Voucher']);

        $this->actingAs($adminUser->fresh())
            ->post(route('admin.vouchers.store'), [
                'kode' => 'hemat25',
                'nama' => 'Diskon 25 Ribu',
                'tipe' => 'nominal',
                'nilai' => 25000,
                'min_belanja' => 50000,
                'kuota' => 10,
                'aktif' => '1',
            ])
            ->assertRedirect(route('admin.vouchers.index'));

        $this->assertDatabaseHas('vouchers', [
            'kode' => 'HEMAT25',
            'tipe' => 'nominal',
            'aktif' => true,
        ]);

        $voucher = Voucher::where('kode', 'HEMAT25')->firstOrFail();

        $this->actingAs($adminUser->fresh())
            ->get(route('admin.vouchers.index'))
            ->assertOk()
            ->assertSee('HEMAT25');

        $this->actingAs($adminUser->fresh())
            ->get(route('admin.vouchers.edit', $voucher))
            ->assertOk()
            ->assertSee('Diskon 25 Ribu');
    }

    public function test_voucher_dengan_nilai_nol_ditolak_admin(): void
    {
        $adminUser = User::factory()->create();
        Admin::create(['user_id' => $adminUser->id, 'id_admin' => 'ADM-VCR2', 'nama' => 'Admin Voucher 2']);

        $this->actingAs($adminUser->fresh())
            ->post(route('admin.vouchers.store'), [
                'kode' => 'NOL',
                'nama' => 'Voucher Nol',
                'tipe' => 'nominal',
                'nilai' => 0,
                'aktif' => '1',
            ])
            ->assertSessionHasErrors('nilai');

        $this->assertDatabaseMissing('vouchers', ['kode' => 'NOL']);
    }

    public function test_checkout_dengan_voucher_menghitung_diskon_dan_mencatat_pemakaian(): void
    {
        $customer = $this->buatCustomer();
        $menu = $this->buatMenu(harga: 10000);
        $voucher = $this->buatVoucher();

        $this->actingAs($customer)->post(route('customer.cart.add', $menu), ['jumlah' => 3]);

        $this->actingAs($customer)
            ->post(route('customer.checkout'), [
                'metode_bayar' => 'cash',
                'kode_voucher' => 'hemat10',
            ])
            ->assertRedirect(route('customer.orders.index'));

        $pesanan = Pesanan::firstOrFail();

        $this->assertEquals(30000, (float) $pesanan->total_harga + (float) $pesanan->diskon);
        $this->assertEquals(3000, (float) $pesanan->diskon);
        $this->assertEquals(27000, (float) $pesanan->total_harga);
        $this->assertSame($voucher->id, $pesanan->voucher_id);

        $this->assertDatabaseHas('voucher_usages', [
            'voucher_id' => $voucher->id,
            'customer_id' => $customer->customer->id,
            'pesanan_id' => $pesanan->id,
        ]);

        $this->actingAs($customer)
            ->get(route('customer.orders.struk', $pesanan))
            ->assertOk()
            ->assertSee('Subtotal')
            ->assertSee('Diskon HEMAT10')
            ->assertSee('Rp 3.000');
    }

    public function test_voucher_ditolak_bila_minimum_belanja_tidak_terpenuhi(): void
    {
        $customer = $this->buatCustomer('55550002');
        $menu = $this->buatMenu(harga: 10000);
        $voucher = $this->buatVoucher(['min_belanja' => 50000]);

        $this->actingAs($customer)->post(route('customer.cart.add', $menu), ['jumlah' => 2]);

        $this->actingAs($customer)
            ->post(route('customer.checkout'), [
                'metode_bayar' => 'cash',
                'kode_voucher' => $voucher->kode,
            ])
            ->assertSessionHas('error');

        $this->assertSame(0, Pesanan::count());
        $this->assertSame(0, VoucherUsage::count());
        $this->assertSame(20, $menu->fresh()->stok);
    }

    public function test_batal_pesanan_mengembalikan_pemakaian_voucher(): void
    {
        $customer = $this->buatCustomer('55550003');
        $menu = $this->buatMenu(harga: 10000);
        $voucher = $this->buatVoucher(['kuota' => 1]);

        $this->actingAs($customer)->post(route('customer.cart.add', $menu), ['jumlah' => 2]);
        $this->actingAs($customer)
            ->post(route('customer.checkout'), [
                'metode_bayar' => 'cash',
                'kode_voucher' => $voucher->kode,
            ])
            ->assertRedirect(route('customer.orders.index'));

        $pesanan = Pesanan::firstOrFail();
        $this->assertSame(1, VoucherUsage::count());

        $this->actingAs($customer)
            ->patch(route('customer.orders.cancel', $pesanan))
            ->assertSessionHas('success');

        $this->assertSame(0, VoucherUsage::count());

        // Kuota kembali, customer boleh memakai kode yang sama lagi.
        $this->actingAs($customer)->post(route('customer.cart.add', $menu), ['jumlah' => 1]);
        $this->actingAs($customer)
            ->post(route('customer.checkout'), [
                'metode_bayar' => 'cash',
                'kode_voucher' => $voucher->kode,
            ])
            ->assertRedirect(route('customer.orders.index'));

        $this->assertSame(2, Pesanan::count());
        $this->assertSame(1, VoucherUsage::count());
    }

    public function test_voucher_tidak_bisa_dipakai_dua_kali_oleh_customer_yang_sama(): void
    {
        $customer = $this->buatCustomer('55550004');
        $menu = $this->buatMenu(harga: 10000);
        $voucher = $this->buatVoucher(['kuota' => 10]);

        $this->actingAs($customer)->post(route('customer.cart.add', $menu), ['jumlah' => 1]);
        $this->actingAs($customer)
            ->post(route('customer.checkout'), ['metode_bayar' => 'cash', 'kode_voucher' => $voucher->kode])
            ->assertRedirect(route('customer.orders.index'));

        $this->actingAs($customer)->post(route('customer.cart.add', $menu), ['jumlah' => 1]);
        $this->actingAs($customer)
            ->post(route('customer.checkout'), ['metode_bayar' => 'cash', 'kode_voucher' => $voucher->kode])
            ->assertSessionHas('error');

        $this->assertSame(1, Pesanan::count());
    }
}
