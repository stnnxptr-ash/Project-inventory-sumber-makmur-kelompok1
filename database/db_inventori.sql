-- Membuat tempat penyimpanan data aplikasi untuk MySQL atau MariaDB.
-- Setiap bagian membuat satu daftar yang dipakai untuk mencatat persediaan.
CREATE DATABASE IF NOT EXISTS `db_inventori`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;
USE `db_inventori`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Daftar jenis barang yang bisa dipilih saat barang dibuat atau diubah.
CREATE TABLE IF NOT EXISTS `kategori` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama_kategori` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Mengisi pilihan kategori awal jika belum tersedia.
INSERT IGNORE INTO `kategori` (`id`, `nama_kategori`) VALUES
  (1, 'Laptop'),
  (2, 'Monitor'),
  (3, 'Aksesori'),
  (4, 'Printer'),
  (5, 'Jaringan'),
  (6, 'Penyimpanan'),
  (7, 'Proyektor'),
  (8, 'Audio'),
  (9, 'Perangkat Daya'),
  (10, 'CCTV'),
  (11, 'Perangkat Mobile');

-- Menyimpan nama akun dan kata sandi Admin.
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `PASSWORD` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Membuat akun demo agar aplikasi bisa dicoba setelah database disiapkan.
INSERT IGNORE INTO `users` (`id`, `username`, `PASSWORD`) VALUES
  (1, 'admin', 'admin123');
  (2, 'Andi', 'admingudang');

-- Menyimpan daftar barang, jenisnya, jumlah yang tersedia, dan batas stok minimum.
CREATE TABLE IF NOT EXISTS `barang` (
  `id` int NOT NULL AUTO_INCREMENT,
  `kode_barang` varchar(20) NOT NULL,
  `nama_barang` varchar(150) NOT NULL,
  `kategori_id` int NOT NULL,
  `stok` int DEFAULT '0', -- Saldo unit yang tersedia saat ini.
  `stok_minimum` int DEFAULT '5',
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode_barang` (`kode_barang`),
  KEY `kategori_id` (`kategori_id`),
  CONSTRAINT `barang_ibfk_1` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Mencatat setiap barang yang dikeluarkan dari gudang.
CREATE TABLE IF NOT EXISTS `barang_keluar` (
  `id` int NOT NULL AUTO_INCREMENT,
  `barang_id` int NOT NULL,
  `user_id` int NOT NULL,
  `jumlah` int NOT NULL,
  `tanggal` datetime DEFAULT CURRENT_TIMESTAMP,
  `note` text,
  PRIMARY KEY (`id`),
  KEY `barang_id` (`barang_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `barang_keluar_ibfk_1` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`) ON DELETE CASCADE,
  CONSTRAINT `barang_keluar_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Mencatat barang yang diterima, jumlahnya, tanggalnya, dan siapa yang mencatat.
CREATE TABLE IF NOT EXISTS `barang_masuk` (
  `id` int NOT NULL AUTO_INCREMENT,
  `barang_id` int NOT NULL,
  `user_id` int NOT NULL,
  `jumlah` int NOT NULL,
  `tanggal` datetime DEFAULT CURRENT_TIMESTAMP,
  `note` text,
  PRIMARY KEY (`id`),
  KEY `barang_id` (`barang_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `barang_masuk_ibfk_1` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`) ON DELETE CASCADE,
  CONSTRAINT `barang_masuk_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET FOREIGN_KEY_CHECKS = 1;
