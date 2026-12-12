<!-- Hero sapaan + status hari ini -->
<div class="card hero-dashboard shadow mb-4">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h3><?= e($sapaan) ?>, <?= e($rowuser->nama_lengkap) ?></h3>
                <div class="hero-sub mb-3"><?= e($tanggal_hari_ini) ?> &middot; <?= e($tanggal_hari_ini_id) ?>
                    &middot; <?= !empty($rowuser->jabatan) ? e($rowuser->jabatan) : '-' ?>
                    &middot; ID <?= e($rowuser->nik) ?></div>
                <span class="hero-chip"><i class="fas fa-info-circle"></i> <?= e($status_hari_ini) ?></span>
                <span class="hero-chip"><i class="fas fa-sign-in-alt"></i> Check In <?= $checkin_hari_ini ? date('H:i', strtotime($checkin_hari_ini->waktu)) : '—' ?></span>
                <span class="hero-chip"><i class="fas fa-sign-out-alt"></i> Check Out <?= $checkout_hari_ini ? date('H:i', strtotime($checkout_hari_ini->waktu)) : '—' ?></span>
            </div>
            <div class="col-lg-4 mt-3 mt-lg-0 text-lg-right">
                <a class="btn btn-light btn-lg font-weight-bold" href="<?= site_url('karyawan/absen') ?>" style="color:#0a3d52;border-radius:.8rem">
                    <i class="fas fa-fingerprint mr-1"></i> Absen Sekarang
                </a>
                <div class="mt-2"><a href="<?= site_url('karyawan/absen/rekap') ?>" style="color:#5eead4;font-weight:700">Lihat rekap saya <i class="fas fa-arrow-right"></i></a></div>
            </div>
        </div>
    </div>
</div>

<!-- Status Check In / Check Out hari ini -->
<div class="row">
    <div class="col-md-6 mb-4">
        <div class="card kartu-stat stat-teal shadow h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-label">Check In Hari Ini</div>
                    <div class="stat-angka"><?= $checkin_hari_ini ? date('H:i', strtotime($checkin_hari_ini->waktu)) : 'Belum' ?></div>
                    <div class="stat-ket"><?= $checkin_hari_ini ? e($checkin_hari_ini->status_absen ?: 'Tercatat') : 'Tekan Absen Sekarang untuk mulai' ?></div>
                </div>
                <i class="fas fa-sign-in-alt stat-ikon"></i>
            </div>
        </div>
    </div>
    <div class="col-md-6 mb-4">
        <div class="card kartu-stat stat-biru shadow h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="stat-label">Check Out Hari Ini</div>
                    <div class="stat-angka"><?= $checkout_hari_ini ? date('H:i', strtotime($checkout_hari_ini->waktu)) : 'Belum' ?></div>
                    <div class="stat-ket"><?= $checkout_hari_ini ? 'Hati-hati di jalan pulang' : ($checkin_hari_ini ? 'Jangan lupa Check Out sebelum pulang' : 'Belum ada catatan hari ini') ?></div>
                </div>
                <i class="fas fa-sign-out-alt stat-ikon"></i>
            </div>
        </div>
    </div>
</div>

<!-- Ringkasan kehadiran per bulan -->
<div class="card shadow mb-4">
    <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center">
        <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-calendar-alt mr-1"></i>
            Ringkasan Kehadiran <?= bulan($bulan_pilih) ?> <?= (int) $tahun_pilih ?></h6>
        <form method="get" action="" class="form-inline mt-2 mt-md-0">
            <select name="bulan" class="form-control form-control-sm mr-2" aria-label="Bulan">
                <?php for ($i = 1; $i <= 12; $i++): ?>
                <option value="<?= $i ?>" <?= $i === (int) $bulan_pilih ? 'selected' : '' ?>><?= bulan($i) ?></option>
                <?php endfor; ?>
            </select>
            <input type="number" name="tahun" class="form-control form-control-sm mr-2" style="width:95px"
                   value="<?= (int) $tahun_pilih ?>" min="2000" max="<?= date('Y') ?>" aria-label="Tahun">
            <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-search"></i> Lihat</button>
        </form>
    </div>
    <div class="card-body">
        <div class="row text-center">
            <?php
            $ringkas = array(
                array('fa-user-check', 'text-success', 'Hadir', (int) $ringkasan_bulan['hadir'] . ' hari'),
                array('fa-clock', 'text-warning', 'Terlambat', (int) $ringkasan_bulan['terlambat'] . ' kali'),
                array('fa-calendar-check', 'text-info', 'Izin/Cuti/Sakit', (int) $ringkasan_bulan['izin'] . ' hari'),
                array('fa-business-time', 'text-primary', 'Lembur Disetujui', e($ringkasan_bulan['lembur'])),
                array('fa-user-times', 'text-danger', 'Tidak Hadir', (int) $ringkasan_bulan['tidak_hadir'] . ' hari'),
                array('fa-umbrella-beach', 'text-secondary', 'Libur', (int) $ringkasan_bulan['libur'] . ' hari'),
            );
            foreach ($ringkas as $r): ?>
            <div class="col-6 col-md-4 col-xl-2 mb-3">
                <div class="border rounded p-3 h-100" style="border-color:var(--garis)!important;background:#f8fbfc">
                    <i class="fas <?= $r[0] ?> <?= $r[1] ?>" style="font-size:1.4rem"></i>
                    <div class="h5 font-weight-bold mt-2 mb-0"><?= $r[3] ?></div>
                    <small class="text-muted font-weight-bold"><?= e($r[2]) ?></small>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <p class="small text-muted mb-0">Periode <?= tgl_id(sprintf('%04d-%02d-01', $tahun_pilih, $bulan_pilih)) ?>
            s/d <?= date('d/m/Y', strtotime(sprintf('%04d-%02d-01', $tahun_pilih, $bulan_pilih) . ' +1 month -1 day')) ?>.
            Detail per hari ada di menu <a href="<?= site_url('karyawan/absen/rekap') ?>">Rekap Absensi</a>.</p>
    </div>
</div>
