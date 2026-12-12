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
    <a class="nav-link" href="<?= site_url('karyawan/home'); ?>">
        <i class="fas fa-fw fa-tachometer-alt"></i>
        <span>Beranda</span>
    </a>
</li>

<li class="nav-item <?= ($content == "view_izin") ? "active" : "" ?>">
    <a class="nav-link" href="<?= site_url('karyawan/izin'); ?>">
        <i class="fas fa-fw fa-calendar-check"></i>
        <span>Izin / Cuti / Sakit</span>
    </a>
</li>

<li class="nav-item <?= ($content == "view_jadwal") ? "active" : "" ?>">
    <a class="nav-link" href="<?= site_url('karyawan/jadwal'); ?>">
        <i class="fas fa-fw fa-calendar-alt"></i>
        <span>Jadwal Shift</span>
    </a>
</li>

<li class="nav-item <?= ($content == "view_lembur") ? "active" : "" ?>">
    <a class="nav-link" href="<?= site_url('karyawan/lembur'); ?>">
        <i class="fas fa-fw fa-business-time"></i>
        <span>Lembur</span>
    </a>
</li>

<?php
$arr_biaya = ['view_biaya'];
$arr_absen = ['view_absen'];
$arr_rekap_absen = ['view_rekap_absen'];
$arr_master = array_merge($arr_absen, $arr_rekap_absen);
?>
<li class="nav-item <?= in_array($content, $arr_master) ? "active" : "" ?>">
    <a class="nav-link" href="#arr_master" data-toggle="collapse" data-target="#arr_master" aria-expanded="<?= in_array($content, $arr_master) ? "true" : "false" ?>" aria-controls="arr_master">
        <i class="fas fa-fw fa-clipboard-list" aria-hidden="true"></i>
        <span>Absensi</span>
        <i class="fas fa-chevron-down ml-auto"></i>
    </a>
    <div id="arr_master" class="collapse <?= in_array($content, $arr_master) ? "show" : "" ?>" data-parent="#accordionSidebar" style="margin-left: 1.2rem; border-left: 2px solid rgba(255,255,255,0.14); padding-left: 0.6rem;">
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= in_array($content, $arr_absen) ? "active" : "" ?>" href="<?= site_url('karyawan/absen'); ?>">
            <i class="fas fa-fw fa-fingerprint mr-2"></i>Absen Sekarang
        </a>
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= in_array($content, $arr_rekap_absen) ? "active" : "" ?>" href="<?= site_url('karyawan/absen/rekap'); ?>">
            <i class="fas fa-fw fa-chart-bar mr-2"></i>Rekap Absensi
        </a>
    </div>
</li>
