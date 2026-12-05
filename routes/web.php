<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminKategoriController;
use App\Http\Controllers\AdminMenuController;
use App\Http\Controllers\AdminTransaksiController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\MenuController;

// Publik: semua pengunjung boleh melihat menu
Route::get('/', [MenuController::class, 'index'])->name('menu.index');
Route::get('/menu/stok', [MenuController::class, 'stok'])->name('menu.stok');

// Pelanggan
Route::middleware(['auth', 'role:pelanggan'])->group(function () {
    Route::get('/checkout/{id_menu}', [CheckoutController::class, 'pilih'])->name('checkout.pilih');
    Route::post('/checkout', [CheckoutController::class, 'simpan'])->name('checkout.simpan');
    Route::get('/nota/{id_transaksi}', [CheckoutController::class, 'nota'])->name('nota');
});

// Admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::resource('kategori', AdminKategoriController::class)->except(['show', 'create']);
    Route::resource('menu', AdminMenuController::class)->except(['show', 'create']);
    Route::post('menu/{menu}/stok', [AdminMenuController::class, 'tambahStok'])->name('menu.stok');

    Route::resource('transaksi', AdminTransaksiController::class)->only(['index', 'show', 'destroy']);
    Route::patch('transaksi/{transaksi}/status', [AdminTransaksiController::class, 'updateStatus'])->name('transaksi.status');
});