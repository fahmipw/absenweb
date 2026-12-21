<!-- Sidebar - Brand -->
<a class="sidebar-brand d-flex align-items-center justify-content-center">
    <div class="sidebar-brand-icon rotate-n-15xxx">
        <!-- <i class="fas fa-laugh-wink"></i> -->
        <span style="color:#1f2937; font-weight:800; font-size:1.05rem; letter-spacing:.5px; white-space:normal; line-height:1.25;"><i class="fas fa-qrcode"></i> <?= brand_name_html() ?></span>
    </div>
    <div class="sidebar-brand-text mx-3xxx"> <sup></sup></div>
</a>

<button type="button" class="sidebar-close-btn" aria-label="Tutup menu" onclick="document.body.classList.add('sidebar-toggled');var sb=document.querySelector('.sidebar');if(sb)sb.classList.add('toggled');"><i class="fas fa-times" aria-hidden="true"></i></button>

<!-- Divider -->
<hr class="sidebar-divider my-0">

<li class="nav-item <?= ($content == "view_index") ? "active" : "" ?>">
    <a class="nav-link" href="<?= site_url('karyawan/home'); ?>">
        <i class="fas fa-fw fa-tachometer-alt"></i>
        <span>Dashboard</span>
    </a>
</li>

<?php $grup_absensi = array("view_absen", "view_rekap_absen"); ?>
<li class="nav-item <?= in_array($content, $grup_absensi) ? "active" : "" ?>">
    <a class="nav-link <?= in_array($content, $grup_absensi) ? "" : "collapsed" ?>" href="#grup_absensi" data-toggle="collapse" data-target="#grup_absensi" aria-expanded="<?= in_array($content, $grup_absensi) ? "true" : "false" ?>" aria-controls="grup_absensi">
        <i class="fas fa-fw fa-fingerprint" aria-hidden="true"></i>
        <span>Absensi</span>
    </a>
    <div id="grup_absensi" class="collapse <?= in_array($content, $grup_absensi) ? "show" : "" ?>" data-parent="#accordionSidebar" style="margin-left: 1.2rem; border-left: 2px solid rgba(255,255,255,0.14); padding-left: 0.6rem;">
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= ($content == "view_absen") ? "active" : "" ?>" href="<?= site_url('karyawan/absen'); ?>">
            <i class="fas fa-fw fa-fingerprint mr-2"></i>Absen Sekarang
        </a>
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= ($content == "view_rekap_absen") ? "active" : "" ?>" href="<?= site_url('karyawan/absen/rekap'); ?>">
            <i class="fas fa-fw fa-chart-bar mr-2"></i>Rekap Absensi
        </a>
    </div>
</li>

<?php $grup_jadwal = array("view_jadwal", "view_izin", "view_lembur", "view_tukar_shift"); ?>
<li class="nav-item <?= in_array($content, $grup_jadwal) ? "active" : "" ?>">
    <a class="nav-link <?= in_array($content, $grup_jadwal) ? "" : "collapsed" ?>" href="#grup_jadwal" data-toggle="collapse" data-target="#grup_jadwal" aria-expanded="<?= in_array($content, $grup_jadwal) ? "true" : "false" ?>" aria-controls="grup_jadwal">
        <i class="fas fa-fw fa-calendar-alt" aria-hidden="true"></i>
        <span>Jadwal &amp; Pengajuan</span>
    </a>
    <div id="grup_jadwal" class="collapse <?= in_array($content, $grup_jadwal) ? "show" : "" ?>" data-parent="#accordionSidebar" style="margin-left: 1.2rem; border-left: 2px solid rgba(255,255,255,0.14); padding-left: 0.6rem;">
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= ($content == "view_jadwal") ? "active" : "" ?>" href="<?= site_url('karyawan/jadwal'); ?>">
            <i class="fas fa-fw fa-calendar-alt mr-2"></i>Jadwal Shift
        </a>
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= ($content == "view_izin") ? "active" : "" ?>" href="<?= site_url('karyawan/izin'); ?>">
            <i class="fas fa-fw fa-calendar-check mr-2"></i>Izin / Cuti / Sakit
        </a>
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= ($content == "view_lembur") ? "active" : "" ?>" href="<?= site_url('karyawan/lembur'); ?>">
            <i class="fas fa-fw fa-business-time mr-2"></i>Lembur
        </a>
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= ($content == "view_tukar_shift") ? "active" : "" ?>" href="<?= site_url('karyawan/tukar'); ?>">
            <i class="fas fa-fw fa-exchange-alt mr-2"></i>Tukar Shift
        </a>
    </div>
</li>

<?php $grup_akun = array("view_profil", "view_ganti_password"); ?>
<li class="nav-item <?= in_array($content, $grup_akun) ? "active" : "" ?>">
    <a class="nav-link <?= in_array($content, $grup_akun) ? "" : "collapsed" ?>" href="#grup_akun" data-toggle="collapse" data-target="#grup_akun" aria-expanded="<?= in_array($content, $grup_akun) ? "true" : "false" ?>" aria-controls="grup_akun">
        <i class="fas fa-fw fa-user-circle" aria-hidden="true"></i>
        <span>Akun</span>
    </a>
    <div id="grup_akun" class="collapse <?= in_array($content, $grup_akun) ? "show" : "" ?>" data-parent="#accordionSidebar" style="margin-left: 1.2rem; border-left: 2px solid rgba(255,255,255,0.14); padding-left: 0.6rem;">
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= ($content == "view_profil") ? "active" : "" ?>" href="<?= site_url('karyawan/home/profil'); ?>">
            <i class="fas fa-fw fa-user mr-2"></i>Profil
        </a>
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= ($content == "view_ganti_password") ? "active" : "" ?>" href="<?= site_url('karyawan/home/ganti_password'); ?>">
            <i class="fas fa-fw fa-key mr-2"></i>Ganti Password
        </a>
    </div>
</li>
