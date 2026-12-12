<!-- Hero -->
<section class="hero-landing mb-4">
    <div class="hero-isi">
        <div class="row align-items-center">
            <div class="col-lg-8 mx-auto text-center">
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
        </div>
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
