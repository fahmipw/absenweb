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
            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-sliders-h mr-1"></i> Pengaturan Aplikasi</h6></div>
            <div class="card-body">
                <p class="small text-muted mb-3">Nama perusahaan &amp; brand, kop surat + logo, lokasi &amp; radius absensi, dan jam mulai kerja diatur di satu tempat: menu <strong>Sistem &gt; Pengaturan</strong>.</p>
                <ul class="list-group list-aktivitas mb-3">
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Perusahaan</span><strong><?= e(nama_perusahaan()) ?></strong></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Brand</span><strong><?= e(brand_name()) ?></strong></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Radius absensi</span><strong><?= (int) $office_radius ?> meter</strong></li>
                </ul>
                <a class="btn btn-sm btn-primary" href="<?= site_url('admin/pengaturan'); ?>"><i class="fas fa-cog mr-1"></i> Buka Pengaturan</a>
            </div>
        </div>
    </div>
</div>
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

</script>
