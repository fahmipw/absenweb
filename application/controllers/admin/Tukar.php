<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Pengajuan Tukar Shift: menu tersendiri di grup Pengajuan,
// terpisah dari Jadwal Karyawan.
class Tukar extends CI_Controller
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
        $data['shift'] = $this->Model_shift->get_shift(true);
        $data['tukar'] = $this->Model_shift->get_tukar();
        $data['content'] = 'view_tukar_shift';
        $data['title'] = 'Pengajuan Tukar Shift';
        $this->load->view('admin/template', $data);
    }

    public function approve($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $row = $this->Model_shift->select_tukar($id);
        if ($row && $row->status === 'Pending') {
            $jadwal_lama = $this->Model_shift->jadwal_pada($row->email, $row->tanggal);
            $this->Model_shift->set_jadwal($row->email, $row->tanggal, $row->shift_id_baru);
            $this->Model_shift->update_tukar(array('status' => 'Disetujui', 'shift_id_lama' => $jadwal_lama ? (int) $jadwal_lama->shift_id : null, 'updated_at' => date('Y-m-d H:i:s')), $id);
            $this->Model_audit->log($this->session->userdata('email'), 'Approve Tukar Shift', 'ID: ' . $id . ' User: ' . $row->email);
            $this->session->set_flashdata('message', '<div class="alert alert-success">Tukar shift disetujui, jadwal karyawan diperbarui.</div>');
        }
        redirect(site_url('admin/tukar'));
    }

    public function reject($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $row = $this->Model_shift->select_tukar($id);
        if ($row && $row->status === 'Pending') {
            $this->Model_shift->update_tukar(array('status' => 'Ditolak', 'updated_at' => date('Y-m-d H:i:s')), $id);
            $this->Model_audit->log($this->session->userdata('email'), 'Reject Tukar Shift', 'ID: ' . $id . ' User: ' . $row->email);
            $this->session->set_flashdata('message', '<div class="alert alert-warning">Tukar shift ditolak.</div>');
        }
        redirect(site_url('admin/tukar'));
    }

    // Kembalikan jadwal ke shift asal bila pengajuan yang sudah
    // disetujui diubah statusnya/dihapus.
    private function kembalikan_jadwal_tukar($row)
    {
        if ($row->status !== 'Disetujui') { return; }
        if (!empty($row->shift_id_lama)) {
            $this->Model_shift->set_jadwal($row->email, $row->tanggal, (int) $row->shift_id_lama);
        } else {
            $jadwal = $this->Model_shift->jadwal_pada($row->email, $row->tanggal);
            if ($jadwal && (int) $jadwal->shift_id === (int) $row->shift_id_baru) {
                $this->Model_shift->delete_jadwal_user_tgl($row->email, $row->tanggal);
            }
        }
    }

    // Edit pengajuan tukar shift: tanggal, shift tujuan, alasan, status.
    // Status Disetujui menerapkan jadwal baru; mengubah dari Disetujui
    // mengembalikan jadwal asal.
    public function edit($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $row = $this->Model_shift->select_tukar($id);
        $tanggal = parse_tanggal_input($this->input->post('tanggal'));
        $shift_id = (int) $this->input->post('shift_id_baru');
        $alasan = trim((string) $this->input->post('alasan'));
        $status = (string) $this->input->post('status');
        if (!$row || !DateTime::createFromFormat('Y-m-d', $tanggal)
            || !$this->Model_shift->select_shift($shift_id)
            || !in_array($status, array('Pending', 'Disetujui', 'Ditolak'), true)) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Data pengajuan tukar shift tidak valid.</div>');
            redirect(site_url('admin/tukar'));
            return;
        }
        $this->kembalikan_jadwal_tukar($row);
        $shift_id_lama = null;
        if ($status === 'Disetujui') {
            $jadwal_lama = $this->Model_shift->jadwal_pada($row->email, $tanggal);
            $shift_id_lama = $jadwal_lama ? (int) $jadwal_lama->shift_id : null;
            $this->Model_shift->set_jadwal($row->email, $tanggal, $shift_id);
        }
        $this->Model_shift->update_tukar(array(
            'tanggal' => $tanggal,
            'shift_id_baru' => $shift_id,
            'shift_id_lama' => $shift_id_lama,
            'alasan' => $alasan,
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ), $id);
        $this->Model_audit->log($this->session->userdata('email'), 'Edit Tukar Shift', 'ID: ' . $id . ' User: ' . $row->email . ' Status: ' . $status);
        $this->session->set_flashdata('message', '<div class="alert alert-success">Pengajuan tukar shift berhasil diubah.</div>');
        redirect(site_url('admin/tukar'));
    }

    public function delete($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $row = $this->Model_shift->select_tukar($id);
        if ($row) {
            $this->kembalikan_jadwal_tukar($row);
            $this->Model_shift->delete_tukar($id);
            $this->Model_audit->log($this->session->userdata('email'), 'Hapus Tukar Shift', 'ID: ' . $id . ' User: ' . $row->email);
            $this->session->set_flashdata('message', '<div class="alert alert-success">Pengajuan tukar shift berhasil dihapus.</div>');
        }
        redirect(site_url('admin/tukar'));
    }
}
