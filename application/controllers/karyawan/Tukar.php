<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Pengajuan Tukar Shift karyawan: menu tersendiri di grup
// Jadwal & Pengajuan, terpisah dari Jadwal Shift.
class Tukar extends CI_Controller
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
        $email = $this->session->userdata('email');
        $data['shift'] = $this->Model_shift->get_shift(true);
        $data['tukar'] = $this->Model_shift->get_tukar(array('tukar_shift.email' => $email));
        $data['content'] = 'view_tukar_shift';
        $data['title'] = 'Pengajuan Tukar Shift';
        $this->load->view('karyawan/template', $data);
    }

    // Pengajuan tukar/ganti shift pada satu tanggal, disetujui admin.
    public function save()
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $email = $this->session->userdata('email');
        $tanggal = parse_tanggal_input($this->input->post('tanggal'));
        $shift_id = (int) $this->input->post('shift_id_baru');
        $alasan = trim((string) $this->input->post('alasan'));
        if (!DateTime::createFromFormat('Y-m-d', $tanggal) || !$this->Model_shift->select_shift($shift_id)) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Tanggal dan shift tujuan wajib dipilih dengan benar.</div>');
            redirect(site_url('karyawan/tukar'));
            return;
        }
        $this->Model_shift->insert_tukar(array(
            'email' => $email,
            'tanggal' => $tanggal,
            'shift_id_baru' => $shift_id,
            'alasan' => $alasan,
            'status' => 'Pending',
            'created_at' => date('Y-m-d H:i:s'),
        ));
        $this->session->set_flashdata('message', '<div class="alert alert-success">Pengajuan tukar shift berhasil dikirim.</div>');
        redirect(site_url('karyawan/tukar'));
    }

    // Edit pengajuan sendiri yang masih Pending.
    public function edit($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $email = $this->session->userdata('email');
        $row = $this->Model_shift->select_tukar($id);
        $tanggal = parse_tanggal_input($this->input->post('tanggal'));
        $shift_id = (int) $this->input->post('shift_id_baru');
        $alasan = trim((string) $this->input->post('alasan'));
        if (!$row || $row->email !== $email || $row->status !== 'Pending'
            || !DateTime::createFromFormat('Y-m-d', $tanggal)
            || !$this->Model_shift->select_shift($shift_id)) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Pengajuan tidak bisa diubah. Hanya pengajuan sendiri yang masih Pending yang bisa diedit.</div>');
            redirect(site_url('karyawan/tukar'));
            return;
        }
        $this->Model_shift->update_tukar(array(
            'tanggal' => $tanggal,
            'shift_id_baru' => $shift_id,
            'alasan' => $alasan,
            'updated_at' => date('Y-m-d H:i:s'),
        ), $id);
        $this->session->set_flashdata('message', '<div class="alert alert-success">Pengajuan tukar shift berhasil diubah.</div>');
        redirect(site_url('karyawan/tukar'));
    }

    // Hapus pengajuan sendiri yang masih Pending.
    public function delete($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $email = $this->session->userdata('email');
        $row = $this->Model_shift->select_tukar($id);
        if (!$row || $row->email !== $email || $row->status !== 'Pending') {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Pengajuan tidak bisa dihapus. Hanya pengajuan sendiri yang masih Pending yang bisa dihapus.</div>');
            redirect(site_url('karyawan/tukar'));
            return;
        }
        $this->Model_shift->delete_tukar($id);
        $this->session->set_flashdata('message', '<div class="alert alert-success">Pengajuan tukar shift berhasil dihapus.</div>');
        redirect(site_url('karyawan/tukar'));
    }
}
