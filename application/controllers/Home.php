<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Home extends CI_Controller
{
    function __construct()
    {
        parent::__construct();
        $folder = $this->session->userdata('level');
        if (strtolower($folder) != "") {
            $this->session->set_flashdata('pesan', 'Anda Sudah Login');
            redirect(strtolower($folder) . '/home');
            exit;
        }
    }

	public function index()
	{
		$data['content'] = 'view_index';
		$data['title'] = 'Index';
		$this->load->view('template', $data); 
	}

	public function login()
	{
		$data['content'] = 'view_login';
		$data['title'] = 'Masuk';
		$this->load->view('template_login', $data); 
	}
	
	public function ceklogin() 
	{
		$this->load->model('model_login');
		$this->model_login->ensure_default_admin();
		$rowlogin = $this->model_login->selectdataby(
			[
				'email' => $this->input->post('email'),
			]
		);
		if ($rowlogin) {
			$folder = ($rowlogin->level == "superadmin") ? "admin" : $rowlogin->level;
			if ($this->model_login->verify_password($rowlogin->email, (string) $this->input->post('password'), $rowlogin->password)) {
				$this->session->sess_regenerate(TRUE);
				$this->session->unset_userdata('message');
				$wajib_ganti = !empty($rowlogin->wajib_ganti_password);
				$data = array(
                    'email' => $rowlogin->email,
					'nama' => $rowlogin->nama_lengkap,
					'level' => $rowlogin->level,
					'wajib_ganti_password' => $wajib_ganti ? 1 : 0,
				);
				$this->session->set_userdata($data);
				if ($wajib_ganti) {
					$this->session->set_flashdata('message',
						'<div class="alert alert-warning" role="alert">Anda memakai password awal (tanggal lahir). Buat password baru dulu sebelum memakai aplikasi.</div>');
					redirect(strtolower($folder).'/home/ganti_password');
				}
				redirect(strtolower($folder).'/home');
			} else {
				$this->session->set_flashdata('message', '<div class="alert alert-danger" role="alert">Password salah</div>');
				$this->session->keep_flashdata('message');
				redirect('home/login');
			}
		} else {
			$this->session->set_flashdata('message', '<div class="alert alert-danger" role="alert">Email tidak ditemukan</div>');
			redirect('home/login');
		}
	}
	
	public function logout() 
	{
		$this->session->sess_destroy();
		redirect('home/index');
	}
}
