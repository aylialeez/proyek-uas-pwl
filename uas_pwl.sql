/*
SQLyog Community
MySQL - 10.4.32-MariaDB : Database - uas_pwl
*********************************************************************
*/

/*!40101 SET NAMES utf8 */;

/*!40101 SET SQL_MODE=''*/;

/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
CREATE DATABASE /*!32312 IF NOT EXISTS*/`uas_pwl` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `uas_pwl`;

/*Table structure for table `cache` */

DROP TABLE IF EXISTS `cache`;

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `cache` */

insert  into `cache`(`key`,`value`,`expiration`) values 
('laravel-cache-40486b2a85bdbf0ae3eb8ab59cfd9938','i:1;',1796743931),
('laravel-cache-40486b2a85bdbf0ae3eb8ab59cfd9938:timer','i:1796743931;',1796743931),
('laravel-cache-4982ad8fe1f2592b7e68100e19fe070c','i:2;',1796743859),
('laravel-cache-4982ad8fe1f2592b7e68100e19fe070c:timer','i:1796743859;',1796743859),
('laravel-cache-6007222d1901bd3f6b8aca87bd0b5200','i:1;',1796724905),
('laravel-cache-6007222d1901bd3f6b8aca87bd0b5200:timer','i:1796724905;',1796724905);

/*Table structure for table `cache_locks` */

DROP TABLE IF EXISTS `cache_locks`;

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `cache_locks` */

/*Table structure for table `detail_transaksi` */

DROP TABLE IF EXISTS `detail_transaksi`;

