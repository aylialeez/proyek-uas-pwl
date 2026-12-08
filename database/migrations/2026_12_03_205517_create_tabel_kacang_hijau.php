<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel utama aplikasi: kategori, menu, transaksi, dan detail_transaksi.
     */
    public function up(): void
    {
        // 1. Tabel kategori produk
        Schema::create('kategori', function (Blueprint $table) {
            $table->id('id_kategori');
            $table->string('nama_kategori', 50)->unique();
            $table->timestamps();
        });

        // 2. Tabel menu (terhubung ke kategori melalui id_kategori dan menyimpan path foto opsional)
        Schema::create('menu', function (Blueprint $table) {
            $table->id('id_menu');
            $table->string('nama_menu', 100);
            $table->decimal('harga', 10, 2);
            $table->unsignedInteger('stok')->default(0);
            $table->unsignedInteger('ukuran_ml')->nullable();
            $table->text('deskripsi')->nullable();
            $table->string('gambar')->nullable(); // Path foto di storage/app/public/menu
            $table->foreignId('id_kategori')->constrained('kategori', 'id_kategori')->restrictOnDelete();
            $table->timestamps();
        });

        // 3. Tabel transaksi pesanan (terhubung opsional ke users, mendukung 4 status pesanan)
        Schema::create('transaksi', function (Blueprint $table) {
            $table->id('id_transaksi');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama_pelanggan', 100)->nullable(); // Nama pembeli jika transaksi dicatat manual tanpa akun
            $table->dateTime('tanggal')->useCurrent();
            $table->string('metode_pengambilan', 30);
            $table->string('metode_pembayaran', 30);
            $table->text('alamat')->nullable();
            $table->enum('wilayah', ['Kota Blitar', 'Kabupaten Blitar'])->nullable();
            $table->decimal('ongkir', 10, 2)->default(0);
            $table->decimal('total_harga', 10, 2)->default(0); // Subtotal menu + ongkir
            $table->string('sumber_pesanan', 30)->default('Website');
            $table->text('catatan')->nullable();
            $table->enum('status_transaksi', ['Diproses', 'Siap Diantar', 'Dapat Di Pick Up', 'Selesai'])
                ->default('Diproses');
            $table->timestamps();
        });

        // 4. Tabel detail_transaksi untuk menyimpan rincian item per pesanan
        Schema::create('detail_transaksi', function (Blueprint $table) {
            $table->id('id_detail');
            $table->foreignId('id_transaksi')->constrained('transaksi', 'id_transaksi')->cascadeOnDelete();
            $table->foreignId('id_menu')->constrained('menu', 'id_menu')->restrictOnDelete();
            $table->unsignedInteger('jumlah');
            $table->decimal('harga', 10, 2);
            $table->decimal('subtotal', 10, 2);
            $table->timestamps();
        });
    }

    /**
     * Menghapus tabel secara berurutan sesuai ketergantungan foreign key.
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_transaksi');
        Schema::dropIfExists('transaksi');
        Schema::dropIfExists('menu');
        Schema::dropIfExists('kategori');
    }
};
