<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Jadwal extends CI_Controller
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
        $this->load->model('Model_shift');
        $this->load->model('model_login');
        $this->load->model('Model_audit');
    }

    private function karyawan()
    {
        $semua = $this->model_login->getdata();
        return array_values(array_filter($semua, function ($u) {
            return !in_array(strtolower((string) $u->level), array('admin', 'superadmin'), true);
        }));
    }

    public function index()
    {
        $bulan = isset($_GET['bulan']) && $_GET['bulan'] !== '' ? max(1, min(12, (int) $_GET['bulan'])) : (int) date('m');
        $tahun = isset($_GET['tahun']) && $_GET['tahun'] !== '' ? max(2000, min(2100, (int) $_GET['tahun'])) : (int) date('Y');
        $awal = sprintf('%04d-%02d-01', $tahun, $bulan);
        $akhir = date('Y-m-t', strtotime($awal));
        $data['bulan'] = $bulan;
        $data['tahun'] = $tahun;
        $data['karyawan'] = $this->karyawan();
        $data['shift'] = $this->Model_shift->get_shift(true);
        $data['jadwal'] = $this->Model_shift->get_jadwal_bulan($awal, $akhir);
        $data['tukar'] = $this->Model_shift->get_tukar();
        $data['content'] = 'view_jadwal';
        $data['title'] = 'Jadwal Shift Karyawan';
        $this->load->view('admin/template', $data);
    }

    // Penetapan massal: karyawan terpilih x rentang tanggal x satu shift.
    // Opsi lewati akhir pekan & hari libur agar roster rapi.
    public function save()
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $usernames = $this->input->post('usernames');
        $shift_id = (int) $this->input->post('shift_id');
        $mulai = trim((string) $this->input->post('tanggal_mulai'));
        $selesai = trim((string) $this->input->post('tanggal_selesai'));
        $lewati_libur = (bool) $this->input->post('lewati_libur');

        $valid_user = array();
        foreach ($this->karyawan() as $u) { $valid_user[$u->username] = true; }
        $tgl_mulai = DateTime::createFromFormat('Y-m-d', $mulai);
        $tgl_selesai = DateTime::createFromFormat('Y-m-d', $selesai);
        if (!is_array($usernames) || empty($usernames) || !$this->Model_shift->select_shift($shift_id)
            || !$tgl_mulai || !$tgl_selesai || $tgl_selesai < $tgl_mulai
            || $tgl_mulai->diff($tgl_selesai)->days > 92) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Data jadwal tidak valid. Pilih karyawan, shift, dan rentang tanggal maksimal 92 hari.</div>');
            redirect(site_url('admin/jadwal'));
            return;
        }
        $jumlah = 0;
        for ($d = $mulai; $d <= $selesai; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
            if ($lewati_libur && ((int) date('N', strtotime($d)) >= 6 || $this->Model_shift->libur_pada($d))) {
                continue;
            }
            foreach ($usernames as $username) {
                if (!isset($valid_user[$username])) { continue; }
                $this->Model_shift->set_jadwal($username, $d, $shift_id);
                $jumlah++;
            }
        }
        $this->Model_audit->log($this->session->userdata('username'), 'Tetapkan Jadwal', $jumlah . ' jadwal, shift ID ' . $shift_id . ', ' . $mulai . ' s/d ' . $selesai);
        $this->session->set_flashdata('message', '<div class="alert alert-success">' . $jumlah . ' jadwal berhasil ditetapkan.</div>');
        redirect(site_url('admin/jadwal'));
    }

    // Hapus massal: karyawan terpilih x rentang tanggal, opsional hanya
    // Sabtu/Minggu & hari libur (membatalkan jadwal akhir pekan).
    public function delete_massal()
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $usernames = $this->input->post('usernames');
        $mulai = trim((string) $this->input->post('tanggal_mulai'));
        $selesai = trim((string) $this->input->post('tanggal_selesai'));
        $hanya_libur = (bool) $this->input->post('hanya_libur');

        $valid_user = array();
        foreach ($this->karyawan() as $u) { $valid_user[$u->username] = true; }
        $dipilih = array();
        if (is_array($usernames)) {
            foreach ($usernames as $username) {
                if (isset($valid_user[$username])) { $dipilih[] = $username; }
            }
        }
        $tgl_mulai = DateTime::createFromFormat('Y-m-d', $mulai);
        $tgl_selesai = DateTime::createFromFormat('Y-m-d', $selesai);
        if (empty($dipilih) || !$tgl_mulai || !$tgl_selesai || $tgl_selesai < $tgl_mulai
            || $tgl_mulai->diff($tgl_selesai)->days > 366) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Data hapus jadwal tidak valid. Pilih karyawan dan rentang tanggal maksimal 366 hari.</div>');
            redirect(site_url('admin/jadwal'));
            return;
        }
        $jumlah = $this->Model_shift->delete_jadwal_massal($dipilih, $mulai, $selesai, $hanya_libur);
        $this->Model_audit->log($this->session->userdata('username'), 'Hapus Jadwal Massal', $jumlah . ' jadwal, ' . count($dipilih) . ' karyawan, ' . $mulai . ' s/d ' . $selesai . ($hanya_libur ? ', hanya akhir pekan/libur' : ''));
        $this->session->set_flashdata('message', '<div class="alert alert-success">' . $jumlah . ' jadwal berhasil dihapus.</div>');
        redirect(site_url('admin/jadwal'));
    }

    public function delete($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $this->Model_shift->delete_jadwal($id);
        $this->session->set_flashdata('message', '<div class="alert alert-success">Jadwal berhasil dihapus.</div>');
        redirect(site_url('admin/jadwal'));
    }

    public function approve_tukar($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $row = $this->Model_shift->select_tukar($id);
        if ($row && $row->status === 'Pending') {
            $this->Model_shift->set_jadwal($row->username, $row->tanggal, $row->shift_id_baru);
            $this->Model_shift->update_tukar(array('status' => 'Disetujui', 'updated_at' => date('Y-m-d H:i:s')), $id);
            $this->Model_audit->log($this->session->userdata('username'), 'Approve Tukar Shift', 'ID: ' . $id . ' User: ' . $row->username);
            $this->session->set_flashdata('message', '<div class="alert alert-success">Tukar shift disetujui, jadwal karyawan diperbarui.</div>');
        }
        redirect(site_url('admin/jadwal'));
    }

    public function reject_tukar($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $row = $this->Model_shift->select_tukar($id);
        if ($row && $row->status === 'Pending') {
            $this->Model_shift->update_tukar(array('status' => 'Ditolak', 'updated_at' => date('Y-m-d H:i:s')), $id);
            $this->Model_audit->log($this->session->userdata('username'), 'Reject Tukar Shift', 'ID: ' . $id . ' User: ' . $row->username);
            $this->session->set_flashdata('message', '<div class="alert alert-warning">Tukar shift ditolak.</div>');
        }
        redirect(site_url('admin/jadwal'));
    }
}
