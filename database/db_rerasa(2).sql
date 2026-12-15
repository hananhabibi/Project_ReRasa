-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Dec 15, 2026 at 10:33 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_rerasa`
--

-- --------------------------------------------------------

--
-- Table structure for table `penawaran`
--

CREATE TABLE `penawaran` (
  `id` int(11) NOT NULL,
  `id_restoran` int(11) NOT NULL,
  `nama_menu` varchar(100) NOT NULL,
  `kategori` enum('Makanan','Minuman','Roti') NOT NULL,
  `harga_asli` decimal(10,0) NOT NULL,
  `harga_diskon` decimal(10,0) NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `jam_ambil_mulai` time NOT NULL,
  `jam_ambil_selesai` time NOT NULL,
  `halal` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `penawaran`
--

INSERT INTO `penawaran` (`id`, `id_restoran`, `nama_menu`, `kategori`, `harga_asli`, `harga_diskon`, `stok`, `jam_ambil_mulai`, `jam_ambil_selesai`, `halal`, `created_at`) VALUES
(1, 1, 'Paket Bakmi Ayam Komplit (Edit)', 'Makanan', 30000, 16000, 4, '19:00:00', '21:30:00', 1, '2026-12-12 10:37:56'),
(2, 1, 'Es Teh Manis Jumbo', 'Minuman', 10000, 5000, 3, '18:00:00', '20:30:00', 1, '2026-12-12 10:37:56'),
(3, 1, 'Pangsit Goreng Isi 5', 'Makanan', 22000, 11000, 0, '19:00:00', '21:00:00', 1, '2026-12-12 10:37:56'),
(4, 2, 'Croissant Almond', 'Roti', 28000, 14000, 1, '18:30:00', '20:00:00', 1, '2026-12-12 10:37:56'),
(5, 2, 'Es Kopi Susu Gula Aren', 'Minuman', 24000, 12000, 3, '18:30:00', '20:45:00', 1, '2026-12-12 10:37:56'),
(6, 2, 'Roti Sourdough Cokelat', 'Roti', 35000, 17500, 0, '19:00:00', '20:50:00', 1, '2026-12-12 10:37:56'),
(7, 3, 'Nasi Campur Chasiu Spesial', 'Makanan', 55000, 27500, 3, '20:00:00', '22:00:00', 0, '2026-12-12 10:37:56'),
(8, 3, 'Siobak Crispy Porsi Kecil', 'Makanan', 45000, 22500, 1, '20:00:00', '22:15:00', 0, '2026-12-12 10:37:56'),
(9, 3, 'Liang Teh Medan Botol', 'Minuman', 15000, 7500, 0, '19:30:00', '22:20:00', 1, '2026-12-12 10:37:56'),
(18, 2, 'Donat Uji Hapus', 'Roti', 20000, 10000, 2, '18:30:00', '20:30:00', 1, '2026-12-15 09:10:09');

-- --------------------------------------------------------

--
-- Table structure for table `restoran`
--

CREATE TABLE `restoran` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `alamat` text NOT NULL,
  `jam_tutup` time NOT NULL,
  `rating` decimal(2,1) NOT NULL DEFAULT 0.0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `restoran`
--

INSERT INTO `restoran` (`id`, `nama`, `alamat`, `jam_tutup`, `rating`, `created_at`) VALUES
(1, 'Bakmi Nusantara', 'Jl. Margonda Raya No. 10, Depok', '22:00:00', 4.8, '2026-12-12 10:37:56'),
(2, 'Kopi Senja & Roti', 'Jl. Tebet Raya No. 45, Jakarta Selatan', '21:00:00', 4.7, '2026-12-12 10:37:56'),
(3, 'Dapur Babi Panggang Koh Acong', 'Jl. Kelapa Gading Boulevard Blok QA1, Jakarta Utara', '22:30:00', 4.9, '2026-12-12 10:37:56');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `penawaran`
--
ALTER TABLE `penawaran`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_penawaran_restoran` (`id_restoran`);

--
-- Indexes for table `restoran`
--
ALTER TABLE `restoran`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `penawaran`
--
ALTER TABLE `penawaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `restoran`
--
ALTER TABLE `restoran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `penawaran`
--
ALTER TABLE `penawaran`
  ADD CONSTRAINT `fk_penawaran_restoran` FOREIGN KEY (`id_restoran`) REFERENCES `restoran` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
