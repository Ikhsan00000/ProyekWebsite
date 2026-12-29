-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 25, 2026 at 07:12 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `proyek_web`
--

-- --------------------------------------------------------

--
-- Table structure for table `anggota`
--

CREATE TABLE `anggota` (
  `id_anggota` int(11) NOT NULL,
  `kode_anggota` varchar(20) NOT NULL,
  `nama_anggota` varchar(100) NOT NULL,
  `jenis_kelamin` enum('Laki-laki','Perempuan') NOT NULL,
  `no_telepon` varchar(20) NOT NULL,
  `alamat` text NOT NULL,
  `status` enum('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `anggota`
--

INSERT INTO `anggota` (`id_anggota`, `kode_anggota`, `nama_anggota`, `jenis_kelamin`, `no_telepon`, `alamat`, `status`, `created_at`) VALUES
(1, 'AGT-001', 'Siti Aminah', 'Perempuan', '081234567890', 'Jl. Merdeka', 'Aktif', '2026-12-16 13:32:29'),
(2, 'AGT-002', 'Rizky P', 'Laki-laki', '082345678901', 'Jl. Soekarno Hatta', 'Aktif', '2026-12-16 13:32:29'),
(3, 'AGT-003', 'Destan', 'Perempuan', '085678901234', 'Jl. Veteran', 'Aktif', '2026-12-16 13:32:29');

-- --------------------------------------------------------

--
-- Table structure for table `buku`
--

CREATE TABLE `buku` (
  `id_buku` int(11) NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `kode_buku` varchar(20) NOT NULL,
  `judul` varchar(150) NOT NULL,
  `penulis` varchar(100) NOT NULL,
  `penerbit` varchar(100) NOT NULL,
  `tahun_terbit` year(4) NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `sampul` varchar(255) DEFAULT NULL COMMENT 'Nama file gambar sampul',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `buku`
--

INSERT INTO `buku` (`id_buku`, `id_kategori`, `kode_buku`, `judul`, `penulis`, `penerbit`, `tahun_terbit`, `stok`, `sampul`, `created_at`, `updated_at`) VALUES
(1, 1, 'BK-001', 'Pemrograman Web dengan PHP & MySQL', 'Budi Raharjo', 'Informatika', '2023', 8, NULL, '2026-12-16 13:32:29', '2026-12-16 13:32:29'),
(2, 1, 'BK-002', 'Sistem Basis Data Terapan', 'Abdul Kadir', 'Andi Publisher', '2022', 5, NULL, '2026-12-16 13:32:29', '2026-12-16 13:32:29'),
(3, 2, 'BK-003', 'Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', '2020', 6, NULL, '2026-12-16 13:32:29', '2026-12-16 13:32:29'),
(4, 3, 'BK-004', 'Kalkulus Dasar untuk Teknik', 'Purcell', 'Erlangga', '2021', 4, NULL, '2026-12-16 13:32:29', '2026-12-25 07:10:49'),
(5, 4, 'BK-005', 'Pengantar Manajemen Modern', 'Joko Jhanda', 'BPFE Yogyakarta', '2022', 7, NULL, '2026-12-16 13:32:29', '2026-12-25 07:10:56');

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `deskripsi`, `created_at`) VALUES
(1, 'Pemrograman & TI', 'Lorem ipsum dolor sit amet, consectetur adipiscing.', '2026-12-16 13:32:29'),
(2, 'Novel & Sastra', 'Lorem ipsum dolor sit amet, consectetur adipiscing.', '2026-12-16 13:32:29'),
(3, 'Sains & Matematika', 'Lorem ipsum dolor sit amet, consectetur adipiscing.', '2026-12-16 13:32:29'),
(4, 'Bisnis & Ekonomi', 'Lorem ipsum dolor sit amet, consectetur adipiscing.', '2026-12-16 13:32:29');

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id_peminjaman` int(11) NOT NULL,
  `kode_peminjaman` varchar(20) NOT NULL,
  `id_anggota` int(11) NOT NULL,
  `id_buku` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL COMMENT 'Petugas/admin yang mencatat transaksi',
  `jumlah` int(11) NOT NULL DEFAULT 1,
  `tanggal_pinjam` date NOT NULL,
  `tanggal_jatuh_tempo` date NOT NULL,
  `tanggal_kembali` date DEFAULT NULL,
  `denda` int(11) NOT NULL DEFAULT 0,
  `status` enum('Dipinjam','Dikembalikan') NOT NULL DEFAULT 'Dipinjam',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `peminjaman`
--

INSERT INTO `peminjaman` (`id_peminjaman`, `kode_peminjaman`, `id_anggota`, `id_buku`, `id_user`, `jumlah`, `tanggal_pinjam`, `tanggal_jatuh_tempo`, `tanggal_kembali`, `denda`, `status`, `created_at`) VALUES
(1, 'PJM-001', 1, 1, 1, 1, '2026-12-10', '2026-12-17', NULL, 0, 'Dipinjam', '2026-12-16 13:32:29'),
(2, 'PJM-002', 2, 3, 2, 1, '2026-12-01', '2026-12-08', '2026-12-10', 2000, 'Dikembalikan', '2026-12-16 13:32:29');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL COMMENT 'Hasil password_hash() PHP',
  `role` enum('admin','petugas') NOT NULL DEFAULT 'petugas',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama_lengkap`, `username`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'Admin Perpus', 'admin', 'admin@perpustakaan', '$2y$12$S2ApcsfJlDrYFbUFIAnHi.2OWo4sloEK/F4RQaMB.s.9a7DygeVEW', 'admin', '2026-12-16 13:32:29'),
(2, 'Budiono Siregar', 'petugas1', 'petugas@perpustakaan', '$2y$12$hkWoVfLOWshc9LTlaWEZpu3sYJsvPL7t/Zvpagzqbjn3NGIihAeFe', 'petugas', '2026-12-16 13:32:29');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `anggota`
--
ALTER TABLE `anggota`
  ADD PRIMARY KEY (`id_anggota`),
  ADD UNIQUE KEY `uq_anggota_kode` (`kode_anggota`);

--
-- Indexes for table `buku`
--
ALTER TABLE `buku`
  ADD PRIMARY KEY (`id_buku`),
  ADD UNIQUE KEY `uq_buku_kode` (`kode_buku`),
  ADD KEY `idx_buku_kategori` (`id_kategori`),
  ADD KEY `idx_buku_judul` (`judul`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`),
  ADD UNIQUE KEY `uq_kategori_nama` (`nama_kategori`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id_peminjaman`),
  ADD UNIQUE KEY `uq_peminjaman_kode` (`kode_peminjaman`),
  ADD KEY `idx_peminjaman_anggota` (`id_anggota`),
  ADD KEY `idx_peminjaman_buku` (`id_buku`),
  ADD KEY `idx_peminjaman_user` (`id_user`),
  ADD KEY `idx_peminjaman_status` (`status`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `uq_users_username` (`username`),
  ADD UNIQUE KEY `uq_users_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `anggota`
--
ALTER TABLE `anggota`
  MODIFY `id_anggota` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `buku`
--
ALTER TABLE `buku`
  MODIFY `id_buku` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id_peminjaman` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `buku`
--
ALTER TABLE `buku`
  ADD CONSTRAINT `fk_buku_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON UPDATE CASCADE;

--
-- Constraints for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `fk_peminjaman_anggota` FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_peminjaman_buku` FOREIGN KEY (`id_buku`) REFERENCES `buku` (`id_buku`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_peminjaman_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
