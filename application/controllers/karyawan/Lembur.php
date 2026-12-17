<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Lembur extends CI_Controller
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
        $this->load->model('Model_shift');
    }

    public function index()
    {
        $data['lembur'] = $this->Model_shift->get_lembur(array('email' => $this->session->userdata('email')));
        $data['content'] = 'view_lembur';
        $data['title'] = 'Lembur Saya';
        $this->load->view('karyawan/template', $data);
    }

    public function save()
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $email = $this->session->userdata('email');
        $tanggal = parse_tanggal_input($this->input->post('tanggal'));
        $jam_mulai = trim((string) $this->input->post('jam_mulai'));
        $jam_selesai = trim((string) $this->input->post('jam_selesai'));
        $alasan = trim((string) $this->input->post('alasan'));
        $jam_ok = function ($j) { return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $j); };
        if (!DateTime::createFromFormat('Y-m-d', $tanggal) || !$jam_ok($jam_mulai) || !$jam_ok($jam_selesai)) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Tanggal dan jam lembur wajib diisi dengan benar.</div>');
            redirect(site_url('karyawan/lembur'));
            return;
        }
        $mulai = strtotime($tanggal . ' ' . $jam_mulai);
        $selesai = strtotime($tanggal . ' ' . $jam_selesai);
        if ($selesai <= $mulai) { $selesai = strtotime('+1 day', $selesai); } // lembur lintas tengah malam
        $menit = (int) round(($selesai - $mulai) / 60);
        if ($menit <= 0 || $menit > 24 * 60) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Durasi lembur tidak valid.</div>');
            redirect(site_url('karyawan/lembur'));
            return;
        }
        $this->Model_shift->insert_lembur(array(
            'email' => $email,
            'tanggal' => $tanggal,
            'jam_mulai' => date('Y-m-d H:i:s', $mulai),
            'jam_selesai' => date('Y-m-d H:i:s', $selesai),
            'durasi_menit' => $menit,
            'jenis' => 'Pengajuan',
            'alasan' => $alasan,
            'status' => 'Pending',
            'created_at' => date('Y-m-d H:i:s'),
        ));
        $this->session->set_flashdata('message', '<div class="alert alert-success">Pengajuan lembur berhasil dikirim.</div>');
        redirect(site_url('karyawan/lembur'));
    }
}
