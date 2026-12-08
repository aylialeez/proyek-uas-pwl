<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminKategoriController;
use App\Http\Controllers\AdminMenuController;
use App\Http\Controllers\AdminTransaksiController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\MenuController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routing Aplikasi Sari Kacang Hijau Bendo (Sesuai Modul Praktikum PWL)
|--------------------------------------------------------------------------
*/

// Halaman Publik: dapat diakses semua pengunjung (katalog menu & info stok)
Route::get('/', [MenuController::class, 'index'])->name('menu.index');
Route::get('/menu/stok', [MenuController::class, 'stok'])->name('menu.stok');

// Keranjang Belanja (disimpan di session browser)
Route::controller(KeranjangController::class)->group(function () {
    Route::get('/keranjang', 'index')->name('keranjang.index');
    Route::post('/keranjang/tambah/{id_menu}', 'tambah')->name('keranjang.tambah');
    Route::patch('/keranjang/{id_menu}', 'update')->name('keranjang.update');
    Route::delete('/keranjang/{id_menu}', 'hapus')->name('keranjang.hapus');
});

// Halaman Nota Transaksi (dapat dilihat pelanggan pemilik transaksi maupun admin/owner)
Route::middleware(['auth'])->group(function () {
    Route::get('/nota/{id_transaksi}', [CheckoutController::class, 'nota'])->name('nota');
});

// Hak Akses Pelanggan (wajib login sebagai role 'pelanggan')
Route::middleware(['auth', 'role:pelanggan'])->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'keranjang'])->name('checkout.keranjang');
    Route::get('/checkout/{id_menu}', [CheckoutController::class, 'pilih'])->name('checkout.pilih');
    Route::post('/checkout', [CheckoutController::class, 'simpan'])->name('checkout.simpan');
    Route::get('/riwayat', [CheckoutController::class, 'riwayat'])->name('pelanggan.riwayat');
});

// Hak Akses Owner / Admin (wajib login sebagai role 'admin')
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    // Dashboard & Laporan Keuangan (Grafik Batang Chart.js + Filter Tanggal)
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    // CRUD Kategori dan Menu (termasuk upload/ganti/hapus foto & tambah stok)
    Route::resource('kategori', AdminKategoriController::class)->except(['show', 'create']);
    Route::resource('menu', AdminMenuController::class)->except(['show', 'create']);
    Route::post('menu/{menu}/stok', [AdminMenuController::class, 'tambahStok'])->name('menu.stok');

    // Kelola Transaksi & Ubah 4 Status Pesanan
    Route::resource('transaksi', AdminTransaksiController::class)->only(['index', 'store', 'show', 'destroy']);
    Route::patch('transaksi/{transaksi}/status', [AdminTransaksiController::class, 'updateStatus'])->name('transaksi.status');
});
