<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KacangHijauAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_membuat_2_admin_tanpa_pelanggan_dummy_dan_mengisi_transaksi_selesai(): void
    {
        $this->seed(DatabaseSeeder::class);
        $jumlahTransaksiAwal = Transaksi::count();
        // Jalankan ulang untuk memastikan tidak terjadi duplikasi akun owner/admin maupun transaksi dummy
        $this->seed(DatabaseSeeder::class);

        $this->assertEquals(2, User::where('role', 'admin')->count());
        $this->assertEquals(0, User::where('role', 'pelanggan')->count());
        $this->assertEquals($jumlahTransaksiAwal, Transaksi::count());

        // Pastikan halaman login tidak menampilkan kredensial owner/admin
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('admin@kacanghijau.test')
            ->assertDontSee('admin123')
            ->assertDontSee('owner2@kacanghijau.test');

        $this->assertDatabaseHas('users', ['email' => 'admin@kacanghijau.test', 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['email' => 'owner2@kacanghijau.test', 'role' => 'admin']);

        // Pastikan ada data transaksi Selesai agar grafik batang & laporan keuangan langsung muncul
        $this->assertGreaterThanOrEqual(5, Transaksi::where('status_transaksi', Transaksi::STATUS_SELESAI)->count());

        $admin = User::where('email', 'admin@kacanghijau.test')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('grafikPenjualan')
            ->assertSee('Status Selesai');
    }

    public function test_katalog_menu_dan_placeholder_foto_dapat_diakses_publik(): void
    {
        $kat1 = Kategori::create(['nama_kategori' => 'Minuman']);
        $kat2 = Kategori::create(['nama_kategori' => 'Bubur']);

        Menu::create([
            'nama_menu' => 'Sari Kacang Ijo Original',
            'harga' => 8000,
            'stok' => 10,
            'ukuran_ml' => 350,
            'id_kategori' => $kat1->id_kategori,
        ]);
        Menu::create([
            'nama_menu' => 'Bubur SumSum Kacang Ijo',
            'harga' => 10000,
            'stok' => 0,
            'id_kategori' => $kat2->id_kategori,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Sari Kacang Ijo Original')
            ->assertSee('Bubur SumSum Kacang Ijo')
            ->assertSee('images/menu-placeholder.svg');

        $this->get('/?kategori=' . $kat1->id_kategori)
            ->assertOk()
            ->assertSee('Sari Kacang Ijo Original')
            ->assertDontSee('Bubur SumSum Kacang Ijo');

        $this->get('/menu/stok')->assertOk()->assertSee('Sari Kacang Ijo Original');
    }

    public function test_pelanggan_registrasi_realtime_checkout_tersimpan_dengan_status_diproses(): void
    {
        $kat = Kategori::create(['nama_kategori' => 'Minuman']);
        $menu = Menu::create([
            'nama_menu' => 'Sari Kacang Ijo Sea Salt',
            'harga' => 10000,
            'stok' => 15,
            'ukuran_ml' => 350,
            'id_kategori' => $kat->id_kategori,
        ]);

        $menuHabis = Menu::create([
            'nama_menu' => 'Sari Kacang Ijo Habis',
            'harga' => 10000,
            'stok' => 0,
            'ukuran_ml' => 350,
            'id_kategori' => $kat->id_kategori,
        ]);

        // Registrasi pelanggan real-time masuk ke tabel users dengan role pelanggan
        $registerResponse = $this->post('/register', [
            'name' => 'Pelanggan Baru',
            'email' => 'baru@pelanggan.test',
            'no_hp' => '08123456789',
            'wilayah' => 'Kabupaten Blitar',
            'alamat' => 'Jl. Garum No. 1',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);
        $registerResponse->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'baru@pelanggan.test',
            'role' => 'pelanggan',
        ]);

        // Menu habis tidak bisa masuk keranjang
        $this->post(route('keranjang.tambah', $menuHabis->id_menu))
            ->assertSessionHas('error');

        // Tambah menu tersedia ke keranjang
        $this->post(route('keranjang.tambah', $menu->id_menu), ['jumlah' => 2])
            ->assertSessionHas('success');

        // Check Out dari keranjang (Pesan Antar Kabupaten Blitar = ongkir 20.000)
        $checkoutResponse = $this->post(route('checkout.simpan'), [
            'mode' => 'keranjang',
            'metode_pengambilan' => 'Pesan Antar',
            'metode_pembayaran' => 'QRIS',
            'wilayah' => 'Kabupaten Blitar',
            'alamat' => 'Jl. Garum No. 1',
            'no_hp' => '08123456789',
            'items' => [
                ['id_menu' => $menu->id_menu, 'jumlah' => 3],
            ],
        ]);

        $transaksi = Transaksi::firstOrFail();
        $checkoutResponse->assertRedirect(route('nota', $transaksi->id_transaksi));

        // Total = (3 * 10.000) + 20.000 = 50.000 dan status awal 'Diproses'
        $this->assertEquals(50000, $transaksi->total_harga);
        $this->assertEquals(Transaksi::STATUS_DIPROSES, $transaksi->status_transaksi);
        $this->assertDatabaseHas('detail_transaksi', [
            'id_transaksi' => $transaksi->id_transaksi,
            'id_menu' => $menu->id_menu,
            'jumlah' => 3,
            'subtotal' => 30000,
        ]);

        // Stok otomatis berkurang dari 15 menjadi 12
        $this->assertEquals(12, $menu->fresh()->stok);

        // Nota & riwayat dapat diakses pelanggan
        $this->get(route('nota', $transaksi->id_transaksi))
            ->assertOk()
            ->assertSee($transaksi->kodeNota())
            ->assertSee('Sari Kacang Ijo Sea Salt');

        $this->get(route('pelanggan.riwayat'))
            ->assertOk()
            ->assertSee($transaksi->kodeNota())
            ->assertSee('Diproses');
    }

    public function test_admin_upload_ganti_dan_hapus_foto_menu(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $kat = Kategori::create(['nama_kategori' => 'Minuman']);

        $this->actingAs($admin);

        // 1. Tambah menu dengan upload foto (menggunakan konten PNG 1x1 valid tanpa bergantung ekstensi GD)
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $fotoAwal = UploadedFile::fake()->createWithContent('kacang_awal.png', $pngBytes);
        $this->post(route('admin.menu.store'), [
            'nama_menu' => 'Sari Kacang Ijo Foto',
            'harga' => 12000,
            'stok' => 10,
            'ukuran_ml' => 350,
            'id_kategori' => $kat->id_kategori,
            'deskripsi' => 'Dengan foto asli',
            'gambar' => $fotoAwal,
        ])->assertRedirect(route('admin.menu.index'));

        $menu = Menu::where('nama_menu', 'Sari Kacang Ijo Foto')->firstOrFail();
        $this->assertNotNull($menu->gambar);
        $pathLama = $menu->gambar;
        Storage::disk('public')->assertExists($pathLama);

        // 2. Ganti foto pada form edit -> file lama terhapus dari storage
        $fotoBaru = UploadedFile::fake()->createWithContent('kacang_baru.png', $pngBytes);
        $this->put(route('admin.menu.update', $menu->id_menu), [
            'nama_menu' => 'Sari Kacang Ijo Foto',
            'harga' => 12000,
            'stok' => 10,
            'ukuran_ml' => 350,
            'id_kategori' => $kat->id_kategori,
            'deskripsi' => 'Foto diganti',
            'gambar' => $fotoBaru,
        ])->assertRedirect(route('admin.menu.index'));

        $menu->refresh();
        $this->assertNotEquals($pathLama, $menu->gambar);
        Storage::disk('public')->assertMissing($pathLama);
        Storage::disk('public')->assertExists($menu->gambar);

        // 3. Hapus foto (tanpa menggunakan media) -> file terhapus dan kolom gambar menjadi null
        $pathKedua = $menu->gambar;
        $this->put(route('admin.menu.update', $menu->id_menu), [
            'nama_menu' => 'Sari Kacang Ijo Foto',
            'harga' => 12000,
            'stok' => 10,
            'ukuran_ml' => 350,
            'id_kategori' => $kat->id_kategori,
            'deskripsi' => 'Tanpa media',
            'hapus_gambar' => '1',
        ])->assertRedirect(route('admin.menu.index'));

        $menu->refresh();
        $this->assertNull($menu->gambar);
        Storage::disk('public')->assertMissing($pathKedua);
    }

    public function test_hanya_status_selesai_yang_masuk_laporan_keuangan_dan_grafik(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pelanggan = User::factory()->create(['role' => 'pelanggan']);
        $kat = Kategori::create(['nama_kategori' => 'Minuman']);
        $menu = Menu::create([
            'nama_menu' => 'Sari Kacang Ijo Jahe',
            'harga' => 11000,
            'stok' => 20,
            'ukuran_ml' => 350,
            'id_kategori' => $kat->id_kategori,
        ]);

        // Pelanggan tidak boleh akses halaman admin
        $this->actingAs($pelanggan)->get('/admin')->assertStatus(403);

        $this->actingAs($admin);

        // Catat transaksi awal dengan status 'Diproses' (Rp 22.000)
        $this->post(route('admin.transaksi.store'), [
            'user_id' => $pelanggan->id,
            'id_menu' => $menu->id_menu,
            'jumlah' => 2,
            'sumber_pesanan' => 'Chat Media Sosial',
            'metode_pengambilan' => 'Ambil di Tempat',
            'metode_pembayaran' => 'Tunai (COD)',
            'status_transaksi' => Transaksi::STATUS_DIPROSES,
        ])->assertRedirect();

        $trx = Transaksi::firstOrFail();

        // Saat status Diproses, Siap Diantar, atau Dapat Di Pick Up -> tidak boleh masuk laporan keuangan
        foreach ([Transaksi::STATUS_DIPROSES, Transaksi::STATUS_SIAP_DIANTAR, Transaksi::STATUS_DAPAT_DIPICKUP] as $statusBelumSelesai) {
            $this->patch(route('admin.transaksi.status', $trx->id_transaksi), [
                'status_transaksi' => $statusBelumSelesai,
            ])->assertSessionHas('success');

            $this->get(route('admin.dashboard'))
                ->assertOk()
                ->assertViewHas('totalTransaksi', 0)
                ->assertViewHas('totalPendapatan', 0)
                ->assertViewHas('totalProduk', 0);
        }

        // Setelah status diubah menjadi 'Selesai' -> baru dihitung masuk ke laporan keuangan & grafik
        $this->patch(route('admin.transaksi.status', $trx->id_transaksi), [
            'status_transaksi' => Transaksi::STATUS_SELESAI,
        ])->assertSessionHas('success');

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('totalTransaksi', 1)
            ->assertViewHas('totalPendapatan', 22000)
            ->assertViewHas('totalProduk', 2)
            ->assertSee('22.000');
    }
}
