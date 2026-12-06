<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaksi extends Model
{
    public const STATUS = ['Baru', 'Diproses', 'Pengiriman', 'Selesai', 'Dibatalkan'];

    public const SUMBER = ['Website', 'Pembeli Langsung', 'Chat Media Sosial', 'GrabFood'];

    public const METODE_PENGAMBILAN = ['Ambil di Tempat', 'Pesan Antar'];

    public const METODE_PEMBAYARAN = ['Tunai (COD)', 'Transfer Bank', 'QRIS'];

    // ongkos kirim per wilayah
    public const ONGKIR = [
        'Kota Blitar'      => 0,
        'Kabupaten Blitar' => 20000,
    ];

    protected $table = 'transaksi';
    protected $primaryKey = 'id_transaksi';
    protected $fillable = [
        'user_id', 'tanggal', 'metode_pengambilan', 'metode_pembayaran',
        'alamat', 'wilayah', 'ongkir', 'total_harga', 'sumber_pesanan',
        'catatan', 'status_transaksi',
    ];
    protected $casts = [
        'tanggal' => 'datetime',
        'ongkir' => 'float',
        'total_harga' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function detail()
    {
        return $this->hasMany(DetailTransaksi::class, 'id_transaksi', 'id_transaksi');
    }

    /**
     * Hitung ongkir berdasarkan metode pengambilan dan wilayah.
     */
    public static function hitungOngkir(string $metodePengambilan, ?string $wilayah): float
    {
        if ($metodePengambilan !== 'Pesan Antar') {
            return 0.0;
        }

        return (float) (self::ONGKIR[$wilayah] ?? 0);
    }

    /**
     * Kelas badge Bootstrap untuk status transaksi.
     */
    public function badgeClass(): string
    {
        return match ($this->status_transaksi) {
            'Baru'       => 'bg-primary',
            'Diproses'   => 'bg-warning text-dark',
            'Pengiriman' => 'bg-info text-dark',
            'Selesai'    => 'bg-success',
            'Dibatalkan' => 'bg-danger',
            default      => 'bg-secondary',
        };
    }

    /**
     * Kode nota yang mudah dibaca pelanggan dan admin.
     */
    public function kodeNota(): string
    {
        return 'SKH-' . str_pad((string) $this->id_transaksi, 5, '0', STR_PAD_LEFT);
    }
}
