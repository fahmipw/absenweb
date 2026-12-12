<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Izin extends CI_Controller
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
        $this->load->model('Model_izin');
    }

    public function index()
    {
        $data['izin'] = $this->Model_izin->getdata(array('username' => $this->session->userdata('username')));
        $data['content'] = 'view_izin';
        $data['title'] = 'Izin / Cuti / Sakit';
        $this->load->view('karyawan/template', $data);
    }

    public function add()
    {
        $data['content'] = 'view_add_izin';
        $data['title'] = 'Ajukan Izin / Cuti / Sakit';
        $this->load->view('karyawan/template', $data);
    }

    public function save()
    {
        $username = $this->session->userdata('username');
        $jenis = trim($this->input->post('jenis'));
        $mulai = trim($this->input->post('tanggal_mulai'));
        $selesai = trim($this->input->post('tanggal_selesai'));
        $alasan = trim($this->input->post('alasan'));

        if (empty($jenis) || empty($mulai) || empty($selesai)) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Jenis dan tanggal wajib diisi.</div>');
            redirect(site_url('karyawan/izin/add'));
            return;
        }

        $data = array(
            'id_izin' => uniqid('IZN'),
            'username' => $username,
            'jenis' => $jenis,
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
            'alasan' => $alasan,
            'status' => 'Pending',
            'created_at' => date('Y-m-d H:i:s'),
        );
        $this->Model_izin->insertdata($data);
        $this->session->set_flashdata('message', '<div class="alert alert-success">Pengajuan berhasil dikirim.</div>');
        redirect(site_url('karyawan/izin'));
    }
}
