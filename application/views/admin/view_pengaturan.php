<?php if ($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
<?php endif; ?>
<p class="text-muted">Semua pengaturan aplikasi di satu tempat. Perubahan langsung berlaku setelah disimpan — tanpa mengedit file config.</p>

<form method="post" enctype="multipart/form-data" action="<?= site_url('admin/pengaturan/update'); ?>">
<?= csrf_field_html() ?>
<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-building mr-1"></i> Perusahaan &amp; Brand</h6></div>
            <div class="card-body">
                <div class="form-group">
                    <label for="company_name">Nama Perusahaan</label>
                    <input type="text" class="form-control" name="company_name" id="company_name" maxlength="150" required value="<?= e($company_name) ?>" placeholder="cth. PT Maju Bersama">
                    <small class="form-text text-muted">Tampil di judul halaman, header, dan kop surat laporan.</small>
                </div>
                <div class="form-group mb-0">
                    <label for="brand_name">Nama Brand Aplikasi</label>
                    <input type="text" class="form-control" name="brand_name" id="brand_name" maxlength="60" required value="<?= e($brand_name) ?>" placeholder="cth. ABSENSI QR+GPS">
                    <small class="form-text text-muted">Tampil di sidebar, halaman depan, login, header mobile, dan footer hasil export.</small>
                </div>
            </div>
        </div>

        <div class="card shadow">
            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-file-alt mr-1"></i> Kop Surat Laporan</h6></div>
            <div class="card-body">
                <p class="small text-muted mb-3">Tampil di kop semua hasil export/cetak laporan (PDF, Excel, Cetak).</p>
                <div class="form-group">
                    <label for="company_kop_atas">Baris Atas Kop (opsional)</label>
                    <textarea class="form-control form-control-sm" name="company_kop_atas" id="company_kop_atas" rows="2" maxlength="255" placeholder="cth. PEMERINTAH PROVINSI DKI JAKARTA&#10;DINAS KESEHATAN"><?= e($company_kop_atas) ?></textarea>
                    <small class="form-text text-muted">Baris kecil di atas nama perusahaan, mis. instansi induk/yayasan. Boleh dua baris.</small>
                </div>
                <div class="form-group">
                    <label for="company_address">Alamat Perusahaan</label>
                    <textarea class="form-control form-control-sm" name="company_address" id="company_address" rows="2" maxlength="255" placeholder="cth. Jl. Merdeka No. 10, Jakarta Selatan 10110"><?= e($company_address) ?></textarea>
                </div>
                <div class="form-group">
                    <label for="company_email">Email Perusahaan (opsional)</label>
                    <input type="email" class="form-control form-control-sm" name="company_email" id="company_email" maxlength="100" placeholder="cth. info@perusahaan.co.id" value="<?= e($company_email) ?>">
                </div>
                <div class="form-group">
                    <label for="company_logo">Logo Perusahaan</label>
                    <?php if (!empty($company_logo_url)): ?>
                    <div class="mb-2"><img src="<?= e($company_logo_url) ?>" alt="Logo perusahaan" style="max-height:64px;max-width:180px"></div>
                    <?php endif; ?>
                    <input type="file" class="form-control-file" name="company_logo" id="company_logo" accept="image/png,image/jpeg,image/gif">
                    <small class="form-text text-muted">PNG, JPG, atau GIF, maksimal 2 MB. Kosongkan bila logo tidak diganti.</small>
                </div>
                <?php if (!empty($company_logo_url)): ?>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="hapus_logo" id="hapus_logo" value="1">
                    <label class="form-check-label" for="hapus_logo">Hapus logo saat ini</label>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6 mb-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-map-marker-alt mr-1"></i> Peta Lokasi Absensi</h6></div>
            <div class="card-body">
                <div class="alert alert-warning py-2 px-3" role="alert" style="font-size:.85rem">
                    <i class="fas fa-exclamation-triangle mr-1"></i><strong>Data sensitif:</strong> peta dan koordinat ini menunjukkan titik pusat absensi perusahaan. Hanya untuk admin — jangan bagikan screenshot atau koordinatnya ke pihak luar. Ubah latitude/longitude/radius hanya bila lokasi kantor berpindah, lalu klik <strong>Simpan Pengaturan</strong>; karyawan di luar radius <?= (int) $office_radius ?> meter tidak bisa absen.
                </div>
                <div id="attendanceMap" style="height:220px;border:1px solid #ddd;border-radius:8px;"></div>
                <div class="form-row mt-3">
                    <div class="form-group col-md-4">
                        <label for="office_lat">Latitude</label>
                        <input type="text" class="form-control form-control-sm" name="office_lat" id="office_lat" value="<?= htmlspecialchars((string) $office_lat); ?>" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="office_lng">Longitude</label>
                        <input type="text" class="form-control form-control-sm" name="office_lng" id="office_lng" value="<?= htmlspecialchars((string) $office_lng); ?>" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="office_radius">Radius (m)</label>
                        <input type="number" class="form-control form-control-sm" name="office_radius" id="office_radius" value="<?= htmlspecialchars((string) $office_radius); ?>" min="1" max="100000" required>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-secondary" id="previewMapBtn">Tampilkan di Peta</button>
                <small class="form-text text-muted">Ambil koordinat dari Google Maps: klik kanan titik kantor, salin latitude &amp; longitude.</small>
            </div>
        </div>

        <div class="card shadow mb-4">
            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-wifi mr-1"></i> Jaringan Kantor</h6></div>
            <div class="card-body">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="wajib_jaringan_kantor" id="wajib_jaringan_kantor" value="1"<?= !empty($wajib_jaringan_kantor) ? ' checked' : '' ?>>
                    <label class="form-check-label font-weight-bold" for="wajib_jaringan_kantor">Wajib jaringan kantor</label>
                </div>
                <small class="form-text text-muted mb-3">Bila aktif, absen hanya diterima dari IP publik kantor di bawah ini — karyawan harus tersambung Wi-Fi kantor, di luar itu ditolak. IP publik kantor sebaiknya statis; bila IP berubah, daftar ini harus diperbarui. IP Anda saat ini: <strong><?= e($ip_saat_ini) ?></strong> (buka halaman ini dari Wi-Fi kantor untuk melihat IP kantor).</small>
                <div class="form-group mb-0">
                    <label for="ip_kantor">IP Publik Kantor (satu per baris)</label>
                    <textarea class="form-control form-control-sm" name="ip_kantor" id="ip_kantor" rows="3" placeholder="cth. 103.168.190.8"><?= e($ip_kantor) ?></textarea>
                </div>
            </div>
        </div>

        <div class="card shadow">
            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-clock mr-1"></i> Jam Kerja</h6></div>
            <div class="card-body">
                <div class="form-group mb-0">
                    <label for="work_start">Jam Mulai Kerja</label>
                    <input type="time" class="form-control" name="work_start" id="work_start" required value="<?= e($work_start) ?>">
                    <small class="form-text text-muted">Patokan terlambat untuk karyawan yang tidak punya jadwal shift hari itu. Karyawan terjadwal mengikuti jam + toleransi shift-nya (menu Shift Kerja).</small>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow mb-4">
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap">
        <span class="small text-muted mr-3">Secret barcode QR tidak ditampilkan di sini demi keamanan — ganti hanya lewat file config (lihat PANDUAN-INSTALASI.md).</span>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Simpan Pengaturan</button>
    </div>
</div>
</form>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const mapEl = document.getElementById('attendanceMap');
if (mapEl && window.L) {
    const initialLat = <?= json_encode((float) $office_lat); ?>;
    const initialLng = <?= json_encode((float) $office_lng); ?>;
    const initialRadius = <?= json_encode((int) $office_radius); ?>;
    const map = L.map('attendanceMap').setView([initialLat, initialLng], 17);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(map);
    const circle = L.circle([initialLat, initialLng], { radius: initialRadius, color: '#0e7490', fillColor: '#14b8a6', fillOpacity: 0.15 }).addTo(map);
    const marker = L.marker([initialLat, initialLng]).addTo(map).bindPopup('<b>Titik Pusat Absensi</b><br>Radius ' + initialRadius + 'm');
    function updateMap() {
        const latVal = parseFloat(document.getElementById('office_lat').value);
        const lngVal = parseFloat(document.getElementById('office_lng').value);
        const radiusVal = parseInt(document.getElementById('office_radius').value, 10);
        if (isNaN(latVal) || isNaN(lngVal)) return;
        const r = isNaN(radiusVal) ? initialRadius : radiusVal;
        map.setView([latVal, lngVal], 17);
        circle.setLatLng([latVal, lngVal]); circle.setRadius(r);
        marker.setLatLng([latVal, lngVal]);
        marker.setPopupContent('<b>Titik Pusat Absensi</b><br>Radius ' + r + 'm');
    }
    document.getElementById('previewMapBtn').addEventListener('click', updateMap);
    ['office_lat', 'office_lng', 'office_radius'].forEach(function (id) {
        document.getElementById(id).addEventListener('change', updateMap);
    });
}
</script>
