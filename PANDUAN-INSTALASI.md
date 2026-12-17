# Panduan Instalasi — Aplikasi Absensi Karyawan QR Code + GPS

Aplikasi absensi karyawan berbasis web (CodeIgniter 3 + MySQL/MariaDB).
Karyawan absen masuk/pulang dengan scan kode QR harian di kantor dan
validasi lokasi GPS. Admin mengelola karyawan, jabatan, rekap laporan
absensi, persetujuan pengajuan izin, dan audit log.

## Kebutuhan

- PHP 7.4 – 8.3 (ekstensi: mysqli, mbstring, gd, zip, xml, curl)
- MySQL 5.7+ / MariaDB 10.4+
- Web server Apache dengan `mod_rewrite` aktif (Laragon/XAMPP/hosting cPanel)
- **HTTPS wajib** untuk pemakaian nyata: browser hanya mengizinkan kamera
  (scan QR) dan GPS pada koneksi HTTPS (atau `localhost` saat pengujian).

## 1. Pasang file aplikasi

**Laragon/XAMPP (lokal):**
1. Ekstrak ZIP ke `C:\laragon\www\absensi` (Laragon) atau
   `C:\xampp\htdocs\absensi` (XAMPP).
2. Nyalakan Apache + MySQL.
3. Buka `http://localhost/absensi` (XAMPP) atau `http://absensi.test`
   (Laragon, sesuaikan nama folder).

**Hosting:**
1. Ekstrak ZIP, unggah isinya ke `public_html` (atau subfolder/subdomain).
2. Pastikan file `.htaccess` ikut terunggah (file tersembunyi — aktifkan
   "Show Hidden Files" di File Manager bila perlu).
3. Aktifkan SSL/HTTPS untuk domain tersebut.

`base_url` terdeteksi otomatis dari alamat yang dibuka, jadi biasanya
tidak perlu diubah. Bila aplikasi di belakang proxy dan URL tampil salah,
atur manual `$config['base_url']` di `application/config/config.php`.

## 2. Import database

1. Buka phpMyAdmin.
2. Menu **Import** → pilih file `db_absensikaryawan.sql` → **Go**.
   Database `db_absensikaryawan` dibuat otomatis.
   Di hosting yang tidak mengizinkan membuat database dari SQL: buat dulu
   database + user lewat panel hosting, buka database itu di phpMyAdmin,
   lalu import — bila muncul error pada baris `CREATE DATABASE`/`USE`,
   hapus dua baris itu dari file SQL dan import ulang.

## 3. Atur koneksi database

Buka `application/config/database.php`, sesuaikan:

```php
'hostname' => 'localhost',
'username' => 'root',              // user database Anda
'password' => '',                  // password database Anda
'database' => 'db_absensikaryawan',
```

Bawaan di atas cocok untuk Laragon/XAMPP lokal. Di hosting, isi dengan
nama database, user, dan password dari panel hosting.

## 4. Atur aplikasi (WAJIB)

Buka `application/config/absensi.php` dan sesuaikan **semua** nilai:

