-- ============================================================
-- Migrasi v1.6.0: hapus username, identitas karyawan = email
-- Import SEKALI lewat phpMyAdmin ke database aplikasi lama.
-- Backup database dulu sebelum import.
-- Akun yang emailnya kosong dibuatkan email username@contoh.com;
-- admin wajib menggantinya lewat menu Kelola Pengguna.
-- ============================================================
USE `db_absensikaryawan`;

-- 1. Pastikan semua akun punya email.
UPDATE `login` SET `email` = CONCAT(`username`, '@contoh.com')
WHERE `email` IS NULL OR `email` = '';

ALTER TABLE `absen` DROP FOREIGN KEY `fk_absen_login`;

-- 2. Pindahkan referensi username -> email di semua tabel terkait.
UPDATE `absen` a JOIN `login` l ON l.`username` = a.`username` SET a.`username` = l.`email`;
UPDATE `pengajuan_izin` i JOIN `login` l ON l.`username` = i.`username` SET i.`username` = l.`email`;
UPDATE `jadwal_karyawan` j JOIN `login` l ON l.`username` = j.`username` SET j.`username` = l.`email`;
UPDATE `lembur` x JOIN `login` l ON l.`username` = x.`username` SET x.`username` = l.`email`;
UPDATE `tukar_shift` s JOIN `login` l ON l.`username` = s.`username` SET s.`username` = l.`email`;
UPDATE `audit_log` g JOIN `login` l ON l.`username` = g.`username` SET g.`username` = l.`email`;

-- 3. Hapus username dari login, email jadi primary key.
ALTER TABLE `login` DROP PRIMARY KEY, DROP INDEX `uq_login_email`, DROP COLUMN `username`, ADD PRIMARY KEY (`email`);

-- 4. Ganti nama kolom referensi menjadi email.
ALTER TABLE `absen` CHANGE `username` `email` varchar(191) NOT NULL;
ALTER TABLE `pengajuan_izin` CHANGE `username` `email` varchar(191) NOT NULL;
ALTER TABLE `jadwal_karyawan` CHANGE `username` `email` varchar(191) NOT NULL;
ALTER TABLE `lembur` CHANGE `username` `email` varchar(191) NOT NULL;
ALTER TABLE `tukar_shift` CHANGE `username` `email` varchar(191) NOT NULL;
ALTER TABLE `audit_log` CHANGE `username` `email` varchar(191) NOT NULL;

-- 5. Pasang lagi foreign key absen -> login(email).
ALTER TABLE `absen` ADD CONSTRAINT `fk_absen_login` FOREIGN KEY (`email`)
  REFERENCES `login` (`email`) ON DELETE CASCADE ON UPDATE CASCADE;
