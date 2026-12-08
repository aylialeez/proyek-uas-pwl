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
 * Seeder awal untuk database uas_pwl:
 * - Membuat 2 akun Owner/Admin tetap tanpa duplikasi (updateOrCreate).
 * - Tidak mengisi akun pelanggan dummy (pelanggan mendaftar real-time melalui halaman Register).
 * - Menyinkronkan data dummy transaksi berstatus 'Selesai' secara idempoten agar selalu sesuai saat seeder dijalankan ulang.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Hapus user bawaan Laravel jika masih ada
        User::where('email', 'test@example.com')->delete();

        // 1. Buat 2 akun Owner/Admin tetap menggunakan updateOrCreate agar tidak pernah duplikat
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

        // Catatan: Akun pelanggan sengaja TIDAK di-seed agar data pelanggan masuk real-time saat register di website.

        // 2. Seed Kategori Menu
        $minuman = Kategori::firstOrCreate(['nama_kategori' => 'Minuman Sari Kacang Ijo']);
        $bubur = Kategori::firstOrCreate(['nama_kategori' => 'Bubur Sari Kacang Ijo']);

        // 3. Seed / Sinkronisasi Daftar Menu Produk
        $daftarMenu = [
            [
                'Sari Kacang Ijo Original',
                8000,
                50,
                350,
                $minuman->id_kategori,
                'Sari kacang hijau murni dimasak dengan daun pandan dan gula asli tanpa pemanis buatan. Segar dan bergizi.',
            ],
            [
                'Sari Kacang Ijo Sea Salt',
                10000,
                40,
                350,
                $minuman->id_kategori,
                'Perpaduan gurih lembut sea salt dengan manis alami sari kacang hijau khas Bendo.',
            ],
            [
                'Sari Kacang Ijo Cream Cheese',
                12000,
                35,
                350,
                $minuman->id_kategori,
                'Minuman sari kacang hijau creamy dengan topping cream cheese foam yang lembut.',
            ],
            [
                'Sari Kacang Ijo Milk Coffee',
                12000,
                25,
                350,
                $minuman->id_kategori,
                'Kombinasi unik sari kacang hijau, susu segar, dan espresso ringan untuk teman beraktivitas.',
            ],
            [
                'Sari Kacang Ijo Jahe Merah',
                11000,
                0,
                350,
                $minuman->id_kategori,
                'Varian hangat dengan ekstrak jahe merah pilihan (contoh menu stok habis untuk pengujian).',
            ],
            [
                'Bubur SumSum Sari Kacang Ijo Original',
                10000,
                30,
                null,
                $bubur->id_kategori,
                'Bubur sumsum lembut disiram kuah sari kacang hijau kental dan gula merah harum.',
            ],
        ];

        $menus = [];
        foreach ($daftarMenu as [$nama, $harga, $stok, $ukuran, $idKategori, $deskripsi]) {
            $menus[] = Menu::firstOrCreate(
                ['nama_menu' => $nama],
                [
                    'harga' => $harga,
                    'stok' => $stok,
                    'ukuran_ml' => $ukuran,
                    'id_kategori' => $idKategori,
                    'deskripsi' => $deskripsi,
                    'gambar' => null,
                ]
            );
        }

        // 4. Sinkronisasi Data Dummy Transaksi Laporan Keuangan (status Selesai dengan tanggal bervariasi)
        // Menggunakan updateOrCreate + sinkronisasi detail agar aman dijalankan ulang tanpa duplikasi/data nyangkut.
        if (count($menus) >= 6) {
            $dummyPenjualan = [
                [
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
                        ['menu' => $menus[0], 'jumlah' => 4],
                        ['menu' => $menus[5], 'jumlah' => 2],
                    ],
                ],
                [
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
                        ['menu' => $menus[1], 'jumlah' => 3],
                        ['menu' => $menus[2], 'jumlah' => 2],
                    ],
                ],
                [
                    'nama_pelanggan' => 'Rina (WhatsApp Order)',
                    'tanggal' => now()->subDays(3)->setTime(15, 20),
                    'metode_pengambilan' => 'Pesan Antar',
                    'metode_pembayaran' => 'Transfer Bank',
                    'alamat' => 'Jl. Raya Garum No. 8, Garum',
                    'wilayah' => 'Kabupaten Blitar',
                    'ongkir' => 20000,
                    'sumber_pesanan' => 'Chat Media Sosial',
                    'catatan' => 'Titip di depan pagar',
                    'status_transaksi' => Transaksi::STATUS_SELESAI,
                    'items' => [
                        ['menu' => $menus[2], 'jumlah' => 3],
                        ['menu' => $menus[3], 'jumlah' => 2],
                    ],
                ],
                [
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
                        ['menu' => $menus[0], 'jumlah' => 5],
                        ['menu' => $menus[1], 'jumlah' => 2],
                    ],
                ],
                [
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
                        ['menu' => $menus[0], 'jumlah' => 6],
                        ['menu' => $menus[5], 'jumlah' => 4],
                    ],
                ],
                [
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
                        ['menu' => $menus[2], 'jumlah' => 2],
                        ['menu' => $menus[3], 'jumlah' => 2],
                    ],
                ],
                // Contoh pesanan yang masih dalam proses (belum Selesai -> belum masuk ke omzet/grafik laporan)
                [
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
                        ['menu' => $menus[1], 'jumlah' => 2],
                    ],
                ],
            ];

            DB::transaction(function () use ($dummyPenjualan) {
                foreach ($dummyPenjualan as $data) {
                    $subtotalMenu = 0;
                    foreach ($data['items'] as $row) {
                        $subtotalMenu += $row['menu']->harga * $row['jumlah'];
                    }

                    // Pastikan tidak ada duplikat baris dummy sebelumnya dengan nama_pelanggan yang sama (user_id null)
                    $existingIds = Transaksi::whereNull('user_id')
                        ->where('nama_pelanggan', $data['nama_pelanggan'])
                        ->orderBy('id_transaksi')
                        ->pluck('id_transaksi');

                    if ($existingIds->count() > 1) {
                        Transaksi::whereIn('id_transaksi', $existingIds->slice(1))->delete();
                    }

                    // Sinkronkan header transaksi dummy (data pelanggan real-time yang punya user_id tidak tersentuh)
                    $transaksi = Transaksi::updateOrCreate(
                        [
                            'user_id' => null,
                            'nama_pelanggan' => $data['nama_pelanggan'],
                        ],
                        [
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
                        ]
                    );

                    // Sinkronkan detail item agar perubahan item/jumlah/harga pada seeder ikut terupdate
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
}
