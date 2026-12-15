<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Jabatan extends CI_Controller
{
    function __construct()
    {
        parent::__construct();
        cek_wajib_ganti_password();
        if ($this->session->userdata('level') != "superadmin" && $this->session->userdata('level') != "admin") {
            redirect(site_url('home/login'));
        }
        $this->load->model('model_jabatan');
    }

    public function index()
    {
        $data['content'] = 'view_jabatan';
        $data['title'] = 'Data Jabatan';
        $this->load->view('admin/template', $data);
    }

    // DataTables server-side: pagination/search/sort di server,
    // 10 baris per halaman seperti tabel admin lain.
    public function datatable()
    {
        $req = dt_request();
        $total = $this->db->count_all('jabatan');
        $this->db->from('jabatan');
        dt_search(array('nama_jabatan'), $req['search']);
        $filtered = $this->db->count_all_results();
        $this->db->from('jabatan');
        dt_search(array('nama_jabatan'), $req['search']);
        dt_order(array(1 => 'nama_jabatan'), $req, array(array('nama_jabatan', 'asc')));
        $this->db->limit($req['length'], $req['start']);
        $rows = $this->db->get()->result();

        $data = array();
        foreach ($rows as $i => $row) {
            $aksi = '<a class="btn btn-warning mr-1" href="' . site_url('admin/jabatan/edit/' . (int) $row->id) . '" title="Edit"><i class="fas fa-pen"></i></a>'
                . '<form method="post" action="' . site_url('admin/jabatan/delete/' . (int) $row->id) . '" style="display:inline" onsubmit="return confirm(\'Hapus jabatan ini?\');">'
                . csrf_field_html()
                . '<button type="submit" class="btn btn-danger" title="Hapus"><i class="fas fa-trash text-white"></i></button></form>';
            $data[] = array($req['start'] + $i + 1, e($row->nama_jabatan), $aksi);
        }
        dt_respond($req, $total, $filtered, $data);
    }

    public function add()
    {
        $data['content'] = 'view_add_jabatan';
        $data['title'] = 'Tambah Jabatan';
        $this->load->view('admin/template', $data);
    }

    public function save()
    {
        $data = ['nama_jabatan' => $this->input->post('nama_jabatan')];
        $this->model_jabatan->insertdata($data);
        $this->session->set_flashdata('message', '<script>Swal.fire("Berhasil", "Data berhasil ditambah", "success");</script>');
        redirect(site_url('admin/jabatan'));
    }

    public function edit()
    {
        $id = $this->uri->segment(4);
        $data['row'] = $this->model_jabatan->selectdata($id);
        $data['content'] = 'view_add_jabatan';
        $data['title'] = 'Edit Jabatan';
        $this->load->view('admin/template', $data);
    }

    public function update()
    {
        $id = $this->uri->segment(4);
        $data = ['nama_jabatan' => $this->input->post('nama_jabatan')];
        $this->model_jabatan->updatedata($data, $id);
        $this->session->set_flashdata('message', '<script>Swal.fire("Berhasil", "Data berhasil diubah", "success");</script>');
        redirect(site_url('admin/jabatan'));
    }

    public function delete()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405);
            return;
        }
        $id = $this->uri->segment(4);
        $this->model_jabatan->deletedata($id);
        $this->session->set_flashdata('message', '<script>Swal.fire("Berhasil", "Data berhasil dihapus", "success");</script>');
        redirect(site_url('admin/jabatan'));
    }
}
