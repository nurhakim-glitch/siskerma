-- SISKERMA Database Schema
-- MySQL 5.7+ / MariaDB 10+

SET FOREIGN_KEY_CHECKS=0;

-- Table: users
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `role` ENUM('admin','operator') NOT NULL DEFAULT 'operator',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: kategori
CREATE TABLE IF NOT EXISTS `kategori` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `deskripsi` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: mitra
CREATE TABLE IF NOT EXISTS `mitra` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(200) NOT NULL,
  `jenis` ENUM('Perguruan Tinggi','Pemerintah','Swasta','BUMN','LSM','Internasional','Lainnya') NOT NULL DEFAULT 'Lainnya',
  `alamat` TEXT,
  `kota` VARCHAR(100),
  `provinsi` VARCHAR(100),
  `negara` VARCHAR(100) DEFAULT 'Indonesia',
  `telepon` VARCHAR(50),
  `email` VARCHAR(100),
  `website` VARCHAR(150),
  `pic_nama` VARCHAR(100),
  `pic_jabatan` VARCHAR(100),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table: kerjasama
CREATE TABLE IF NOT EXISTS `kerjasama` (
  `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor_dokumen` VARCHAR(100) NOT NULL,
  `judul` VARCHAR(255) NOT NULL,
  `jenis` ENUM('MoU','MoA','IA','PKS') NOT NULL DEFAULT 'MoU',
  `mitra_id` INT(11) UNSIGNED NOT NULL,
  `kategori_id` INT(11) UNSIGNED DEFAULT NULL,
  `unit_pelaksana` VARCHAR(150),
  `ruang_lingkup` TEXT,
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_berakhir` DATE NOT NULL,
  `status` ENUM('Aktif','Berakhir','Dibatalkan') NOT NULL DEFAULT 'Aktif',
  `file_dokumen` VARCHAR(255),
  `keterangan` TEXT,
  `created_by` INT(11) UNSIGNED,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_mitra` (`mitra_id`),
  KEY `idx_kategori` (`kategori_id`),
  CONSTRAINT `fk_kerjasama_mitra` FOREIGN KEY (`mitra_id`) REFERENCES `mitra`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_kerjasama_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategori`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS=1;

-- Seed data
-- Default password for both users: admin123 (bcrypt hash)
INSERT INTO `users` (`username`, `password`, `nama`, `email`, `role`) VALUES
('admin', '$2y$10$E9p7r9FHJ0qF8qH3VUgYteyZNKwYxsHwYJ9eM3zZ9pVmYuAxXYwTC', 'Administrator', 'admin@kampus.ac.id', 'admin'),
('operator', '$2y$10$E9p7r9FHJ0qF8qH3VUgYteyZNKwYxsHwYJ9eM3zZ9pVmYuAxXYwTC', 'Operator Kerjasama', 'operator@kampus.ac.id', 'operator');

INSERT INTO `kategori` (`nama`, `deskripsi`) VALUES
('Pendidikan & Pengajaran', 'Kerjasama dalam bidang pendidikan, pertukaran mahasiswa, dosen tamu'),
('Penelitian', 'Kerjasama riset, publikasi bersama, joint research'),
('Pengabdian Masyarakat', 'Kerjasama dalam pengabdian kepada masyarakat'),
('Magang & Praktik Kerja', 'Kerjasama tempat magang dan praktik kerja lapangan'),
('Beasiswa', 'Kerjasama pemberian beasiswa'),
('Inkubasi & Inovasi', 'Kerjasama inkubator bisnis, technology transfer');

INSERT INTO `mitra` (`nama`, `jenis`, `alamat`, `kota`, `provinsi`, `telepon`, `email`, `website`, `pic_nama`, `pic_jabatan`) VALUES
('Universitas Indonesia', 'Perguruan Tinggi', 'Kampus UI Depok', 'Depok', 'Jawa Barat', '021-7270020', 'humas@ui.ac.id', 'https://ui.ac.id', 'Dr. Budi Santoso', 'Wakil Rektor Kerjasama'),
('PT Telkom Indonesia', 'BUMN', 'Jl. Japati No.1', 'Bandung', 'Jawa Barat', '022-4527272', 'corcom@telkom.co.id', 'https://telkom.co.id', 'Andi Wijaya', 'VP Partnership'),
('Pemerintah Kota Tangerang Selatan', 'Pemerintah', 'Jl. Maruga No.1 Serua', 'Tangerang Selatan', 'Banten', '021-7494955', 'humas@tangerangselatankota.go.id', 'https://tangerangselatankota.go.id', 'H. Benyamin Davnie', 'Walikota');

INSERT INTO `kerjasama` (`nomor_dokumen`, `judul`, `jenis`, `mitra_id`, `kategori_id`, `unit_pelaksana`, `ruang_lingkup`, `tanggal_mulai`, `tanggal_berakhir`, `status`, `created_by`) VALUES
('001/MoU/REK/2025', 'Kerjasama Tridharma Perguruan Tinggi', 'MoU', 1, 1, 'Rektorat', 'Pendidikan, Penelitian, dan Pengabdian Masyarakat', '2025-01-15', '2030-01-14', 'Aktif', 1),
('012/MoA/FT/2025', 'Program Magang Mahasiswa Fakultas Teknik', 'MoA', 2, 4, 'Fakultas Teknik', 'Penyediaan tempat magang mahasiswa selama 6 bulan', '2025-03-01', '2027-02-28', 'Aktif', 1),
('005/PKS/LPPM/2024', 'Program KKN Tematik Tangsel', 'PKS', 3, 3, 'LPPM', 'Pelaksanaan KKN tematik di wilayah Tangerang Selatan', '2024-06-01', '2025-05-31', 'Berakhir', 1);