CREATE TABLE `detail_transaksi` (
  `id_detail` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_transaksi` bigint(20) unsigned NOT NULL,
  `id_menu` bigint(20) unsigned NOT NULL,
  `jumlah` int(10) unsigned NOT NULL,
  `harga` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_detail`),
  KEY `detail_transaksi_id_transaksi_foreign` (`id_transaksi`),
  KEY `detail_transaksi_id_menu_foreign` (`id_menu`),
  CONSTRAINT `detail_transaksi_id_menu_foreign` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`),
  CONSTRAINT `detail_transaksi_id_transaksi_foreign` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `detail_transaksi` */

insert  into `detail_transaksi`(`id_detail`,`id_transaksi`,`id_menu`,`jumlah`,`harga`,`subtotal`,`created_at`,`updated_at`) values 
(42,1,1,4,10000.00,40000.00,'2026-12-08 22:13:30','2026-12-08 22:13:30'),
(43,1,6,2,10000.00,20000.00,'2026-12-08 22:13:30','2026-12-08 22:13:30'),
(44,2,2,3,14000.00,42000.00,'2026-12-08 22:13:30','2026-12-08 22:13:30'),
(45,2,3,2,14000.00,28000.00,'2026-12-08 22:13:30','2026-12-08 22:13:30'),
(46,3,3,3,14000.00,42000.00,'2026-12-08 22:13:30','2026-12-08 22:13:30'),
(47,3,4,2,12000.00,24000.00,'2026-12-08 22:13:30','2026-12-08 22:13:30'),
(48,4,1,5,10000.00,50000.00,'2026-12-08 22:13:30','2026-12-08 22:13:30'),
(49,4,2,2,14000.00,28000.00,'2026-12-08 22:13:30','2026-12-08 22:13:30'),
(50,5,1,6,10000.00,60000.00,'2026-12-08 22:13:30','2026-12-08 22:13:30'),
(51,5,6,4,10000.00,40000.00,'2026-12-08 22:13:30','2026-12-08 22:13:30'),
(52,6,3,2,14000.00,28000.00,'2026-12-08 22:13:30','2026-12-08 22:13:30'),
(53,6,4,2,12000.00,24000.00,'2026-12-08 22:13:30','2026-12-08 22:13:30'),
(54,7,2,2,14000.00,28000.00,'2026-12-08 22:13:30','2026-12-08 22:13:30'),
(55,8,1,1,10000.00,10000.00,'2026-12-08 22:13:30','2026-12-08 22:13:30'),
(56,9,1,1,10000.00,10000.00,'2026-12-08 22:28:34','2026-12-08 22:28:34'),
(57,9,6,1,10000.00,10000.00,'2026-12-08 22:28:34','2026-12-08 22:28:34');

/*Table structure for table `failed_jobs` */

DROP TABLE IF EXISTS `failed_jobs`;

CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `failed_jobs` */

/*Table structure for table `job_batches` */

DROP TABLE IF EXISTS `job_batches`;

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `job_batches` */

/*Table structure for table `jobs` */

DROP TABLE IF EXISTS `jobs`;

CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `jobs` */

/*Table structure for table `kategori` */

DROP TABLE IF EXISTS `kategori`;

CREATE TABLE `kategori` (
  `id_kategori` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nama_kategori` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_kategori`),
  UNIQUE KEY `kategori_nama_kategori_unique` (`nama_kategori`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `kategori` */

insert  into `kategori`(`id_kategori`,`nama_kategori`,`created_at`,`updated_at`) values 
(1,'Minuman Sari Kacang Ijo','2026-12-08 16:55:00','2026-12-08 16:55:00'),
(2,'Bubur Sari Kacang Ijo','2026-12-08 16:55:00','2026-12-08 16:55:00');

/*Table structure for table `menu` */

DROP TABLE IF EXISTS `menu`;

CREATE TABLE `menu` (
  `id_menu` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nama_menu` varchar(100) NOT NULL,
  `harga` decimal(10,2) NOT NULL,
  `stok` int(10) unsigned NOT NULL DEFAULT 0,
  `ukuran_ml` int(10) unsigned DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `id_kategori` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_menu`),
  KEY `menu_id_kategori_foreign` (`id_kategori`),
  CONSTRAINT `menu_id_kategori_foreign` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `menu` */

insert  into `menu`(`id_menu`,`nama_menu`,`harga`,`stok`,`ukuran_ml`,`deskripsi`,`gambar`,`id_kategori`,`created_at`,`updated_at`) values 
(1,'Sari Kacang Ijo Original',10000.00,49,350,'Sari kacang hijau murni dimasak dengan daun pandan dan gula asli tanpa pemanis buatan. Segar dan bergizi.','menu/99bp7H0USM5uaNphkRBt2yXQxAfZDTa3UYLtWIs1.jpg',1,'2026-12-08 16:55:00','2026-12-08 22:28:34'),
(2,'Sari Kacang Ijo Sea Salt Caramel',14000.00,40,350,'Perpaduan gurih lembut sea salt dan manis karamel dengan sari kacang hijau khas Bendo.','menu/ZzT1DBbkw8Pgw8ziBb4cdXPNtK5o2suqlqpS8kSQ.jpg',1,'2026-12-08 16:55:00','2026-12-08 22:20:11'),
(3,'Sari Kacang Ijo Cream Cheese',14000.00,35,350,'Minuman sari kacang hijau creamy dengan topping cream cheese foam yang lembut.','menu/QjiRvIXkmINRmcGhgiqQ2mpSW9xumkEP66URKhaf.jpg',1,'2026-12-08 16:55:00','2026-12-08 22:19:57'),
(4,'Sari Kacang Ijo Milk Coffee',12000.00,25,350,'Kombinasi unik sari kacang hijau, susu segar, dan espresso ringan untuk teman beraktivitas.','menu/xObo9SnmW4HSVmiJTLFFIY8U7FSdN4btYDuk8me8.jpg',1,'2026-12-08 16:55:00','2026-12-08 22:19:39'),
(6,'Bubur Sumsum Sari Kacang Ijo Original',10000.00,29,450,'Bubur sumsum lembut disiram kuah sari kacang hijau kental dan gula merah harum.','menu/6bwAsslvgXuBTsBEDXdlogulJZ57SYqJNy9mr69J.jpg',2,'2026-12-08 16:55:00','2026-12-08 22:28:34');

/*Table structure for table `migrations` */

DROP TABLE IF EXISTS `migrations`;

CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `migrations` */

insert  into `migrations`(`id`,`migration`,`batch`) values 
(1,'0001_01_01_000000_create_users_table',1),
(2,'0001_01_01_000001_create_cache_table',1),
(3,'0001_01_01_000002_create_jobs_table',1),
(4,'2026_12_03_205349_add_two_factor_columns_to_users_table',1),
(5,'2026_12_03_205350_create_passkeys_table',1),
(6,'2026_12_03_205503_add_role_to_users_table',1),
(7,'2026_12_03_205517_create_tabel_kacang_hijau',1),
(8,'2026_12_08_220000_sync_transaksi_columns',2);

/*Table structure for table `passkeys` */

DROP TABLE IF EXISTS `passkeys`;

CREATE TABLE `passkeys` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `credential_id` varchar(255) NOT NULL,
  `credential` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`credential`)),
  `last_used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `passkeys_credential_id_unique` (`credential_id`),
  KEY `passkeys_user_id_index` (`user_id`),
  CONSTRAINT `passkeys_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `passkeys` */

/*Table structure for table `password_reset_tokens` */

DROP TABLE IF EXISTS `password_reset_tokens`;

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `password_reset_tokens` */

/*Table structure for table `sessions` */

DROP TABLE IF EXISTS `sessions`;

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `sessions` */

insert  into `sessions`(`id`,`user_id`,`ip_address`,`user_agent`,`payload`,`last_activity`) values 
('aHzfA0KiwcavrlEKEytrbuqnh2jTGU11c8J7woE0',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJ6eEhqZjlLeUpJM2V6OUhtVmk5RUEyRUlVcnkyQm40aHdJcWttR0Y2IiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDAiLCJyb3V0ZSI6Im1lbnUuaW5kZXgifSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjEsInBhc3N3b3JkX2hhc2hfd2ViIjoiZjNmMzJkMGFiZWFkMDUzZDQyMDRiYWZhODZhNmZjOTFkYTI1MzJiMjVlODNlMzAyY2Y4MGNiZDUxMDBhMWIwYSJ9',1796743946);

/*Table structure for table `transaksi` */

DROP TABLE IF EXISTS `transaksi`;

CREATE TABLE `transaksi` (
  `id_transaksi` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `nama_pelanggan` varchar(100) DEFAULT NULL,
  `tanggal` datetime NOT NULL DEFAULT current_timestamp(),
  `metode_pengambilan` varchar(30) NOT NULL,
  `metode_pembayaran` varchar(30) NOT NULL,
  `alamat` text DEFAULT NULL,
  `wilayah` enum('Kota Blitar','Kabupaten Blitar') DEFAULT NULL,
  `ongkir` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_harga` decimal(10,2) NOT NULL DEFAULT 0.00,
  `sumber_pesanan` varchar(30) NOT NULL DEFAULT 'Website',
  `catatan` text DEFAULT NULL,
  `status_transaksi` enum('Diproses','Siap Diantar','Dapat Di Pick Up','Selesai') NOT NULL DEFAULT 'Diproses',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_transaksi`),
  KEY `transaksi_user_id_foreign` (`user_id`),
  CONSTRAINT `transaksi_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `transaksi` */

