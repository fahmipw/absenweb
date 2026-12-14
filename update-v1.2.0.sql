-- ============================================================
-- Update v1.2.0: Shift + Jadwal + Hari Libur + Lembur + Tukar Shift
-- Untuk instalasi yang SUDAH berjalan (database lama).
-- Aman dijalankan berulang: tabel hanya dibuat bila belum ada,
-- data lama tidak diubah. Import lewat phpMyAdmin pada database
-- aplikasi Anda (db_absensikaryawan).
-- Catatan: tabel juga dibuat otomatis oleh aplikasi saat menu
-- Shift/Jadwal pertama dibuka, file ini untuk yang ingin eksplisit.
-- ============================================================

USE `db_absensikaryawan`;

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

INSERT INTO `shift_kerja` (`nama`, `jam_mulai`, `jam_selesai`, `toleransi_menit`)
SELECT 'Shift Pagi', '07:00:00', '15:00:00', 10 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `shift_kerja`);
INSERT INTO `shift_kerja` (`nama`, `jam_mulai`, `jam_selesai`, `toleransi_menit`)
SELECT 'Shift Siang', '15:00:00', '23:00:00', 10 FROM DUAL
WHERE (SELECT COUNT(*) FROM `shift_kerja`) = 1;
INSERT INTO `shift_kerja` (`nama`, `jam_mulai`, `jam_selesai`, `toleransi_menit`)
SELECT 'Shift Malam', '23:00:00', '07:00:00', 10 FROM DUAL
WHERE (SELECT COUNT(*) FROM `shift_kerja`) = 2;

-- ------------------------------------------------------------
-- Tabel jadwal karyawan (roster shift per tanggal)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `jadwal_karyawan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(191) NOT NULL,
  `tanggal` date NOT NULL,
  `shift_id` int(11) NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_jadwal_user_tgl` (`username`, `tanggal`),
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
  `username` varchar(191) NOT NULL,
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
  KEY `idx_lembur_user_tgl` (`username`, `tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Tabel tukar shift (pengajuan karyawan, persetujuan admin)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tukar_shift` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(191) NOT NULL,
  `tanggal` date NOT NULL,
  `shift_id_baru` int(11) NOT NULL,
  `shift_id_lama` int(11) DEFAULT NULL,
  `alasan` text,
  `status` varchar(50) NOT NULL DEFAULT 'Pending',
  `catatan_admin` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tukar_user_tgl` (`username`, `tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
