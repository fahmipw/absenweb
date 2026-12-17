<?php include __DIR__ . "/../title.php";

$ci = &get_instance();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <?php include("template_part/head.php"); ?>

</head>

<body id="page-top">

    <!-- Page Wrapper -->
    <div id="wrapper">

        <!-- Sidebar -->
        <ul class="navbar-nav sidebar sidebar-light accordion" id="accordionSidebar">

            <?php include("template_part/sidebar.php"); ?>

        </ul>
        <!-- End of Sidebar -->

        <!-- Content Wrapper -->
        <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">

                <!-- Topbar -->
                <nav class="navbar navbar-expand navbar-light bg-<?= $warna_tema_topbar; ?> topbar mb-4 static-top shadow">

                    <!-- Sidebar Toggle (Topbar) -->
                    <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
                        <i class="fa fa-bars"></i>
                    </button>
                    <span class="topbar-brand-mobile d-md-none"><?= brand_name_html() ?></span>

                    <div class="topbar-judul d-none d-sm-block"><?= e(isset($title) ? $title : 'Dashboard') ?><small><?= e($lembaga) ?> &middot; <?= e(format_hari_tanggal(date('Y-m-d'))) ?></small></div>

                    <!-- Topbar Search -->

                    <!-- Topbar Navbar -->
                    <ul class="navbar-nav ml-auto">

                        <!-- Nav Item - Search Dropdown (Visible Only XS) -->
                        <li class="nav-item dropdown no-arrow d-sm-none">
                            <a class="nav-link dropdown-toggle" href="#" id="searchDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-qrcode fa-lg"></i>
                            </a>
                            <!-- Dropdown - Messages -->
                            <div class="dropdown-menu dropdown-menu-right p-3 shadow animated--grow-in" aria-labelledby="searchDropdown">
                                <center><?= $tagline; ?></center>
                            </div>
                        </li>

                        <!-- Nav Item - Alerts -->

                        <!-- Nav Item - Messages -->

                        <div class="topbar-divider d-none d-sm-block"></div>

                        <?php include("template_part/navbar.php"); ?>

                    </ul>

                </nav>
                <!-- End of Topbar -->

                <!-- Begin Page Content -->
                <div class="container-fluid">

                    <?php include($content . ".php"); ?>

                </div>
                <!-- /.container-fluid -->

            </div>
            <!-- End of Main Content -->

            <!-- Footer -->
            <footer class="sticky-footer bg-white">
                <div class="container my-auto">
                    <div class="copyright text-center my-auto">
                        <span><?= str_replace(' | ', ' | <br class="d-md-none">', $judul); ?></span>
                    </div>
                </div>
            </footer>
            <!-- End of Footer -->

        </div>
        <!-- End of Content Wrapper -->

    </div>
    <!-- End of Page Wrapper -->

    <!-- Scroll to Top Button-->
    <a class="scroll-to-top rounded" href="#page-top">
        <i class="fas fa-angle-up"></i>
    </a>

    <!-- Logout Modal-->
    <div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">Ready to Leave?</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">Pilih "Keluar" di bawah ini bila Anda ingin mengakhiri sesi.</div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">Batal</button>
                    <a class="btn btn-primary" href="<?= site_url('logout'); ?>">Keluar</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Custom scripts for all pages-->
    <script src="<?= asset_url(); ?>js/sb-admin-2.min.js"></script>
    <script>if(window.innerWidth<768){document.body.classList.add("sidebar-toggled");var sb=document.querySelector(".sidebar");if(sb)sb.classList.add("toggled");}</script>

    <script type="text/javascript">
        $("#ExportExcel").click(function(e) {
            var a = document.createElement('a');
            //getting data from our div that contains the HTML table
            var data_type = 'data:application/vnd.ms-excel';
            var table_div = document.getElementById('perhitungan');
            var table_html = table_div.outerHTML.replace(/ /g, '%20');
            a.href = data_type + ', ' + table_html;
            //setting the file name
            a.download = 'download.xls';
            //triggering the function
            a.click();
            //just in case, prevent default behaviour
            e.preventDefault();
        });
    </script>

    <script>
        $('body').append('<div style="" id="loadingDiv"><div class="loader">Loading...</div></div>');
        $(window).on('load', function() {
            setTimeout(removeLoader, 200); //wait for page load PLUS two seconds.
        });

        function removeLoader() {
            $("#loadingDiv").fadeOut(200, function() {
                // fadeOut complete. Remove the loading div
                $("#loadingDiv").remove(); //makes page more lightweight 
            });
        }
    </script>

