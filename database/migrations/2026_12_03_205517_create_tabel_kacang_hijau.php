<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori', function (Blueprint $table) {
            $table->id('id_kategori');
            $table->string('nama_kategori', 50)->unique();
            $table->timestamps();
        });

        Schema::create('menu', function (Blueprint $table) {
            $table->id('id_menu');
            $table->string('nama_menu', 100);
            $table->decimal('harga', 10, 2);
            $table->unsignedInteger('stok')->default(0);
            $table->unsignedInteger('ukuran_ml')->nullable();
            $table->text('deskripsi')->nullable();
            $table->foreignId('id_kategori')->constrained('kategori', 'id_kategori')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('transaksi', function (Blueprint $table) {
            $table->id('id_transaksi');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('tanggal')->useCurrent();
            $table->string('metode_pengambilan', 30);
            $table->string('metode_pembayaran', 30);
            $table->text('alamat')->nullable();
            $table->enum('wilayah', ['Kota Blitar', 'Kabupaten Blitar'])->nullable();
            $table->decimal('ongkir', 10, 2)->default(0);
            $table->decimal('total_harga', 10, 2)->default(0);   // subtotal menu + ongkir
            $table->string('sumber_pesanan', 30)->default('Website');
            $table->text('catatan')->nullable();
            $table->enum('status_transaksi', ['Baru', 'Diproses', 'Pengiriman', 'Selesai', 'Dibatalkan'])
                  ->default('Baru');
            $table->timestamps();
        });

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

    public function down(): void
    {
        Schema::dropIfExists('detail_transaksi');
        Schema::dropIfExists('transaksi');
        Schema::dropIfExists('menu');
        Schema::dropIfExists('kategori');
    }
};