<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Jadwal extends CI_Controller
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
        $this->load->model('Model_shift');
    }

    public function index()
    {
        $bulan = isset($_GET['bulan']) && $_GET['bulan'] !== '' ? max(1, min(12, (int) $_GET['bulan'])) : (int) date('m');
        $tahun = isset($_GET['tahun']) && $_GET['tahun'] !== '' ? max(2000, min(2100, (int) $_GET['tahun'])) : (int) date('Y');
        $awal = sprintf('%04d-%02d-01', $tahun, $bulan);
        $akhir = date('Y-m-t', strtotime($awal));
        $email = $this->session->userdata('email');
        $jadwal = array();
        foreach ($this->Model_shift->get_jadwal_bulan($awal, $akhir, $email) as $row) {
            $jadwal[$row->tanggal] = $row;
        }
        $libur = array();
        foreach ($this->Model_shift->get_libur($awal, $akhir) as $row) {
            $libur[$row->tanggal] = $row->nama;
        }
        $data['bulan'] = $bulan;
        $data['tahun'] = $tahun;
        $data['awal'] = $awal;
        $data['akhir'] = $akhir;
        $data['jadwal'] = $jadwal;
        $data['libur'] = $libur;
        $data['content'] = 'view_jadwal';
        $data['title'] = 'Jadwal Shift Saya';
        $this->load->view('karyawan/template', $data);
    }
}