| Pengaturan | Keterangan |
|---|---|
| `absensi_brand_name` | Nama brand aplikasi (tampil di sidebar, halaman depan, halaman login, dan footer dokumen hasil export). Bawaan `ABSENSI QR+GPS` — ganti sesuai keinginan Anda, contoh `ABSENSI KANTOR KITA`. Cukup ubah satu baris ini, semua tempat ikut berubah. |
| `absensi_company_name` | Nama perusahaan/lembaga Anda (tampil di judul halaman, header, dan kop laporan hasil export). Contoh `PT Contoh Sejahtera`. |
| `absensi_company_address` | Alamat perusahaan, tampil di kop surat laporan hasil export/cetak di bawah nama perusahaan. Boleh dikosongkan. Lebih mudah diubah lewat menu **Sistem > Pengaturan**. |
| `absensi_company_logo` | Logo perusahaan untuk kop surat (path relatif, mis. `uploads/logo/logo-perusahaan.png`). Boleh dikosongkan — kop tetap rapi tanpa logo. Cara termudah: upload lewat menu **Sistem > Pengaturan** (PNG/JPG/GIF maks. 2 MB). |
| `absensi_company_kop_atas` | Baris kecil di atas nama perusahaan pada kop surat (mis. instansi induk/yayasan). Boleh dua baris, boleh dikosongkan. |
| `absensi_company_email` | Email perusahaan pada kop surat. Boleh dikosongkan. |
| `absensi_office_lat` / `absensi_office_lng` | Koordinat kantor. Ambil dari Google Maps: klik kanan titik kantor → salin koordinatnya. Contoh bawaan adalah Monas, Jakarta — **wajib diganti**. |
| `absensi_max_radius_m` | Radius maksimum absensi dari kantor, dalam meter (bawaan 100). Perbesar bila GPS karyawan sering meleset, mis. 150–200. |
| `absensi_work_start` | Jam masuk kerja, format `HH:MM:SS`. Check-in setelah jam ini dicatat terlambat. |
| `absensi_barcode_secret` | **WAJIB diganti** dengan teks acak panjang milik Anda (contoh: `xK9#mQ2$vL8pR4nW7zT1bY6cH3jF5sD0a`). Secret ini membuat kode QR harian. Jangan dibagikan ke karyawan — siapa pun yang tahu secret bisa membuat kode absensi sendiri tanpa scan di kantor. Selama secret masih bawaan, dashboard admin menampilkan peringatan merah. |

### Cara membuat secret barcode baru

Secret barcode adalah kunci rahasia buatan Anda sendiri — tidak perlu
meminta ke siapa pun. Aplikasi menggabungkan secret ini dengan tanggal
hari ini untuk membuat kode QR harian, jadi kodenya berubah setiap hari
dan screenshot QR hari ini tidak bisa dipakai besok.

1. Generate teks acak 40 karakter. Di Windows, buka PowerShell lalu jalankan:

   ```powershell
   -join ((48..57)+(65..90)+(97..122) | Get-Random -Count 40 | ForEach-Object {[char]$_})
   ```

   Di Linux/macOS bisa memakai:

   ```bash
   openssl rand -base64 32
   ```

   Atau gunakan password generator apa pun dengan panjang minimal 32 karakter.
2. Buka `application/config/absensi.php`, lalu tempel hasilnya
   menggantikan nilai bawaan:

   ```php
   $config['absensi_barcode_secret'] = 'HASIL-GENERATE-ANDA';
   ```
3. Simpan file, lalu muat ulang halaman **Barcode** di dashboard admin.
   Banner peringatan merah akan hilang dan kode QR hari itu langsung
   memakai secret baru.

Jangan bagikan secret ini ke karyawan dan jangan unggah file config yang
sudah berisi secret asli ke tempat publik (mis. repo GitHub publik) —
siapa pun yang tahu secret bisa membuat kode absensi yang valid dari
mana saja tanpa datang ke kantor.

### Kop surat laporan

Semua hasil export/cetak admin (rekap, data absen, pengguna, izin,
lembur, jadwal, audit — format PDF, Excel, dan Cetak) memakai kop
surat gaya surat resmi: logo perusahaan sejajar di kiri nama
perusahaan, teks rata tengah bertingkat (baris atas opsional, nama
perusahaan besar tebal, alamat, email), garis tebal + tipis di bawah
kop, lalu judul
laporan, periode, tanggal cetak, keterangan filter yang aktif, dan
ringkasan. Bila rekap difilter berdasarkan nama karyawan, nama
karyawan beserta jabatannya tercantum di bawah kop.

Mengatur kop: login sebagai admin, buka menu **Sistem >
Pengaturan**, isi baris atas/alamat/email, upload logo (PNG/JPG/GIF,
maks. 2 MB), lalu **Simpan Pengaturan**. Folder
`uploads/logo/` harus bisa ditulis web server. Tanpa logo/alamat,
kop tetap tampil rapi rata tengah dengan garis bawah.

Juga ganti `$config['encryption_key']` di `application/config/config.php`
dengan teks acak milik Anda (boleh generate dengan cara yang sama).

## 5. Login pertama & pengamanan

