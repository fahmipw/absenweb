<?php if (!empty($secret_belum_diganti)): ?>
<div class="alert alert-danger" role="alert">
    <strong>Penting:</strong> secret barcode masih memakai nilai bawaan.
    Segera ganti <code>absensi_barcode_secret</code> di
    <code>application/config/absensi.php</code> dengan teks acak milik Anda
    (lihat PANDUAN-INSTALASI.md), lalu ganti juga password admin awal.
</div>
<?php endif; ?>
<?php if($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
<?php endif; ?>

<!-- Hero sapaan -->
<div class="card hero-dashboard shadow mb-4">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h3><?= e($sapaan) ?>, <?= e($nama_admin) ?></h3>
                <div class="hero-sub mb-3"><?= e($tanggal_hari_ini) ?></div>
            </div>
            <div class="col-lg-4 mt-3 mt-lg-0">
                <div class="d-flex justify-content-between" style="font-weight:800">
                    <span>Kehadiran hari ini</span><span><?= (int) $persen_hadir ?>%</span>
                </div>
                <div class="progress-kehadiran mt-2" style="background:rgba(255,255,255,.25)">
                    <div style="width:<?= (int) $persen_hadir ?>%;background:#2dd4bf"></div>
                </div>
                <small style="color:rgba(255,255,255,.82)"><?= (int) $total_hadir_hari_ini ?> dari <?= (int) $totalkaryawan ?> pengguna sudah Check In</small>
            </div>
        </div>
    </div>
</div>

<!-- Kartu ringkasan -->
<div class="row">
    <?php
    $kartu = array(
        array('stat-biru', 'fa-users', 'Jumlah Karyawan', (int) $totalkaryawan, 'pengguna terdaftar'),
        array('stat-teal', 'fa-user-check', 'Hadir Hari Ini', (int) $total_hadir_hari_ini, $persen_hadir . '% dari total pengguna'),
        array('stat-kuning', 'fa-clock', 'Terlambat', (int) $terlambat, 'Check In melewati jam masuk'),
        array('stat-merah', 'fa-door-open', 'Belum Check Out', (int) $belum_pulang, 'masih tercatat di kantor'),
    );
    foreach ($kartu as $k): ?>
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card kartu-stat <?= $k[0] ?> shadow h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-label"><?= e($k[2]) ?></div>
                    <div class="stat-angka"><?= (int) $k[3] ?></div>
                    <div class="stat-ket"><?= e($k[4]) ?></div>
                </div>
                <i class="fas <?= $k[1] ?> stat-ikon"></i>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<div class="row">
    <div class="col-xl-3 col-md-6 mb-4">
        <a href="<?= site_url('admin/izin') ?>" style="text-decoration:none">
        <div class="card kartu-stat stat-ungu shadow h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-label">Pengajuan Menunggu</div>
                    <div class="stat-angka"><?= (int) $pending['total'] ?></div>
                    <div class="stat-ket">izin <?= (int) $pending['izin'] ?> &middot; lembur <?= (int) $pending['lembur'] ?> &middot; tukar shift <?= (int) $pending['tukar_shift'] ?></div>
                </div>
                <i class="fas fa-bell stat-ikon"></i>
            </div>
        </div></a>
    </div>
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card kartu-stat stat-abu shadow h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-label">Tidak Hadir Hari Ini</div>
                    <div class="stat-angka"><?= (int) $tidak_hadir ?></div>
                    <div class="stat-ket">belum Check In sampai saat ini</div>
                </div>
                <i class="fas fa-user-times stat-ikon"></i>
            </div>
        </div>
    </div>
    <div class="col-xl-6 col-md-12 mb-4">
        <div class="card shadow h-100">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-inbox mr-1"></i> Pengajuan Menunggu Persetujuan</h6>
                <?php if ($pending['total'] > 0): ?><span class="badge badge-danger"><?= (int) $pending['total'] ?> baru</span><?php endif; ?>
            </div>
            <div class="card-body py-2">
                <?php if (empty($pengajuan_menunggu)): ?>
                    <p class="text-muted mb-0 py-2"><i class="fas fa-check-circle text-success"></i> Tidak ada pengajuan yang menunggu. Semua beres!</p>
                <?php else: ?>
                <ul class="list-group list-aktivitas">
                    <?php foreach ($pengajuan_menunggu as $pg): ?>
                    <li class="list-group-item d-flex align-items-center">
                        <span class="avatar-awal mr-3"><?= e(strtoupper(substr(getnama($pg['username']), 0, 1))) ?></span>
                        <div class="flex-grow-1">
                            <strong><?= e(getnama($pg['username'])) ?></strong>
                            <span class="badge badge-warning ml-1"><?= e($pg['jenis']) ?></span>
                            <div class="small text-muted">Tanggal <?= tgl_id($pg['tanggal']) ?> &middot; diajukan <?= tgl_id($pg['dibuat'], true) ?></div>
                        </div>
                        <a class="btn btn-sm btn-primary" href="<?= e($pg['url']) ?>">Proses</a>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-chart-bar mr-1"></i> Kehadiran 7 Hari Terakhir</h6></div>
            <div class="card-body">
                <canvas id="absensiChart" height="220"></canvas>
            </div>
        </div>
        <div class="card shadow">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-history mr-1"></i> Aktivitas Absen Terbaru</h6>
                <a class="small font-weight-bold" href="<?= site_url('admin/absen') ?>">Lihat semua</a>
            </div>
            <div class="card-body py-2">
                <?php if (empty($absen_terbaru)): ?>
                    <p class="text-muted mb-0 py-2">Belum ada aktivitas absensi.</p>
                <?php else: ?>
                <ul class="list-group list-aktivitas">
                    <?php foreach ($absen_terbaru as $ab): ?>
                    <li class="list-group-item d-flex align-items-center">
                        <span class="avatar-awal mr-3"><?= e(strtoupper(substr(getnama($ab->username), 0, 1))) ?></span>
                        <div class="flex-grow-1">
                            <strong><?= e(getnama($ab->username)) ?></strong>
                            <?php if ($ab->checkinout === 'In'): ?>
                                <span class="badge badge-success ml-1">Check In</span>
                            <?php else: ?>
                                <span class="badge badge-info ml-1">Check Out</span>
                            <?php endif; ?>
                            <div class="small text-muted"><i class="fas fa-briefcase mr-1"></i><?= e(getjabatan($ab->username) ?: '-') ?></div>
                            <div class="small text-muted"><?= tgl_id($ab->waktu, true) ?><?= !empty($ab->status_absen) ? ' &middot; ' . e($ab->status_absen) : '' ?></div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
<div class="col-lg-6 mb-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Peta Lokasi Absensi</h6></div>
            <div class="card-body">
                <div class="alert alert-warning py-2 px-3" role="alert" style="font-size:.85rem">
                    <i class="fas fa-exclamation-triangle mr-1"></i><strong>Data sensitif:</strong> peta dan koordinat ini menunjukkan titik pusat absensi perusahaan. Hanya untuk admin — jangan bagikan screenshot atau koordinatnya ke pihak luar. Ubah latitude/longitude/radius hanya bila lokasi kantor berpindah, lalu klik <strong>Simpan Lokasi</strong>; karyawan di luar radius <?= (int) $office_radius ?> meter tidak bisa absen.
                </div>
                <div id="attendanceMap" style="height:220px;border:1px solid #ddd;border-radius:8px;"></div>
            <form method="post" action="<?= site_url('admin/home/update_lokasi_absensi'); ?>" class="mt-3">
<?= csrf_field_html() ?>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="office_lat">Latitude</label>
                        <input type="text" class="form-control form-control-sm" name="office_lat" id="office_lat" value="<?= htmlspecialchars((string)$office_lat); ?>" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="office_lng">Longitude</label>
                        <input type="text" class="form-control form-control-sm" name="office_lng" id="office_lng" value="<?= htmlspecialchars((string)$office_lng); ?>" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="office_radius">Radius (m)</label>
                        <input type="number" class="form-control form-control-sm" name="office_radius" id="office_radius" value="<?= htmlspecialchars((string)$office_radius); ?>" min="1" required>
                    </div>
                </div>
                <div class="d-flex justify-content-between">
                    <button type="button" class="btn btn-sm btn-secondary" id="previewMapBtn">Tampilkan di Peta</button>
                    <button type="submit" class="btn btn-sm btn-primary">Simpan Lokasi</button>
                </div>
            </form>
            </div>
        </div>
    </div>

<div class="col-lg-6 mb-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Kop Surat Laporan</h6></div>
            <div class="card-body">
                <p class="small text-muted mb-3">Isian ini tampil di kop surat semua hasil export/cetak laporan (PDF, Excel, Cetak): logo di kiri, teks rata tengah, garis di bawah kop.</p>
                <form method="post" enctype="multipart/form-data" action="<?= site_url('admin/home/update_kop_surat'); ?>">
<?= csrf_field_html() ?>
                    <div class="form-group">
                        <label for="company_kop_atas">Baris Atas Kop (opsional)</label>
                        <textarea class="form-control form-control-sm" name="company_kop_atas" id="company_kop_atas" rows="2" maxlength="255" placeholder="cth. PEMERINTAH PROVINSI DKI JAKARTA&#10;DINAS KESEHATAN"><?= e(isset($company_kop_atas) ? $company_kop_atas : '') ?></textarea>
                        <small class="form-text text-muted">Baris kecil di atas nama perusahaan, mis. instansi induk/yayasan. Boleh dua baris.</small>
                    </div>
                    <div class="form-group">
                        <label for="company_address">Alamat Perusahaan</label>
                        <textarea class="form-control form-control-sm" name="company_address" id="company_address" rows="2" maxlength="255" placeholder="cth. Jl. Merdeka No. 10, Jakarta Selatan 10110"><?= e(isset($company_address) ? $company_address : '') ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="company_email">Email Perusahaan (opsional)</label>
                        <input type="email" class="form-control form-control-sm" name="company_email" id="company_email" maxlength="100" placeholder="cth. info@perusahaan.co.id" value="<?= e(isset($company_email) ? $company_email : '') ?>">
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-8">
                            <label for="company_city">Kota (opsional)</label>
                            <input type="text" class="form-control form-control-sm" name="company_city" id="company_city" maxlength="60" placeholder="cth. JAKARTA" value="<?= e(isset($company_city) ? $company_city : '') ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="company_postal">Kode Pos (opsional)</label>
                            <input type="text" class="form-control form-control-sm" name="company_postal" id="company_postal" maxlength="10" placeholder="cth. 10110" value="<?= e(isset($company_postal) ? $company_postal : '') ?>">
                        </div>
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
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="hapus_logo" id="hapus_logo" value="1">
                        <label class="form-check-label" for="hapus_logo">Hapus logo saat ini</label>
                    </div>
                    <?php endif; ?>
                    <div class="text-right">
                        <button type="submit" class="btn btn-sm btn-primary">Simpan Kop Surat</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js?v=<?= time() ?>"></script>
<script>
const ctx = document.getElementById('absensiChart');
if (ctx) {
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($grafik7_label); ?>,
            datasets: [{ label: 'Karyawan Check In', data: <?= json_encode($grafik7_data); ?>, backgroundColor: '#0e7490', hoverBackgroundColor: '#14b8a6', borderRadius: 6 }]
        },
        options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }, legend: { display: false } }
    });
}

