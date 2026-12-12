<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Lembur extends CI_Controller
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
        $status = $this->input->get('status');
        $filter = array();
        if (in_array($status, array('Pending', 'Disetujui', 'Ditolak'), true)) {
            $filter['status'] = $status;
        }
        $data['lembur'] = $this->Model_shift->get_lembur($filter);
        $data['content'] = 'view_lembur';
        $data['title'] = 'Data Lembur Karyawan';
        $this->load->view('admin/template', $data);
    }

    public function approve($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $row = $this->Model_shift->select_lembur($id);
        if ($row && $row->status === 'Pending') {
            $this->Model_shift->update_lembur(array('status' => 'Disetujui', 'updated_at' => date('Y-m-d H:i:s')), $id);
            $this->Model_audit->log($this->session->userdata('username'), 'Approve Lembur', 'ID: ' . $id . ' User: ' . $row->username);
            $this->session->set_flashdata('message', '<div class="alert alert-success">Lembur disetujui.</div>');
        }
        redirect(site_url('admin/lembur'));
    }

    public function reject($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $row = $this->Model_shift->select_lembur($id);
        if ($row && $row->status === 'Pending') {
            $this->Model_shift->update_lembur(array('status' => 'Ditolak', 'updated_at' => date('Y-m-d H:i:s')), $id);
            $this->Model_audit->log($this->session->userdata('username'), 'Reject Lembur', 'ID: ' . $id . ' User: ' . $row->username);
            $this->session->set_flashdata('message', '<div class="alert alert-warning">Lembur ditolak.</div>');
        }
        redirect(site_url('admin/lembur'));
    }

    public function delete($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $this->Model_shift->delete_lembur($id);
        $this->session->set_flashdata('message', '<div class="alert alert-success">Data lembur berhasil dihapus.</div>');
        redirect(site_url('admin/lembur'));
    }
}
