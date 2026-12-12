<!-- Sidebar - Brand -->
<a class="sidebar-brand d-flex align-items-center justify-content-center">
    <div class="sidebar-brand-icon rotate-n-15xxx">
        <!-- <i class="fas fa-laugh-wink"></i> -->
        <img src="<?= asset_url(); ?>/images/logo.png" width="100%" alt="">
    </div>
    <div class="sidebar-brand-text mx-3xxx"> <sup></sup></div>
</a>

<!-- Divider -->
<hr class="sidebar-divider my-0">

<li class="nav-item <?= ($content == "view_index") ? "active" : "" ?>">
    <a class="nav-link" href="<?= site_url('admin/home'); ?>">
        <i class="fas fa-fw fa-tachometer-alt"></i>
        <span>Beranda</span>
    </a>
</li>

<li class="nav-item <?= ($content == "view_user") ? "active" : "" ?>">
    <a class="nav-link" href="<?= site_url('admin/user'); ?>">
        <i class="fas fa-fw fa-user-circle"></i>
        <span>Kelola Pengguna</span>
    </a>
</li>

<li class="nav-item <?= ($content == "view_jabatan") ? "active" : "" ?>">
    <a class="nav-link" href="<?= site_url('admin/jabatan'); ?>">
        <i class="fas fa-fw fa-briefcase"></i>
        <span>Jabatan</span>
    </a>
</li>

<li class="nav-item <?= ($content == "view_barcode") ? "active" : "" ?>">
    <a class="nav-link" href="<?= site_url('admin/barcode'); ?>">
        <i class="fas fa-fw fa-qrcode"></i>
        <span>QR Absensi</span>
    </a>
</li>

<li class="nav-item <?= ($content == "view_izin") ? "active" : "" ?>">
    <a class="nav-link" href="<?= site_url('admin/izin'); ?>">
        <i class="fas fa-fw fa-calendar-check"></i>
        <span>Izin / Cuti / Sakit</span>
    </a>
</li>

<li class="nav-item <?= ($content == "view_audit") ? "active" : "" ?>">
    <a class="nav-link" href="<?= site_url('admin/audit'); ?>">
        <i class="fas fa-fw fa-clipboard-list"></i>
        <span>Audit Log</span>
    </a>
</li>

<li class="nav-item <?= ($content == "view_shift") ? "active" : "" ?>">
    <a class="nav-link" href="<?= site_url('admin/shift'); ?>">
        <i class="fas fa-fw fa-clock"></i>
        <span>Shift Kerja</span>
    </a>
</li>

<li class="nav-item <?= ($content == "view_jadwal") ? "active" : "" ?>">
    <a class="nav-link" href="<?= site_url('admin/jadwal'); ?>">
        <i class="fas fa-fw fa-calendar-alt"></i>
        <span>Jadwal Karyawan</span>
    </a>
</li>

<li class="nav-item <?= ($content == "view_hari_libur") ? "active" : "" ?>">
    <a class="nav-link" href="<?= site_url('admin/libur'); ?>">
        <i class="fas fa-fw fa-calendar-times"></i>
        <span>Hari Libur</span>
    </a>
</li>

<li class="nav-item <?= ($content == "view_lembur") ? "active" : "" ?>">
    <a class="nav-link" href="<?= site_url('admin/lembur'); ?>">
        <i class="fas fa-fw fa-business-time"></i>
        <span>Lembur</span>
    </a>
</li>

<li class="nav-item <?= ($content == "view_absen") ? "active" : "" ?>">
    <a class="nav-link" href="<?= site_url('admin/absen'); ?>">
        <i class="fas fa-fw fa-fingerprint"></i>
        <span>Data Absen</span>
    </a>
</li>

<li class="nav-item <?= ($content == "view_rekap_absen") ? "active" : "" ?>">
    <a class="nav-link" href="<?= site_url('admin/absen/rekap'); ?>">
        <i class="fas fa-fw fa-file-alt"></i>
        <span>Rekap Laporan Absensi</span>
    </a>
</li>

<?php
$arr_biaya = ['view_biaya'];
// Menu Absensi dihilangkan untuk admin
?>
