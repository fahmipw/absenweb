<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Menu Sistem > Pengaturan: semua pengaturan aplikasi dalam satu
// halaman (perusahaan, brand, kop surat + logo, lokasi absensi,
// jam mulai kerja). Tersimpan ke application/config/absensi.php
// lewat simpan_config_absensi() yang mempertahankan pengaturan
// lain, termasuk secret barcode (tidak ditampilkan di sini).
class Pengaturan extends CI_Controller
{
    function __construct()
    {
        parent::__construct();
        cek_wajib_ganti_password();
        $folder = ($this->session->userdata('level') == "superadmin") ? "admin" : $this->session->userdata('level');
        if (strtolower((string) $folder) != "admin") {
            $this->session->set_flashdata('pesan', 'Anda Belum Login');
            redirect(site_url('home/login'));
            exit;
        }
        $this->config->load('absensi', TRUE);
        $this->load->model('Model_audit');
    }

    public function index()
    {
        $kop = kop_perusahaan();
        $data['company_name'] = nama_perusahaan();
        $data['brand_name'] = brand_name();
        $data['company_kop_atas'] = $kop['kopAtas'];
        $data['company_address'] = alamat_perusahaan();
        $data['company_email'] = $kop['email'];
        $data['company_logo_url'] = logo_perusahaan_url();
        $data['office_lat'] = $this->config->item('absensi_office_lat', 'absensi');
        $data['office_lng'] = $this->config->item('absensi_office_lng', 'absensi');
        $data['office_radius'] = $this->config->item('absensi_max_radius_m', 'absensi');
        if ($data['office_lat'] === NULL || $data['office_lat'] === '') { $data['office_lat'] = -6.175392; }
        if ($data['office_lng'] === NULL || $data['office_lng'] === '') { $data['office_lng'] = 106.827153; }
        if ($data['office_radius'] === NULL || $data['office_radius'] === '') { $data['office_radius'] = 100; }
        $work_start = (string) ($this->config->item('absensi_work_start', 'absensi') ?: '08:00:00');
        $data['work_start'] = substr($work_start, 0, 5);
        $data['wajib_jaringan_kantor'] = (bool) $this->config->item('absensi_wajib_jaringan_kantor', 'absensi');
        $data['ip_kantor'] = implode("\n", daftar_ip_kantor_dari_teks(
            $this->config->item('absensi_ip_kantor', 'absensi')));
        $data['ip_saat_ini'] = ip_pengunjung();
        $data['content'] = 'view_pengaturan';
        $data['title'] = 'Pengaturan';
        $this->load->view('admin/template', $data);
    }

    public function update()
    {
        $company_name = trim((string) $this->input->post('company_name'));
        $brand_name = trim((string) $this->input->post('brand_name'));
        $kop_atas = trim((string) $this->input->post('company_kop_atas'));
        $alamat = trim((string) $this->input->post('company_address'));
        $email = trim((string) $this->input->post('company_email'));
        $lat = trim((string) $this->input->post('office_lat'));
        $lng = trim((string) $this->input->post('office_lng'));
        $radius = trim((string) $this->input->post('office_radius'));
        $work_start = trim((string) $this->input->post('work_start'));
        $wajib_jaringan = (bool) $this->input->post('wajib_jaringan_kantor');
        $ip_kantor_teks = trim((string) $this->input->post('ip_kantor'));
        $ip_kantor = daftar_ip_kantor_dari_teks($ip_kantor_teks);
        $ip_mentah = array_filter(preg_split('/[\s,;]+/', $ip_kantor_teks));

        $gagal = '';
        if ($company_name === '' || mb_strlen($company_name) > 150) {
            $gagal = 'Nama perusahaan wajib diisi (maksimal 150 karakter).';
        } elseif ($brand_name === '' || mb_strlen($brand_name) > 60) {
            $gagal = 'Nama brand wajib diisi (maksimal 60 karakter).';
        } elseif (mb_strlen($kop_atas) > 255 || mb_strlen($alamat) > 255 || mb_strlen($email) > 100
            || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            $gagal = 'Periksa isian kop surat: email harus valid dan teks tidak terlalu panjang.';
        } elseif ($lat === '' || $lng === '' || $radius === ''
            || !is_numeric($lat) || !is_numeric($lng) || !is_numeric($radius)
            || (float) $lat < -90 || (float) $lat > 90
            || (float) $lng < -180 || (float) $lng > 180 || (int) $radius <= 0 || (int) $radius > 100000) {
            $gagal = 'Latitude, longitude, dan radius harus angka yang valid (radius 1–100.000 meter).';
        } elseif (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $work_start)) {
            $gagal = 'Jam mulai kerja harus format jam yang valid, mis. 08:00.';
        } elseif (count($ip_mentah) !== count($ip_kantor) || count($ip_kantor) > 20) {
            $gagal = 'Daftar IP kantor harus berisi alamat IP yang valid (maksimal 20 IP), satu per baris.';
        } elseif ($wajib_jaringan && empty($ip_kantor)) {
            $gagal = 'Wajib jaringan kantor aktif: isi minimal satu IP publik kantor.';
        }
        if ($gagal !== '') {
            $this->session->set_flashdata('message', '<div class="alert alert-danger" role="alert">' . e($gagal) . '</div>');
            redirect(site_url('admin/pengaturan'));
            return;
        }
        if (strlen($work_start) === 5) { $work_start .= ':00'; }

