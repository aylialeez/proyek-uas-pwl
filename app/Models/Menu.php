<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Menu: merepresentasikan tabel menu beserta relasi kategori, detail transaksi, dan pengelolaan foto/stok.
 */
class Menu extends Model
{
    protected $table = 'menu';
    protected $primaryKey = 'id_menu';

    // Kolom yang boleh diisi secara massal termasuk kolom 'gambar' untuk media foto menu
    protected $fillable = [
        'nama_menu',
        'harga',
        'stok',
        'ukuran_ml',
        'deskripsi',
        'gambar',
        'id_kategori',
    ];

    protected $casts = [
        'harga' => 'float',
        'stok' => 'integer',
        'ukuran_ml' => 'integer',
    ];

    /**
     * Relasi Inverse One-to-Many: setiap menu dimiliki oleh satu kategori.
     */
    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'id_kategori', 'id_kategori');
    }

    /**
     * Relasi One-to-Many: satu menu dapat muncul di banyak baris detail_transaksi.
     */
    public function detail()
    {
        return $this->hasMany(DetailTransaksi::class, 'id_menu', 'id_menu');
    }

    /**
     * Mengembalikan URL foto menu dari storage publik, atau gambar placeholder jika belum ada foto.
     */
    public function fotoUrl(): string
    {
        if ($this->gambar) {
            return asset('storage/' . $this->gambar);
        }

        return asset('images/menu-placeholder.svg');
    }

    /**
     * Cek apakah menu masih memiliki stok yang cukup untuk dipesan.
     */
    public function isTersedia(int $jumlah = 1): bool
    {
        return $this->stok >= $jumlah && $this->stok > 0;
    }

    /**
     * Mengurangi stok menu secara aman saat checkout atau pencatatan pesanan.
     */
    public function kurangiStok(int $jumlah): void
    {
        if ($jumlah <= 0 || $this->stok < $jumlah) {
            throw new \RuntimeException("Stok {$this->nama_menu} tidak mencukupi (tersisa {$this->stok}).");
        }

        $this->decrement('stok', $jumlah);
    }

    /**
     * Menambah stok menu (pengisian stok oleh admin).
     */
    public function tambahStok(int $jumlah): void
    {
        if ($jumlah > 0) {
            $this->increment('stok', $jumlah);
        }
    }
}
