-- ============================================================================
-- SCRIPT SQL SINKRONISASI DATA MENU & TRANSAKSI DUMMY (UMKM SARI KACANG HIJAU BENDO)
-- Database: uas_pwl (MySQL / MariaDB)
-- ============================================================================
-- Catatan Presentasi & Penggunaan Tim:
-- 1. Script ini bersifat AMAN & IDEMPOTEN (tidak memakai DROP TABLE atau TRUNCATE).
-- 2. Seluruh perubahan dibungkus START TRANSACTION ... COMMIT agar atomik.
-- 3. Tabel `users` TIDAK diisi akun pelanggan dummy:
--    - Akun admin (admin@kacanghijau.test & owner2@kacanghijau.test) dikelola oleh DatabaseSeeder.
--    - Akun pelanggan dibuat secara real-time saat user mendaftar lewat /register (role = 'pelanggan').
-- 4. Cara paling disarankan untuk sinkronisasi tim adalah: `php artisan db:seed`
--    Script SQL ini disediakan sebagai referensi/alternatif jika mengimpor via phpMyAdmin/MySQL CLI.
-- ============================================================================

START TRANSACTION;

-- ----------------------------------------------------------------------------
-- 1. SINKRONISASI KATEGORI MENU
-- Relasi: 1 kategori memiliki banyak menu (One-to-Many via menu.id_kategori)
-- ----------------------------------------------------------------------------
INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `created_at`, `updated_at`)
VALUES
    (1, 'Minuman Sari Kacang Ijo', NOW(), NOW()),
    (2, 'Bubur Sari Kacang Ijo', NOW(), NOW())
ON DUPLICATE KEY UPDATE
    `nama_kategori` = VALUES(`nama_kategori`),
    `updated_at` = NOW();

-- ----------------------------------------------------------------------------
-- 2. BERSIHKAN DATA YATIM & DUPLIKAT MENU LAMA (SEBELUM UPDATE HARGA/NAMA)
-- ----------------------------------------------------------------------------
-- Hapus baris detail_transaksi yatim jika header transaksi tidak ada
DELETE `dt`
FROM `detail_transaksi` AS `dt`
LEFT JOIN `transaksi` AS `t` ON `t`.`id_transaksi` = `dt`.`id_transaksi`
WHERE `t`.`id_transaksi` IS NULL;

-- Hapus menu duplikat dengan nama sama (pertahankan id_menu terkecil) setelah
-- memindahkan relasi detail_transaksi jika ada
UPDATE `detail_transaksi` AS `dt`
JOIN `menu` AS `m_dup` ON `m_dup`.`id_menu` = `dt`.`id_menu`
JOIN (
    SELECT `nama_menu`, MIN(`id_menu`) AS `id_utama`
    FROM `menu`
    GROUP BY `nama_menu`
) AS `keep_menu` ON `keep_menu`.`nama_menu` = `m_dup`.`nama_menu`
SET `dt`.`id_menu` = `keep_menu`.`id_utama`
WHERE `m_dup`.`id_menu` <> `keep_menu`.`id_utama`;

DELETE `m_dup`
FROM `menu` AS `m_dup`
JOIN (
    SELECT `nama_menu`, MIN(`id_menu`) AS `id_utama`
    FROM `menu`
    GROUP BY `nama_menu`
) AS `keep_menu` ON `keep_menu`.`nama_menu` = `m_dup`.`nama_menu`
WHERE `m_dup`.`id_menu` <> `keep_menu`.`id_utama`;

-- Hapus menu dummy lama yang tidak termasuk 5 menu resmi UMKM (jika tidak dipakai transaksi user)
DELETE `m`
FROM `menu` AS `m`
LEFT JOIN `detail_transaksi` AS `dt` ON `dt`.`id_menu` = `m`.`id_menu`
WHERE `m`.`nama_menu` IN ('Sari Kacang Ijo Jahe Merah', 'Sari Kacang Ijo Sea Salt', 'Sari Kacang Ijo Milk Coffe')
  AND `dt`.`id_detail` IS NULL;

