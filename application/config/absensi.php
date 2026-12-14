<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Pengaturan Aplikasi Absensi
|--------------------------------------------------------------------------
| Sesuaikan semua nilai di bawah ini sebelum aplikasi dipakai.
| Lihat PANDUAN-INSTALASI.md untuk penjelasan lengkapnya.
*/

// Nama brand aplikasi (tampil di sidebar, halaman depan, login,
// dan footer dokumen hasil export). Ganti sesuai keinginan Anda.
$config['absensi_brand_name'] = 'ABSENSI QR+GPS';

// Nama perusahaan/lembaga Anda (tampil di judul & laporan).
$config['absensi_company_name'] = 'Nama Perusahaan Anda';

// Alamat perusahaan (tampil di kop surat laporan hasil export/cetak).
// Boleh dikosongkan. Bisa juga diubah admin lewat dashboard
// (kartu "Kop Surat Laporan").
$config['absensi_company_address'] = '';

// Logo perusahaan untuk kop surat (path relatif dari folder aplikasi,
// mis. 'uploads/logo/logo-perusahaan.png'). Boleh dikosongkan.
// Cara termudah: upload lewat dashboard admin (kartu "Kop Surat Laporan").
$config['absensi_company_logo'] = '';

// Baris kecil di atas nama perusahaan pada kop surat (mis. nama
// instansi induk / yayasan). Boleh multi-baris, boleh dikosongkan.
$config['absensi_company_kop_atas'] = '';

// Email perusahaan pada kop surat. Boleh dikosongkan.
$config['absensi_company_email'] = '';

// Kota pada kop surat (tampil berjarak huruf di bawah alamat).
// Boleh dikosongkan.
$config['absensi_company_city'] = '';

// Kode pos pada kop surat. Boleh dikosongkan.
$config['absensi_company_postal'] = '';

// Koordinat titik absensi (kantor). Contoh di bawah adalah Monas, Jakarta.
// WAJIB diganti dengan koordinat kantor Anda (ambil dari Google Maps:
// klik kanan titik kantor -> salin koordinat latitude, longitude).
$config['absensi_office_lat'] = -6.175392;
$config['absensi_office_lng'] = 106.827153;

// Radius maksimum absensi dari titik kantor, dalam meter.
$config['absensi_max_radius_m'] = 100;

// Jam masuk kerja (format 24 jam). Absen check-in setelah jam ini
// dicatat sebagai terlambat.
$config['absensi_work_start'] = '08:00:00';

// Secret pembuat kode QR/barcode harian.
// WAJIB diganti dengan teks acak panjang milik Anda sendiri, contoh:
// 'xK9#mQ2$vL8pR4nW7zT1bY6cH3jF5sD0a'
// Jangan dibagikan ke karyawan: siapa pun yang tahu secret ini bisa
// membuat kode absensi harian sendiri tanpa scan QR di kantor.
$config['absensi_barcode_secret'] = 'GANTI-DENGAN-SECRET-ACAK-ANDA';
