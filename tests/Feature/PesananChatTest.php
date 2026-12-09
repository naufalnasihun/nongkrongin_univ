<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Kantin;
use App\Models\Kasir;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\PesananMessage;
use App\Models\User;
use App\Models\Warung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PesananChatTest extends TestCase
{
    use RefreshDatabase;

    private User $customerUser;

    private Customer $customer;

    private User $kasirUser;

    private Pesanan $pesanan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customerUser = User::factory()->create();
        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'nim' => '12312312',
            'nama' => 'Chat Customer',
            'kelas' => 'A',
        ]);

        $kasir = User::factory()->create();
        Kasir::create(['user_id' => $kasir->id, 'id_kasir' => 'KSR-CHAT', 'nama' => 'Kasir Chat']);
        $this->kasirUser = $kasir->fresh();

        $warung = Warung::create([
            'kantin_id' => Kantin::create(['nama_kantin' => 'Kantin Chat'])->id,
            'nama_warung' => 'Warung Chat',
        ]);

        Menu::create([
            'warung_id' => $warung->id,
            'nama_menu' => 'Menu Chat',
            'kategori' => 'makanan',
            'harga' => 10000,
            'stok' => 10,
            'ketersediaan' => true,
        ]);

        $this->pesanan = Pesanan::create([
            'customer_id' => $this->customer->id,
            'nama_customer_snapshot' => $this->customer->nama,
            'nim_snapshot' => $this->customer->nim,
            'warung_id' => $warung->id,
            'nomor_pesanan' => 'NRG-CHAT-0001',
            'nomor_antrian' => 'A-001',
            'tanggal' => now(),
            'total_harga' => 10000,
            'status' => Pesanan::STATUS_MENUNGGU,
            'metode_bayar' => 'cash',
            'status_bayar' => Pesanan::BAYAR_BELUM,
        ]);
    }

    public function test_customer_bisa_mengirim_pesan_dan_tersimpan_di_database(): void
    {
        $this->actingAs($this->customerUser)
            ->postJson(route('customer.orders.chat.store', $this->pesanan), [
                'pesan' => 'Kak, es tehnya jangan terlalu manis ya.',
            ])
            ->assertCreated()
            ->assertJsonPath('message.peran', PesananMessage::PERAN_CUSTOMER)
            ->assertJsonPath('message.pesan', 'Kak, es tehnya jangan terlalu manis ya.');

        $this->assertDatabaseHas('pesanan_messages', [
            'pesanan_id' => $this->pesanan->id,
            'user_id' => $this->customerUser->id,
            'peran' => PesananMessage::PERAN_CUSTOMER,
            'pesan' => 'Kak, es tehnya jangan terlalu manis ya.',
        ]);
    }

    public function test_kasir_bisa_membalas_dan_customer_melihat_semua_pesan(): void
    {
        $this->actingAs($this->customerUser)
            ->postJson(route('customer.orders.chat.store', $this->pesanan), ['pesan' => 'Halo kasir.']);

        $this->actingAs($this->kasirUser)
            ->postJson(route('kasir.orders.chat.store', $this->pesanan), ['pesan' => 'Halo, pesanan diproses.'])
            ->assertCreated()
            ->assertJsonPath('message.peran', PesananMessage::PERAN_KASIR);

        $this->actingAs($this->customerUser)
            ->getJson(route('customer.orders.chat', $this->pesanan))
            ->assertOk()
            ->assertJsonCount(2, 'messages')
            ->assertJsonPath('messages.0.pesan', 'Halo kasir.')
            ->assertJsonPath('messages.1.pesan', 'Halo, pesanan diproses.');
    }

    public function test_customer_lain_tidak_bisa_mengakses_chat(): void
    {
        $lain = User::factory()->create();
        Customer::create(['user_id' => $lain->id, 'nim' => '99999999', 'nama' => 'Lain', 'kelas' => 'B']);

        $this->actingAs($lain->fresh())
            ->getJson(route('customer.orders.chat', $this->pesanan))
            ->assertForbidden();

        $this->actingAs($lain->fresh())
            ->postJson(route('customer.orders.chat.store', $this->pesanan), ['pesan' => 'Nyahack'])
            ->assertForbidden();
    }

    public function test_pesan_kosong_ditolak(): void
    {
        $this->actingAs($this->customerUser)
            ->postJson(route('customer.orders.chat.store', $this->pesanan), ['pesan' => '   '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('pesan');
    }
}