<?php $this->session->unset_userdata('message'); ?>

    <script>
    // Dropdown Aksi di dalam tabel: posisikan fixed mengikuti tombolnya,
    // agar tidak terpotong overflow tabel/DataTables (termasuk baris terakhir & HP).
    (function () {
        function posisikan(dd) {
            var btn = dd.querySelector('.btn-aksi-dropdown');
            var menu = dd.querySelector('.aksi-dropdown-menu');
            if (!btn || !menu) return;
            var r = btn.getBoundingClientRect();
            menu.style.position = 'fixed';
            menu.style.margin = '0';
            menu.style.left = 'auto';
            menu.style.right = Math.max(8, window.innerWidth - r.right) + 'px';
            var tinggi = menu.offsetHeight || 180;
            if (r.bottom + tinggi + 8 > window.innerHeight && r.top > tinggi + 8) {
                menu.style.top = (r.top - tinggi - 4) + 'px';
            } else {
                menu.style.top = (r.bottom + 4) + 'px';
            }
        }
        $(document).on('shown.bs.dropdown', '.aksi-dropdown', function () { posisikan(this); });
        $(document).on('hidden.bs.dropdown', '.aksi-dropdown', function () {
            var menu = this.querySelector('.aksi-dropdown-menu');
            if (menu) { menu.style.position = ''; menu.style.top = ''; menu.style.right = ''; menu.style.left = ''; }
        });
        $(window).on('scroll resize', function () {
            document.querySelectorAll('.aksi-dropdown.show').forEach(posisikan);
        });
    })();
    </script>

    <script>
    // Filter/Reset memuat ulang halaman: simpan posisi scroll sebelum
    // submit/klik Reset, lalu pulihkan agar tetap standby di area
    // filter/tabel, tidak lompat ke atas.
    (function () {
        var KUNCI = 'absensiScrollFilter';
        function simpan() {
            try {
                sessionStorage.setItem(KUNCI, JSON.stringify({
                    path: window.location.pathname,
                    y: window.scrollY || window.pageYOffset || 0,
                    t: Date.now()
                }));
            } catch (e) {}
        }
        document.querySelectorAll('form.form-filter-standby').forEach(function (form) {
            form.addEventListener('submit', simpan);
        });
        document.querySelectorAll('a.reset-filter-standby').forEach(function (a) {
            a.addEventListener('click', simpan);
        });
        var data = null;
        try { data = JSON.parse(sessionStorage.getItem(KUNCI) || 'null'); } catch (e) {}
        if (!data || data.path !== window.location.pathname || Date.now() - data.t > 30000) return;
        try { sessionStorage.removeItem(KUNCI); } catch (e) {}
        if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
        var dibatalkan = false;
        ['wheel', 'touchmove', 'keydown'].forEach(function (ev) {
            window.addEventListener(ev, function () { dibatalkan = true; }, { passive: true, once: true });
        });
        function pulihkan() {
            if (!dibatalkan) window.scrollTo(0, data.y);
        }
        pulihkan();
        window.addEventListener('load', pulihkan);
        // Tabel server-side mengisi data belakangan sehingga tinggi halaman
        // bertambah; ulangi sebentar agar posisi akhir tetap sama.
        [150, 400, 800, 1500].forEach(function (ms) { setTimeout(pulihkan, ms); });
    })();
    </script>
<script src="<?= asset_url(); ?>js/tanggal-lahir-picker.js?v=3"></script>
</body>

</html>