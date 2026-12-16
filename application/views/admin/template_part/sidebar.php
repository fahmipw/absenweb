<?php $pending_notif = hitung_pengajuan_pending(); ?>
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
    <a class="nav-link" href="<?= site_url('admin/home'); ?>">
        <i class="fas fa-fw fa-tachometer-alt"></i>
        <span>Dashboard</span>
    </a>
</li>

<?php $grup_kepegawaian = array("view_user", "view_jabatan"); ?>
<li class="nav-item <?= in_array($content, $grup_kepegawaian) ? "active" : "" ?>">
    <a class="nav-link <?= in_array($content, $grup_kepegawaian) ? "" : "collapsed" ?>" href="#grup_kepegawaian" data-toggle="collapse" data-target="#grup_kepegawaian" aria-expanded="<?= in_array($content, $grup_kepegawaian) ? "true" : "false" ?>" aria-controls="grup_kepegawaian">
        <i class="fas fa-fw fa-users" aria-hidden="true"></i>
        <span>Kepegawaian</span>
    </a>
    <div id="grup_kepegawaian" class="collapse <?= in_array($content, $grup_kepegawaian) ? "show" : "" ?>" data-parent="#accordionSidebar" style="margin-left: 1.2rem; border-left: 2px solid rgba(255,255,255,0.14); padding-left: 0.6rem;">
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= ($content == "view_user") ? "active" : "" ?>" href="<?= site_url('admin/user'); ?>">
            <i class="fas fa-fw fa-user-circle mr-2"></i>Kelola Pengguna
        </a>
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= ($content == "view_jabatan") ? "active" : "" ?>" href="<?= site_url('admin/jabatan'); ?>">
            <i class="fas fa-fw fa-briefcase mr-2"></i>Jabatan
        </a>
    </div>
</li>

<?php $grup_absensi = array("view_barcode", "view_absen", "view_rekap_absen"); ?>
<li class="nav-item <?= in_array($content, $grup_absensi) ? "active" : "" ?>">
    <a class="nav-link <?= in_array($content, $grup_absensi) ? "" : "collapsed" ?>" href="#grup_absensi" data-toggle="collapse" data-target="#grup_absensi" aria-expanded="<?= in_array($content, $grup_absensi) ? "true" : "false" ?>" aria-controls="grup_absensi">
        <i class="fas fa-fw fa-fingerprint" aria-hidden="true"></i>
        <span>Absensi</span>
    </a>
    <div id="grup_absensi" class="collapse <?= in_array($content, $grup_absensi) ? "show" : "" ?>" data-parent="#accordionSidebar" style="margin-left: 1.2rem; border-left: 2px solid rgba(255,255,255,0.14); padding-left: 0.6rem;">
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= ($content == "view_barcode") ? "active" : "" ?>" href="<?= site_url('admin/barcode'); ?>">
            <i class="fas fa-fw fa-qrcode mr-2"></i>QR Absensi
        </a>
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= ($content == "view_absen") ? "active" : "" ?>" href="<?= site_url('admin/absen'); ?>">
            <i class="fas fa-fw fa-clipboard-list mr-2"></i>Data Absen
        </a>
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= ($content == "view_rekap_absen") ? "active" : "" ?>" href="<?= site_url('admin/absen/rekap'); ?>">
            <i class="fas fa-fw fa-file-alt mr-2"></i>Rekap Laporan
        </a>
    </div>
</li>

<?php $grup_jadwal = array("view_shift", "view_jadwal", "view_hari_libur"); ?>
<li class="nav-item <?= in_array($content, $grup_jadwal) ? "active" : "" ?>">
    <a class="nav-link <?= in_array($content, $grup_jadwal) ? "" : "collapsed" ?>" href="#grup_jadwal" data-toggle="collapse" data-target="#grup_jadwal" aria-expanded="<?= in_array($content, $grup_jadwal) ? "true" : "false" ?>" aria-controls="grup_jadwal">
        <i class="fas fa-fw fa-calendar-alt" aria-hidden="true"></i>
        <span>Jadwal &amp; Hari Libur</span>
    </a>
    <div id="grup_jadwal" class="collapse <?= in_array($content, $grup_jadwal) ? "show" : "" ?>" data-parent="#accordionSidebar" style="margin-left: 1.2rem; border-left: 2px solid rgba(255,255,255,0.14); padding-left: 0.6rem;">
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= ($content == "view_shift") ? "active" : "" ?>" href="<?= site_url('admin/shift'); ?>">
            <i class="fas fa-fw fa-clock mr-2"></i>Shift Kerja
        </a>
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= ($content == "view_jadwal") ? "active" : "" ?>" href="<?= site_url('admin/jadwal'); ?>">
            <i class="fas fa-fw fa-calendar-alt mr-2"></i>Jadwal Karyawan
        </a>
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= ($content == "view_hari_libur") ? "active" : "" ?>" href="<?= site_url('admin/libur'); ?>">
            <i class="fas fa-fw fa-calendar-times mr-2"></i>Hari Libur
        </a>
    </div>
