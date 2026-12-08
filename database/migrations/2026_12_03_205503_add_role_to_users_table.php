<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom role dan profil kontak pelanggan ke tabel users.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Hak akses pengguna: admin (owner) atau pelanggan (default saat registrasi)
            $table->enum('role', ['admin', 'pelanggan'])->default('pelanggan')->after('password');
            $table->string('no_hp', 20)->nullable()->after('role');
            $table->string('alamat')->nullable()->after('no_hp');
            $table->enum('wilayah', ['Kota Blitar', 'Kabupaten Blitar'])->nullable()->after('alamat');
        });
    }

    /**
     * Mengembalikan perubahan kolom pada tabel users.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'no_hp', 'alamat', 'wilayah']);
        });
    }
};
