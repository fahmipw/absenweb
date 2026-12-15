<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Audit extends CI_Controller
{
    function __construct()
    {
        parent::__construct();
        cek_wajib_ganti_password();
        $folder = ($this->session->userdata('level') == "superadmin") ? "admin" : $this->session->userdata('level');
        if (strtolower($folder) != "admin") {
            redirect(site_url('home/login'));
            exit;
        }
        $this->load->model('Model_audit');
    }

    public function index()
    {
        // Baris tabel dimuat server-side lewat datatable() (semua catatan, bukan 200 terakhir).
        $data['content'] = 'view_audit';
        $data['title'] = 'Audit Log';
        $this->load->view('admin/template', $data);
    }

    // ---------- DataTables server-side: Audit Log ----------
    private function audit_query($search)
    {
        $this->db->select('id, created_at, email, action, detail, ip_address');
        $this->db->from('audit_log');
        dt_search(array("DATE_FORMAT(created_at, '%d/%m/%Y %H:%i')", 'email',
            'action', 'detail', 'ip_address'), $search);
    }

    private function audit_order_map()
    {
        return array(1 => 'created_at', 2 => 'email', 3 => 'action',
            4 => 'detail', 5 => 'ip_address');
    }

    public function datatable()
    {
        $req = dt_request();
        $this->audit_query('');
        $total = $this->db->count_all_results();
        $this->audit_query($req['search']);
        $filtered = $this->db->count_all_results();
        $this->audit_query($req['search']);
        dt_order($this->audit_order_map(), $req, array(array('created_at', 'desc'), array('id', 'desc')));
        $this->db->limit($req['length'], $req['start']);
        $rows = $this->db->get()->result();

        $data = array();
        foreach ($rows as $i => $row) {
            $data[] = array($req['start'] + $i + 1, tgl_id($row->created_at, true),
                e($row->email), e($row->action), e($row->detail), e($row->ip_address));
        }
        dt_respond($req, $total, $filtered, $data);
    }

    public function export_data()
    {
        $req = dt_request();
        $this->audit_query($req['search']);
        dt_order($this->audit_order_map(), $req, array(array('created_at', 'desc'), array('id', 'desc')));
        $rows = $this->db->get()->result();
        $out = array();
        foreach ($rows as $i => $row) {
            $out[] = array($i + 1, tgl_id($row->created_at, true), $row->email,
                $row->action, $row->detail, $row->ip_address);
        }
        dt_export_respond(array('No', 'Waktu', 'User', 'Aksi', 'Detail', 'IP'),
            $out, count($out) . ' catatan audit');
    }
}
