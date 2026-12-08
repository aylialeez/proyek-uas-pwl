<?php

namespace Database\Seeders;

use App\Models\DetailTransaksi;
use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder utama aplikasi UMKM Sari Kacang Hijau Bendo (database uas_pwl).
 *
 * Prinsip kerja seeder (idempoten & aman dijalankan berulang kali):
 * 1. Menggunakan updateOrCreate / firstOrCreate sehingga tidak menduplikasi data dan aman tanpa migrate:fresh.
 * 2. Hanya membuat 2 akun Owner/Admin; TIDAK membuat akun pelanggan dummy di tabel users agar akun pelanggan
 *    selalu berasal dari registrasi real-time di halaman /register (role = 'pelanggan').
 * 3. Menyelaraskan 5 menu resmi UMKM beserta kategori, ukuran (ml), harga asli, stok, dan path foto yang ter-track di Git.
 * 4. Menyelaraskan 8 transaksi dummy (SKH-00001 s.d. SKH-00008, user_id = NULL) dengan rincian harga baru
 *    sehingga Total Omzet khusus status 'Selesai' tepat Rp 436.000 dari 7 pesanan Selesai (+1 pesanan Diproses).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // =========================================================================
        // 1. AKUN PENGGUNA (HANYA OWNER/ADMIN, TANPA AKUN PELANGGAN DUMMY)
        // =========================================================================
        // Hapus user bawaan template Laravel jika masih tersisa.
        User::where('email', 'test@example.com')->delete();

        // Buat / perbarui 2 akun admin operasional menggunakan updateOrCreate agar bebas duplikat.
        User::updateOrCreate(
            ['email' => 'admin@kacanghijau.test'],
            [
                'name' => 'Owner 1 - Sari Kacang Hijau Bendo',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'no_hp' => '081234567890',
                'alamat' => 'Jl. Bendo No. 12, Kota Blitar',
                'wilayah' => 'Kota Blitar',
            ]
        );

        User::updateOrCreate(
            ['email' => 'owner2@kacanghijau.test'],
            [
                'name' => 'Owner 2 - Admin Operasional',
                'password' => Hash::make('owner123'),
                'role' => 'admin',
                'no_hp' => '081298765432',
                'alamat' => 'Jl. Bendo No. 12, Kota Blitar',
                'wilayah' => 'Kota Blitar',
            ]
        );

        // Catatan penting untuk presentasi:
        // Akun pelanggan TIDAK di-seed di sini. Saat pengguna/tim mendaftar lewat form Register (/register),
        // Laravel Fortify (CreateNewUser) menyimpan baris baru ke tabel `users` dengan `role = 'pelanggan'`
        // secara real-time, dan pelanggan baru tersebut bisa langsung login serta membuat pesanan baru (ID >= 9)
        // tanpa bentrok dengan data dummy transaksi (SKH-00001 s.d. SKH-00008).

        // =========================================================================
        // 2. KATEGORI MENU RESMI UMKM
        // =========================================================================
        $minuman = Kategori::firstOrCreate(['nama_kategori' => 'Minuman Sari Kacang Ijo']);
        $bubur = Kategori::firstOrCreate(['nama_kategori' => 'Bubur Sari Kacang Ijo']);

        // =========================================================================
        // 3. DAFTAR 5 MENU RESMI UMKM (NAMA, KATEGORI, UKURAN, HARGA, & FOTO GIT)
        // =========================================================================
        // Path foto mengacu ke storage/app/public/menu/... yang dikecualikan dari .gitignore
        // agar selalu terbawa saat anggota tim melakukan git pull (tampil lewat symlink public/storage).
        $daftarMenuResmi = [
            'original' => [
                'nama_menu' => 'Sari Kacang Ijo Original',
                'id_kategori' => $minuman->id_kategori,
                'ukuran_ml' => 350,
                'harga' => 10000,
                'stok' => 50,
                'gambar' => 'menu/sari-kacang-ijo-original.jpg',
                'deskripsi' => 'Sari kacang hijau murni dimasak dengan daun pandan dan gula asli tanpa pemanis buatan. Segar dan bergizi.',
            ],
            'sea_salt_caramel' => [
                'nama_menu' => 'Sari Kacang Ijo Sea Salt Caramel',
                'id_kategori' => $minuman->id_kategori,
                'ukuran_ml' => 350,
                'harga' => 14000,
                'stok' => 40,
                'gambar' => 'menu/sari-kacang-ijo-sea-salt-caramel.jpg',
                'deskripsi' => 'Perpaduan gurih lembut sea salt dan manis karamel dengan sari kacang hijau khas Bendo.',
            ],
            'cream_cheese' => [
                'nama_menu' => 'Sari Kacang Ijo Cream Cheese',
                'id_kategori' => $minuman->id_kategori,
                'ukuran_ml' => 350,
                'harga' => 14000,
                'stok' => 35,
                'gambar' => 'menu/sari-kacang-ijo-cream-cheese.jpg',
                'deskripsi' => 'Minuman sari kacang hijau creamy dengan topping cream cheese foam yang lembut.',
            ],
            'milk_coffee' => [
                'nama_menu' => 'Sari Kacang Ijo Milk Coffee',
                'id_kategori' => $minuman->id_kategori,
                'ukuran_ml' => 350,
                'harga' => 12000,
                'stok' => 25,
                'gambar' => 'menu/sari-kacang-ijo-milk-coffee.jpg',
                'deskripsi' => 'Kombinasi unik sari kacang hijau, susu segar, dan espresso ringan untuk teman beraktivitas.',
            ],
            'bubur_sumsum' => [
                'nama_menu' => 'Bubur Sumsum Sari Kacang Ijo Original',
                'id_kategori' => $bubur->id_kategori,
                'ukuran_ml' => 450,
                'harga' => 10000,
                'stok' => 30,
                'gambar' => 'menu/bubur-sumsum-sari-kacang-ijo-original.jpg',
                'deskripsi' => 'Bubur sumsum lembut disiram kuah sari kacang hijau kental dan gula merah harum.',
            ],
        ];

        // Jalankan sinkronisasi menu + transaksi dalam satu DB::transaction agar konsisten dan atomik.
        $menus = DB::transaction(function () use ($daftarMenuResmi) {
            // 3a. Bersihkan baris yatim di detail_transaksi (mis. jika tabel transaksi sempat kosong/direset manual)
            $existingTransaksiIds = Transaksi::pluck('id_transaksi');
            if ($existingTransaksiIds->isEmpty()) {
                DetailTransaksi::query()->delete();
            } else {
                DetailTransaksi::whereNotIn('id_transaksi', $existingTransaksiIds)->delete();
            }

            // 3b. Normalisasi nama menu lama/typo ke nama resmi agar tidak menimbulkan duplikat
            $aliasNamaLama = [
                'Sari Kacang Ijo Sea Salt' => 'Sari Kacang Ijo Sea Salt Caramel',
                'Sari Kacang Ijo Milk Coffe' => 'Sari Kacang Ijo Milk Coffee',
                'Bubur SumSum Sari Kacang Ijo Original' => 'Bubur Sumsum Sari Kacang Ijo Original',
            ];

            foreach ($aliasNamaLama as $namaLama => $namaResmi) {
                $barisLama = Menu::all()->filter(fn (Menu $m) => $m->nama_menu === $namaLama);
                if ($barisLama->isEmpty()) {
                    continue;
                }

                $barisResmi = Menu::all()->first(fn (Menu $m) => $m->nama_menu === $namaResmi);
                foreach ($barisLama as $lama) {
                    if ($barisResmi && $barisResmi->id_menu !== $lama->id_menu) {
                        // Pindahkan relasi detail_transaksi ke menu resmi sebelum menghapus baris lama
                        DetailTransaksi::where('id_menu', $lama->id_menu)
                            ->update(['id_menu' => $barisResmi->id_menu]);
                        $lama->delete();
                    } else {
                        $lama->update(['nama_menu' => $namaResmi]);
                        $barisResmi = $lama;
                    }
                }
            }

            // 3c. Deduplikasi & sinkronisasi 5 menu resmi menggunakan updateOrCreate
            $hasilMenus = [];
            $namaMenuResmiList = [];

            foreach ($daftarMenuResmi as $key => $item) {
                $namaMenuResmiList[] = $item['nama_menu'];

                // Ambil semua baris yang namanya sama persis / case-insensitive untuk membersihkan duplikat
                $semuaCocok = Menu::orderBy('id_menu')
                    ->get()
                    ->filter(fn (Menu $m) => mb_strtolower(trim($m->nama_menu)) === mb_strtolower($item['nama_menu']))
                    ->values();

                if ($semuaCocok->count() > 1) {
                    $utama = $semuaCocok->first();
                    $duplikatIds = $semuaCocok->slice(1)->pluck('id_menu');

                    // Alihkan referensi detail_transaksi dari duplikat ke menu utama agar FK tidak error
                    DetailTransaksi::whereIn('id_menu', $duplikatIds)
                        ->update(['id_menu' => $utama->id_menu]);

                    Menu::whereIn('id_menu', $duplikatIds)->delete();
                }

                // Perbarui atau buat menu resmi (harga, ukuran_ml, kategori, stok, deskripsi, path gambar)
                $hasilMenus[$key] = Menu::updateOrCreate(
                    ['nama_menu' => $item['nama_menu']],
                    [
                        'id_kategori' => $item['id_kategori'],
                        'ukuran_ml' => $item['ukuran_ml'],
                        'harga' => $item['harga'],
                        'stok' => $item['stok'],
                        'gambar' => $item['gambar'],
                        'deskripsi' => $item['deskripsi'],
                    ]
                );
            }

            // 3d. Hapus menu dummy lama yang tidak termasuk dalam 5 menu resmi (mis. 'Sari Kacang Ijo Jahe Merah')
            $menuTidakResmi = Menu::whereNotIn('nama_menu', $namaMenuResmiList)->get();
            foreach ($menuTidakResmi as $menuLama) {
                // Hapus detail_transaksi dummy (user_id NULL) yang mengacu ke menu lama agar FK aman
                $dummyTrxIds = Transaksi::whereNull('user_id')->pluck('id_transaksi');
                if ($dummyTrxIds->isNotEmpty()) {
                    DetailTransaksi::where('id_menu', $menuLama->id_menu)
                        ->whereIn('id_transaksi', $dummyTrxIds)
                        ->delete();
                }

                // Hanya hapus menu jika tidak dipakai oleh pesanan pelanggan real-time
                if (! $menuLama->detail()->exists()) {
                    $menuLama->delete();
                }
            }

            return $hasilMenus;
        });

        // =========================================================================
        // 4. DATA DUMMY TRANSAKSI LAPORAN & GRAFIK (SKH-00001 s.d. SKH-00008)
        // =========================================================================
        // Semua transaksi dummy memiliki user_id = NULL dan menggunakan nama_pelanggan langsung
        // (TIDAK ada akun dummy di tabel users).
        // Rincian perhitungan yang harus tampil:
        // - SKH-00001 | Original x4 (40.000) + Bubur Sumsum x2 (20.000)         = Rp  60.000 | Selesai
        // - SKH-00002 | Sea Salt Caramel x3 (42.000) + Cream Cheese x2 (28.000) = Rp  70.000 | Selesai
        // - SKH-00003 | Cream Cheese x3 (42.000) + Milk Coffee x2 (24.000)      = Rp  66.000 | Selesai
        // - SKH-00004 | Original x5 (50.000) + Sea Salt Caramel x2 (28.000)     = Rp  78.000 | Selesai
        // - SKH-00005 | Original x6 (60.000) + Bubur Sumsum x4 (40.000)         = Rp 100.000 | Selesai
        // - SKH-00006 | Cream Cheese x2 (28.000) + Milk Coffee x2 (24.000)      = Rp  52.000 | Selesai
        // - SKH-00007 | Sea Salt Caramel x2 (28.000)                            = Rp  28.000 | Diproses (tidak masuk omzet)
        // - SKH-00008 | Original x1 (10.000)                                    = Rp  10.000 | Selesai
        // Total Omzet (7 pesanan berstatus Selesai) = 60+70+66+78+100+52+10 = Rp 436.000
        $dummyPenjualan = [
            [
                'id_transaksi' => 1, // Menghasilkan kode nota SKH-00001
                'nama_pelanggan' => 'Pembeli Outlet (Andi)',
                'tanggal' => now()->subDays(5)->setTime(10, 15),
                'metode_pengambilan' => 'Ambil di Tempat',
                'metode_pembayaran' => 'Tunai (COD)',
                'alamat' => 'Ambil di Tempat (Outlet Bendo)',
                'wilayah' => 'Kota Blitar',
                'ongkir' => 0,
                'sumber_pesanan' => 'Pembeli Langsung',
                'catatan' => 'Tanpa es',
                'status_transaksi' => Transaksi::STATUS_SELESAI,
                'items' => [
                    ['menu' => $menus['original'], 'jumlah' => 4],
                    ['menu' => $menus['bubur_sumsum'], 'jumlah' => 2],
                ],
            ],
            [
                'id_transaksi' => 2, // Menghasilkan kode nota SKH-00002
                'nama_pelanggan' => 'Pesanan GrabFood #GF-102',
                'tanggal' => now()->subDays(4)->setTime(13, 40),
                'metode_pengambilan' => 'Pesan Antar',
                'metode_pembayaran' => 'QRIS',
                'alamat' => 'Jl. Sudirman No. 21, Kota Blitar',
                'wilayah' => 'Kota Blitar',
                'ongkir' => 0,
                'sumber_pesanan' => 'GrabFood',
                'catatan' => 'Gula normal',
                'status_transaksi' => Transaksi::STATUS_SELESAI,
                'items' => [
                    ['menu' => $menus['sea_salt_caramel'], 'jumlah' => 3],
                    ['menu' => $menus['cream_cheese'], 'jumlah' => 2],
                ],
            ],
            [
                'id_transaksi' => 3, // Menghasilkan kode nota SKH-00003
                'nama_pelanggan' => 'Rina (WhatsApp Order)',
                'tanggal' => now()->subDays(3)->setTime(15, 20),
                'metode_pengambilan' => 'Pesan Antar',
                'metode_pembayaran' => 'Transfer Bank',
                // Wilayah disetel Kota Blitar (Gratis Ongkir = Rp 0) agar total nota konsisten Rp 66.000
                'alamat' => 'Jl. Merdeka No. 8, Kota Blitar',
                'wilayah' => 'Kota Blitar',
                'ongkir' => 0,
                'sumber_pesanan' => 'Chat Media Sosial',
                'catatan' => 'Titip di depan pagar',
                'status_transaksi' => Transaksi::STATUS_SELESAI,
                'items' => [
                    ['menu' => $menus['cream_cheese'], 'jumlah' => 3],
                    ['menu' => $menus['milk_coffee'], 'jumlah' => 2],
                ],
            ],
            [
                'id_transaksi' => 4, // Menghasilkan kode nota SKH-00004
                'nama_pelanggan' => 'Dedi Kurniawan (Outlet)',
                'tanggal' => now()->subDays(2)->setTime(11, 5),
                'metode_pengambilan' => 'Ambil di Tempat',
                'metode_pembayaran' => 'QRIS',
                'alamat' => 'Ambil di Tempat (Outlet Bendo)',
                'wilayah' => 'Kota Blitar',
                'ongkir' => 0,
                'sumber_pesanan' => 'Pembeli Langsung',
                'catatan' => null,
                'status_transaksi' => Transaksi::STATUS_SELESAI,
                'items' => [
                    ['menu' => $menus['original'], 'jumlah' => 5],
                    ['menu' => $menus['sea_salt_caramel'], 'jumlah' => 2],
                ],
            ],
            [
                'id_transaksi' => 5, // Menghasilkan kode nota SKH-00005
                'nama_pelanggan' => 'Kantor Kelurahan Bendo',
                'tanggal' => now()->subDays(1)->setTime(9, 30),
                'metode_pengambilan' => 'Pesan Antar',
                'metode_pembayaran' => 'Transfer Bank',
                'alamat' => 'Jl. Bendo Raya No. 2, Kota Blitar',
                'wilayah' => 'Kota Blitar',
                'ongkir' => 0,
                'sumber_pesanan' => 'Chat Media Sosial',
                'catatan' => 'Pesanan rapat pagi',
                'status_transaksi' => Transaksi::STATUS_SELESAI,
                'items' => [
                    ['menu' => $menus['original'], 'jumlah' => 6],
                    ['menu' => $menus['bubur_sumsum'], 'jumlah' => 4],
                ],
            ],
            [
                'id_transaksi' => 6, // Menghasilkan kode nota SKH-00006
                'nama_pelanggan' => 'Pembeli Outlet (Sari)',
                'tanggal' => now()->setTime(10, 45),
                'metode_pengambilan' => 'Ambil di Tempat',
                'metode_pembayaran' => 'QRIS',
                'alamat' => 'Ambil di Tempat (Outlet Bendo)',
                'wilayah' => 'Kota Blitar',
                'ongkir' => 0,
                'sumber_pesanan' => 'Pembeli Langsung',
                'catatan' => 'Es batu dipisah',
                'status_transaksi' => Transaksi::STATUS_SELESAI,
                'items' => [
                    ['menu' => $menus['cream_cheese'], 'jumlah' => 2],
                    ['menu' => $menus['milk_coffee'], 'jumlah' => 2],
                ],
            ],
            [
                'id_transaksi' => 7, // Menghasilkan kode nota SKH-00007 (status Diproses -> belum masuk omzet)
                'nama_pelanggan' => 'Pesanan Outlet (Menunggu Selesai)',
                'tanggal' => now()->setTime(14, 10),
                'metode_pengambilan' => 'Ambil di Tempat',
                'metode_pembayaran' => 'Tunai (COD)',
                'alamat' => 'Ambil di Tempat (Outlet Bendo)',
                'wilayah' => 'Kota Blitar',
                'ongkir' => 0,
                'sumber_pesanan' => 'Pembeli Langsung',
                'catatan' => 'Sedang disiapkan',
                'status_transaksi' => Transaksi::STATUS_DIPROSES,
                'items' => [
                    ['menu' => $menus['sea_salt_caramel'], 'jumlah' => 2],
                ],
            ],
            [
                'id_transaksi' => 8, // Menghasilkan kode nota SKH-00008 (status Selesai -> genap 7 transaksi Selesai = Rp 436.000)
                'nama_pelanggan' => 'Pembeli Outlet (Budi)',
                'tanggal' => now()->setTime(16, 0),
                'metode_pengambilan' => 'Ambil di Tempat',
                'metode_pembayaran' => 'Tunai (COD)',
                'alamat' => 'Ambil di Tempat (Outlet Bendo)',
                'wilayah' => 'Kota Blitar',
                'ongkir' => 0,
                'sumber_pesanan' => 'Pembeli Langsung',
                'catatan' => 'Ambil langsung di kasir',
                'status_transaksi' => Transaksi::STATUS_SELESAI,
                'items' => [
                    ['menu' => $menus['original'], 'jumlah' => 1],
                ],
            ],
        ];

        DB::transaction(function () use ($dummyPenjualan) {
            $dummyNames = array_column($dummyPenjualan, 'nama_pelanggan');
            $targetIds = array_column($dummyPenjualan, 'id_transaksi');

            // Hapus sisa transaksi dummy lama (user_id NULL) yang memiliki nama sama di ID lain
            // agar tidak ada duplikasi, tanpa pernah menyentuh transaksi pelanggan real-time (user_id NOT NULL).
            Transaksi::whereNull('user_id')
                ->whereIn('nama_pelanggan', $dummyNames)
                ->whereNotIn('id_transaksi', $targetIds)
                ->delete();

            foreach ($dummyPenjualan as $data) {
                // Hitung subtotal menu dan total nota menggunakan harga resmi menu saat ini
                $subtotalMenu = 0;
                foreach ($data['items'] as $row) {
                    $subtotalMenu += $row['menu']->harga * $row['jumlah'];
                }

                $targetId = $data['id_transaksi'];
                $payload = [
                    'user_id' => null,
                    'nama_pelanggan' => $data['nama_pelanggan'],
                    'tanggal' => $data['tanggal'],
                    'metode_pengambilan' => $data['metode_pengambilan'],
                    'metode_pembayaran' => $data['metode_pembayaran'],
                    'alamat' => $data['alamat'],
                    'wilayah' => $data['wilayah'],
                    'ongkir' => $data['ongkir'],
                    'total_harga' => $subtotalMenu + $data['ongkir'],
                    'sumber_pesanan' => $data['sumber_pesanan'],
                    'catatan' => $data['catatan'],
                    'status_transaksi' => $data['status_transaksi'],
                ];

                // Pertahankan ID 1..8 agar kode nota selalu SKH-00001 s.d. SKH-00008.
                // Jika ID target kebetulan sudah dipakai pesanan pelanggan real-time (user_id NOT NULL),
                // gunakan fallback updateOrCreate berdasarkan nama_pelanggan agar data pelanggan tetap aman.
                $existingAtId = Transaksi::find($targetId);
                if ($existingAtId && $existingAtId->user_id !== null) {
                    $transaksi = Transaksi::updateOrCreate(
                        [
                            'user_id' => null,
                            'nama_pelanggan' => $data['nama_pelanggan'],
                        ],
                        $payload
                    );
                } else {
                    $transaksi = $existingAtId ?? new Transaksi();
                    // Set primary key secara langsung karena id_transaksi tidak dimasukkan ke $fillable demi keamanan
                    $transaksi->id_transaksi = $targetId;
                    $transaksi->fill($payload);
                    $transaksi->save();
                }

                // Sinkronkan baris detail_transaksi: harga satuan = harga menu terbaru, subtotal = jumlah * harga
                $transaksi->detail()->delete();
                foreach ($data['items'] as $row) {
                    $menu = $row['menu'];
                    $jumlah = $row['jumlah'];
                    DetailTransaksi::create([
                        'id_transaksi' => $transaksi->id_transaksi,
                        'id_menu' => $menu->id_menu,
                        'jumlah' => $jumlah,
                        'harga' => $menu->harga,
                        'subtotal' => $menu->harga * $jumlah,
                    ]);
                }
            }
        });
    }
}
