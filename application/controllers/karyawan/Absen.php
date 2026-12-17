<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Absen extends CI_Controller
{

    function __construct()
    {
        parent::__construct();
        cek_wajib_ganti_password();
        $folder = ($this->session->userdata('level') == "superadmin") ? "admin" : $this->session->userdata('level');
        if (strtolower($folder) != "karyawan") {
            $this->session->set_flashdata('pesan', 'Anda Belum Login');
            redirect(site_url('home/login'));
            exit;
        }
        $this->load->helper('url');
        $this->config->load('absensi', TRUE);
    }

    public function index()
    {
        $this->load->model('model_absen');
        $data['tabelabsen'] = $this->model_absen->getdataby([
            'email' => $this->session->userdata('email'),
            'DATE(waktu)' => date('Y-m-d'),
        ]);
        $data['content'] = 'view_absen';
        $data['title'] = 'Data Absen Anda Hari Ini';
        $this->load->view('karyawan/template', $data);
    }

    public function rekap()
    {
        list($data['bulan_dari'], $data['tahun_dari'], $data['bulan_sampai'],
            $data['tahun_sampai'], $jumlah_bulan, $data['filter_error']) = rekap_rentang_parse($_GET);
        $data['bulan'] = $data['bulan_dari'];
        $data['tahun'] = $data['tahun_dari'];
        $data['periode_label'] = rekap_periode_label($data['bulan_dari'], $data['tahun_dari'], $data['bulan_sampai'], $data['tahun_sampai']);
        $data['email'] = $this->session->userdata('email');

        $this->load->model('model_login');
        $data['tabellogin'] = $this->model_login->getdataby([
            'email' => $data['email'],
        ]);
        // Ringkasan dihitung di sini; baris detail dimuat server-side
        // lewat rekap_datatable().
        $rekap = rekap_absensi_rentang($data['tabellogin'], $data['bulan_dari'], $data['tahun_dari'], $data['bulan_sampai'], $data['tahun_sampai']);
        $data['rekap_ringkasan'] = $rekap['ringkasan'];
        $data['content'] = 'view_rekap_absen';
        $data['title'] = 'Rekap Absensi Saya';
        $this->load->view('karyawan/template', $data);
    }

    // DataTables server-side: Rekap Absensi saya (hasil hitungan rentang bulan,
    // pencarian/sortir/paging di server). Tanpa export untuk karyawan.
    public function rekap_datatable()
    {
        $req = dt_request();
        list($bulan, $tahun, $bulan_sampai, $tahun_sampai, $jumlah_bulan, $error) = rekap_rentang_parse($_POST);
        if ($error !== null) {
            $this->output->set_status_header(422)->set_content_type('application/json');
            echo json_encode(array('error' => $error));
            return;
        }
        $this->load->model('model_login');
        $tabellogin = $this->model_login->getdataby(array(
            'email' => $this->session->userdata('email'),
        ));
        $rekap = rekap_absensi_rentang($tabellogin, $bulan, $tahun, $bulan_sampai, $tahun_sampai);
        list($total, $filtered, $page) = dt_rekap_page($rekap['rows'], $req);
        $data = array();
        foreach ($page as $r) { $data[] = dt_rekap_cells($r); }
        dt_respond($req, $total, $filtered, $data);
    }

    public function save()
    {
        // Seluruh validasi absen ada di Absen_service, dipakai bersama
        // halaman web ini dan API REST aplikasi Flutter.
        $this->load->library('absen_service');
        list($kode, $payload) = $this->absen_service->proses(
            $this->session->userdata('email'),
            array(
                'checkinout' => $this->input->post('checkinout'),
                'keterangan' => $this->input->post('keterangan'),
                'barcode_code' => $this->input->post('barcode_code'),
                'latitude' => $this->input->post('latitude'),
                'longitude' => $this->input->post('longitude'),
                'accuracy_gps' => $this->input->post('accuracy_gps'),
                'gps_mock' => $this->input->post('gps_mock'),
                'gps_samples' => $this->input->post('gps_samples'),
            )
        );
        $this->output->set_content_type('application/json');
        $this->output->set_status_header($kode);
        echo json_encode($payload);
    }

    // Karyawan tidak boleh menghapus catatan absensi (milik sendiri apalagi
    // orang lain). Koreksi absensi dilakukan admin.
    public function delete()
    {
        show_error('Karyawan tidak dapat menghapus data absensi. Hubungi admin bila ada koreksi.', 403);
    }

}
