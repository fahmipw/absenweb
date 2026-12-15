<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Shift extends CI_Controller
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
        $data['shift'] = $this->Model_shift->get_shift();
        $data['content'] = 'view_shift';
        $data['title'] = 'Master Shift Kerja';
        $this->load->view('admin/template', $data);
    }

    private function validasi()
    {
        $nama = trim((string) $this->input->post('nama'));
        $mulai = trim((string) $this->input->post('jam_mulai'));
        $selesai = trim((string) $this->input->post('jam_selesai'));
        $toleransi = (int) $this->input->post('toleransi_menit');
        $aktif = $this->input->post('aktif') ? 1 : 0;
        $jam_ok = function ($j) { return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $j); };
        if ($nama === '' || !$jam_ok($mulai) || !$jam_ok($selesai) || $toleransi < 0 || $toleransi > 240) {
            return null;
        }
        if (strlen($mulai) === 5) { $mulai .= ':00'; }
        if (strlen($selesai) === 5) { $selesai .= ':00'; }
        if ($mulai === $selesai) { return null; }
        return array('nama' => $nama, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai,
                     'toleransi_menit' => $toleransi, 'aktif' => $aktif);
    }

    public function save()
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $data = $this->validasi();
        if (!$data) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Data shift tidak valid. Nama wajib diisi, jam format HH:MM, jam mulai dan selesai tidak boleh sama.</div>');
            redirect(site_url('admin/shift'));
            return;
        }
        $this->Model_shift->insert_shift($data);
        $this->Model_audit->log($this->session->userdata('email'), 'Tambah Shift', $data['nama']);
        $this->session->set_flashdata('message', '<div class="alert alert-success">Shift berhasil ditambahkan.</div>');
        redirect(site_url('admin/shift'));
    }

    public function update($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $data = $this->validasi();
        if (!$data || !$this->Model_shift->select_shift($id)) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Data shift tidak valid.</div>');
            redirect(site_url('admin/shift'));
            return;
        }
        $this->Model_shift->update_shift($data, $id);
        $this->Model_audit->log($this->session->userdata('email'), 'Ubah Shift', $data['nama']);
        $this->session->set_flashdata('message', '<div class="alert alert-success">Shift berhasil diubah.</div>');
        redirect(site_url('admin/shift'));
    }

    public function delete($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $row = $this->Model_shift->select_shift($id);
        if ($row) {
            $this->Model_shift->delete_shift($id);
            $this->Model_audit->log($this->session->userdata('email'), 'Hapus Shift', $row->nama);
            $this->session->set_flashdata('message', '<div class="alert alert-success">Shift dan jadwal yang memakainya berhasil dihapus.</div>');
        }
        redirect(site_url('admin/shift'));
    }
}