Akun admin awal:

- **Email:** `admin@contoh.com`
- **Password:** `admin123`

Segera setelah login pertama:

1. **Ganti password admin** lewat menu Ganti Password.
2. Ganti email & nama admin lewat menu **User → Edit**.
3. Tambahkan jabatan (menu Jabatan) dan data karyawan (menu
   Kepegawaian → Kelola Pengguna → Tambah Pengguna, level `karyawan`).
   Isi **Tanggal Lahir** karyawan dengan format Indonesia `dd/mm/yyyy` (contoh: `05/03/1998`). Bila field Password dikosongkan,
   password awal karyawan otomatis tanggal lahirnya format `ddmmyyyy`
   (contoh: lahir 05/03/1998 → password awal `05031998`). Bila admin
   mengisi password sendiri, password itu yang dipakai. Karyawan
   **wajib mengganti password awal saat login pertama** — sebelum
   diganti, karyawan hanya bisa membuka halaman Ganti Password dan
   belum bisa masuk dashboard/absen. Password tersimpan ter-hash.

## 6. Cara absensi harian

1. Admin membuka menu **Barcode** dan menampilkan QR hari ini di layar
   kantor (tombol Layar Penuh tersedia). Kode QR berganti otomatis
   setiap hari.
2. Karyawan login dari HP, membuka menu Absen, memilih Check In/Out,
   menekan **Mulai Kamera**, lalu scan QR tersebut. Izinkan akses kamera
   dan lokasi bila diminta browser.
3. Absensi diterima bila kode QR valid (hari ini) **dan** posisi GPS
   berada dalam radius kantor. Koordinat, jarak, dan status
   hadir/terlambat tersimpan dan tampil di rekap admin.

Catatan: karyawan juga bisa mengetik kode 8 karakter di bawah QR secara
manual bila kamera bermasalah — karena itu jangan sebarkan kode harian
ke grup chat; tampilkan hanya di layar kantor.

## 7. Rekap laporan, izin & audit log

- **Rekap Laporan Absensi** (menu admin Absen → Rekap/Laporan): pilih
  rentang periode (Dari bulan/tahun sampai bulan/tahun, maksimal
  12 bulan) dan karyawan untuk melihat rekap kehadiran per hari
  (check-in/out, keterangan, status hadir/terlambat), siap dicetak.
  Karyawan juga bisa melihat rekapnya sendiri dengan rentang yang sama.
- **Pengajuan Izin:** karyawan mengajukan izin/sakit/cuti dari menu Izin;
  admin menyetujui atau menolak dari menu Izin di dashboard admin.
  Jumlah pengajuan yang menunggu tampil di dashboard admin.
- **Audit Log:** aktivitas penting tercatat otomatis, termasuk deteksi
  fake GPS dan perubahan lokasi absensi. Admin melihatnya di menu
  Audit. Scan absen yang terdeteksi fake GPS (akurasi GPS sangat
  buruk di atas 150 meter, koordinat persis di titik kantor, atau
  perpindahan lokasi tidak masuk akal dibanding absen terakhirnya
  — lompatan jauh dalam waktu singkat, kecepatan tersirat di atas
  900 km/jam — atau GPS diam/statis/getaran buatan: sampel GPS saat
  scan wajib terkirim, koordinat identik persis atau bergetar sangat
  kecil dengan sinyal buatan khas aplikasi lokasi palsu) **ditolak**
  dan tercatat sebagai Suspicious GPS. Absen yang lolos tapi membawa
  sinyal mencurigakan ringan juga tercatat Suspicious GPS di Audit
  Log (tidak ditolak) agar admin bisa memeriksanya;
  karyawan diminta
  mematikan aplikasi lokasi palsu dan mencoba lagi di tempat terbuka.
- **Pengaturan** (menu **Sistem > Pengaturan**): nama perusahaan,
  nama brand, kop surat + logo, lokasi absensi (titik kantor +
  radius, lengkap dengan peta), jam mulai kerja, dan wajib jaringan
  kantor bisa diubah admin langsung dari web, tanpa mengedit file
  config. Secret barcode sengaja tidak ditampilkan di sana — ganti
  hanya lewat file config.
