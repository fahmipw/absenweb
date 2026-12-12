<style>
    .monitor-qr{display:flex;flex-wrap:wrap;gap:1.25rem;align-items:stretch}
    .panel-qr{flex:1 1 420px;background:linear-gradient(140deg,#082f49,#0a3d52 55%,#0e7490);border-radius:1rem;color:#fff;text-align:center;padding:1.75rem 1.25rem;display:flex;flex-direction:column;align-items:center;justify-content:center}
    .panel-aturan{flex:1 1 320px;background:#fff;border:1px solid #dbe7ec;border-radius:1rem;padding:1.5rem}
    .panel-aturan h5{color:#0a3d52;font-weight:800;margin-bottom:1rem}
    .panel-aturan ol{padding-left:1.25rem;margin:0;color:#334155;font-weight:600;line-height:1.65}
    .panel-aturan li{margin-bottom:.55rem}
    .panel-aturan li::marker{color:#0e7490;font-weight:900}
    #qrcode{margin:1.1rem auto;background:#fff;padding:16px;border-radius:1rem;box-shadow:0 12px 32px rgba(0,0,0,.28);line-height:0}
    #qrcode canvas{max-width:100%;height:auto!important}
    #dateDisplay{font-size:clamp(1.15rem,2.4vw,1.7rem);font-weight:800;color:#fff}
    #timeDisplay{font-size:clamp(1.8rem,4vw,2.7rem);font-weight:900;color:#5eead4;line-height:1.15}
    .instruction{font-size:clamp(1rem,2vw,1.3rem);color:rgba(255,255,255,.92);font-weight:700}
    body.barcode-fullscreen #accordionSidebar,
    body.barcode-fullscreen .topbar,
    body.barcode-fullscreen footer.sticky-footer{display:none!important}
    body.barcode-fullscreen #content-wrapper{margin-left:0!important;width:100%!important}
    body.barcode-fullscreen .container-fluid{max-width:100%!important}
    @media (max-width:767.98px){.panel-qr,.panel-aturan{flex-basis:100%}}
</style>

<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary"><?= e($title) ?></h6>
        <button class="btn btn-sm btn-primary" id="btnFullscreen"><i class="fas fa-expand"></i> Layar Penuh</button>
    </div>
    <div class="card-body">
        <div class="monitor-qr">
            <section class="panel-qr">
                <div class="instruction"><i class="fas fa-qrcode"></i> Silakan Pindai Kode QR Ini untuk Check In / Check Out</div>
                <div id="qrcode"></div>
                <div id="dateDisplay"></div>
                <div id="timeDisplay"></div>
            </section>
            <aside class="panel-aturan">
                <h5><i class="fas fa-clipboard-list mr-2"></i>Aturan Penggunaan Absensi</h5>
                <ol>
                    <li>Login sebagai karyawan sebelum melakukan absensi.</li>
                    <li>Izin lokasi (GPS) wajib aktif; tanpa lokasi absen ditolak.</li>
                    <li>Pilih <strong>Check In</strong> atau <strong>Check Out</strong>.</li>
                    <li>Scan QR Code harian yang ditampilkan pada halaman ini (kode berubah setiap hari).</li>
                    <li>Karyawan harus berada dalam radius <strong><?= (int)$office_radius; ?> meter</strong> dari lokasi pusat absensi.</li>
                    <li>Check In dan Check Out hanya dapat dilakukan <strong>1 kali per hari</strong> (tidak boleh duplikat).</li>
                    <li>Status tepat waktu atau terlambat mengikuti jadwal shift dan toleransi yang ditetapkan admin.</li>
                    <li>Pastikan koneksi internet dan kamera berfungsi saat scan QR Code.</li>
                </ol>
            </aside>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.1/build/qrcode.min.js"></script>
<script>
    const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    function formatDate() {
        const now = new Date();
        return `${days[now.getDay()]}, ${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear()}`;
    }

    function formatTime() {
        const now = new Date();
        return now.toLocaleTimeString('id-ID');
    }

    let lastCode = '';

    function updateBarcode() {
        fetch("<?= site_url('admin/barcode/get_barcode_data') ?>")
            .then(res => res.json())
            .then(data => {
                document.getElementById('dateDisplay').innerText = formatDate();
                document.getElementById('timeDisplay').innerText = formatTime();

                if (lastCode !== data.barcode_code) {
                    lastCode = data.barcode_code;
                    const qrcodeContainer = document.getElementById('qrcode');
                    qrcodeContainer.innerHTML = "";
                    const ukuran = Math.max(220, Math.min(420, window.innerWidth - 120));
                    QRCode.toCanvas(data.barcode_code, {
                        width: ukuran,
                        height: ukuran
                    }, function (error, canvas) {
                        if (error) console.error(error);
                        else qrcodeContainer.appendChild(canvas);
                    });
                }
            });
    }

    updateBarcode();
    setInterval(updateBarcode, 1000);

    document.addEventListener('fullscreenchange', function() {
        if (document.fullscreenElement) {
            document.body.classList.add('barcode-fullscreen');
            document.getElementById('btnFullscreen').innerHTML = '<i class="fas fa-compress"></i> Keluar Layar Penuh';
        } else {
            document.body.classList.remove('barcode-fullscreen');
            document.getElementById('btnFullscreen').innerHTML = '<i class="fas fa-expand"></i> Layar Penuh';
        }
    });

    document.getElementById('btnFullscreen').addEventListener('click', function() {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen();
            this.innerHTML = '<i class="fas fa-compress"></i> Keluar Layar Penuh';
        } else {
            if (document.exitFullscreen) {
                document.exitFullscreen();
                this.innerHTML = '<i class="fas fa-expand"></i> Layar Penuh';
            }
        }
    });
</script>
