<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Izin extends CI_Controller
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
        $this->load->model('Model_izin');
        $this->load->model('Model_audit');
    }

    public function index()
    {
        // Filter status diteruskan ke endpoint datatable()/export_data().
        $data['status'] = in_array($this->input->get('status'), array('Pending', 'Disetujui', 'Ditolak'), true)
            ? $this->input->get('status') : '';
        $data['content'] = 'view_izin';
        $data['title'] = 'Data Izin / Cuti / Sakit';
        $this->load->view('admin/template', $data);
    }

    // ---------- DataTables server-side: Izin/Cuti/Sakit ----------
    private function izin_query($search, $status)
    {
        $this->db->select('pengajuan_izin.*, login.nama_lengkap AS nama_karyawan, login.jabatan AS jabatan_karyawan');
        $this->db->from('pengajuan_izin');
        // Inner join: baris izin yatim (pengguna sudah dihapus) tidak tampil.
        $this->db->join('login', 'login.email = pengajuan_izin.email', 'inner');
        if (in_array($status, array('Pending', 'Disetujui', 'Ditolak'), true)) {
            $this->db->where('pengajuan_izin.status', $status);
        }
        dt_search(array('pengajuan_izin.email', 'login.nama_lengkap', 'login.jabatan',
            'pengajuan_izin.jenis',
            "DATE_FORMAT(pengajuan_izin.tanggal_mulai, '%d/%m/%Y')",
            "DATE_FORMAT(pengajuan_izin.tanggal_selesai, '%d/%m/%Y')",
            'pengajuan_izin.alasan', 'pengajuan_izin.status'), $search);
    }

    private function izin_order_map()
    {
        return array(1 => 'login.nama_lengkap', 2 => 'pengajuan_izin.jenis',
            3 => 'pengajuan_izin.tanggal_mulai', 4 => 'pengajuan_izin.alasan',
            5 => 'pengajuan_izin.status');
    }

    public function datatable()
    {
        $req = dt_request();
        $status = trim((string) $this->input->post('status'));
        $this->izin_query('', $status);
        $total = $this->db->count_all_results();
        $this->izin_query($req['search'], $status);
        $filtered = $this->db->count_all_results();
        $this->izin_query($req['search'], $status);
        dt_order($this->izin_order_map(), $req, array(array('pengajuan_izin.created_at', 'desc')));
        $this->db->limit($req['length'], $req['start']);
        $rows = $this->db->get()->result();

        $data = array();
        foreach ($rows as $i => $row) {
            // Layout Aksi: [Tanggapi ▾] [Edit] [Hapus]. Dropdown Tanggapi
            // (Setuju/Tolak) hanya untuk Pending; Edit/Hapus tombol
            // terpisah di kanannya, tersedia untuk semua status.
            $aksi = '<div class="aksi-pengajuan">';
            if ($row->status == 'Pending') {
                $items = '<form method="post" action="' . site_url('admin/izin/approve/' . urlencode($row->id_izin)) . '">'
                    . csrf_field_html() . '<button type="submit" class="dropdown-item aksi-setuju"><i class="fas fa-check"></i> Setuju</button></form>'
                    . '<form method="post" action="' . site_url('admin/izin/reject/' . urlencode($row->id_izin)) . '" onsubmit="return confirm(\'Tolak pengajuan ini?\');">'
                    . csrf_field_html() . '<button type="submit" class="dropdown-item aksi-tolak"><i class="fas fa-times"></i> Tolak</button></form>';
                $aksi .= dropdown_tanggapi($items);
            }
            $attr = function ($nilai) { return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8'); };
            $aksi .= '<button type="button" class="btn btn-warning btn-edit-izin" title="Edit" aria-label="Edit"'
                . ' data-id="' . $attr($row->id_izin) . '"'
                . ' data-karyawan="' . $attr($row->nama_karyawan . ' — ' . $row->jabatan_karyawan . ' (' . $row->email . ')') . '"'
                . ' data-jenis="' . $attr($row->jenis) . '"'
                . ' data-mulai="' . $attr($row->tanggal_mulai) . '"'
                . ' data-selesai="' . $attr($row->tanggal_selesai) . '"'
                . ' data-alasan="' . $attr($row->alasan) . '"'
                . ' data-status="' . $attr($row->status) . '"><i class="fas fa-pen"></i></button>'
                . '<form method="post" action="' . site_url('admin/izin/delete/' . urlencode($row->id_izin)) . '" onsubmit="return confirm(\'Hapus pengajuan izin/cuti/sakit ini?\');">'
                . csrf_field_html() . '<button type="submit" class="btn btn-danger" title="Hapus" aria-label="Hapus"><i class="fas fa-trash"></i></button></form>'
                . '</div>';
            $data[] = array($req['start'] + $i + 1, e($row->nama_karyawan) . '<br><small class="text-muted">' . e($row->jabatan_karyawan) . ' &middot; ' . e($row->email) . '</small>', e($row->jenis),
                tgl_id($row->tanggal_mulai) . ' s/d ' . tgl_id($row->tanggal_selesai),
                e($row->alasan), badge_status_pengajuan($row->status),
                $aksi);
        }
        dt_respond($req, $total, $filtered, $data);
    }

    public function export_data()
    {
        $req = dt_request();
        $status = trim((string) $this->input->post('status'));
        $this->izin_query($req['search'], $status);
        dt_order($this->izin_order_map(), $req, array(array('pengajuan_izin.created_at', 'desc')));
        $rows = $this->db->get()->result();
        $out = array();
        foreach ($rows as $i => $row) {
            $out[] = array($i + 1, $row->nama_karyawan, $row->jenis,
                tgl_id($row->tanggal_mulai) . ' s/d ' . tgl_id($row->tanggal_selesai),
                $row->alasan, $row->status);
        }
        dt_export_respond(array('No', 'Nama Karyawan', 'Jenis', 'Tanggal', 'Alasan', 'Status'),
            $out, count($out) . ' pengajuan');
    }

    public function approve($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405);
            return;
        }
        $row = $this->Model_izin->selectdata($id);
        if ($row && $row->status === 'Pending') {
            $this->Model_izin->updatedata(array('status' => 'Disetujui', 'updated_at' => date('Y-m-d H:i:s')), $id);
            $this->Model_audit->log($this->session->userdata('email'), 'Approve Izin', 'ID: ' . $id . ' User: ' . $row->email);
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
        if ($row && $row->status === 'Pending') {
            $this->Model_izin->updatedata(array('status' => 'Ditolak', 'updated_at' => date('Y-m-d H:i:s')), $id);
            $this->Model_audit->log($this->session->userdata('email'), 'Reject Izin', 'ID: ' . $id . ' User: ' . $row->email);
            $this->session->set_flashdata('message', '<div class="alert alert-warning">Pengajuan ditolak.</div>');
        }
        redirect(site_url('admin/izin'));
    }

    // Edit pengajuan izin/cuti/sakit: jenis, tanggal, alasan, status.
    // Berlaku untuk semua status; rekap membaca status Disetujui secara
    // langsung, jadi perubahan status/tanggal otomatis ikut di rekap.
    public function edit($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405);
            return;
        }
        $row = $this->Model_izin->selectdata($id);
        $jenis = trim((string) $this->input->post('jenis'));
        $mulai = trim((string) $this->input->post('tanggal_mulai'));
        $selesai = trim((string) $this->input->post('tanggal_selesai'));
        $alasan = trim((string) $this->input->post('alasan'));
        $status = (string) $this->input->post('status');
        $tgl_mulai = DateTime::createFromFormat('Y-m-d', $mulai);
        $tgl_selesai = DateTime::createFromFormat('Y-m-d', $selesai);
        if (!$row || !in_array($jenis, array('Izin', 'Cuti', 'Sakit'), true)
            || !$tgl_mulai || !$tgl_selesai || $tgl_selesai < $tgl_mulai
            || !in_array($status, array('Pending', 'Disetujui', 'Ditolak'), true)) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Data pengajuan izin/cuti/sakit tidak valid. Periksa jenis, tanggal, dan status.</div>');
            redirect(site_url('admin/izin'));
            return;
        }
        $this->Model_izin->updatedata(array(
            'jenis' => $jenis,
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
            'alasan' => $alasan,
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ), $id);
        $this->Model_audit->log($this->session->userdata('email'), 'Edit Izin', 'ID: ' . $id . ' User: ' . $row->email . ' Status: ' . $status);
        $this->session->set_flashdata('message', '<div class="alert alert-success">Pengajuan izin/cuti/sakit berhasil diubah.</div>');
        redirect(site_url('admin/izin'));
    }

    public function delete($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405);
            return;
        }
        $row = $this->Model_izin->selectdata($id);
        if ($row) {
            $this->Model_izin->deletedata($id);
            $this->Model_audit->log($this->session->userdata('email'), 'Hapus Izin', 'ID: ' . $id . ' User: ' . $row->email);
            $this->session->set_flashdata('message', '<div class="alert alert-success">Pengajuan izin/cuti/sakit berhasil dihapus.</div>');
        }
        redirect(site_url('admin/izin'));
    }
}