- **Wajib jaringan kantor** (opsional, default mati): bila diaktifkan
  di Pengaturan, absen hanya diterima dari IP publik kantor yang
  didaftarkan admin (boleh beberapa IP, satu per baris) — karyawan
  harus tersambung Wi-Fi kantor, di luar itu absen ditolak dan
  tercatat di Audit Log. IP publik kantor sebaiknya **statis**;
  bila IP dari ISP berubah-ubah, admin harus memperbarui daftarnya
  setiap kali berubah. Halaman Pengaturan menampilkan IP Anda saat
  ini — buka dari Wi-Fi kantor untuk mengetahui IP kantor.


## 8. Shift, jadwal, hari libur & lembur (v1.2.0)

- **Shift Kerja** (menu admin): buat pola jam kerja, mis. Shift Pagi
  07:00–15:00, Shift Siang 15:00–23:00, Shift Malam 23:00–07:00.
  Jam selesai lebih kecil dari jam mulai berarti shift lintas hari
  (berakhir keesokan harinya). Toleransi adalah kelonggaran menit
  sebelum karyawan dicatat terlambat.
- **Jadwal Karyawan** (menu admin): tetapkan shift per karyawan per
  tanggal secara massal — pilih karyawan (bisa banyak), shift, dan
  rentang tanggal; opsi "lewati Sabtu/Minggu & hari libur" menjaga
  roster tetap rapi. Jadwal pada tanggal yang sama akan ditimpa.
  Karyawan melihat jadwalnya di menu **Jadwal Shift** dan bisa
  mengajukan **tukar shift**; admin menyetujui/menolak dari halaman
  Jadwal Karyawan, dan jadwal otomatis berubah bila disetujui.
- **Status terlambat** mengikuti jam mulai shift terjadwal + toleransi.
  Karyawan yang tidak punya jadwal pada hari itu tetap bisa absen
  memakai jam masuk bawaan (`absensi_work_start` di config) seperti
  sebelumnya. Bila karyawan punya jadwal pada suatu bulan, hari tanpa
  jadwal di rekap dianggap libur.
- **Check Out shift malam:** Check Out dini hari otomatis nyambung ke
  Check In malam sebelumnya, dan durasi kerja di rekap dihitung penuh
  (Check Out tampil dengan tanda "+1 hari").
- **Hari Libur** (menu admin): tandai tanggal libur nasional, cuti
  bersama, atau libur perusahaan. Gunakan tombol **Impor Libur
  Nasional** untuk mengambil tanggal merah + cuti bersama Indonesia
  tahun ini/tahun depan secara otomatis dari internet (tanggal yang
  sudah ada dilewati, tidak dobel; server perlu koneksi internet). Di rekap tanggal itu tampil
  **Libur**, bukan tidak hadir. Karyawan yang tetap Check In di hari
  libur (termasuk Sabtu/Minggu) tercatat sebagai **lembur hari libur**.
- **Lembur:** ada tiga sumber, semuanya berstatus **Pending** sampai
  admin menyetujui di menu **Lembur**, dan hanya yang disetujui masuk
  total lembur rekap:
  1. *Pengajuan* — karyawan mengajukan tanggal, jam, dan alasan dari
     menu Lembur.
  2. *Otomatis* — Check Out melewati jam selesai shift minimal
     30 menit, kelebihan jamnya tercatat otomatis.
  3. *Hari Libur* — seluruh durasi kerja di hari libur.
  Total jam lembur per karyawan per bulan tampil di ringkasan rekap
  admin maupun rekap karyawan.
- **Rekap** kini menampilkan kolom Shift dan Lembur per hari, dan tetap
  bisa diexport (Excel/PDF/print).

### Update dari versi lama ke v1.2.0

1. Cadangkan (backup) database dan folder aplikasi Anda.
2. Timpa file aplikasi dengan versi baru, **kecuali**
   `application/config/database.php` dan
   `application/config/absensi.php` milik Anda.