        // Logo kop: upload baru / hapus / tetap.
        $logo_lama = logo_perusahaan();
        $logo_baru = $logo_lama;
        $file_baru = '';
        if (!empty($_FILES['company_logo']['name'])) {
            $f = $_FILES['company_logo'];
            $info = (isset($f['tmp_name']) && is_uploaded_file($f['tmp_name']))
                ? @getimagesize($f['tmp_name']) : false;
            $ekstensi = array('image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif');
            if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !$info
                || !isset($ekstensi[$info['mime']]) || (int) $f['size'] > 2 * 1024 * 1024) {
                $this->session->set_flashdata('message', '<div class="alert alert-danger" role="alert">Logo harus berupa gambar PNG, JPG, atau GIF maksimal 2 MB.</div>');
                redirect(site_url('admin/pengaturan'));
                return;
            }
            $dir = FCPATH . 'uploads/logo/';
            if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
            if (!is_file($dir . '.htaccess')) {
                @file_put_contents($dir . '.htaccess', "Options -ExecCGI -Indexes\n<FilesMatch \"\\.(php|phtml|phps|cgi|pl|asp|aspx|shtml|htaccess)$\">\n    Require all denied\n</FilesMatch>\n");
            }
            if (!is_file($dir . 'index.html')) { @file_put_contents($dir . 'index.html', ''); }
            $nama_file = 'logo-perusahaan-' . date('YmdHis') . '.' . $ekstensi[$info['mime']];
            if (!move_uploaded_file($f['tmp_name'], $dir . $nama_file)) {
                $this->session->set_flashdata('message', '<div class="alert alert-danger" role="alert">Gagal mengunggah logo. Periksa permission folder uploads/logo.</div>');
                redirect(site_url('admin/pengaturan'));
                return;
            }
            $file_baru = $dir . $nama_file;
            $logo_baru = 'uploads/logo/' . $nama_file;
        } elseif ($this->input->post('hapus_logo')) {
            $logo_baru = '';
        }

        if (!simpan_config_absensi(array(
            'absensi_company_name' => $company_name,
            'absensi_brand_name' => $brand_name,
            'absensi_company_kop_atas' => $kop_atas,
            'absensi_company_address' => $alamat,
            'absensi_company_email' => $email,
            'absensi_company_logo' => $logo_baru,
            'absensi_office_lat' => (float) $lat,
            'absensi_office_lng' => (float) $lng,
            'absensi_max_radius_m' => (int) $radius,
            'absensi_work_start' => $work_start,
            'absensi_wajib_jaringan_kantor' => $wajib_jaringan,
            'absensi_ip_kantor' => implode(', ', $ip_kantor),
        ))) {
            if ($file_baru !== '') { @unlink($file_baru); }
            $this->session->set_flashdata('message', '<div class="alert alert-danger" role="alert">Gagal menyimpan pengaturan. Periksa permission file application/config/absensi.php.</div>');
            redirect(site_url('admin/pengaturan'));
            return;
        }
        if ($logo_lama !== '' && $logo_lama !== $logo_baru
            && strpos($logo_lama, 'uploads/logo/') === 0 && is_file(FCPATH . $logo_lama)) {
            @unlink(FCPATH . $logo_lama);
        }
        // Audit tanpa nilai sensitif (koordinat & secret tidak dicatat).
        $this->Model_audit->log($this->session->userdata('email'), 'Update Pengaturan',
            'perusahaan=' . $company_name . ', brand=' . $brand_name
            . ', radius=' . (int) $radius . 'm, jam_mulai=' . substr($work_start, 0, 5)
            . ', logo=' . ($logo_baru !== '' ? 'ada' : 'tidak ada')
            . ', wajib_jaringan_kantor=' . ($wajib_jaringan ? 'aktif (' . count($ip_kantor) . ' IP)' : 'mati'));
        $this->session->set_flashdata('message', '<div class="alert alert-success" role="alert">Pengaturan berhasil disimpan.</div>');
        redirect(site_url('admin/pengaturan'));
    }
}
