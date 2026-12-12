<!-- Hero -->
<section class="hero-landing mb-4">
    <div class="hero-isi">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <span class="hero-perusahaan"><i class="fas fa-building mr-1"></i><?= e($lembaga); ?></span>
                <h1>Aplikasi Absensi Karyawan</h1>
                <p class="hero-sub">Check In dan Check Out cukup scan QR Code harian, terverifikasi lokasi GPS di radius kantor. Cepat, rapi, dan tercatat otomatis.</p>
                <a class="btn hero-cta" href="<?= site_url('home/login'); ?>">
                    <i class="fas fa-sign-in-alt mr-2"></i>Login untuk Absen
                </a>
                <div class="mt-4">
                    <div class="hero-jam" id="jam-landing">--:--:--</div>
                    <div class="hero-tanggal" id="tanggal-landing"><?= e(format_hari_tanggal(date('Y-m-d'))); ?></div>
                </div>
            </div>
            <div class="col-lg-5 mt-4 mt-lg-0">
                <div class="kartu-absen-mini text-center">
                    <div class="qr-besar"><i class="fas fa-qrcode"></i></div>
                    <div class="font-weight-bold mt-3">Scan QR Harian</div>
                    <p class="mb-3" style="color:rgba(255,255,255,.8);font-weight:600;">Kode QR berganti setiap hari, tidak bisa dipakai ulang.</p>
                    <span class="chip-status"><i class="fas fa-map-marker-alt"></i> GPS Terverifikasi</span>
                    <span class="chip-status"><i class="fas fa-check-circle"></i> Check In Tercatat</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Cara absen -->
<section class="mb-2">
    <h2 class="judul-seksi text-center">Cara Absen</h2>
    <p class="sub-seksi text-center">Tiga langkah, selesai dalam hitungan detik.</p>
    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card langkah">
                <div class="nomor-langkah">1</div>
                <h5>Login</h5>
                <p>Masuk dengan akun karyawan yang diberikan admin.</p>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card langkah">
                <div class="nomor-langkah">2</div>
                <h5>Scan QR</h5>
                <p>Arahkan kamera HP ke QR Code absensi hari ini.</p>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card langkah">
                <div class="nomor-langkah">3</div>
                <h5>Check In / Check Out</h5>
                <p>Lokasi GPS terverifikasi, kehadiran langsung tercatat.</p>
            </div>
        </div>
    </div>
    <div class="text-center mt-2">
        <a class="btn hero-cta" href="<?= site_url('home/login'); ?>">
            <i class="fas fa-sign-in-alt mr-2"></i>Mulai Absen Sekarang
        </a>
    </div>
</section>

<script>
(function () {
    var hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    var bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
        'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    function dua(n) { return (n < 10 ? '0' : '') + n; }
    function perbarui() {
        var s = new Date();
        document.getElementById('jam-landing').textContent =
            dua(s.getHours()) + ':' + dua(s.getMinutes()) + ':' + dua(s.getSeconds());
        document.getElementById('tanggal-landing').textContent =
            hari[s.getDay()] + ', ' + s.getDate() + ' ' + bulan[s.getMonth()] + ' ' + s.getFullYear();
    }
    perbarui();
    setInterval(perbarui, 1000);
})();
</script>
