-- phpMyAdmin SQL Dump
-- version 5.0.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 03, 2024 at 10:49 AM
-- Server version: 10.4.11-MariaDB
-- PHP Version: 7.4.3

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_absensikaryawan`
--

-- --------------------------------------------------------

--
-- Table structure for table `absen`
--

CREATE TABLE `absen` (
  `id_absen` varchar(191) NOT NULL,
  `username` varchar(191) NOT NULL,
  `waktu` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `checkinout` varchar(191) NOT NULL,
  `keterangan` text NOT NULL,
  `foto_selfie` varchar(255) DEFAULT NULL,
  `foto_path` varchar(255) DEFAULT NULL,
  `foto_taken_at` datetime DEFAULT NULL,
  `latitude` varchar(50) DEFAULT NULL,
  `longitude` varchar(50) DEFAULT NULL,
  `accuracy_gps` varchar(50) DEFAULT NULL,
  `distance_m` decimal(10,2) DEFAULT NULL,
  `status_absen` varchar(50) DEFAULT NULL,
  `barcode_code` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `absen`
--


-- --------------------------------------------------------

--
-- Table structure for table `login`
--

CREATE TABLE `login` (
  `username` varchar(191) NOT NULL,
  `password` varchar(50) DEFAULT NULL,
  `level` varchar(191) NOT NULL,
  `nama_lengkap` varchar(191) NOT NULL,
  `alamat` varchar(191) NOT NULL,
  `telepon` int(191) NOT NULL,
  `jkel` varchar(191) NOT NULL,
  `nik` varchar(191) NOT NULL,
  `email` varchar(191) NOT NULL,
  `ttd` varchar(191) NOT NULL,
  `jabatan` varchar(191) DEFAULT NULL,
  `waktu` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `login`
--
--
-- Indexes for dumped tables
--

--
-- Indexes for table `absen`
--
ALTER TABLE `absen`
  ADD PRIMARY KEY (`id_absen`),
  ADD KEY `fk_absen_login` (`username`);

--
-- Indexes for table `login`
--
ALTER TABLE `login`
  ADD PRIMARY KEY (`username`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `absen`
--
ALTER TABLE `absen`
  ADD CONSTRAINT `fk_absen_login` FOREIGN KEY (`username`) REFERENCES `login` (`username`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;
INSERT INTO `login` (`username`, `password`, `level`, `nama_lengkap`, `alamat`, `telepon`, `jkel`, `nik`, `email`, `ttd`, `jabatan`, `waktu`) VALUES
('admin@example.com', 'admin123', 'admin', 'Administrator', '-', 0, '-', '-', 'admin@example.com', 'default.jpg', 'Administrator', CURRENT_TIMESTAMP);


/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
CREATE TABLE jabatan (id INT PRIMARY KEY AUT_INCREMENT, nama_jabatan VARCHAR(100) NOT NULL);

CREATE TABLE pengajuan_izin (
  id_izin varchar(191) NOT NULL,
  username varchar(191) NOT NULL,
  jenis varchar(50) NOT NULL,
  tanggal_mulai date NOT NULL,
  tanggal_selesai date NOT NULL,
  alasan text,
  status varchar(50) NOT NULL DEFAULT 'Pending',
  catatan_admin text,
  created_at datetime DEFAULT CURRENT_TIMESTAMP,
  updated_at datetime DEFAULT NULL,
  PRIMARY KEY (id_izin),
  KEY fk_izin_login (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE audit_log (
  id int(11) NOT NULL AUTO_INCREMENT,
  username varchar(191) NOT NULL,
  action varchar(100) NOT NULL,
  detail text,
  ip_address varchar(50) DEFAULT NULL,
  created_at datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