insert  into `transaksi`(`id_transaksi`,`user_id`,`nama_pelanggan`,`tanggal`,`metode_pengambilan`,`metode_pembayaran`,`alamat`,`wilayah`,`ongkir`,`total_harga`,`sumber_pesanan`,`catatan`,`status_transaksi`,`created_at`,`updated_at`) values 
(1,NULL,'Pembeli Outlet (Andi)','2026-12-03 10:15:00','Ambil di Tempat','Tunai (COD)','Ambil di Tempat (Outlet Bendo)','Kota Blitar',0.00,60000.00,'Pembeli Langsung','Tanpa es','Selesai','2026-12-08 22:13:28','2026-12-08 22:13:28'),
(2,NULL,'Pesanan GrabFood #GF-102','2026-12-04 13:40:00','Pesan Antar','QRIS','Jl. Sudirman No. 21, Kota Blitar','Kota Blitar',0.00,70000.00,'GrabFood','Gula normal','Selesai','2026-12-08 22:13:28','2026-12-08 22:13:28'),
(3,NULL,'Rina (WhatsApp Order)','2026-12-05 15:20:00','Pesan Antar','Transfer Bank','Jl. Merdeka No. 8, Kota Blitar','Kota Blitar',0.00,66000.00,'Chat Media Sosial','Titip di depan pagar','Selesai','2026-12-08 22:13:28','2026-12-08 22:13:28'),
(4,NULL,'Dedi Kurniawan (Outlet)','2026-12-06 11:05:00','Ambil di Tempat','QRIS','Ambil di Tempat (Outlet Bendo)','Kota Blitar',0.00,78000.00,'Pembeli Langsung',NULL,'Selesai','2026-12-08 22:13:28','2026-12-08 22:13:28'),
(5,NULL,'Kantor Kelurahan Bendo','2026-12-07 09:30:00','Pesan Antar','Transfer Bank','Jl. Bendo Raya No. 2, Kota Blitar','Kota Blitar',0.00,100000.00,'Chat Media Sosial','Pesanan rapat pagi','Selesai','2026-12-08 22:13:28','2026-12-08 22:13:28'),
(6,NULL,'Pembeli Outlet (Sari)','2026-12-08 10:45:00','Ambil di Tempat','QRIS','Ambil di Tempat (Outlet Bendo)','Kota Blitar',0.00,52000.00,'Pembeli Langsung','Es batu dipisah','Selesai','2026-12-08 22:13:28','2026-12-08 22:13:28'),
(7,NULL,'Pesanan Outlet (Menunggu Selesai)','2026-12-08 14:10:00','Ambil di Tempat','Tunai (COD)','Ambil di Tempat (Outlet Bendo)','Kota Blitar',0.00,28000.00,'Pembeli Langsung','Sedang disiapkan','Diproses','2026-12-08 22:13:28','2026-12-08 22:13:28'),
(8,NULL,'Pembeli Outlet (Budi)','2026-12-08 16:00:00','Ambil di Tempat','Tunai (COD)','Ambil di Tempat (Outlet Bendo)','Kota Blitar',0.00,10000.00,'Pembeli Langsung','Ambil langsung di kasir','Selesai','2026-12-08 22:13:28','2026-12-08 22:13:28'),
(9,3,'Ikrimul Fatihah Az-Zahro','2026-12-08 22:28:34','Ambil di Tempat','Tunai (COD)','jalan kenanga no 14',NULL,0.00,20000.00,'Website',NULL,'Selesai','2026-12-08 22:28:34','2026-12-08 22:31:37');

