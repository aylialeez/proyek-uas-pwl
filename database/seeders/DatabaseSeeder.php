<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // buang user contoh bawaan Laravel
        User::where('email', 'test@example.com')->delete();

        User::updateOrCreate(
            ['email' => 'admin@kacanghijau.test'],
            [
                'name'     => 'Pemilik Sari Kacang Hijau',
                'password' => Hash::make('admin123'),
                'role'     => 'admin',
            ]
        );

        $minuman = Kategori::firstOrCreate(['nama_kategori' => 'Minuman Sari Kacang Ijo']);
        $bubur   = Kategori::firstOrCreate(['nama_kategori' => 'Bubur Sari Kacang Ijo']);

        $daftar = [
            ['Sari Kacang Ijo Original',              8000,  50, 350,  $minuman->id_kategori],
            ['Sari Kacang Ijo Sea Salt',              10000, 50, 350,  $minuman->id_kategori],
            ['Sari Kacang Ijo Cream Cheese',          12000, 50, 350,  $minuman->id_kategori],
            ['Sari Kacang Ijo Milk Coffe',            12000, 50, 350,  $minuman->id_kategori],
            ['Bubur SumSum Sari Kacang Ijo Original', 10000, 30, null, $bubur->id_kategori],
        ];

        foreach ($daftar as [$nama, $harga, $stok, $ukuran, $idKategori]) {
            Menu::firstOrCreate(
                ['nama_menu' => $nama],
                ['harga' => $harga, 'stok' => $stok, 'ukuran_ml' => $ukuran, 'id_kategori' => $idKategori]
            );
        }
    }
}