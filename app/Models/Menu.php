<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $table = 'menu';
    protected $primaryKey = 'id_menu';
    protected $fillable = ['nama_menu', 'harga', 'stok', 'ukuran_ml', 'deskripsi', 'id_kategori'];

    protected $casts = [
        'harga' => 'float',
        'stok' => 'integer',
        'ukuran_ml' => 'integer',
    ];

    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'id_kategori', 'id_kategori');
    }

    public function detail()
    {
        return $this->hasMany(DetailTransaksi::class, 'id_menu', 'id_menu');
    }

    /**
     * Cek apakah menu masih tersedia untuk dipesan.
     */
    public function isTersedia(int $jumlah = 1): bool
    {
        return $this->stok >= $jumlah && $this->stok > 0;
    }

    /**
     * Kurangi stok menu secara aman saat pesanan dibuat.
     */
    public function kurangiStok(int $jumlah): void
    {
        if ($jumlah <= 0 || $this->stok < $jumlah) {
            throw new \RuntimeException("Stok {$this->nama_menu} tidak mencukupi (tersisa {$this->stok}).");
        }

        $this->decrement('stok', $jumlah);
    }

    /**
     * Tambah stok menu (pengisian stok admin atau pengembalian stok saat batal).
     */
    public function tambahStok(int $jumlah): void
    {
        if ($jumlah > 0) {
            $this->increment('stok', $jumlah);
        }
    }
}
