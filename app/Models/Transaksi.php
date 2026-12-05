<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaksi extends Model
{
    public const STATUS = ['Proses Pembuatan', 'Pengiriman', 'Selesai'];

    // ongkos kirim per wilayah
    public const ONGKIR = [
        'Kota Blitar'      => 0,
        'Kabupaten Blitar' => 20000,
    ];

    protected $table = 'transaksi';
    protected $primaryKey = 'id_transaksi';
    protected $fillable = [
        'user_id', 'tanggal', 'metode_pengambilan', 'metode_pembayaran',
        'alamat', 'wilayah', 'ongkir', 'total_harga', 'status_transaksi',
    ];
    protected $casts = ['tanggal' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function detail()
    {
        return $this->hasMany(DetailTransaksi::class, 'id_transaksi', 'id_transaksi');
    }
}