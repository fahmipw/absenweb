<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Home extends CI_Controller {

	function __construct() {
		parent :: __construct();
        cek_wajib_ganti_password();
        $folder = ($this->session->userdata('level') == "superadmin") ? "admin" : $this->session->userdata('level');
		if (strtolower($folder) != "karyawan") {
			$this->session->set_flashdata('pesan', 'Anda Belum Login');
			redirect(site_url('home/login'));
			exit;
		}
	}

	public function index()
    {
        $data['bulan'] = date('m');
        $data['tahun'] = date('Y');
        $this->load->model('model_login');
		$data['totalkaryawan'] = $this->model_login->countdata();
        $data['rowuser'] = $this->model_login->selectdata($this->session->userdata('email'));

        // ---- Dashboard karyawan v1.4.0: status hari ini + ringkasan bulanan.
        $email = $this->session->userdata('email');
        $data['sapaan'] = sapaan_waktu();
        $data['tanggal_hari_ini'] = format_hari_tanggal(date('Y-m-d'));
        $data['tanggal_hari_ini_id'] = tgl_id(date('Y-m-d'));
        $this->load->model('model_absen');
        $hari_ini = $this->model_absen->getdataby(array(
            'email' => $email, 'DATE(waktu)' => date('Y-m-d'),
        ));
        $data['checkin_hari_ini'] = null;
        $data['checkout_hari_ini'] = null;
        foreach ($hari_ini as $row) {
            if ($row->checkinout === 'In') { $data['checkin_hari_ini'] = $row; }
            if ($row->checkinout === 'Out') { $data['checkout_hari_ini'] = $row; }
        }
        if ($data['checkout_hari_ini']) {
            $data['status_hari_ini'] = 'Selesai — sudah Check Out';
        } elseif ($data['checkin_hari_ini']) {
            $data['status_hari_ini'] = 'Sedang bekerja — belum Check Out';
        } else {
            $data['status_hari_ini'] = 'Belum Check In hari ini';
        }
        // Ringkasan kehadiran per bulan (bisa dipilih lewat ?bulan=&tahun=).
        $data['bulan_pilih'] = isset($_GET['bulan']) && $_GET['bulan'] !== ''
            ? max(1, min(12, (int) $_GET['bulan'])) : (int) date('m');
        $data['tahun_pilih'] = isset($_GET['tahun']) && $_GET['tahun'] !== ''
            ? max(2000, min(2100, (int) $_GET['tahun'])) : (int) date('Y');
        $rekap = rekap_absensi_bulan(array($data['rowuser']), $data['bulan_pilih'], $data['tahun_pilih']);
        $data['ringkasan_bulan'] = isset($rekap['ringkasan'][$email])
            ? $rekap['ringkasan'][$email]
            : array('hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'tidak_hadir' => 0, 'libur' => 0, 'lembur' => '0 menit');
		$data['content'] = 'view_index';
		$data['title'] = 'Dashboard';
		$this->load->view('karyawan/template', $data);
	}

	public function profil()
	{
		// Hanya data karyawan yang sedang login (dari session), tanpa parameter.
		$email = $this->session->userdata('email');
		$this->load->model('model_login');
		$row = $this->model_login->selectdata($email);
		$tanggal_lahir = '-';
		if ($row && !empty($row->tanggal_lahir)) {
			$ts = strtotime($row->tanggal_lahir);
			$tanggal_lahir = $ts ? date('d/m/Y', $ts) : '-';
		}
		$isi = function ($nilai) {
			$nilai = trim((string) $nilai);
			return $nilai !== '' ? $nilai : '-';
		};
		$data['profil'] = array(
			'nama_lengkap' => $row ? $isi($row->nama_lengkap) : '-',
			'nik' => $row ? $isi($row->nik) : '-',
			'jabatan' => $row ? $isi($row->jabatan) : '-',
			'jkel' => $row ? $isi($row->jkel) : '-',
			'tanggal_lahir' => $tanggal_lahir,
			'email' => $row ? $isi($row->email) : $isi($email),
			'telepon' => $row ? $isi($row->telepon) : '-',
			'alamat' => $row ? $isi($row->alamat) : '-',
		);
		$data['content'] = 'view_profil';
		$data['title'] = 'Profil';
		$this->load->view('karyawan/template', $data);
	}

	public function ganti_password()
	{
		$data['content'] = 'view_ganti_password';
		$data['title'] = 'Ganti Password';
		$this->load->view('karyawan/template', $data);
	}
	
	public function update_password()
	{
		$email = $this->session->userdata('email');
		$this->load->model('model_login');
		$rowlogin = $this->model_login->selectdataby(
            [
                'email' => $email,
            ]
        );
		if ($rowlogin) {
			if ($this->model_login->verify_password($email, (string) $this->input->post('lama'), $rowlogin->password)) {
				$baru = (string) $this->input->post('baru');
				if ($baru === (string) $this->input->post('lama') || strlen($baru) < 6) {
					$this->session->set_flashdata('message', '
					<div class="alert alert-danger" role="alert">
						Password baru minimal 6 karakter dan tidak boleh sama dengan password awal/lama
					</div>');
					redirect(site_url('karyawan/home/ganti_password'));
				} elseif ($baru == $this->input->post('konfirmasi')) {
					$data = array(
						'password'=>password_hash($baru, PASSWORD_DEFAULT),
						'wajib_ganti_password' => 0,
						);
					$this->load->model('model_login');
					$this->model_login->updatedata($data, $email);
					$was_wajib = (bool) $this->session->userdata('wajib_ganti_password');
					$this->session->set_userdata('wajib_ganti_password', 0);
					$this->session->set_flashdata('message', '
					<div class="alert alert-success" role="alert">
						Password berhasil diubah
					</div>');
					redirect(site_url($was_wajib ? 'karyawan/home' : 'karyawan/home/ganti_password'));	
				} else {
					$this->session->set_flashdata('message', '
					<div class="alert alert-danger" role="alert">
						Password Baru Tidak Sama Dengan Konfirmasi
					</div>');
					redirect(site_url('karyawan/home/ganti_password'));	
				}
			} else {
				$this->session->set_flashdata('message', '
				<div class="alert alert-danger" role="alert">
					Password lama salah
				</div>');
				redirect(site_url('karyawan/home/ganti_password'));
	
			}
		} else {

			$this->session->set_flashdata('message', '
			<div class="alert alert-danger" role="alert">
				Email/Email tidak ditemukan
			</div>');
			redirect(site_url('karyawan/home/ganti_password'));

		}
	}
}
