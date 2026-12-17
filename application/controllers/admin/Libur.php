<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Libur extends CI_Controller
{
    function __construct()
    {
        parent::__construct();
        cek_wajib_ganti_password();
        $folder = ($this->session->userdata('level') == "superadmin") ? "admin" : $this->session->userdata('level');
        if (strtolower($folder) != "admin") {
            $this->session->set_flashdata('pesan', 'Anda Belum Login');
            redirect(site_url('home/login'));
            exit;
        }
        $this->load->model('Model_shift');
        $this->load->model('Model_audit');
    }

    public function index()
    {
        $tahun = isset($_GET['tahun']) && $_GET['tahun'] !== '' ? max(2000, min(2100, (int) $_GET['tahun'])) : (int) date('Y');
        $data['tahun'] = $tahun;
        $data['libur'] = $this->Model_shift->get_libur($tahun . '-01-01', $tahun . '-12-31');
        $data['content'] = 'view_hari_libur';
        $data['title'] = 'Kalender Hari Libur';
        $this->load->view('admin/template', $data);
    }

    public function save()
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $tanggal = parse_tanggal_input($this->input->post('tanggal'));
        $nama = trim((string) $this->input->post('nama'));
        if (!DateTime::createFromFormat('Y-m-d', $tanggal) || $nama === '') {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Tanggal dan nama hari libur wajib diisi dengan benar.</div>');
            redirect(site_url('admin/libur'));
            return;
        }
        $this->Model_shift->insert_libur($tanggal, $nama);
        $this->Model_audit->log($this->session->userdata('email'), 'Tambah Hari Libur', $tanggal . ' ' . $nama);
        $this->session->set_flashdata('message', '<div class="alert alert-success">Hari libur berhasil disimpan.</div>');
        redirect(site_url('admin/libur'));
    }

    public function delete($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $this->Model_shift->delete_libur($id);
        $this->session->set_flashdata('message', '<div class="alert alert-success">Hari libur berhasil dihapus.</div>');
        redirect(site_url('admin/libur'));
    }

    public function impor_nasional()
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $tahun_ini = (int) date('Y');
        $tahun = (int) $this->input->post('tahun');
        if ($tahun !== $tahun_ini && $tahun !== $tahun_ini + 1) { $tahun = $tahun_ini; }

        $daftar = $this->ambil_libur_nasional($tahun);
        if ($daftar === null) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Impor gagal: server tidak bisa menghubungi layanan data libur nasional. Periksa koneksi internet server, lalu coba lagi. Data hari libur yang ada tidak berubah.</div>');
            redirect(site_url('admin/libur?tahun=' . $tahun));
            return;
        }

        $ditambah = 0; $dilewati = 0;
        foreach ($daftar as $item) {
            if ($this->Model_shift->libur_pada($item['tanggal'])) { $dilewati++; continue; }
            $this->Model_shift->insert_libur($item['tanggal'], $item['nama']);
            $ditambah++;
        }
        $this->Model_audit->log($this->session->userdata('email'), 'Impor Libur Nasional', $tahun . ': ' . $ditambah . ' ditambah, ' . $dilewati . ' dilewati');
        $this->session->set_flashdata('message', '<div class="alert alert-success">Impor libur nasional ' . $tahun . ' selesai: <strong>' . $ditambah . ' tanggal ditambah</strong>, ' . $dilewati . ' dilewati (sudah ada).</div>');
        redirect(site_url('admin/libur?tahun=' . $tahun));
    }

    // Ambil daftar libur nasional + cuti bersama dari API publik.
    // Mengembalikan array [['tanggal'=>'Y-m-d','nama'=>'...'], ...] atau null bila gagal.
    private function ambil_libur_nasional($tahun)
    {
        // Sumber utama: dayoffapi (tanggal merah + cuti bersama, nama bahasa Indonesia)
        $json = $this->unduh_json('https://dayoffapi.vercel.app/api?year=' . $tahun);
        if (is_array($json) && !empty($json)) {
            $hasil = array();
            foreach ($json as $row) {
                if (empty($row['tanggal']) || empty($row['keterangan'])) { continue; }
                $tanggal = $this->normalisasi_tanggal($row['tanggal'], $tahun);
                if ($tanggal === null) { continue; }
                $nama = trim((string) $row['keterangan']);
                if (!empty($row['is_cuti']) && stripos($nama, 'cuti') === false) {
                    $nama = 'Cuti Bersama ' . $nama;
                }
                $hasil[$tanggal] = array('tanggal' => $tanggal, 'nama' => $nama);
            }
            if (!empty($hasil)) { return array_values($hasil); }
        }

        // Cadangan: api-harilibur (hanya tanggal merah nasional)
        $json = $this->unduh_json('https://api-harilibur.vercel.app/api?year=' . $tahun);
        if (is_array($json) && !empty($json)) {
            $hasil = array();
            foreach ($json as $row) {
                if (empty($row['is_national_holiday']) || empty($row['holiday_date']) || empty($row['holiday_name'])) { continue; }
                $tanggal = $this->normalisasi_tanggal($row['holiday_date'], $tahun);
                if ($tanggal === null) { continue; }
                $hasil[$tanggal] = array('tanggal' => $tanggal, 'nama' => trim((string) $row['holiday_name']));
            }
            if (!empty($hasil)) { return array_values($hasil); }
        }

        return null;
    }

    private function normalisasi_tanggal($tanggal, $tahun)
    {
        $dt = DateTime::createFromFormat('Y-n-j', trim((string) $tanggal));
        if (!$dt || (int) $dt->format('Y') !== (int) $tahun) { return null; }
        return $dt->format('Y-m-d');
    }

    private function unduh_json($url)
    {
        $isi = false;
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_USERAGENT => 'AbsensiQRGPS/1.5',
            ));
            $isi = curl_exec($ch);
            $kode = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);
            if ($isi === false || $kode < 200 || $kode >= 300) { return null; }
        } else {
            $ctx = stream_context_create(array('http' => array('timeout' => 15, 'ignore_errors' => true, 'header' => "User-Agent: AbsensiQRGPS/1.5
")));
            $isi = @file_get_contents($url, false, $ctx);
            if ($isi === false) { return null; }
        }
        $data = json_decode($isi, true);
        return is_array($data) ? $data : null;
    }
}
