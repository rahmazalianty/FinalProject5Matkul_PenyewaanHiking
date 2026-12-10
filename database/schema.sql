-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 08, 2026 at 11:00 AM
-- Server version: 8.0.30
-- PHP Version: 8.6.0

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_penyewaan_hiking`
--
CREATE DATABASE IF NOT EXISTS `db_penyewaan_hiking` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_penyewaan_hiking`;

-- --------------------------------------------------------

--
-- Table structure for table `alokasi_unit`
--

CREATE TABLE `alokasi_unit` (
  `id_alokasi` int NOT NULL,
  `id_detail_penyewaan` int NOT NULL,
  `id_unit` int NOT NULL,
  `id_petugas_alokasi` int NOT NULL,
  `status_alokasi` enum('Dipesan','Diserahkan','Dikembalikan','Hilang','Dibatalkan') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Dipesan',
  `tanggal_alokasi` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tanggal_penyerahan` datetime DEFAULT NULL,
  `id_petugas_penyerahan` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `denda`
--

CREATE TABLE `denda` (
  `id_denda` int NOT NULL,
  `id_detail_pengembalian` int NOT NULL,
  `id_pengusul` int NOT NULL,
  `id_admin_persetujuan` int DEFAULT NULL,
  `jenis_denda` enum('Keterlambatan','Kerusakan','Kehilangan') COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah_hari_terlambat` int DEFAULT NULL,
  `tarif_denda_per_hari` decimal(12,2) DEFAULT NULL,
  `nominal_usulan` decimal(12,2) NOT NULL,
  `nominal_disetujui` decimal(12,2) DEFAULT NULL,
  `status_denda` enum('Diusulkan','Disetujui','Dibebaskan') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Diusulkan',
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `catatan_persetujuan` text COLLATE utf8mb4_unicode_ci,
  `tanggal_pengajuan` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tanggal_persetujuan` datetime DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `detail_pengembalian`
--

CREATE TABLE `detail_pengembalian` (
  `id_detail_pengembalian` int NOT NULL,
  `id_pengembalian` int NOT NULL,
  `id_alokasi` int NOT NULL,
  `status_pengembalian` enum('Dikembalikan','Hilang') COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `detail_penyewaan`
--

CREATE TABLE `detail_penyewaan` (
  `id_detail_penyewaan` int NOT NULL,
  `id_penyewaan` int NOT NULL,
  `id_peralatan` int NOT NULL,
  `jumlah` int NOT NULL,
  `harga_sewa_per_hari` decimal(12,2) NOT NULL,
  `denda_per_hari` decimal(12,2) NOT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int NOT NULL,
  `nama_kategori` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `status_aktif` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `laporan_kerusakan_kehilangan`
--

CREATE TABLE `laporan_kerusakan_kehilangan` (
  `id_laporan` int NOT NULL,
  `id_detail_pengembalian` int NOT NULL,
  `id_petugas_pelapor` int NOT NULL,
  `id_admin_verifikasi` int DEFAULT NULL,
  `jenis_laporan` enum('Kerusakan','Kehilangan') COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `lokasi_bukti` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_laporan` enum('Menunggu Verifikasi','Perlu Revisi','Terverifikasi','Ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Menunggu Verifikasi',
  `catatan_verifikasi` text COLLATE utf8mb4_unicode_ci,
  `tanggal_laporan` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tanggal_verifikasi` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id_pembayaran` int NOT NULL,
  `id_penyewaan` int NOT NULL,
  `id_pengunggah` int NOT NULL,
  `id_petugas_verifikasi` int DEFAULT NULL,
  `jenis_pembayaran` enum('Sewa','Denda') COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah_pembayaran` decimal(12,2) NOT NULL,
  `nama_pengirim` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bank_pengirim` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lokasi_bukti_transfer` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_pembayaran` enum('Menunggu Verifikasi','Terverifikasi','Ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Menunggu Verifikasi',
  `tanggal_transfer` datetime NOT NULL,
  `tanggal_pengunggahan` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tanggal_verifikasi` datetime DEFAULT NULL,
  `catatan_verifikasi` text COLLATE utf8mb4_unicode_ci
) ;

-- --------------------------------------------------------

--
-- Table structure for table `pemeriksaan`
--

CREATE TABLE `pemeriksaan` (
  `id_pemeriksaan` int NOT NULL,
  `id_alokasi` int NOT NULL,
  `id_petugas_pemeriksa` int NOT NULL,
  `jenis_pemeriksaan` enum('Sebelum Penyerahan','Setelah Pengembalian') COLLATE utf8mb4_unicode_ci NOT NULL,
  `hasil_kondisi` enum('Baik','Rusak Ringan','Rusak Berat') COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan_pemeriksaan` text COLLATE utf8mb4_unicode_ci,
  `lokasi_foto_bukti` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_pemeriksaan` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pengembalian`
--

CREATE TABLE `pengembalian` (
  `id_pengembalian` int NOT NULL,
  `id_penyewaan` int NOT NULL,
  `kode_pengembalian` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_petugas_penerima` int NOT NULL,
  `tanggal_pengembalian` datetime NOT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pengguna`
--

CREATE TABLE `pengguna` (
  `id_pengguna` int NOT NULL,
  `id_peran` int NOT NULL,
  `nama_lengkap` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kata_sandi_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nomor_telepon` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alamat` text COLLATE utf8mb4_unicode_ci,
  `status_aktif` tinyint(1) NOT NULL DEFAULT '1',
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `penyewaan`
--

CREATE TABLE `penyewaan` (
  `id_penyewaan` int NOT NULL,
  `kode_penyewaan` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pelanggan` int NOT NULL,
  `id_pembuat` int NOT NULL,
  `id_petugas_konfirmasi` int DEFAULT NULL,
  `tanggal_pengajuan` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `status_penyewaan` enum('Menunggu','Dikonfirmasi','Aktif','Dikembalikan','Selesai','Ditolak','Dibatalkan') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Menunggu',
  `tanggal_konfirmasi` datetime DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `diperbarui_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

-- --------------------------------------------------------

--
-- Table structure for table `peralatan`
--

CREATE TABLE `peralatan` (
  `id_peralatan` int NOT NULL,
  `id_kategori` int NOT NULL,
  `nama_peralatan` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `merek` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `spesifikasi` text COLLATE utf8mb4_unicode_ci,
  `harga_sewa_per_hari` decimal(12,2) NOT NULL,
  `denda_per_hari` decimal(12,2) NOT NULL,
  `lokasi_foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT '1',
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

-- --------------------------------------------------------

--
-- Table structure for table `peran`
--

CREATE TABLE `peran` (
  `id_peran` int NOT NULL,
  `nama_peran` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_status_penyewaan`
--

CREATE TABLE `riwayat_status_penyewaan` (
  `id_riwayat` int NOT NULL,
  `id_penyewaan` int NOT NULL,
  `id_pengubah` int DEFAULT NULL,
  `status_sebelumnya` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_baru` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `tanggal_perubahan` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `unit_inventaris`
--

CREATE TABLE `unit_inventaris` (
  `id_unit` int NOT NULL,
  `id_peralatan` int NOT NULL,
  `kode_unit` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kondisi_unit` enum('Baik','Rusak Ringan','Rusak Berat') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Baik',
  `status_operasional` enum('Siap','Perawatan','Hilang','Tidak Aktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Siap',
  `tanggal_pengadaan` date DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `dibuat_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `alokasi_unit`
--
ALTER TABLE `alokasi_unit`
  ADD PRIMARY KEY (`id_alokasi`),
  ADD UNIQUE KEY `id_detail_penyewaan` (`id_detail_penyewaan`,`id_unit`),
  ADD KEY `id_unit` (`id_unit`),
  ADD KEY `id_petugas_alokasi` (`id_petugas_alokasi`),
  ADD KEY `id_petugas_penyerahan` (`id_petugas_penyerahan`);

--
-- Indexes for table `denda`
--
ALTER TABLE `denda`
  ADD PRIMARY KEY (`id_denda`),
  ADD UNIQUE KEY `id_detail_pengembalian` (`id_detail_pengembalian`,`jenis_denda`),
  ADD KEY `id_pengusul` (`id_pengusul`),
  ADD KEY `id_admin_persetujuan` (`id_admin_persetujuan`);

--
-- Indexes for table `detail_pengembalian`
--
ALTER TABLE `detail_pengembalian`
  ADD PRIMARY KEY (`id_detail_pengembalian`),
  ADD UNIQUE KEY `id_alokasi` (`id_alokasi`),
  ADD KEY `id_pengembalian` (`id_pengembalian`);

--
-- Indexes for table `detail_penyewaan`
--
ALTER TABLE `detail_penyewaan`
  ADD PRIMARY KEY (`id_detail_penyewaan`),
  ADD UNIQUE KEY `id_penyewaan` (`id_penyewaan`,`id_peralatan`),
  ADD KEY `id_peralatan` (`id_peralatan`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`),
  ADD UNIQUE KEY `nama_kategori` (`nama_kategori`);

--
-- Indexes for table `laporan_kerusakan_kehilangan`
--
ALTER TABLE `laporan_kerusakan_kehilangan`
  ADD PRIMARY KEY (`id_laporan`),
  ADD UNIQUE KEY `id_detail_pengembalian` (`id_detail_pengembalian`,`jenis_laporan`),
  ADD KEY `id_petugas_pelapor` (`id_petugas_pelapor`),
  ADD KEY `id_admin_verifikasi` (`id_admin_verifikasi`);

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD KEY `id_penyewaan` (`id_penyewaan`),
  ADD KEY `id_pengunggah` (`id_pengunggah`),
  ADD KEY `id_petugas_verifikasi` (`id_petugas_verifikasi`);

--
-- Indexes for table `pemeriksaan`
--
ALTER TABLE `pemeriksaan`
  ADD PRIMARY KEY (`id_pemeriksaan`),
  ADD UNIQUE KEY `id_alokasi` (`id_alokasi`,`jenis_pemeriksaan`),
  ADD KEY `id_petugas_pemeriksa` (`id_petugas_pemeriksa`);

--
-- Indexes for table `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD PRIMARY KEY (`id_pengembalian`),
  ADD UNIQUE KEY `kode_pengembalian` (`kode_pengembalian`),
  ADD KEY `id_penyewaan` (`id_penyewaan`),
  ADD KEY `id_petugas_penerima` (`id_petugas_penerima`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `id_peran` (`id_peran`);

--
-- Indexes for table `penyewaan`
--
ALTER TABLE `penyewaan`
  ADD PRIMARY KEY (`id_penyewaan`),
  ADD UNIQUE KEY `kode_penyewaan` (`kode_penyewaan`),
  ADD KEY `id_pelanggan` (`id_pelanggan`),
  ADD KEY `id_pembuat` (`id_pembuat`),
  ADD KEY `id_petugas_konfirmasi` (`id_petugas_konfirmasi`);

--
-- Indexes for table `peralatan`
--
ALTER TABLE `peralatan`
  ADD PRIMARY KEY (`id_peralatan`),
  ADD KEY `id_kategori` (`id_kategori`);

--
-- Indexes for table `peran`
--
ALTER TABLE `peran`
  ADD PRIMARY KEY (`id_peran`),
  ADD UNIQUE KEY `nama_peran` (`nama_peran`);

--
-- Indexes for table `riwayat_status_penyewaan`
--
ALTER TABLE `riwayat_status_penyewaan`
  ADD PRIMARY KEY (`id_riwayat`),
  ADD KEY `id_penyewaan` (`id_penyewaan`),
  ADD KEY `id_pengubah` (`id_pengubah`);

--
-- Indexes for table `unit_inventaris`
--
ALTER TABLE `unit_inventaris`
  ADD PRIMARY KEY (`id_unit`),
  ADD UNIQUE KEY `kode_unit` (`kode_unit`),
  ADD KEY `id_peralatan` (`id_peralatan`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `alokasi_unit`
--
ALTER TABLE `alokasi_unit`
  MODIFY `id_alokasi` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `denda`
--
ALTER TABLE `denda`
  MODIFY `id_denda` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `detail_pengembalian`
--
ALTER TABLE `detail_pengembalian`
  MODIFY `id_detail_pengembalian` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `detail_penyewaan`
--
ALTER TABLE `detail_penyewaan`
  MODIFY `id_detail_penyewaan` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `laporan_kerusakan_kehilangan`
--
ALTER TABLE `laporan_kerusakan_kehilangan`
  MODIFY `id_laporan` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id_pembayaran` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pemeriksaan`
--
ALTER TABLE `pemeriksaan`
  MODIFY `id_pemeriksaan` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pengembalian`
--
ALTER TABLE `pengembalian`
  MODIFY `id_pengembalian` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id_pengguna` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `penyewaan`
--
ALTER TABLE `penyewaan`
  MODIFY `id_penyewaan` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `peralatan`
--
ALTER TABLE `peralatan`
  MODIFY `id_peralatan` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `peran`
--
ALTER TABLE `peran`
  MODIFY `id_peran` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `riwayat_status_penyewaan`
--
ALTER TABLE `riwayat_status_penyewaan`
  MODIFY `id_riwayat` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `unit_inventaris`
--
ALTER TABLE `unit_inventaris`
  MODIFY `id_unit` int NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `alokasi_unit`
--
ALTER TABLE `alokasi_unit`
  ADD CONSTRAINT `alokasi_unit_ibfk_1` FOREIGN KEY (`id_detail_penyewaan`) REFERENCES `detail_penyewaan` (`id_detail_penyewaan`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `alokasi_unit_ibfk_2` FOREIGN KEY (`id_unit`) REFERENCES `unit_inventaris` (`id_unit`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `alokasi_unit_ibfk_3` FOREIGN KEY (`id_petugas_alokasi`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `alokasi_unit_ibfk_4` FOREIGN KEY (`id_petugas_penyerahan`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `denda`
--
ALTER TABLE `denda`
  ADD CONSTRAINT `denda_ibfk_1` FOREIGN KEY (`id_detail_pengembalian`) REFERENCES `detail_pengembalian` (`id_detail_pengembalian`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `denda_ibfk_2` FOREIGN KEY (`id_pengusul`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `denda_ibfk_3` FOREIGN KEY (`id_admin_persetujuan`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `detail_pengembalian`
--
ALTER TABLE `detail_pengembalian`
  ADD CONSTRAINT `detail_pengembalian_ibfk_1` FOREIGN KEY (`id_pengembalian`) REFERENCES `pengembalian` (`id_pengembalian`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `detail_pengembalian_ibfk_2` FOREIGN KEY (`id_alokasi`) REFERENCES `alokasi_unit` (`id_alokasi`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `detail_penyewaan`
--
ALTER TABLE `detail_penyewaan`
  ADD CONSTRAINT `detail_penyewaan_ibfk_1` FOREIGN KEY (`id_penyewaan`) REFERENCES `penyewaan` (`id_penyewaan`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `detail_penyewaan_ibfk_2` FOREIGN KEY (`id_peralatan`) REFERENCES `peralatan` (`id_peralatan`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `laporan_kerusakan_kehilangan`
--
ALTER TABLE `laporan_kerusakan_kehilangan`
  ADD CONSTRAINT `laporan_kerusakan_kehilangan_ibfk_1` FOREIGN KEY (`id_detail_pengembalian`) REFERENCES `detail_pengembalian` (`id_detail_pengembalian`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `laporan_kerusakan_kehilangan_ibfk_2` FOREIGN KEY (`id_petugas_pelapor`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `laporan_kerusakan_kehilangan_ibfk_3` FOREIGN KEY (`id_admin_verifikasi`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`id_penyewaan`) REFERENCES `penyewaan` (`id_penyewaan`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `pembayaran_ibfk_2` FOREIGN KEY (`id_pengunggah`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `pembayaran_ibfk_3` FOREIGN KEY (`id_petugas_verifikasi`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `pemeriksaan`
--
ALTER TABLE `pemeriksaan`
  ADD CONSTRAINT `pemeriksaan_ibfk_1` FOREIGN KEY (`id_alokasi`) REFERENCES `alokasi_unit` (`id_alokasi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `pemeriksaan_ibfk_2` FOREIGN KEY (`id_petugas_pemeriksa`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD CONSTRAINT `pengembalian_ibfk_1` FOREIGN KEY (`id_penyewaan`) REFERENCES `penyewaan` (`id_penyewaan`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `pengembalian_ibfk_2` FOREIGN KEY (`id_petugas_penerima`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD CONSTRAINT `pengguna_ibfk_1` FOREIGN KEY (`id_peran`) REFERENCES `peran` (`id_peran`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `penyewaan`
--
ALTER TABLE `penyewaan`
  ADD CONSTRAINT `penyewaan_ibfk_1` FOREIGN KEY (`id_pelanggan`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `penyewaan_ibfk_2` FOREIGN KEY (`id_pembuat`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `penyewaan_ibfk_3` FOREIGN KEY (`id_petugas_konfirmasi`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `peralatan`
--
ALTER TABLE `peralatan`
  ADD CONSTRAINT `peralatan_ibfk_1` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `riwayat_status_penyewaan`
--
ALTER TABLE `riwayat_status_penyewaan`
  ADD CONSTRAINT `riwayat_status_penyewaan_ibfk_1` FOREIGN KEY (`id_penyewaan`) REFERENCES `penyewaan` (`id_penyewaan`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `riwayat_status_penyewaan_ibfk_2` FOREIGN KEY (`id_pengubah`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `unit_inventaris`
--
ALTER TABLE `unit_inventaris`
  ADD CONSTRAINT `unit_inventaris_ibfk_1` FOREIGN KEY (`id_peralatan`) REFERENCES `peralatan` (`id_peralatan`) ON DELETE RESTRICT ON UPDATE RESTRICT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
