<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyelaraskan kolom tabel `transaksi` agar konsisten di seluruh database lokal tim
     * (mengatasi perbedaan apabila tabel `transaksi` sempat dibuat dari versi migrasi awal)
     * tanpa menghapus data atau menjalankan migrate:fresh / drop table.
     */
    public function up(): void
    {
        if (! Schema::hasTable('transaksi')) {
            return;
        }

        // 1. Tambahkan kolom baru jika belum ada pada tabel transaksi lokal
        Schema::table('transaksi', function (Blueprint $table) {
            if (! Schema::hasColumn('transaksi', 'nama_pelanggan')) {
                $table->string('nama_pelanggan', 100)->nullable()->after('user_id');
            }
            if (! Schema::hasColumn('transaksi', 'sumber_pesanan')) {
                $table->string('sumber_pesanan', 30)->default('Website')->after('total_harga');
            }
            if (! Schema::hasColumn('transaksi', 'catatan')) {
                $table->text('catatan')->nullable()->after('sumber_pesanan');
            }
        });

        // 2. Penyesuaian tipe kolom khusus MySQL / MariaDB (nullable user_id & 4 status pesanan)
        $driver = DB::getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            return;
        }

        $database = DB::getDatabaseName();

        // 2a. Jadikan user_id nullable agar transaksi dummy / pembeli langsung tanpa akun bisa tersimpan
        $userIdCol = DB::selectOne(
            'SELECT IS_NULLABLE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$database, 'transaksi', 'user_id']
        );

        if ($userIdCol && $userIdCol->IS_NULLABLE === 'NO') {
            $fk = DB::selectOne(
                "SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND CONSTRAINT_TYPE = 'FOREIGN KEY' AND CONSTRAINT_NAME = 'transaksi_user_id_foreign'",
                [$database, 'transaksi']
            );
            if ($fk) {
                DB::statement('ALTER TABLE `transaksi` DROP FOREIGN KEY `transaksi_user_id_foreign`');
            }

            DB::statement('ALTER TABLE `transaksi` MODIFY COLUMN `user_id` BIGINT UNSIGNED NULL');
            DB::statement('ALTER TABLE `transaksi` ADD CONSTRAINT `transaksi_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL');
        }

        // 2b. Selaraskan ENUM status_transaksi menjadi 4 status baku ('Diproses', 'Siap Diantar', 'Dapat Di Pick Up', 'Selesai')
        $statusCol = DB::selectOne(
            'SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$database, 'transaksi', 'status_transaksi']
        );

        if ($statusCol && ! str_contains((string) $statusCol->COLUMN_TYPE, "'Diproses'")) {
            // Perluas ENUM sementara agar data lama bisa dimapping dengan aman sebelum dipersempit
            DB::statement("ALTER TABLE `transaksi` MODIFY COLUMN `status_transaksi` ENUM('Proses Pembuatan','Pengiriman','Diproses','Siap Diantar','Dapat Di Pick Up','Selesai') NOT NULL DEFAULT 'Diproses'");

            DB::table('transaksi')->where('status_transaksi', 'Proses Pembuatan')->update(['status_transaksi' => 'Diproses']);
            DB::table('transaksi')->where('status_transaksi', 'Pengiriman')->update(['status_transaksi' => 'Siap Diantar']);

            DB::statement("ALTER TABLE `transaksi` MODIFY COLUMN `status_transaksi` ENUM('Diproses','Siap Diantar','Dapat Di Pick Up','Selesai') NOT NULL DEFAULT 'Diproses'");
        }
    }

    /**
     * Migrasi sinkronisasi tidak membuang kolom secara destruktif agar data aman.
     */
    public function down(): void
    {
        // Sengaja dikosongkan agar rollback tidak menghapus kolom/data transaksi yang sedang dipakai.
    }
};
