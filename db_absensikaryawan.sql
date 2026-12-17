-- ============================================================
-- Database Aplikasi Absensi Karyawan QR Code + GPS
-- Import file ini lewat phpMyAdmin (Laragon/XAMPP/hosting).
-- Database dibuat otomatis bila belum ada.
--
-- Akun admin awal:
--   Email    : admin@contoh.com
--   Password : admin123
-- WAJIB ganti password ini setelah login pertama
-- (menu Ganti Password), dan ganti email admin lewat menu Kelola Pengguna.
-- ============================================================

CREATE DATABASE IF NOT EXISTS `db_absensikaryawan`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `db_absensikaryawan`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+07:00";

-- ------------------------------------------------------------
-- Tabel jabatan
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `jabatan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_jabatan` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `jabatan` (`nama_jabatan`) VALUES
  ('Manager'),
  ('Staff'),
  ('Admin');

-- ------------------------------------------------------------
-- Tabel login (admin & karyawan)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `login` (
  `password` varchar(255) DEFAULT NULL,
  `level` varchar(191) NOT NULL,
  `nama_lengkap` varchar(191) NOT NULL,
  `alamat` varchar(191) NOT NULL DEFAULT '',
  `telepon` varchar(20) NOT NULL DEFAULT '',
  `jkel` varchar(191) NOT NULL DEFAULT '',
  `nik` varchar(191) NOT NULL DEFAULT '',
  `email` varchar(191) NOT NULL,
  `ttd` varchar(191) NOT NULL DEFAULT '',
  `jabatan` varchar(191) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `wajib_ganti_password` tinyint(1) NOT NULL DEFAULT 0,
  `waktu` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Admin awal. Password "admin123" tersimpan sebagai hash bcrypt.
INSERT INTO `login`
  (`password`, `level`, `nama_lengkap`, `alamat`, `telepon`,
   `jkel`, `nik`, `email`, `ttd`, `jabatan`)
VALUES
  ('$2y$10$qahmtdpKIPFSc/Tqr43HoOW1Prea8RtVeUK1K2SL2zAS9IuHr8ETi',
   'admin', 'Administrator', '', '', '', 'ADM00001',
   'admin@contoh.com', '', 'Admin');

-- ------------------------------------------------------------
-- Tabel absen
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `absen` (
  `id_absen` varchar(191) NOT NULL,
  `email` varchar(191) NOT NULL,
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
  `barcode_code` varchar(255) DEFAULT NULL,
  `device_info` text DEFAULT NULL,
  PRIMARY KEY (`id_absen`),
  KEY `fk_absen_login` (`email`),
  CONSTRAINT `fk_absen_login` FOREIGN KEY (`email`)
    REFERENCES `login` (`email`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabel pengajuan izin (karyawan mengajukan, admin menyetujui)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pengajuan_izin` (
  `id_izin` varchar(191) NOT NULL,
  `email` varchar(191) NOT NULL,
  `jenis` varchar(50) NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `alasan` text,
  `status` varchar(50) NOT NULL DEFAULT 'Pending',
  `catatan_admin` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_izin`),
  KEY `fk_izin_login` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabel audit log (aktivitas penting & deteksi GPS mencurigakan)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `audit_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(191) NOT NULL,
  `action` varchar(100) NOT NULL,
  `detail` text,
  `ip_address` varchar(50) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabel shift kerja (master pola jam kerja, mendukung lintas hari)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `shift_kerja` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL,
  `toleransi_menit` int(11) NOT NULL DEFAULT 0,
  `aktif` tinyint(4) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `shift_kerja` (`nama`, `jam_mulai`, `jam_selesai`, `toleransi_menit`) VALUES
  ('Shift Pagi',  '07:00:00', '15:00:00', 10),
  ('Shift Siang', '15:00:00', '23:00:00', 10),
  ('Shift Malam', '23:00:00', '07:00:00', 10);

-- ------------------------------------------------------------
-- Tabel jadwal karyawan (roster shift per tanggal)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `jadwal_karyawan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(191) NOT NULL,
  `tanggal` date NOT NULL,
  `shift_id` int(11) NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_jadwal_user_tgl` (`email`, `tanggal`),
  KEY `idx_jadwal_tanggal` (`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabel hari libur (kalender libur perusahaan)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `hari_libur` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL,
  `nama` varchar(191) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_libur_tanggal` (`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabel lembur (pengajuan, otomatis dari Check Out, hari libur)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `lembur` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(191) NOT NULL,
  `tanggal` date NOT NULL,
  `jam_mulai` datetime NOT NULL,
  `jam_selesai` datetime NOT NULL,
  `durasi_menit` int(11) NOT NULL DEFAULT 0,
  `jenis` varchar(50) NOT NULL DEFAULT 'Pengajuan',
  `alasan` text,
  `status` varchar(50) NOT NULL DEFAULT 'Pending',
  `catatan_admin` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_lembur_user_tgl` (`email`, `tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabel tukar shift (pengajuan karyawan, persetujuan admin)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tukar_shift` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(191) NOT NULL,
  `tanggal` date NOT NULL,
  `shift_id_baru` int(11) NOT NULL,
  `shift_id_lama` int(11) DEFAULT NULL,
  `alasan` text,
  `status` varchar(50) NOT NULL DEFAULT 'Pending',
  `catatan_admin` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tukar_user_tgl` (`email`, `tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

COMMIT;


-- ------------------------------------------------------------
-- Tabel token API aplikasi Flutter (hash token saja yang disimpan)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `api_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` varchar(191) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `device` varchar(191) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `last_used_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_api_token_hash` (`token_hash`),
  KEY `idx_api_token_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
