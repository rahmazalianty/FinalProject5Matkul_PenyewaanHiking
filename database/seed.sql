-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 10, 2026 at 12:23 PM
-- Server version: 8.0.30
-- PHP Version: 8.6.0

SET FOREIGN_KEY_CHECKS=0;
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

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `deskripsi`, `status_aktif`) VALUES
(1, 'Tenda', 'Peralatan untuk tempat berlindung', 1),
(2, 'Carrier', 'Tas untuk membawa perlengkapan hiking', 1),
(3, 'Sleeping Bag', 'Perlengkapan tidur', 1),
(4, 'Matras', 'Alas tidur dan istirahat', 1),
(5, 'Peralatan Masak', 'Perlengkapan memasak saat camping', 1),
(6, 'Peralatan Pendakian', 'Perlengkapan pendukung pendakian', 1);

--
-- Dumping data for table `peralatan`
--

INSERT INTO `peralatan` (`id_peralatan`, `id_kategori`, `nama_peralatan`, `merek`, `deskripsi`, `spesifikasi`, `harga_sewa_per_hari`, `denda_per_hari`, `lokasi_foto`, `status_aktif`, `dibuat_pada`, `diperbarui_pada`) VALUES
(1, 1, 'Tenda Dome 4P', 'Eiger', 'Tenda untuk kegiatan camping', 'Kapasitas 4 orang', 50000.00, 25000.00, NULL, 1, '2026-12-04 18:00:34', '2026-12-04 18:00:34'),
(2, 2, 'Carrier 60L', 'Consina', 'Tas untuk kegiatan pendakian', 'Kapasitas 60 liter', 35000.00, 15000.00, NULL, 1, '2026-12-04 18:00:34', '2026-12-04 18:00:34'),
(3, 3, 'Sleeping Bag', 'Eiger', 'Perlengkapan tidur saat camping', 'Kapasitas 1 orang', 20000.00, 10000.00, NULL, 1, '2026-12-04 18:00:34', '2026-12-04 18:00:34');

--
-- Dumping data for table `peran`
--

INSERT INTO `peran` (`id_peran`, `nama_peran`, `deskripsi`) VALUES
(1, 'Admin', 'Pemilik dan pengelola usaha'),
(2, 'Petugas Administrasi', 'Mengelola penyewaan dan pembayaran'),
(3, 'Petugas Gudang', 'Mengelola inventaris dan pemeriksaan'),
(4, 'Pelanggan', 'Melakukan penyewaan peralatan');

--
-- Dumping data for table `unit_inventaris`
--

INSERT INTO `unit_inventaris` (`id_unit`, `id_peralatan`, `kode_unit`, `kondisi_unit`, `status_operasional`, `tanggal_pengadaan`, `catatan`, `dibuat_pada`, `diperbarui_pada`) VALUES
(1, 1, 'TND-001', 'Baik', 'Siap', NULL, NULL, '2026-12-04 18:04:37', '2026-12-04 18:04:37'),
(2, 1, 'TND-002', 'Baik', 'Siap', NULL, NULL, '2026-12-04 18:04:37', '2026-12-04 18:04:37'),
(3, 1, 'TND-003', 'Rusak Berat', 'Perawatan', NULL, 'Tiang tenda rusak', '2026-12-04 18:04:37', '2026-12-04 18:04:37'),
(4, 2, 'CRR-001', 'Baik', 'Siap', NULL, NULL, '2026-12-04 18:04:37', '2026-12-04 18:04:37'),
(5, 2, 'CRR-002', 'Baik', 'Siap', NULL, NULL, '2026-12-04 18:04:37', '2026-12-04 18:04:37'),
(6, 3, 'SLP-001', 'Baik', 'Siap', NULL, NULL, '2026-12-04 18:04:37', '2026-12-04 18:04:37');
SET FOREIGN_KEY_CHECKS=1;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
