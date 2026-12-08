<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model DetailTransaksi: menyimpan rincian item menu yang dibeli pada setiap transaksi.
 */
class DetailTransaksi extends Model
{
    protected $table = 'detail_transaksi';
    protected $primaryKey = 'id_detail';
    protected $fillable = ['id_transaksi', 'id_menu', 'jumlah', 'harga', 'subtotal'];

    /**
     * Relasi Inverse One-to-Many ke tabel transaksi induk.
     */
    public function transaksi()
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi', 'id_transaksi');
    }

    /**
     * Relasi Inverse One-to-Many ke tabel menu.
     */
    public function menu()
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }
}
