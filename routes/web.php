<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminKategoriController;
use App\Http\Controllers\AdminMenuController;
use App\Http\Controllers\AdminTransaksiController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\KeranjangController;
use App\Http\Controllers\MenuController;
use Illuminate\Support\Facades\Route;

// Publik: semua pengunjung boleh melihat katalog menu & stok
Route::get('/', [MenuController::class, 'index'])->name('menu.index');
Route::get('/menu/stok', [MenuController::class, 'stok'])->name('menu.stok');

// Keranjang belanja (session)
Route::get('/keranjang', [KeranjangController::class, 'index'])->name('keranjang.index');
Route::post('/keranjang/tambah/{id_menu}', [KeranjangController::class, 'tambah'])->name('keranjang.tambah');
Route::patch('/keranjang/{id_menu}', [KeranjangController::class, 'update'])->name('keranjang.update');
Route::delete('/keranjang/{id_menu}', [KeranjangController::class, 'hapus'])->name('keranjang.hapus');

// Nota pesan (bisa diakses pelanggan pemilik transaksi maupun admin)
Route::middleware(['auth'])->group(function () {
    Route::get('/nota/{id_transaksi}', [CheckoutController::class, 'nota'])->name('nota');
});

// Pelanggan
Route::middleware(['auth', 'role:pelanggan'])->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'keranjang'])->name('checkout.keranjang');
    Route::get('/checkout/{id_menu}', [CheckoutController::class, 'pilih'])->name('checkout.pilih');
    Route::post('/checkout', [CheckoutController::class, 'simpan'])->name('checkout.simpan');
    Route::get('/riwayat', [CheckoutController::class, 'riwayat'])->name('pelanggan.riwayat');
    Route::patch('/riwayat/{id_transaksi}/batal', [CheckoutController::class, 'batal'])->name('pelanggan.batal');
});

// Admin (Pemilik)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::resource('kategori', AdminKategoriController::class)->except(['show', 'create']);
    Route::resource('menu', AdminMenuController::class)->except(['show', 'create']);
    Route::post('menu/{menu}/stok', [AdminMenuController::class, 'tambahStok'])->name('menu.stok');

    Route::resource('transaksi', AdminTransaksiController::class)->only(['index', 'store', 'show', 'destroy']);
    Route::patch('transaksi/{transaksi}/status', [AdminTransaksiController::class, 'updateStatus'])->name('transaksi.status');
});
