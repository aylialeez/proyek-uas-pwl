<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Kategori: menghubungkan tabel kategori dengan model Menu.
 */
class Kategori extends Model
{
    // Nama tabel dan primary key disesuaikan dengan skema database uas_pwl
    protected $table = 'kategori';
    protected $primaryKey = 'id_kategori';
    protected $fillable = ['nama_kategori'];

    /**
     * Relasi One-to-Many: satu kategori memiliki banyak menu.
     */
    public function menu()
    {
        return $this->hasMany(Menu::class, 'id_kategori', 'id_kategori');
    }
}