const mapEl = document.getElementById('attendanceMap');
if (mapEl) {
    // Hapus map lama jika ada
    if (window.attendanceMapInstance) {
        window.attendanceMapInstance.remove();
    }
    const initialLat = <?= json_encode((float)$office_lat); ?>;
    const initialLng = <?= json_encode((float)$office_lng); ?>;
    const initialRadius = <?= json_encode((int)$office_radius); ?>;
    window.attendanceMapLayers = window.attendanceMapLayers || { circle: null, centerMarker: null };
    window.attendanceMapInstance = L.map('attendanceMap').setView([initialLat, initialLng], 17);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png?t=' + new Date().getTime(), { maxZoom: 19 }).addTo(window.attendanceMapInstance);
    window.attendanceMapLayers.circle = L.circle([initialLat, initialLng], { radius: initialRadius, color: '#0e7490', fillColor: '#14b8a6', fillOpacity: 0.15 }).addTo(window.attendanceMapInstance);
    window.attendanceMapLayers.centerMarker = L.marker([initialLat, initialLng]).addTo(window.attendanceMapInstance).bindPopup('<b>Titik Pusat Absensi</b><br>Radius ' + initialRadius + 'm');


    function updateAttendanceMapFromInputs() {
        const latVal = parseFloat(document.getElementById('office_lat').value);
        const lngVal = parseFloat(document.getElementById('office_lng').value);
        const radiusVal = parseInt(document.getElementById('office_radius').value, 10);
        if (isNaN(latVal) || isNaN(lngVal)) return;
        const r = isNaN(radiusVal) ? initialRadius : radiusVal;
        window.attendanceMapInstance.setView([latVal, lngVal], 17);
        if (window.attendanceMapLayers.circle) {
            window.attendanceMapLayers.circle.setLatLng([latVal, lngVal]);
            window.attendanceMapLayers.circle.setRadius(r);
        }
        if (window.attendanceMapLayers.centerMarker) {
            window.attendanceMapLayers.centerMarker.setLatLng([latVal, lngVal]);
            window.attendanceMapLayers.centerMarker.setPopupContent('<b>Titik Pusat Absensi</b><br>Radius ' + r + 'm');
        }
    }

    const previewBtn = document.getElementById('previewMapBtn');
    if (previewBtn) {
        previewBtn.addEventListener('click', updateAttendanceMapFromInputs);
    }
    ['office_lat','office_lng','office_radius'].forEach(function(id){
        const el = document.getElementById(id);
        if (el) el.addEventListener('change', updateAttendanceMapFromInputs);
    });
}
</script>
