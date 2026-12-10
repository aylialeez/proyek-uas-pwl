<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Transaksi: merepresentasikan tabel transaksi dengan 4 status pesanan baku.
 */
class Transaksi extends Model
{
    // Hanya 4 status pesanan yang digunakan di seluruh aplikasi:
    // Pesanan baru masuk ke laporan keuangan & grafik batang setelah berstatus 'Selesai'.
    public const STATUS_DIPROSES = 'Diproses';
    public const STATUS_SIAP_DIANTAR = 'Siap Diantar';
    public const STATUS_DAPAT_DIPICKUP = 'Dapat Di Pick Up';
    public const STATUS_SELESAI = 'Selesai';

    public const STATUS = [
        self::STATUS_DIPROSES,
        self::STATUS_SIAP_DIANTAR,
        self::STATUS_DAPAT_DIPICKUP,
        self::STATUS_SELESAI,
    ];

    public const SUMBER = ['Website', 'Pembeli Langsung', 'Chat Media Sosial', 'GrabFood'];

    // Pilihan kanal untuk pencatatan pesanan manual/offline oleh admin (tanpa Website)
    public const SUMBER_MANUAL = ['Pembeli Langsung', 'Chat Media Sosial', 'GrabFood'];

    public const METODE_PENGAMBILAN = ['Ambil di Tempat', 'Pesan Antar'];

    public const METODE_PEMBAYARAN = ['Tunai (COD)', 'Transfer Bank', 'QRIS'];

    // Tarif ongkos kirim per wilayah pengiriman
    public const ONGKIR = [
        'Kota Blitar' => 0,
        'Kabupaten Blitar' => 20000,
    ];

    protected $table = 'transaksi';
    protected $primaryKey = 'id_transaksi';
    protected $fillable = [
        'user_id',
        'nama_pelanggan',
        'tanggal',
        'metode_pengambilan',
        'metode_pembayaran',
        'alamat',
        'wilayah',
        'ongkir',
        'total_harga',
        'sumber_pesanan',
        'catatan',
        'status_transaksi',
    ];

    protected $casts = [
        'tanggal' => 'datetime',
        'ongkir' => 'float',
        'total_harga' => 'float',
    ];

    /**
     * Relasi Inverse One-to-Many: transaksi dapat terhubung ke akun pelanggan di tabel users.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi One-to-Many: satu transaksi memiliki banyak detail item menu.
     */
    public function detail()
    {
        return $this->hasMany(DetailTransaksi::class, 'id_transaksi', 'id_transaksi');
    }

    /**
     * Scope query untuk mengambil hanya transaksi yang sudah berstatus Selesai (masuk laporan keuangan).
     */
    public function scopeSelesai($query)
    {
        return $query->where('status_transaksi', self::STATUS_SELESAI);
    }

    /**
     * Hitung ongkir berdasarkan metode pengambilan dan wilayah tujuan.
     */
    public static function hitungOngkir(string $metodePengambilan, ?string $wilayah): float
    {
        if ($metodePengambilan !== 'Pesan Antar') {
            return 0.0;
        }

        return (float) (self::ONGKIR[$wilayah] ?? 0);
    }

    /**
     * Mengembalikan nama pembeli (dari relasi user atau kolom nama_pelanggan untuk pesanan offline).
     */
    public function namaPembeli(): string
    {
        return $this->user?->name ?? $this->nama_pelanggan ?? 'Pembeli Langsung';
    }

    /**
     * Menentukan warna badge Bootstrap sesuai 4 status pesanan.
     */
    public function badgeClass(): string
    {
        return match ($this->status_transaksi) {
            self::STATUS_DIPROSES => 'bg-warning text-dark',
            self::STATUS_SIAP_DIANTAR => 'bg-info text-dark',
            self::STATUS_DAPAT_DIPICKUP => 'bg-primary',
            self::STATUS_SELESAI => 'bg-success',
            default => 'bg-secondary',
        };
    }

    /**
     * Format kode nota transaksi agar rapi dan seragam.
     */
    public function kodeNota(): string
    {
        return 'SKH-' . str_pad((string) $this->id_transaksi, 5, '0', STR_PAD_LEFT);
    }
}