</li>

<?php $grup_pengajuan = array("view_izin", "view_lembur", "view_tukar_shift"); ?>
<li class="nav-item <?= in_array($content, $grup_pengajuan) ? "active" : "" ?>">
    <a class="nav-link <?= in_array($content, $grup_pengajuan) ? "" : "collapsed" ?>" href="#grup_pengajuan" data-toggle="collapse" data-target="#grup_pengajuan" aria-expanded="<?= in_array($content, $grup_pengajuan) ? "true" : "false" ?>" aria-controls="grup_pengajuan">
        <i class="fas fa-fw fa-inbox" aria-hidden="true"></i>
        <span>Pengajuan</span><?php if ($pending_notif['total'] > 0): ?><span class="badge-notif" title="Pengajuan menunggu persetujuan"><?= (int) $pending_notif['total'] ?></span><?php endif; ?>
    </a>
    <div id="grup_pengajuan" class="collapse <?= in_array($content, $grup_pengajuan) ? "show" : "" ?>" data-parent="#accordionSidebar" style="margin-left: 1.2rem; border-left: 2px solid rgba(255,255,255,0.14); padding-left: 0.6rem;">
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= ($content == "view_izin") ? "active" : "" ?>" href="<?= site_url('admin/izin'); ?>">
            <i class="fas fa-fw fa-calendar-check mr-2"></i><span>Izin / Cuti / Sakit</span><?php if ($pending_notif['izin'] > 0): ?><span class="badge-notif"><?= (int) $pending_notif['izin'] ?></span><?php endif; ?>
        </a>
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= ($content == "view_lembur") ? "active" : "" ?>" href="<?= site_url('admin/lembur'); ?>">
            <i class="fas fa-fw fa-business-time mr-2"></i><span>Lembur</span><?php if ($pending_notif['lembur'] > 0): ?><span class="badge-notif"><?= (int) $pending_notif['lembur'] ?></span><?php endif; ?>
        </a>
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= ($content == "view_tukar_shift") ? "active" : "" ?>" href="<?= site_url('admin/tukar'); ?>">
            <i class="fas fa-fw fa-exchange-alt mr-2"></i><span>Tukar Shift</span><?php if ($pending_notif['tukar_shift'] > 0): ?><span class="badge-notif"><?= (int) $pending_notif['tukar_shift'] ?></span><?php endif; ?>
        </a>
    </div>
</li>

<?php $grup_sistem = array("view_pengaturan", "view_audit"); ?>
<li class="nav-item <?= in_array($content, $grup_sistem) ? "active" : "" ?>">
    <a class="nav-link <?= in_array($content, $grup_sistem) ? "" : "collapsed" ?>" href="#grup_sistem" data-toggle="collapse" data-target="#grup_sistem" aria-expanded="<?= in_array($content, $grup_sistem) ? "true" : "false" ?>" aria-controls="grup_sistem">
        <i class="fas fa-fw fa-cog" aria-hidden="true"></i>
        <span>Sistem</span>
    </a>
    <div id="grup_sistem" class="collapse <?= in_array($content, $grup_sistem) ? "show" : "" ?>" data-parent="#accordionSidebar" style="margin-left: 1.2rem; border-left: 2px solid rgba(255,255,255,0.14); padding-left: 0.6rem;">
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= ($content == "view_pengaturan") ? "active" : "" ?>" href="<?= site_url('admin/pengaturan'); ?>">
            <i class="fas fa-fw fa-sliders-h mr-2"></i>Pengaturan
        </a>
        <a class="nav-link py-2 pl-2 pr-3 text-white-50 <?= ($content == "view_audit") ? "active" : "" ?>" href="<?= site_url('admin/audit'); ?>">
            <i class="fas fa-fw fa-clipboard-list mr-2"></i>Audit Log
        </a>
    </div>
</li>