/*Table structure for table `users` */

DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','pelanggan') NOT NULL DEFAULT 'pelanggan',
  `no_hp` varchar(20) DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `wilayah` enum('Kota Blitar','Kabupaten Blitar') DEFAULT NULL,
  `two_factor_secret` text DEFAULT NULL,
  `two_factor_recovery_codes` text DEFAULT NULL,
  `two_factor_confirmed_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `users` */

insert  into `users`(`id`,`name`,`email`,`email_verified_at`,`password`,`role`,`no_hp`,`alamat`,`wilayah`,`two_factor_secret`,`two_factor_recovery_codes`,`two_factor_confirmed_at`,`remember_token`,`created_at`,`updated_at`) values 
(1,'Owner 1 - Sari Kacang Hijau Bendo','admin@kacanghijau.test',NULL,'$2y$12$4t/LvKkmyhlyfa5gUBxfg.xKnxRZ0cRBNOXzhwZmlzBPDAFc7ID/i','admin','081234567890','Jl. Bendo No. 12, Kota Blitar','Kota Blitar',NULL,NULL,NULL,NULL,'2026-12-08 16:54:59','2026-12-08 22:13:30'),
(2,'Owner 2 - Admin Operasional','owner2@kacanghijau.test',NULL,'$2y$12$AYIgocJrAG2VgwreC5YQx.baP3iQnwNooNA0jpmoPSf/6arfTpN8S','admin','081298765432','Jl. Bendo No. 12, Kota Blitar','Kota Blitar',NULL,NULL,NULL,NULL,'2026-12-08 16:55:00','2026-12-08 22:13:30'),
(3,'Ikrimul Fatihah Az-Zahro','ikrimulfatihah@gmail.com',NULL,'$2y$12$HOlFBcQsZuTCwRd7tC5v/.2fcKmB.HQcoCcWc.FFFAu29jGTE5Mne','pelanggan','085335525288','jalan kenanga no 14','Kota Blitar',NULL,NULL,NULL,NULL,'2026-12-08 22:24:58','2026-12-08 22:24:58');

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