-- ----------------------------------------------------------------------------
-- 3. UPDATE / INSERT 5 MENU RESMI UMKM + PATH FOTO TER-TRACK GIT
-- Path gambar mengarah ke storage/app/public/menu/*.jpg (tampil via public/storage)
-- ----------------------------------------------------------------------------
UPDATE `menu`
SET `nama_menu` = 'Sari Kacang Ijo Original',
    `id_kategori` = (SELECT `id_kategori` FROM `kategori` WHERE `nama_kategori` = 'Minuman Sari Kacang Ijo' LIMIT 1),
    `ukuran_ml` = 350,
    `harga` = 10000.00,
    `stok` = 50,
    `gambar` = 'menu/sari-kacang-ijo-original.jpg',
    `updated_at` = NOW()
WHERE `nama_menu` = 'Sari Kacang Ijo Original';

INSERT INTO `menu` (`nama_menu`, `harga`, `stok`, `ukuran_ml`, `deskripsi`, `gambar`, `id_kategori`, `created_at`, `updated_at`)
SELECT 'Sari Kacang Ijo Original', 10000.00, 50, 350,
       'Sari kacang hijau murni dimasak dengan daun pandan dan gula asli tanpa pemanis buatan. Segar dan bergizi.',
       'menu/sari-kacang-ijo-original.jpg',
       (SELECT `id_kategori` FROM `kategori` WHERE `nama_kategori` = 'Minuman Sari Kacang Ijo' LIMIT 1), NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `menu` WHERE `nama_menu` = 'Sari Kacang Ijo Original');

UPDATE `menu`
SET `nama_menu` = 'Sari Kacang Ijo Sea Salt Caramel',
    `id_kategori` = (SELECT `id_kategori` FROM `kategori` WHERE `nama_kategori` = 'Minuman Sari Kacang Ijo' LIMIT 1),
    `ukuran_ml` = 350,
    `harga` = 14000.00,
    `stok` = 40,
    `gambar` = 'menu/sari-kacang-ijo-sea-salt-caramel.jpg',
    `updated_at` = NOW()
WHERE `nama_menu` IN ('Sari Kacang Ijo Sea Salt Caramel', 'Sari Kacang Ijo Sea Salt');

INSERT INTO `menu` (`nama_menu`, `harga`, `stok`, `ukuran_ml`, `deskripsi`, `gambar`, `id_kategori`, `created_at`, `updated_at`)
SELECT 'Sari Kacang Ijo Sea Salt Caramel', 14000.00, 40, 350,
       'Perpaduan gurih lembut sea salt dan manis karamel dengan sari kacang hijau khas Bendo.',
       'menu/sari-kacang-ijo-sea-salt-caramel.jpg',
       (SELECT `id_kategori` FROM `kategori` WHERE `nama_kategori` = 'Minuman Sari Kacang Ijo' LIMIT 1), NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `menu` WHERE `nama_menu` = 'Sari Kacang Ijo Sea Salt Caramel');

UPDATE `menu`
SET `nama_menu` = 'Sari Kacang Ijo Cream Cheese',
    `id_kategori` = (SELECT `id_kategori` FROM `kategori` WHERE `nama_kategori` = 'Minuman Sari Kacang Ijo' LIMIT 1),
    `ukuran_ml` = 350,
    `harga` = 14000.00,
    `stok` = 35,
    `gambar` = 'menu/sari-kacang-ijo-cream-cheese.jpg',
    `updated_at` = NOW()
WHERE `nama_menu` = 'Sari Kacang Ijo Cream Cheese';

INSERT INTO `menu` (`nama_menu`, `harga`, `stok`, `ukuran_ml`, `deskripsi`, `gambar`, `id_kategori`, `created_at`, `updated_at`)
SELECT 'Sari Kacang Ijo Cream Cheese', 14000.00, 35, 350,
       'Minuman sari kacang hijau creamy dengan topping cream cheese foam yang lembut.',
       'menu/sari-kacang-ijo-cream-cheese.jpg',
       (SELECT `id_kategori` FROM `kategori` WHERE `nama_kategori` = 'Minuman Sari Kacang Ijo' LIMIT 1), NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `menu` WHERE `nama_menu` = 'Sari Kacang Ijo Cream Cheese');

UPDATE `menu`
SET `nama_menu` = 'Sari Kacang Ijo Milk Coffee',
    `id_kategori` = (SELECT `id_kategori` FROM `kategori` WHERE `nama_kategori` = 'Minuman Sari Kacang Ijo' LIMIT 1),
    `ukuran_ml` = 350,
    `harga` = 12000.00,
    `stok` = 25,
    `gambar` = 'menu/sari-kacang-ijo-milk-coffee.jpg',
    `updated_at` = NOW()
WHERE `nama_menu` IN ('Sari Kacang Ijo Milk Coffee', 'Sari Kacang Ijo Milk Coffe');

INSERT INTO `menu` (`nama_menu`, `harga`, `stok`, `ukuran_ml`, `deskripsi`, `gambar`, `id_kategori`, `created_at`, `updated_at`)
SELECT 'Sari Kacang Ijo Milk Coffee', 12000.00, 25, 350,
       'Kombinasi unik sari kacang hijau, susu segar, dan espresso ringan untuk teman beraktivitas.',
       'menu/sari-kacang-ijo-milk-coffee.jpg',
       (SELECT `id_kategori` FROM `kategori` WHERE `nama_kategori` = 'Minuman Sari Kacang Ijo' LIMIT 1), NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `menu` WHERE `nama_menu` = 'Sari Kacang Ijo Milk Coffee');

UPDATE `menu`
SET `nama_menu` = 'Bubur Sumsum Sari Kacang Ijo Original',
    `id_kategori` = (SELECT `id_kategori` FROM `kategori` WHERE `nama_kategori` = 'Bubur Sari Kacang Ijo' LIMIT 1),
    `ukuran_ml` = 450,
    `harga` = 10000.00,
    `stok` = 30,
    `gambar` = 'menu/bubur-sumsum-sari-kacang-ijo-original.jpg',
    `updated_at` = NOW()
WHERE `nama_menu` IN ('Bubur Sumsum Sari Kacang Ijo Original', 'Bubur SumSum Sari Kacang Ijo Original');

INSERT INTO `menu` (`nama_menu`, `harga`, `stok`, `ukuran_ml`, `deskripsi`, `gambar`, `id_kategori`, `created_at`, `updated_at`)
SELECT 'Bubur Sumsum Sari Kacang Ijo Original', 10000.00, 30, 450,
       'Bubur sumsum lembut disiram kuah sari kacang hijau kental dan gula merah harum.',
       'menu/bubur-sumsum-sari-kacang-ijo-original.jpg',
       (SELECT `id_kategori` FROM `kategori` WHERE `nama_kategori` = 'Bubur Sari Kacang Ijo' LIMIT 1), NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `menu` WHERE `nama_menu` = 'Bubur Sumsum Sari Kacang Ijo Original');

-- ----------------------------------------------------------------------------
-- 4. SINKRONISASI 8 TRANSAKSI DUMMY (SKH-00001 s.d. SKH-00008)
-- user_id = NULL (tidak membuat akun dummy di tabel users).
-- Hanya status 'Selesai' (7 nota) yang masuk Total Omzet = Rp 436.000.
-- Nota SKH-00007 (Rp 28.000) berstatus 'Diproses' sebagai contoh pesanan aktif.
-- ----------------------------------------------------------------------------
INSERT INTO `transaksi` (
    `id_transaksi`, `user_id`, `nama_pelanggan`, `tanggal`,
    `metode_pengambilan`, `metode_pembayaran`, `alamat`, `wilayah`,
    `ongkir`, `total_harga`, `sumber_pesanan`, `catatan`, `status_transaksi`,
    `created_at`, `updated_at`
)
VALUES
    (1, NULL, 'Pembeli Outlet (Andi)', DATE_SUB(CURDATE(), INTERVAL 5 DAY) + INTERVAL 10 HOUR + INTERVAL 15 MINUTE, 'Ambil di Tempat', 'Tunai (COD)', 'Ambil di Tempat (Outlet Bendo)', 'Kota Blitar', 0.00, 60000.00, 'Pembeli Langsung', 'Tanpa es', 'Selesai', NOW(), NOW()),
    (2, NULL, 'Pesanan GrabFood #GF-102', DATE_SUB(CURDATE(), INTERVAL 4 DAY) + INTERVAL 13 HOUR + INTERVAL 40 MINUTE, 'Pesan Antar', 'QRIS', 'Jl. Sudirman No. 21, Kota Blitar', 'Kota Blitar', 0.00, 70000.00, 'GrabFood', 'Gula normal', 'Selesai', NOW(), NOW()),
    (3, NULL, 'Rina (WhatsApp Order)', DATE_SUB(CURDATE(), INTERVAL 3 DAY) + INTERVAL 15 HOUR + INTERVAL 20 MINUTE, 'Pesan Antar', 'Transfer Bank', 'Jl. Merdeka No. 8, Kota Blitar', 'Kota Blitar', 0.00, 66000.00, 'Chat Media Sosial', 'Titip di depan pagar', 'Selesai', NOW(), NOW()),
    (4, NULL, 'Dedi Kurniawan (Outlet)', DATE_SUB(CURDATE(), INTERVAL 2 DAY) + INTERVAL 11 HOUR + INTERVAL 5 MINUTE, 'Ambil di Tempat', 'QRIS', 'Ambil di Tempat (Outlet Bendo)', 'Kota Blitar', 0.00, 78000.00, 'Pembeli Langsung', NULL, 'Selesai', NOW(), NOW()),
    (5, NULL, 'Kantor Kelurahan Bendo', DATE_SUB(CURDATE(), INTERVAL 1 DAY) + INTERVAL 9 HOUR + INTERVAL 30 MINUTE, 'Pesan Antar', 'Transfer Bank', 'Jl. Bendo Raya No. 2, Kota Blitar', 'Kota Blitar', 0.00, 100000.00, 'Chat Media Sosial', 'Pesanan rapat pagi', 'Selesai', NOW(), NOW()),
    (6, NULL, 'Pembeli Outlet (Sari)', CURDATE() + INTERVAL 10 HOUR + INTERVAL 45 MINUTE, 'Ambil di Tempat', 'QRIS', 'Ambil di Tempat (Outlet Bendo)', 'Kota Blitar', 0.00, 52000.00, 'Pembeli Langsung', 'Es batu dipisah', 'Selesai', NOW(), NOW()),
    (7, NULL, 'Pesanan Outlet (Menunggu Selesai)', CURDATE() + INTERVAL 14 HOUR + INTERVAL 10 MINUTE, 'Ambil di Tempat', 'Tunai (COD)', 'Ambil di Tempat (Outlet Bendo)', 'Kota Blitar', 0.00, 28000.00, 'Pembeli Langsung', 'Sedang disiapkan', 'Diproses', NOW(), NOW()),
    (8, NULL, 'Pembeli Outlet (Budi)', CURDATE() + INTERVAL 16 HOUR, 'Ambil di Tempat', 'Tunai (COD)', 'Ambil di Tempat (Outlet Bendo)', 'Kota Blitar', 0.00, 10000.00, 'Pembeli Langsung', 'Ambil langsung di kasir', 'Selesai', NOW(), NOW())
ON DUPLICATE KEY UPDATE
    `nama_pelanggan` = VALUES(`nama_pelanggan`),
    `tanggal` = VALUES(`tanggal`),
    `metode_pengambilan` = VALUES(`metode_pengambilan`),
    `metode_pembayaran` = VALUES(`metode_pembayaran`),
    `alamat` = VALUES(`alamat`),
    `wilayah` = VALUES(`wilayah`),
    `ongkir` = VALUES(`ongkir`),
    `total_harga` = VALUES(`total_harga`),
    `sumber_pesanan` = VALUES(`sumber_pesanan`),
    `catatan` = VALUES(`catatan`),
    `status_transaksi` = VALUES(`status_transaksi`),
    `updated_at` = NOW();

-- ----------------------------------------------------------------------------
-- 5. SINKRONISASI DETAIL TRANSAKSI (HARGA SATUAN BARU & SUBTOTAL = JUMLAH * HARGA)
-- Relasi: detail_transaksi.id_transaksi -> transaksi.id_transaksi (CASCADE)
--         detail_transaksi.id_menu -> menu.id_menu (RESTRICT)
-- ----------------------------------------------------------------------------
DELETE FROM `detail_transaksi` WHERE `id_transaksi` BETWEEN 1 AND 8;

SET @id_original  = (SELECT `id_menu` FROM `menu` WHERE `nama_menu` = 'Sari Kacang Ijo Original' LIMIT 1);
SET @id_seasalt   = (SELECT `id_menu` FROM `menu` WHERE `nama_menu` = 'Sari Kacang Ijo Sea Salt Caramel' LIMIT 1);
SET @id_cream     = (SELECT `id_menu` FROM `menu` WHERE `nama_menu` = 'Sari Kacang Ijo Cream Cheese' LIMIT 1);
SET @id_coffee    = (SELECT `id_menu` FROM `menu` WHERE `nama_menu` = 'Sari Kacang Ijo Milk Coffee' LIMIT 1);
SET @id_bubur     = (SELECT `id_menu` FROM `menu` WHERE `nama_menu` = 'Bubur Sumsum Sari Kacang Ijo Original' LIMIT 1);

INSERT INTO `detail_transaksi` (`id_transaksi`, `id_menu`, `jumlah`, `harga`, `subtotal`, `created_at`, `updated_at`)
VALUES
    -- SKH-00001: Original x4 + Bubur Sumsum x2 = Rp 60.000 (Selesai)
    (1, @id_original, 4, 10000.00, 40000.00, NOW(), NOW()),
    (1, @id_bubur,    2, 10000.00, 20000.00, NOW(), NOW()),
    -- SKH-00002: Sea Salt Caramel x3 + Cream Cheese x2 = Rp 70.000 (Selesai)
    (2, @id_seasalt,  3, 14000.00, 42000.00, NOW(), NOW()),
    (2, @id_cream,    2, 14000.00, 28000.00, NOW(), NOW()),
    -- SKH-00003: Cream Cheese x3 + Milk Coffee x2 = Rp 66.000 (Selesai)
    (3, @id_cream,    3, 14000.00, 42000.00, NOW(), NOW()),
    (3, @id_coffee,   2, 12000.00, 24000.00, NOW(), NOW()),
    -- SKH-00004: Original x5 + Sea Salt Caramel x2 = Rp 78.000 (Selesai)
    (4, @id_original, 5, 10000.00, 50000.00, NOW(), NOW()),
    (4, @id_seasalt,  2, 14000.00, 28000.00, NOW(), NOW()),
    -- SKH-00005: Original x6 + Bubur Sumsum x4 = Rp 100.000 (Selesai)
    (5, @id_original, 6, 10000.00, 60000.00, NOW(), NOW()),
    (5, @id_bubur,    4, 10000.00, 40000.00, NOW(), NOW()),
    -- SKH-00006: Cream Cheese x2 + Milk Coffee x2 = Rp 52.000 (Selesai)
    (6, @id_cream,    2, 14000.00, 28000.00, NOW(), NOW()),
    (6, @id_coffee,   2, 12000.00, 24000.00, NOW(), NOW()),
    -- SKH-00007: Sea Salt Caramel x2 = Rp 28.000 (Diproses)
    (7, @id_seasalt,  2, 14000.00, 28000.00, NOW(), NOW()),
    -- SKH-00008: Original x1 = Rp 10.000 (Selesai)
    (8, @id_original, 1, 10000.00, 10000.00, NOW(), NOW());

COMMIT;
