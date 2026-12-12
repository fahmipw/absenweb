<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Libur extends CI_Controller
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
        $tanggal = trim((string) $this->input->post('tanggal'));
        $nama = trim((string) $this->input->post('nama'));
        if (!DateTime::createFromFormat('Y-m-d', $tanggal) || $nama === '') {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Tanggal dan nama hari libur wajib diisi dengan benar.</div>');
            redirect(site_url('admin/libur'));
            return;
        }
        $this->Model_shift->insert_libur($tanggal, $nama);
        $this->Model_audit->log($this->session->userdata('username'), 'Tambah Hari Libur', $tanggal . ' ' . $nama);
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
}
