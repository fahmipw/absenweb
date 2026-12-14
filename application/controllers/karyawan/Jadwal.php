<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Jadwal extends CI_Controller
{
    function __construct()
    {
        parent::__construct();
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
        $username = $this->session->userdata('username');
        $jadwal = array();
        foreach ($this->Model_shift->get_jadwal_bulan($awal, $akhir, $username) as $row) {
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
        $data['shift'] = $this->Model_shift->get_shift(true);
        $data['tukar'] = $this->Model_shift->get_tukar(array('tukar_shift.username' => $username));
        $data['content'] = 'view_jadwal';
        $data['title'] = 'Jadwal Shift Saya';
        $this->load->view('karyawan/template', $data);
    }

    // Pengajuan tukar/ganti shift pada satu tanggal, disetujui admin.
    public function tukar()
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $username = $this->session->userdata('username');
        $tanggal = trim((string) $this->input->post('tanggal'));
        $shift_id = (int) $this->input->post('shift_id_baru');
        $alasan = trim((string) $this->input->post('alasan'));
        if (!DateTime::createFromFormat('Y-m-d', $tanggal) || !$this->Model_shift->select_shift($shift_id)) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Tanggal dan shift tujuan wajib dipilih dengan benar.</div>');
            redirect(site_url('karyawan/jadwal'));
            return;
        }
        $this->Model_shift->insert_tukar(array(
            'username' => $username,
            'tanggal' => $tanggal,
            'shift_id_baru' => $shift_id,
            'alasan' => $alasan,
            'status' => 'Pending',
            'created_at' => date('Y-m-d H:i:s'),
        ));
        $this->session->set_flashdata('message', '<div class="alert alert-success">Pengajuan tukar shift berhasil dikirim.</div>');
        redirect(site_url('karyawan/jadwal'));
    }

    // Edit pengajuan sendiri yang masih Pending.
    public function edit_tukar($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $username = $this->session->userdata('username');
        $row = $this->Model_shift->select_tukar($id);
        $tanggal = trim((string) $this->input->post('tanggal'));
        $shift_id = (int) $this->input->post('shift_id_baru');
        $alasan = trim((string) $this->input->post('alasan'));
        if (!$row || $row->username !== $username || $row->status !== 'Pending'
            || !DateTime::createFromFormat('Y-m-d', $tanggal)
            || !$this->Model_shift->select_shift($shift_id)) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Pengajuan tidak bisa diubah. Hanya pengajuan sendiri yang masih Pending yang bisa diedit.</div>');
            redirect(site_url('karyawan/jadwal'));
            return;
        }
        $this->Model_shift->update_tukar(array(
            'tanggal' => $tanggal,
            'shift_id_baru' => $shift_id,
            'alasan' => $alasan,
            'updated_at' => date('Y-m-d H:i:s'),
        ), $id);
        $this->session->set_flashdata('message', '<div class="alert alert-success">Pengajuan tukar shift berhasil diubah.</div>');
        redirect(site_url('karyawan/jadwal'));
    }

    // Hapus pengajuan sendiri yang masih Pending.
    public function delete_tukar($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $username = $this->session->userdata('username');
        $row = $this->Model_shift->select_tukar($id);
        if (!$row || $row->username !== $username || $row->status !== 'Pending') {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Pengajuan tidak bisa dihapus. Hanya pengajuan sendiri yang masih Pending yang bisa dihapus.</div>');
            redirect(site_url('karyawan/jadwal'));
            return;
        }
        $this->Model_shift->delete_tukar($id);
        $this->session->set_flashdata('message', '<div class="alert alert-success">Pengajuan tukar shift berhasil dihapus.</div>');
        redirect(site_url('karyawan/jadwal'));
    }
}
