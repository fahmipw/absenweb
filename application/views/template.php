<?php include("title.php"); ?>

<!DOCTYPE html>
<html lang="id">

<head>

    <?php include("head.php"); ?>

</head>

<body id="page-top">

    <!-- Header landing publik -->
    <header class="landing-header">
        <div class="landing-wrap d-flex align-items-center justify-content-between py-3">
            <a class="landing-brand" href="<?= site_url('home'); ?>">
                <i class="fas fa-qrcode"></i> ABSENSI <span class="brand-ringan">QR+GPS</span>
            </a>
            <a class="btn landing-login-btn" href="<?= site_url('home/login'); ?>">
                <i class="fas fa-sign-in-alt mr-1"></i> Login
            </a>
        </div>
    </header>

    <main class="landing-wrap py-4 py-md-5">

        <?php include($content . ".php"); ?>

    </main>

    <footer class="landing-footer">
        <div class="landing-wrap py-4 text-center">
            <div class="font-weight-bold text-white"><?= e($judul); ?></div>
            <small>Absensi karyawan dengan QR Code harian dan validasi GPS.</small>
        </div>
    </footer>

<?php $this->session->unset_userdata('message'); ?>
</body>

</html>
