<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Audit extends CI_Controller
{
    function __construct()
    {
        parent::__construct();
        $folder = ($this->session->userdata('level') == "superadmin") ? "admin" : $this->session->userdata('level');
        if (strtolower($folder) != "admin") {
            redirect(site_url('home/login'));
            exit;
        }
        $this->load->model('Model_audit');
    }

    public function index()
    {
        $data['audit'] = $this->Model_audit->getdata(200);
        $data['content'] = 'view_audit';
        $data['title'] = 'Audit Log';
        $this->load->view('admin/template', $data);
    }
}