3. Import `update-v1.2.0.sql` lewat phpMyAdmin pada database aplikasi
   (aman dijalankan berulang; data lama tidak diubah). Tabel baru juga
   dibuat otomatis saat menu Shift/Jadwal pertama dibuka, jadi langkah
   ini boleh dilewati bila Anda tidak ingin import manual.
4. Login sebagai admin, cek menu Shift Kerja (tiga shift contoh sudah
   tersedia), lalu susun jadwal karyawan.

## 9. Folder yang harus bisa ditulis

Pastikan folder berikut writable oleh web server (di hosting biasanya
`755`/`775`):

- `application/cache/`
- `application/logs/`
- `assets/upload/ttd/` (tanda tangan karyawan)

## Pemecahan masalah

- **Halaman 404 / URL berantakan:** `mod_rewrite` belum aktif atau
  `.htaccess` tidak terunggah. Di Laragon/XAMPP aktifkan modul rewrite
  Apache lalu restart.
- **"Unable to connect to your database server":** data di
  `application/config/database.php` belum sesuai, atau database belum
  diimport.
- **Kamera/GPS tidak muncul di HP:** situs belum HTTPS. Pasang SSL
  (Let's Encrypt gratis di kebanyakan hosting), lalu buka lewat `https://`.
- **Selalu "di luar radius":** koordinat kantor di
  `application/config/absensi.php` belum diganti, atau radius terlalu
  kecil. Cek jarak yang ditampilkan pada pesan error.
- **"Kode barcode tidak valid":** QR yang discan bukan kode hari ini,
  atau secret baru saja diganti — muat ulang halaman Barcode admin.
- **Lupa password admin:** buat hash baru lalu update lewat phpMyAdmin:
  jalankan `php -r "echo password_hash('passwordbaru', PASSWORD_DEFAULT);"`
  (atau minta bantuan penjual), kemudian
  `UPDATE login SET password='<hash>' WHERE email='admin@contoh.com';`

## Lisensi

1 pembelian untuk 1 perusahaan/domain. Dilarang menjual ulang,
menyebarluaskan, atau mengunggah source code ini ke publik.
Lihat `LISENSI.txt`.


## Update ke login email (v1.6.0)

Versi ini menghapus username: login dan identitas karyawan memakai email unik.
Database lama dimigrasi **otomatis sekali** oleh aplikasi saat pertama kali
dipakai — tidak perlu import SQL migrasi manual:

1. Backup database dulu.
2. Ganti file aplikasi dengan versi baru ini (jangan timpa
   `application/config/absensi.php` dan `application/config/database.php`
   milik instalasi lama).
3. Login dengan email yang sudah terdaftar (admin awal:
   `admin@contoh.com` / `admin123` bila belum diganti). Migrasi berjalan
   otomatis pada pemakaian pertama ini.
   Akun lama yang emailnya kosong dibuatkan email `username@contoh.com`
   oleh migrasi — admin wajib menggantinya lewat Kelola Pengguna, lalu
   beri tahu karyawan email barunya untuk login.
4. Setelah login, cek Kelola Pengguna dan coba simpan satu jadwal untuk
   memastikan migrasi selesai.

File `update-v1.6.0-email.sql` tetap disertakan hanya sebagai cadangan
untuk instalasi lama yang belum pernah membuka versi baru sama sekali;
bila migrasi otomatis sudah berjalan, file itu tidak perlu diimport.


## Aplikasi Flutter + API REST

Paket ini termasuk aplikasi Flutter native karyawan (folder
`aplikasi-flutter/` di ZIP: file APK siap install, source code, dan
`PANDUAN-APLIKASI-FLUTTER.md`). Server sudah menyediakan API REST
(Bearer token dari `POST api/login`, berlaku 30 hari) untuk login,
dashboard, absen, riwayat, dan pengajuan. Tabel `api_tokens` dibuat
otomatis saat API pertama dipakai. Pastikan server memakai HTTPS agar
kamera, GPS, dan token aman. Validasi absen dari aplikasi sama persis
dengan web: QR harian, radius GPS, wajib jaringan kantor, dan deteksi
fake GPS berlapis termasuk mock location native Android (`gps_mock`).
