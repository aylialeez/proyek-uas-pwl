<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KacangHijauAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_katalog_menu_dan_filter_kategori_dapat_diakses_publik(): void
    {
        $kat1 = Kategori::create(['nama_kategori' => 'Minuman']);
        $kat2 = Kategori::create(['nama_kategori' => 'Bubur']);

        Menu::create([
            'nama_menu'   => 'Sari Kacang Ijo Original',
            'harga'       => 8000,
            'stok'        => 10,
            'ukuran_ml'   => 350,
            'id_kategori' => $kat1->id_kategori,
        ]);
        Menu::create([
            'nama_menu'   => 'Bubur SumSum Kacang Ijo',
            'harga'       => 10000,
            'stok'        => 0,
            'id_kategori' => $kat2->id_kategori,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Sari Kacang Ijo Original')
            ->assertSee('Bubur SumSum Kacang Ijo');

        $this->get('/?kategori=' . $kat1->id_kategori)
            ->assertOk()
            ->assertSee('Sari Kacang Ijo Original')
            ->assertDontSee('Bubur SumSum Kacang Ijo');

        $this->get('/menu/stok')->assertOk()->assertSee('Sari Kacang Ijo Original');
    }

    public function test_pelanggan_registrasi_keranjang_checkout_kurangi_stok_dan_nota(): void
    {
        $kat = Kategori::create(['nama_kategori' => 'Minuman']);
        $menu = Menu::create([
            'nama_menu'   => 'Sari Kacang Ijo Sea Salt',
            'harga'       => 10000,
            'stok'        => 15,
            'ukuran_ml'   => 350,
            'id_kategori' => $kat->id_kategori,
        ]);

        $menuHabis = Menu::create([
            'nama_menu'   => 'Sari Kacang Ijo Habis',
            'harga'       => 10000,
            'stok'        => 0,
            'ukuran_ml'   => 350,
            'id_kategori' => $kat->id_kategori,
        ]);

        // Registrasi pelanggan
        $registerResponse = $this->post('/register', [
            'name'                  => 'Pelanggan Baru',
            'email'                 => 'baru@pelanggan.test',
            'no_hp'                 => '08123456789',
            'wilayah'               => 'Kabupaten Blitar',
            'alamat'                => 'Jl. Garum No. 1',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $registerResponse->assertRedirect('/');
        $this->assertAuthenticated();

        // Menu habis tidak bisa masuk keranjang
        $this->post(route('keranjang.tambah', $menuHabis->id_menu))
            ->assertSessionHas('error');

        // Tambah menu tersedia ke keranjang
        $this->post(route('keranjang.tambah', $menu->id_menu), ['jumlah' => 2])
            ->assertSessionHas('success');

        // Check Out dari keranjang (Pesan Antar Kabupaten Blitar = ongkir 20.000)
        $checkoutResponse = $this->post(route('checkout.simpan'), [
            'mode'               => 'keranjang',
            'metode_pengambilan' => 'Pesan Antar',
            'metode_pembayaran'  => 'QRIS',
            'wilayah'            => 'Kabupaten Blitar',
            'alamat'             => 'Jl. Garum No. 1',
            'no_hp'              => '08123456789',
            'items'              => [
                ['id_menu' => $menu->id_menu, 'jumlah' => 3],
            ],
        ]);

        $transaksi = Transaksi::firstOrFail();
        $checkoutResponse->assertRedirect(route('nota', $transaksi->id_transaksi));

        // Total = (3 * 10.000) + 20.000 = 50.000
        $this->assertEquals(50000, $transaksi->total_harga);
        $this->assertEquals('Baru', $transaksi->status_transaksi);

        // Stok otomatis berkurang dari 15 menjadi 12
        $this->assertEquals(12, $menu->fresh()->stok);

        // Nota dapat diakses pelanggan
        $this->get(route('nota', $transaksi->id_transaksi))
            ->assertOk()
            ->assertSee($transaksi->kodeNota())
            ->assertSee('Sari Kacang Ijo Sea Salt');

        // Pelanggan dapat melihat riwayat dan membatalkan pesanan berstatus Baru -> stok kembali
        $this->get(route('pelanggan.riwayat'))->assertOk()->assertSee($transaksi->kodeNota());
        $this->patch(route('pelanggan.batal', $transaksi->id_transaksi))
            ->assertSessionHas('success');

        $this->assertEquals('Dibatalkan', $transaksi->fresh()->status_transaksi);
        $this->assertEquals(15, $menu->fresh()->stok);
    }

    public function test_admin_crud_kategori_menu_stok_transaksi_dan_laporan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pelanggan = User::factory()->create(['role' => 'pelanggan']);

        // Pelanggan tidak boleh akses halaman admin
        $this->actingAs($pelanggan)->get('/admin')->assertStatus(403);

        // Admin login dan kelola kategori
        $this->actingAs($admin);
        $this->post(route('admin.kategori.store'), ['nama_kategori' => 'Minuman Herbal'])
            ->assertRedirect(route('admin.kategori.index'));
        $kategori = Kategori::where('nama_kategori', 'Minuman Herbal')->firstOrFail();

        // Admin tambah menu
        $this->post(route('admin.menu.store'), [
            'nama_menu'   => 'Sari Kacang Ijo Jahe',
            'harga'       => 11000,
            'stok'        => 5,
            'ukuran_ml'   => 350,
            'id_kategori' => $kategori->id_kategori,
            'deskripsi'   => 'Hangat dan segar',
        ])->assertRedirect(route('admin.menu.index'));
        $menu = Menu::where('nama_menu', 'Sari Kacang Ijo Jahe')->firstOrFail();

        // Admin tambah stok cepat
        $this->post(route('admin.menu.stok', $menu->id_menu), ['tambah_stok' => 10])
            ->assertSessionHas('success');
        $this->assertEquals(15, $menu->fresh()->stok);

        // Admin catat pesanan manual (offline/WhatsApp)
        $this->post(route('admin.transaksi.store'), [
            'user_id'            => $pelanggan->id,
            'id_menu'            => $menu->id_menu,
            'jumlah'             => 2,
            'sumber_pesanan'     => 'Chat Media Sosial',
            'metode_pengambilan' => 'Ambil di Tempat',
            'metode_pembayaran'  => 'Tunai (COD)',
            'status_transaksi'   => 'Diproses',
        ])->assertRedirect();

        $trx = Transaksi::firstOrFail();
        $this->assertEquals(13, $menu->fresh()->stok);
        $this->assertEquals(22000, $trx->total_harga);

        // Admin ubah status menjadi Selesai dan cek dashboard laporan
        $this->patch(route('admin.transaksi.status', $trx->id_transaksi), [
            'status_transaksi' => 'Selesai',
        ])->assertSessionHas('success');
        $this->assertEquals('Selesai', $trx->fresh()->status_transaksi);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Sari Kacang Ijo Jahe')
            ->assertSee('22.000');

        // Jika admin ubah status ke Dibatalkan, stok kembali 15
        $this->patch(route('admin.transaksi.status', $trx->id_transaksi), [
            'status_transaksi' => 'Dibatalkan',
        ])->assertSessionHas('success');
        $this->assertEquals(15, $menu->fresh()->stok);
    }
}
