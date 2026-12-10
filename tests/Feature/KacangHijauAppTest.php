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
        // Simulasikan kondisi repo lama: menu typo/lama, menu duplikat, dan menu ekstra tidak resmi
        $katMinuman = Kategori::create(['nama_kategori' => 'Minuman Sari Kacang Ijo']);
        Menu::create([
            'nama_menu' => 'Sari Kacang Ijo Sea Salt',
            'harga' => 10000,
            'stok' => 10,
            'ukuran_ml' => 350,
            'id_kategori' => $katMinuman->id_kategori,
        ]);
        Menu::create([
            'nama_menu' => 'Sari Kacang Ijo Jahe Merah',
            'harga' => 11000,
            'stok' => 0,
            'ukuran_ml' => 350,
            'id_kategori' => $katMinuman->id_kategori,
        ]);

        $this->seed(DatabaseSeeder::class);
        $jumlahTransaksiAwal = Transaksi::count();
        // Jalankan ulang untuk memastikan tidak terjadi duplikasi akun owner/admin, menu, maupun transaksi dummy
        $this->seed(DatabaseSeeder::class);

        $this->assertEquals(2, User::where('role', 'admin')->count());
        $this->assertEquals(0, User::where('role', 'pelanggan')->count());
        $this->assertEquals(5, Menu::count());
        $this->assertEquals(8, $jumlahTransaksiAwal);
        $this->assertEquals($jumlahTransaksiAwal, Transaksi::count());

        // Pastikan daftar 5 menu resmi sesuai harga, ukuran, kategori, dan path foto Git
        $this->assertDatabaseHas('menu', [
            'nama_menu' => 'Sari Kacang Ijo Original',
            'harga' => 10000,
            'ukuran_ml' => 350,
            'gambar' => 'menu/sari-kacang-ijo-original.jpg',
        ]);
        $this->assertDatabaseHas('menu', [
            'nama_menu' => 'Sari Kacang Ijo Sea Salt Caramel',
            'harga' => 14000,
            'ukuran_ml' => 350,
            'gambar' => 'menu/sari-kacang-ijo-sea-salt-caramel.jpg',
        ]);
        $this->assertDatabaseHas('menu', [
            'nama_menu' => 'Sari Kacang Ijo Cream Cheese',
            'harga' => 14000,
            'ukuran_ml' => 350,
            'gambar' => 'menu/sari-kacang-ijo-cream-cheese.jpg',
        ]);
        $this->assertDatabaseHas('menu', [
            'nama_menu' => 'Sari Kacang Ijo Milk Coffee',
            'harga' => 12000,
            'ukuran_ml' => 350,
            'gambar' => 'menu/sari-kacang-ijo-milk-coffee.jpg',
        ]);
        $this->assertDatabaseHas('menu', [
            'nama_menu' => 'Bubur Sumsum Sari Kacang Ijo Original',
            'harga' => 10000,
            'ukuran_ml' => 450,
            'gambar' => 'menu/bubur-sumsum-sari-kacang-ijo-original.jpg',
        ]);
        $this->assertDatabaseMissing('menu', ['nama_menu' => 'Sari Kacang Ijo Sea Salt']);
        $this->assertDatabaseMissing('menu', ['nama_menu' => 'Sari Kacang Ijo Jahe Merah']);

        // Pastikan halaman login tidak menampilkan kredensial owner/admin
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('admin@kacanghijau.test')
            ->assertDontSee('admin123')
            ->assertDontSee('owner2@kacanghijau.test');

        $this->assertDatabaseHas('users', ['email' => 'admin@kacanghijau.test', 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['email' => 'owner2@kacanghijau.test', 'role' => 'admin']);

        // Pastikan total transaksi Selesai = 7 nota dan Total Omzet = Rp 436.000
        $this->assertEquals(7, Transaksi::where('status_transaksi', Transaksi::STATUS_SELESAI)->count());
        $this->assertEquals(1, Transaksi::where('status_transaksi', Transaksi::STATUS_DIPROSES)->count());

        $expectedTotals = [
            1 => [60000, Transaksi::STATUS_SELESAI],
            2 => [70000, Transaksi::STATUS_SELESAI],
            3 => [66000, Transaksi::STATUS_SELESAI],
            4 => [78000, Transaksi::STATUS_SELESAI],
            5 => [100000, Transaksi::STATUS_SELESAI],
            6 => [52000, Transaksi::STATUS_SELESAI],
            7 => [28000, Transaksi::STATUS_DIPROSES],
            8 => [10000, Transaksi::STATUS_SELESAI],
        ];
        foreach ($expectedTotals as $id => [$total, $status]) {
            $trx = Transaksi::findOrFail($id);
            $this->assertEquals($total, $trx->total_harga);
            $this->assertEquals($status, $trx->status_transaksi);
        }

        $admin = User::where('email', 'admin@kacanghijau.test')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('totalTransaksi', 7)
            ->assertViewHas('totalPendapatan', 436000)
            ->assertSee('grafikPenjualan')
            ->assertSee('436.000');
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
            'password' => '123456',
            'password_confirmation' => '123456',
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

    public function test_pelanggan_baru_setelah_seed_bisa_login_dan_pesan_berulang_tanpa_bentrok(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Pelanggan baru mendaftar real-time -> otomatis role pelanggan
        $this->post('/register', [
            'name' => 'Siti Pelanggan',
            'email' => 'siti@pelanggan.test',
            'no_hp' => '081999888777',
            'wilayah' => 'Kota Blitar',
            'alamat' => 'Jl. Melati No. 5',
            'password' => 'rahasi',
            'password_confirmation' => 'rahasi',
        ])->assertRedirect('/');

        // Logout lalu login ulang untuk memastikan autentikasi pelanggan berjalan normal
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'siti@pelanggan.test',
            'password' => 'rahasi',
        ])->assertRedirect('/');

        $user = User::where('email', 'siti@pelanggan.test')->firstOrFail();
        $this->assertEquals('pelanggan', $user->role);

        $original = Menu::where('nama_menu', 'Sari Kacang Ijo Original')->firstOrFail();
        $bubur = Menu::where('nama_menu', 'Bubur Sumsum Sari Kacang Ijo Original')->firstOrFail();

        // Pesanan ke-1 oleh pelanggan baru
        $this->post(route('checkout.simpan'), [
            'mode' => 'langsung',
            'metode_pengambilan' => 'Ambil di Tempat',
            'metode_pembayaran' => 'QRIS',
            'no_hp' => '081999888777',
            'items' => [['id_menu' => $original->id_menu, 'jumlah' => 2]],
        ])->assertRedirect();

        // Pesanan ke-2 berturut-turut oleh pelanggan yang sama
        $this->post(route('checkout.simpan'), [
            'mode' => 'langsung',
            'metode_pengambilan' => 'Pesan Antar',
            'metode_pembayaran' => 'Tunai (COD)',
            'wilayah' => 'Kota Blitar',
            'alamat' => 'Jl. Melati No. 5',
            'no_hp' => '081999888777',
            'items' => [['id_menu' => $bubur->id_menu, 'jumlah' => 1]],
        ])->assertRedirect();

        $pesananUser = Transaksi::where('user_id', $user->id)->orderBy('id_transaksi')->get();
        $this->assertCount(2, $pesananUser);
        $this->assertGreaterThan(8, $pesananUser[0]->id_transaksi);
        $this->assertGreaterThan($pesananUser[0]->id_transaksi, $pesananUser[1]->id_transaksi);

        // Data dummy SKH-00001..SKH-00008 tetap utuh & terpisah (user_id NULL)
        $this->assertEquals(8, Transaksi::whereNull('user_id')->count());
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
            'nama_pelanggan' => 'Pembeli WA',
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

    public function test_validasi_no_hp_password_maks_6_dan_form_pesanan_offline_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $kat = Kategori::create(['nama_kategori' => 'Minuman']);
        $menu = Menu::create([
            'nama_menu' => 'Sari Kacang Ijo Validasi',
            'harga' => 10000,
            'stok' => 20,
            'ukuran_ml' => 350,
            'id_kategori' => $kat->id_kategori,
        ]);

        // 1. Registrasi gagal jika password < 6 atau > 6 karakter, atau no_hp bukan angka / > 15 digit
        $this->post('/register', [
            'name' => 'Pelanggan Pendek',
            'email' => 'pendek@pelanggan.test',
            'no_hp' => '08123456789',
            'password' => '12345',
            'password_confirmation' => '12345',
        ])->assertSessionHasErrors([
            'password' => 'Password harus tepat 6 karakter.',
        ]);

        $this->post('/register', [
            'name' => 'Pelanggan Invalid',
            'email' => 'invalid@pelanggan.test',
            'no_hp' => '0812abc!@#',
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ])->assertSessionHasErrors([
            'no_hp',
            'password' => 'Password harus tepat 6 karakter.',
        ]);

        $this->post('/register', [
            'name' => 'Pelanggan Panjang',
            'email' => 'panjang@pelanggan.test',
            'no_hp' => '0812345678901234', // 16 digit
            'password' => '123456',
            'password_confirmation' => '123456',
        ])->assertSessionHasErrors(['no_hp']);

        // 2. Registrasi berhasil dengan password <= 6 karakter dan no_hp angka <= 15 digit
        $this->post('/register', [
            'name' => 'Pelanggan Valid',
            'email' => 'valid@pelanggan.test',
            'no_hp' => '081234567890123', // 15 digit
            'password' => 'abc123',
            'password_confirmation' => 'abc123',
        ])->assertRedirect('/');

        // 3. Checkout menolak no_hp berisi huruf atau > 15 digit
        $this->post(route('checkout.simpan'), [
            'mode' => 'langsung',
            'metode_pengambilan' => 'Ambil di Tempat',
            'metode_pembayaran' => 'QRIS',
            'no_hp' => '0812-abc-999',
            'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 1]],
        ])->assertSessionHasErrors(['no_hp']);

        // 4. Form admin catat pesanan menolak kanal 'Website' & mewajibkan wilayah/alamat saat 'Pesan Antar'
        $this->actingAs($admin);

        $this->post(route('admin.transaksi.store'), [
            'nama_pelanggan' => 'Pembeli Test',
            'id_menu' => $menu->id_menu,
            'jumlah' => 1,
            'sumber_pesanan' => 'Website',
            'metode_pengambilan' => 'Pesan Antar',
            'metode_pembayaran' => 'Tunai (COD)',
            'status_transaksi' => Transaksi::STATUS_DIPROSES,
        ])->assertSessionHasErrors(['sumber_pesanan', 'wilayah', 'alamat']);

        // 5. Ambil di Tempat tidak menyimpan wilayah/alamat antar (meski dikirim) & ongkir 0
        $this->post(route('admin.transaksi.store'), [
            'nama_pelanggan' => 'Pembeli Outlet',
            'id_menu' => $menu->id_menu,
            'jumlah' => 2,
            'sumber_pesanan' => 'Pembeli Langsung',
            'metode_pengambilan' => 'Ambil di Tempat',
            'metode_pembayaran' => 'Tunai (COD)',
            'wilayah' => 'Kabupaten Blitar',
            'alamat' => 'Seharusnya tidak dipakai',
            'status_transaksi' => Transaksi::STATUS_SELESAI,
        ])->assertRedirect();

        $trxOutlet = Transaksi::latest('id_transaksi')->firstOrFail();
        $this->assertNull($trxOutlet->user_id);
        $this->assertEquals('Pembeli Outlet', $trxOutlet->nama_pelanggan);
        $this->assertNull($trxOutlet->wilayah);
        $this->assertEquals('Ambil di Tempat (Outlet Bendo)', $trxOutlet->alamat);
        $this->assertEquals(0, $trxOutlet->ongkir);
        $this->assertEquals(20000, $trxOutlet->total_harga);

        // 6. Pesan Antar menghitung ongkir Kabupaten Blitar (20.000) dan menyimpan wilayah + alamat lengkap
        $this->post(route('admin.transaksi.store'), [
            'nama_pelanggan' => 'Pembeli Antar WA',
            'id_menu' => $menu->id_menu,
            'jumlah' => 2,
            'sumber_pesanan' => 'Chat Media Sosial',
            'metode_pengambilan' => 'Pesan Antar',
            'metode_pembayaran' => 'Transfer Bank',
            'wilayah' => 'Kabupaten Blitar',
            'alamat' => 'Jl. Merdeka No. 12, Garum',
            'status_transaksi' => Transaksi::STATUS_DIPROSES,
        ])->assertRedirect();

        $trxAntar = Transaksi::latest('id_transaksi')->firstOrFail();
        $this->assertEquals('Kabupaten Blitar', $trxAntar->wilayah);
        $this->assertEquals('Jl. Merdeka No. 12, Garum', $trxAntar->alamat);
        $this->assertEquals(20000, $trxAntar->ongkir);
        $this->assertEquals(40000, $trxAntar->total_harga);
    }
}
