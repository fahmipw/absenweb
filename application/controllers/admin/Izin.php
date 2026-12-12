<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Izin extends CI_Controller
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
        $this->load->model('Model_izin');
        $this->load->model('Model_audit');
    }

    public function index()
    {
        $status = $this->input->get('status');
        $filter = array();
        if (!empty($status)) {
            $filter['status'] = $status;
        }
        $data['izin'] = $this->Model_izin->getdata($filter);
        $data['content'] = 'view_izin';
        $data['title'] = 'Data Izin / Cuti / Sakit';
        $this->load->view('admin/template', $data);
    }

    public function approve($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405);
            return;
        }
        $row = $this->Model_izin->selectdata($id);
        if ($row) {
            $this->Model_izin->updatedata(array('status' => 'Disetujui', 'updated_at' => date('Y-m-d H:i:s')), $id);
            $this->Model_audit->log($this->session->userdata('username'), 'Approve Izin', 'ID: ' . $id . ' User: ' . $row->username);
            $this->session->set_flashdata('message', '<div class="alert alert-success">Pengajuan disetujui.</div>');
        }
        redirect(site_url('admin/izin'));
    }

    public function reject($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405);
            return;
        }
        $row = $this->Model_izin->selectdata($id);
        if ($row) {
            $this->Model_izin->updatedata(array('status' => 'Ditolak', 'updated_at' => date('Y-m-d H:i:s')), $id);
            $this->Model_audit->log($this->session->userdata('username'), 'Reject Izin', 'ID: ' . $id . ' User: ' . $row->username);
            $this->session->set_flashdata('message', '<div class="alert alert-warning">Pengajuan ditolak.</div>');
        }
        redirect(site_url('admin/izin'));
    }
}
