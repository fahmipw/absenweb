<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Izin extends CI_Controller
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
        $this->load->model('Model_izin');
    }

    public function index()
    {
        $data['izin'] = $this->Model_izin->getdata(array('email' => $this->session->userdata('email')));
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
        $email = $this->session->userdata('email');
        $jenis = trim($this->input->post('jenis'));
        $mulai = parse_tanggal_input($this->input->post('tanggal_mulai'));
        $selesai = parse_tanggal_input($this->input->post('tanggal_selesai'));
        $alasan = trim($this->input->post('alasan'));

        if (empty($jenis) || empty($mulai) || empty($selesai)) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Jenis dan tanggal wajib diisi.</div>');
            redirect(site_url('karyawan/izin/add'));
            return;
        }
        if (!in_array($jenis, array('Izin', 'Cuti', 'Sakit'), true)) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Jenis pengajuan tidak valid.</div>');
            redirect(site_url('karyawan/izin/add'));
            return;
        }
        $tgl_mulai = DateTime::createFromFormat('Y-m-d', $mulai);
        $tgl_selesai = DateTime::createFromFormat('Y-m-d', $selesai);
        if (!$tgl_mulai || !$tgl_selesai || $tgl_selesai < $tgl_mulai) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Tanggal tidak valid: tanggal selesai tidak boleh sebelum tanggal mulai.</div>');
            redirect(site_url('karyawan/izin/add'));
            return;
        }

        $data = array(
            'id_izin' => uniqid('IZN'),
            'email' => $email,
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
