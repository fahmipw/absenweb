<!-- Sidebar - Brand -->
<a class="sidebar-brand d-flex align-items-center justify-content-center">
    <div class="sidebar-brand-icon rotate-n-15xxx">
        <!-- <i class="fas fa-laugh-wink"></i> -->
        <span style="color:#1f2937; font-weight:800; font-size:1.05rem; letter-spacing:.5px; white-space:nowrap;"><i class="fas fa-qrcode"></i> ABSENSI <span style="font-weight:400;">QR+GPS</span></span>
    </div>
    <div class="sidebar-brand-text mx-3xxx"> <sup></sup></div>
</a>

<button type="button" class="sidebar-close-btn" aria-label="Tutup menu" onclick="document.body.classList.add('sidebar-toggled');var sb=document.querySelector('.sidebar');if(sb)sb.classList.add('toggled');"><i class="fas fa-times" aria-hidden="true"></i></button>

<!-- Divider -->
<hr class="sidebar-divider my-0">

<li class="nav-item  <?= ($content == "view_index") ? "active" : "" ?>">
    <a class="nav-link" href="<?php echo site_url('home'); ?>">
        <i class="fas fa-fw fa-tachometer-alt"></i>
        <span>Beranda</span>
    </a>
</li>

<!-- Divider -->
<hr class="sidebar-divider">

<li class="nav-item">
    <a class="nav-link" href="<?php echo site_url('home/login'); ?>">
        <i class="fas fa-fw fa-sign-in-alt"></i>
        <span>Login</span></a>
</li>

<!-- Divider -->
<hr class="sidebar-divider d-none d-md-block">