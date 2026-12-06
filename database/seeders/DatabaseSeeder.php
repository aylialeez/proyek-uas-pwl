<?php

namespace Database\Seeders;

use App\Models\DetailTransaksi;
use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Buang user contoh bawaan Laravel
        User::where('email', 'test@example.com')->delete();

        $admin = User::updateOrCreate(
            ['email' => 'admin@kacanghijau.test'],
            [
                'name'     => 'Pemilik Sari Kacang Hijau Bendo',
                'password' => Hash::make('admin123'),
                'role'     => 'admin',
                'no_hp'    => '081234567890',
                'alamat'   => 'Jl. Bendo No. 12, Kota Blitar',
                'wilayah'  => 'Kota Blitar',
            ]
        );

        $pelanggan1 = User::updateOrCreate(
            ['email' => 'pelanggan@kacanghijau.test'],
            [
                'name'     => 'Budi Santoso',
                'password' => Hash::make('pelanggan123'),
                'role'     => 'pelanggan',
                'no_hp'    => '085612345678',
                'alamat'   => 'Jl. Merdeka No. 45, Kepanjenkidul',
                'wilayah'  => 'Kota Blitar',
            ]
        );

        $pelanggan2 = User::updateOrCreate(
            ['email' => 'siti@kacanghijau.test'],
            [
                'name'     => 'Siti Aminah',
                'password' => Hash::make('pelanggan123'),
                'role'     => 'pelanggan',
                'no_hp'    => '082198765432',
                'alamat'   => 'Jl. Raya Garum No. 8, Garum',
                'wilayah'  => 'Kabupaten Blitar',
            ]
        );

        $minuman = Kategori::firstOrCreate(['nama_kategori' => 'Minuman Sari Kacang Ijo']);
        $bubur   = Kategori::firstOrCreate(['nama_kategori' => 'Bubur Sari Kacang Ijo']);

        $daftar = [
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
                'Varian hangat dengan ekstrak jahe merah pilihan (contoh menu dengan stok habis untuk demo).',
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
        foreach ($daftar as [$nama, $harga, $stok, $ukuran, $idKategori, $deskripsi]) {
            $menus[] = Menu::firstOrCreate(
                ['nama_menu' => $nama],
                [
                    'harga'       => $harga,
                    'stok'        => $stok,
                    'ukuran_ml'   => $ukuran,
                    'id_kategori' => $idKategori,
                    'deskripsi'   => $deskripsi,
                ]
            );
        }

        // Seed contoh transaksi awal bila belum ada data transaksi
        if (Transaksi::count() === 0 && count($menus) >= 6) {
            $trx1 = Transaksi::create([
                'user_id'            => $pelanggan1->id,
                'tanggal'            => now()->subDays(2),
                'metode_pengambilan' => 'Ambil di Tempat',
                'metode_pembayaran'  => 'QRIS',
                'alamat'             => $pelanggan1->alamat,
                'wilayah'            => 'Kota Blitar',
                'ongkir'             => 0,
                'total_harga'        => 36000,
                'sumber_pesanan'     => 'Website',
                'catatan'            => 'Es sedikit saja',
                'status_transaksi'   => 'Selesai',
            ]);
            DetailTransaksi::create([
                'id_transaksi' => $trx1->id_transaksi,
                'id_menu'      => $menus[0]->id_menu,
                'jumlah'       => 3,
                'harga'        => 8000,
                'subtotal'     => 24000,
            ]);
            DetailTransaksi::create([
                'id_transaksi' => $trx1->id_transaksi,
                'id_menu'      => $menus[2]->id_menu,
                'jumlah'       => 1,
                'harga'        => 12000,
                'subtotal'     => 12000,
            ]);

            $trx2 = Transaksi::create([
                'user_id'            => $pelanggan2->id,
                'tanggal'            => now()->subHours(3),
                'metode_pengambilan' => 'Pesan Antar',
                'metode_pembayaran'  => 'Tunai (COD)',
                'alamat'             => $pelanggan2->alamat,
                'wilayah'            => 'Kabupaten Blitar',
                'ongkir'             => 20000,
                'total_harga'        => 50000,
                'sumber_pesanan'     => 'Website',
                'catatan'            => 'Titip di pos satpam',
                'status_transaksi'   => 'Diproses',
            ]);
            DetailTransaksi::create([
                'id_transaksi' => $trx2->id_transaksi,
                'id_menu'      => $menus[1]->id_menu,
                'jumlah'       => 2,
                'harga'        => 10000,
                'subtotal'     => 20000,
            ]);
            DetailTransaksi::create([
                'id_transaksi' => $trx2->id_transaksi,
                'id_menu'      => $menus[5]->id_menu,
                'jumlah'       => 1,
                'harga'        => 10000,
                'subtotal'     => 10000,
            ]);

            $trx3 = Transaksi::create([
                'user_id'            => $pelanggan1->id,
                'tanggal'            => now()->subMinutes(20),
                'metode_pengambilan' => 'Ambil di Tempat',
                'metode_pembayaran'  => 'Transfer Bank',
                'alamat'             => $pelanggan1->alamat,
                'wilayah'            => 'Kota Blitar',
                'ongkir'             => 0,
                'total_harga'        => 24000,
                'sumber_pesanan'     => 'Website',
                'catatan'            => null,
                'status_transaksi'   => 'Baru',
            ]);
            DetailTransaksi::create([
                'id_transaksi' => $trx3->id_transaksi,
                'id_menu'      => $menus[0]->id_menu,
                'jumlah'       => 3,
                'harga'        => 8000,
                'subtotal'     => 24000,
            ]);
        }
    }
}
