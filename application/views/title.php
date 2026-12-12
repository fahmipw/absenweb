<?php
$lembaga = 'Nama Perusahaan Anda';
if (function_exists('get_instance')) {
    $CI =& get_instance();
    if ($CI) {
        $CI->config->load('absensi', TRUE);
        $nama = $CI->config->item('absensi_company_name', 'absensi');
        if (!empty($nama)) {
            $lembaga = $nama;
        }
    }
}
$judul = "Aplikasi Absensi Karyawan | " . $lembaga;
$judul_mini = "Selamat datang, <br>Silahkan login terlebih dahulu untuk memulai absensi!";
$tagline = $lembaga;
$arr_warna = [
    'biru' => 'primary',
    'merah' => 'danger',
    'cyan' => 'info',
    'hijau' => 'success',
    'kuning' => 'warning',
    'abu' => 'secondary',
    'putih' => 'white',
];
$warna_tema = $arr_warna['merah'];
$warna_tema_topbar = $arr_warna['putih'];
?>
