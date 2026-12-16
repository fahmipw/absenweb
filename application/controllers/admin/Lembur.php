<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Lembur extends CI_Controller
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
        // Filter status diteruskan ke endpoint datatable()/export_data().
        $data['status'] = in_array($this->input->get('status'), array('Pending', 'Disetujui', 'Ditolak'), true)
            ? $this->input->get('status') : '';
        $data['content'] = 'view_lembur';
        $data['title'] = 'Data Lembur Karyawan';
        $this->load->view('admin/template', $data);
    }

    // ---------- DataTables server-side: Lembur ----------
    private function lembur_query($search, $status)
    {
        $this->db->select('lembur.*, login.nama_lengkap AS nama_karyawan, login.jabatan AS jabatan_karyawan');
        $this->db->from('lembur');
        // Inner join: baris lembur yatim (pengguna sudah dihapus) tidak tampil.
        $this->db->join('login', 'login.email = lembur.email', 'inner');
        if (in_array($status, array('Pending', 'Disetujui', 'Ditolak'), true)) {
            $this->db->where('lembur.status', $status);
        }
        dt_search(array("DATE_FORMAT(lembur.tanggal, '%d/%m/%Y')",
            'lembur.email', 'login.nama_lengkap', 'login.jabatan', 'lembur.jenis',
            "DATE_FORMAT(lembur.jam_mulai, '%d/%m/%Y %H:%i')",
            "DATE_FORMAT(lembur.jam_selesai, '%d/%m/%Y %H:%i')",
            'lembur.alasan', 'lembur.status'), $search);
    }

    private function lembur_order_map()
    {
        return array(0 => 'lembur.tanggal', 1 => 'login.nama_lengkap',
            2 => 'lembur.jenis', 3 => 'lembur.jam_mulai',
            4 => 'lembur.jam_selesai', 5 => 'lembur.durasi_menit',
            6 => 'lembur.alasan', 7 => 'lembur.status');
    }

    public function datatable()
    {
        $req = dt_request();
        $status = trim((string) $this->input->post('status'));
        $this->lembur_query('', $status);
        $total = $this->db->count_all_results();
        $this->lembur_query($req['search'], $status);
        $filtered = $this->db->count_all_results();
        $this->lembur_query($req['search'], $status);
        dt_order($this->lembur_order_map(), $req, array(array('lembur.tanggal', 'desc'), array('lembur.id', 'desc')));
        $this->db->limit($req['length'], $req['start']);
        $rows = $this->db->get()->result();

        $data = array();
        foreach ($rows as $row) {
            // Layout Aksi: [Tanggapi ▾] [Hapus]. Dropdown Tanggapi
            // (Setuju/Tolak) hanya untuk Pending; Hapus tombol terpisah
            // di kanannya, tersedia untuk semua status.
            $aksi = '<div class="aksi-pengajuan">';
            if ($row->status === 'Pending') {
                $items = '<form method="post" action="' . site_url('admin/lembur/approve/' . (int) $row->id) . '">'
                    . csrf_field_html() . '<button type="submit" class="dropdown-item aksi-setuju"><i class="fas fa-check"></i> Setuju</button></form>'
                    . '<form method="post" action="' . site_url('admin/lembur/reject/' . (int) $row->id) . '" onsubmit="return confirm(\'Tolak lembur ini?\');">'
                    . csrf_field_html() . '<button type="submit" class="dropdown-item aksi-tolak"><i class="fas fa-times"></i> Tolak</button></form>';
                $aksi .= dropdown_tanggapi($items);
            }
            $aksi .= '<form method="post" action="' . site_url('admin/lembur/delete/' . (int) $row->id) . '" onsubmit="return confirm(\'Hapus data lembur ini?\');">'
                . csrf_field_html()
                . '<button type="submit" class="btn btn-danger" title="Hapus" aria-label="Hapus"><i class="fas fa-trash"></i></button></form>'
                . '</div>';
            $data[] = array(tgl_id($row->tanggal),
                e($row->nama_karyawan) . '<br><small class="text-muted">' . e($row->jabatan_karyawan) . ' &middot; ' . e($row->email) . '</small>',
                e($row->jenis), tgl_id($row->jam_mulai, true), tgl_id($row->jam_selesai, true),
                e(format_menit($row->durasi_menit)), e($row->alasan), badge_status_pengajuan($row->status), $aksi);
        }
        dt_respond($req, $total, $filtered, $data);
    }

    public function export_data()
    {
        $req = dt_request();
        $status = trim((string) $this->input->post('status'));
        $this->lembur_query($req['search'], $status);
        dt_order($this->lembur_order_map(), $req, array(array('lembur.tanggal', 'desc'), array('lembur.id', 'desc')));
        $rows = $this->db->get()->result();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(tgl_id($row->tanggal),
                $row->nama_karyawan,
                $row->jenis, tgl_id($row->jam_mulai, true), tgl_id($row->jam_selesai, true),
                format_menit($row->durasi_menit), $row->alasan, $row->status);
        }
        dt_export_respond(array('Tanggal', 'Nama Karyawan', 'Jenis', 'Mulai', 'Selesai', 'Durasi', 'Alasan', 'Status'),
            $out, count($out) . ' catatan lembur');
    }

    public function approve($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $row = $this->Model_shift->select_lembur($id);
        if ($row && $row->status === 'Pending') {
            $this->Model_shift->update_lembur(array('status' => 'Disetujui', 'updated_at' => date('Y-m-d H:i:s')), $id);
            $this->Model_audit->log($this->session->userdata('email'), 'Approve Lembur', 'ID: ' . $id . ' User: ' . $row->email);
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
            $this->Model_audit->log($this->session->userdata('email'), 'Reject Lembur', 'ID: ' . $id . ' User: ' . $row->email);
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
