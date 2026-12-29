-- ============================================================================
-- Database: proyek_web
-- Tema    : Aplikasi Perpustakaan Sederhana (Pemrograman Web Dasar)
-- Engine  : MySQL / MariaDB (XAMPP / phpMyAdmin)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `proyek_web`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `proyek_web`;

-- Hapus tabel jika sudah ada (urutan tabel anak -> induk agar bebas error FK)
DROP TABLE IF EXISTS `peminjaman`;
DROP TABLE IF EXISTS `buku`;
DROP TABLE IF EXISTS `anggota`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `users`;

-- ============================================================================
-- 1. TABEL USERS (Autentikasi: Register, Login, Logout)
-- ============================================================================
CREATE TABLE `users` (
    `id_user` INT NOT NULL AUTO_INCREMENT,
    `nama_lengkap` VARCHAR(100) NOT NULL,
    `username` VARCHAR(50) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `password` VARCHAR(255) NOT NULL COMMENT 'Hasil password_hash() PHP',
    `role` ENUM('admin', 'petugas') NOT NULL DEFAULT 'petugas',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_user`),
    UNIQUE KEY `uq_users_username` (`username`),
    UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. TABEL KATEGORI (Master Kategori Buku)
-- ============================================================================
CREATE TABLE `kategori` (
    `id_kategori` INT NOT NULL AUTO_INCREMENT,
    `nama_kategori` VARCHAR(100) NOT NULL,
    `deskripsi` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_kategori`),
    UNIQUE KEY `uq_kategori_nama` (`nama_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. TABEL BUKU (Master Data Buku + Upload Sampul + Relasi ke Kategori)
-- ============================================================================
CREATE TABLE `buku` (
    `id_buku` INT NOT NULL AUTO_INCREMENT,
    `id_kategori` INT NOT NULL,
    `kode_buku` VARCHAR(20) NOT NULL,
    `judul` VARCHAR(150) NOT NULL,
    `penulis` VARCHAR(100) NOT NULL,
    `penerbit` VARCHAR(100) NOT NULL,
    `tahun_terbit` YEAR NOT NULL,
    `stok` INT NOT NULL DEFAULT 0,
    `sampul` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Nama file gambar sampul',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_buku`),
    UNIQUE KEY `uq_buku_kode` (`kode_buku`),
    KEY `idx_buku_kategori` (`id_kategori`),
    KEY `idx_buku_judul` (`judul`),
    CONSTRAINT `fk_buku_kategori`
        FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. TABEL ANGGOTA (Master Data Anggota / Peminjam Perpustakaan)
