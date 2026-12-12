<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Absen extends CI_Controller
{

    function __construct()
    {
        parent::__construct();
        $folder = ($this->session->userdata('level') == "superadmin") ? "admin" : $this->session->userdata('level');
        if (strtolower($folder) != "admin") {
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
        $data['tabelabsen'] = $this->model_absen->getdata();
        $data['content'] = 'view_absen';
        $data['title'] = 'Data Absen Karyawan';
        $this->load->view('admin/template', $data);
    }

    public function rekap()
    {
        $data['bulan'] = isset($_GET['bulan']) && $_GET['bulan'] !== '' ? (int) $_GET['bulan'] : (int) date('m');
        $data['tahun'] = isset($_GET['tahun']) && $_GET['tahun'] !== '' ? (int) $_GET['tahun'] : (int) date('Y');
        $data['bulan'] = max(1, min(12, $data['bulan']));
        $data['tahun'] = max(2000, min(2100, $data['tahun']));
        $data['username'] = isset($_GET['username']) ? trim($_GET['username']) : '';
        $this->load->model('model_login');
        // Rekap hanya untuk karyawan; akun admin/superadmin tidak dihitung.
        $semua = $this->model_login->getdata();
        $data['tabellogin'] = array_values(array_filter($semua, function ($u) {
            return !in_array(strtolower((string) $u->level), array('admin', 'superadmin'), true);
        }));
        $dipilih = $data['tabellogin'];
        if ($data['username'] !== '') {
            $dipilih = array_values(array_filter($dipilih, function ($u) use ($data) {
                return $u->username === $data['username'];
            }));
        }
        $rekap = rekap_absensi_bulan($dipilih, $data['bulan'], $data['tahun']);
        $data['rekap_rows'] = $rekap['rows'];
        $data['rekap_ringkasan'] = $rekap['ringkasan'];
        $data['content'] = 'view_rekap_absen';
        $data['title'] = 'Rekap Laporan Absensi Karyawan';
        $this->load->view('admin/template', $data);
    }

    public function laporan()
    {
        $this->rekap();
    }

    public function save()
    {
        $username = $this->session->userdata('username');
        $checkinout = trim($this->input->post('checkinout'));
        $keterangan = trim($this->input->post('keterangan'));
        $barcode_code = strtoupper(trim($this->input->post('barcode_code')));

        $this->load->model('model_absen');
        $this->model_absen->ensure_absen_columns();

        if (!in_array($checkinout, array('In', 'Out'), true)) {
            $this->session->set_flashdata('message', '<script>Swal.fire("Error", "Pilihan absen tidak valid. Pilih Check In atau Check Out!", "error");</script>');
            redirect(site_url('admin/absen'));
            return;
        }
        // Pasangan Check In/Out: Check Out dini hari nyambung ke Check In
        // shift malam sebelumnya (maks 36 jam).
        $this->db->where('username', $username);
        $this->db->where('waktu >=', date('Y-m-d H:i:s', time() - 36 * 3600));
        $this->db->order_by('waktu', 'asc');
        $in_terbuka = null;
        foreach ($this->db->get('absen')->result() as $row) {
            if ($row->checkinout === 'In') { $in_terbuka = $row; }
            elseif ($row->checkinout === 'Out') { $in_terbuka = null; }
        }
        if ($checkinout === 'Out' && !$in_terbuka) {
            $this->session->set_flashdata('message', '<script>Swal.fire("Error", "Belum ada Check In, jadi belum bisa Check Out.", "error");</script>');
            redirect(site_url('admin/absen'));
            return;
        }
        if ($checkinout === 'In' && $in_terbuka) {
            $this->session->set_flashdata('message', '<script>Swal.fire("Error", "Anda sudah Check In dan belum Check Out.", "error");</script>');
            redirect(site_url('admin/absen'));
            return;
        }

        if (empty($barcode_code) || !$this->is_valid_barcode($barcode_code)) {
            $this->session->set_flashdata('message', '<script>Swal.fire("Gagal", "Kode QR tidak valid", "error");</script>');
            redirect(site_url('admin/absen'));
            return;
        }

        $data = array(
            'id_absen' => uniqid(),
            'username' => $username,
            'waktu' => date('Y-m-d H:i:s'),
            'checkinout' => $checkinout,
            'keterangan' => $keterangan,
            'barcode_code' => $barcode_code,
            'status_absen' => 'Valid Barcode',
        );

        if ($checkinout === 'In') {
            $checkexisting = $this->model_absen->countdataby([
                'username' => $username,
                'DATE(waktu)' => date('Y-m-d'),
                'checkinout' => 'In',
            ]);
            if ($checkexisting > 0) {
                $this->session->set_flashdata('message', '<script>Swal.fire("Error", "Anda sudah Check In hari ini", "error");</script>');
                redirect(site_url('admin/absen'));
                return;
            }
        }

        $this->model_absen->insertdata($data);
        $this->session->set_flashdata('message', '<script>Swal.fire("Berhasil", "Absen berhasil tercatat", "success");</script>');
        redirect(site_url('admin/absen'));
    }

    public function delete()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405);
            return;
        }
        $id = $this->uri->segment(4);
        $this->load->model('model_absen');
        $this->model_absen->deletedata($id);

        $this->session->set_flashdata('message', '<script>Swal.fire("Berhasil", "Data berhasil dihapus", "success");</script>');
        redirect(site_url('admin/absen'));
    }

    private function get_daily_barcode_code()
    {
        $secret = $this->config->item('absensi_barcode_secret', 'absensi');
        if (empty($secret)) {
            $secret = 'GANTI-DENGAN-SECRET-ACAK-ANDA';
        }

        $hash = hash('sha256', $secret . date('Y-m-d'));
        return strtoupper(substr($hash, 0, 8));
    }

    private function is_valid_barcode($code)
    {
        return strtoupper(trim($code)) === $this->get_daily_barcode_code();
    }
}
