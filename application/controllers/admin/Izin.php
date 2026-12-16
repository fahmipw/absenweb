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
            if ($row->status == 'Pending') {
                $aksi = '<form method="post" action="' . site_url('admin/izin/approve/' . urlencode($row->id_izin)) . '" style="display:inline">'
                    . csrf_field_html() . '<button type="submit" class="btn btn-sm btn-success btn-aksi-teks">Setuju</button></form> '
                    . '<form method="post" action="' . site_url('admin/izin/reject/' . urlencode($row->id_izin)) . '" style="display:inline" onsubmit="return confirm(\'Tolak pengajuan ini?\');">'
                    . csrf_field_html() . '<button type="submit" class="btn btn-sm btn-danger btn-aksi-teks">Tolak</button></form>';
            } else {
                $aksi = '-';
            }
            $data[] = array($req['start'] + $i + 1, e($row->nama_karyawan) . '<br><small class="text-muted">' . e($row->jabatan_karyawan) . ' &middot; ' . e($row->email) . '</small>', e($row->jenis),
                tgl_id($row->tanggal_mulai) . ' s/d ' . tgl_id($row->tanggal_selesai),
                e($row->alasan), e($row->status), $aksi);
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
        if ($row) {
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
        if ($row) {
            $this->Model_izin->updatedata(array('status' => 'Ditolak', 'updated_at' => date('Y-m-d H:i:s')), $id);
            $this->Model_audit->log($this->session->userdata('email'), 'Reject Izin', 'ID: ' . $id . ' User: ' . $row->email);
            $this->session->set_flashdata('message', '<div class="alert alert-warning">Pengajuan ditolak.</div>');
        }
        redirect(site_url('admin/izin'));
    }
}