-- ============================================================================
CREATE TABLE `anggota` (
    `id_anggota` INT NOT NULL AUTO_INCREMENT,
    `kode_anggota` VARCHAR(20) NOT NULL,
    `nama_anggota` VARCHAR(100) NOT NULL,
    `jenis_kelamin` ENUM('Laki-laki', 'Perempuan') NOT NULL,
    `no_telepon` VARCHAR(20) NOT NULL,
    `alamat` TEXT NOT NULL,
    `status` ENUM('Aktif', 'Nonaktif') NOT NULL DEFAULT 'Aktif',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_anggota`),
    UNIQUE KEY `uq_anggota_kode` (`kode_anggota`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. TABEL PEMINJAMAN (Transaksi Peminjaman & Pengembalian Buku)
-- ============================================================================
CREATE TABLE `peminjaman` (
    `id_peminjaman` INT NOT NULL AUTO_INCREMENT,
    `kode_peminjaman` VARCHAR(20) NOT NULL,
    `id_anggota` INT NOT NULL,
    `id_buku` INT NOT NULL,
    `id_user` INT NULL COMMENT 'Petugas/admin yang mencatat transaksi',
    `jumlah` INT NOT NULL DEFAULT 1,
    `tanggal_pinjam` DATE NOT NULL,
    `tanggal_jatuh_tempo` DATE NOT NULL,
    `tanggal_kembali` DATE NULL DEFAULT NULL,
    `denda` INT NOT NULL DEFAULT 0,
    `status` ENUM('Dipinjam', 'Dikembalikan') NOT NULL DEFAULT 'Dipinjam',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_peminjaman`),
    UNIQUE KEY `uq_peminjaman_kode` (`kode_peminjaman`),
    KEY `idx_peminjaman_anggota` (`id_anggota`),
    KEY `idx_peminjaman_buku` (`id_buku`),
    KEY `idx_peminjaman_user` (`id_user`),
    KEY `idx_peminjaman_status` (`status`),
    CONSTRAINT `fk_peminjaman_anggota`
        FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT `fk_peminjaman_buku`
        FOREIGN KEY (`id_buku`) REFERENCES `buku` (`id_buku`)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    CONSTRAINT `fk_peminjaman_user`
        FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`)
        ON UPDATE CASCADE
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATA AWAL (SEEDER) UNTUK TESTING & DEMO
-- ============================================================================

-- Password demo: admin -> admin123 | petugas1 -> petugas123
INSERT INTO `users` (`nama_lengkap`, `username`, `email`, `password`, `role`) VALUES
('Administrator Perpustakaan', 'admin', 'admin@perpustakaan.test', '$2y$12$S2ApcsfJlDrYFbUFIAnHi.2OWo4sloEK/F4RQaMB.s.9a7DygeVEW', 'admin'),
('Budi Santoso', 'petugas1', 'petugas@perpustakaan.test', '$2y$12$hkWoVfLOWshc9LTlaWEZpu3sYJsvPL7t/Zvpagzqbjn3NGIihAeFe', 'petugas');

INSERT INTO `kategori` (`nama_kategori`, `deskripsi`) VALUES
('Pemrograman & TI', 'Buku teks pemrograman, basis data, jaringan komputer, dan rekayasa perangkat lunak.'),
('Novel & Sastra', 'Karya fiksi, novel populer, dan kumpulan cerpen.'),
('Sains & Matematika', 'Buku fisika, kimia, biologi, kalkulus, dan statistika.'),
('Bisnis & Ekonomi', 'Buku manajemen, akuntansi, kewirausahaan, dan ekonomi mikro/makro.');

INSERT INTO `buku` (`id_kategori`, `kode_buku`, `judul`, `penulis`, `penerbit`, `tahun_terbit`, `stok`, `sampul`) VALUES
(1, 'BK-001', 'Pemrograman Web dengan PHP & MySQL', 'Budi Raharjo', 'Informatika', 2023, 8, NULL),
(1, 'BK-002', 'Sistem Basis Data Terapan', 'Abdul Kadir', 'Andi Publisher', 2022, 5, NULL),
(2, 'BK-003', 'Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 2020, 6, NULL),
(3, 'BK-004', 'Kalkulus Dasar untuk Teknik', 'Purcell & Varberg', 'Erlangga', 2021, 4, NULL),
(4, 'BK-005', 'Pengantar Manajemen Modern', 'T. Hani Handoko', 'BPFE Yogyakarta', 2022, 7, NULL);

INSERT INTO `anggota` (`kode_anggota`, `nama_anggota`, `jenis_kelamin`, `no_telepon`, `alamat`, `status`) VALUES
('AGT-001', 'Siti Aminah', 'Perempuan', '081234567890', 'Jl. Merdeka No. 12, Kota Malang', 'Aktif'),
('AGT-002', 'Rizky Pratama', 'Laki-laki', '082345678901', 'Jl. Soekarno Hatta No. 45, Kota Malang', 'Aktif'),
('AGT-003', 'Dewi Lestari', 'Perempuan', '085678901234', 'Jl. Veteran No. 8, Kota Malang', 'Aktif');

INSERT INTO `peminjaman` (`kode_peminjaman`, `id_anggota`, `id_buku`, `id_user`, `jumlah`, `tanggal_pinjam`, `tanggal_jatuh_tempo`, `tanggal_kembali`, `denda`, `status`) VALUES
('PJM-001', 1, 1, 1, 1, '2026-12-10', '2026-12-17', NULL, 0, 'Dipinjam'),
('PJM-002', 2, 3, 2, 1, '2026-12-01', '2026-12-08', '2026-12-10', 2000, 'Dikembalikan');
