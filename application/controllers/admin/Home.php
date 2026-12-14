<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Home extends CI_Controller {

	function __construct() {
		parent :: __construct();
        $folder = ($this->session->userdata('level') == "superadmin") ? "admin" : $this->session->userdata('level');
		if (strtolower($folder) != "admin") {
			$this->session->set_flashdata('pesan', 'Anda Belum Login');
			redirect(site_url('home/login'));
			exit;
		}
	}

	public function index()
    {
        $data['bulan'] = date('m');
        $data['tahun'] = date('Y');
        $this->config->load('absensi', TRUE);
        $this->load->model('model_login');
        $this->load->model('model_absen');
        $this->load->model('Model_izin');
        $this->load->model('Model_audit');
		$data['totalkaryawan'] = $this->model_login->countdata();
        $data['rowuser'] = $this->model_login->selectdata($this->session->userdata('username'));
        $today = date('Y-m-d');
        $today_absen = $this->model_absen->getdataby([
            'DATE(waktu)' => $today,
        ]);
        $today_checkin = array_filter($today_absen, function ($row) { return $row->checkinout == 'In'; });
        $today_checkout = array_filter($today_absen, function ($row) { return $row->checkinout == 'Out'; });
        $today_checkin_by_user = array();
        foreach ($today_checkin as $row) {
            $today_checkin_by_user[$row->username] = $row;
        }
        $today_checkout_by_user = array();
        foreach ($today_checkout as $row) {
            $today_checkout_by_user[$row->username] = $row;
        }
        $data['total_hadir_hari_ini'] = count($today_checkin_by_user);
        $work_start = $this->config->item('absensi_work_start', 'absensi') ?: '08:00:00';
        $data['terlambat'] = 0;
        foreach ($today_checkin as $row) {
            if (date('H:i:s', strtotime($row->waktu)) > $work_start) {
                $data['terlambat']++;
            }
        }
        $data['belum_pulang'] = 0;
        foreach ($today_checkin_by_user as $username => $row) {
            if (!isset($today_checkout_by_user[$username])) {
                $data['belum_pulang']++;
            }
        }
        $data['tidak_hadir'] = max(0, $data['totalkaryawan'] - $data['total_hadir_hari_ini']);
        $data['grafik_absensi'] = $this->model_absen->getdataby(['DATE(waktu) >=' => date('Y-m-01')]);
        $data['absensi_lokasi'] = $this->model_absen->getdataby(['latitude !=' => '', 'longitude !=' => '']);
        $monthly = array_fill(0, 12, 0);
        foreach ($data['grafik_absensi'] as $row) {
            $month = (int) date('m', strtotime($row->waktu)) - 1;
            if ($month >= 0 && $month < 12) {
                $monthly[$month]++;
            }
        }
        $data['monthly_counts'] = $monthly;
        $data['office_lat'] = $this->config->item('absensi_office_lat', 'absensi');
        $data['office_lng'] = $this->config->item('absensi_office_lng', 'absensi');
        $data['office_radius'] = $this->config->item('absensi_max_radius_m', 'absensi');
        if ($data['office_lat'] === NULL || $data['office_lat'] === '') { $data['office_lat'] = -6.175392; }
        if ($data['office_lng'] === NULL || $data['office_lng'] === '') { $data['office_lng'] = 106.827153; }
        if ($data['office_radius'] === NULL || $data['office_radius'] === '') { $data['office_radius'] = 100; }
        $data['pending_izin'] = $this->Model_izin->countdataby(array('status' => 'Pending'));
        $secret = $this->config->item('absensi_barcode_secret', 'absensi');
        $data['secret_belum_diganti'] = empty($secret) || $secret === 'GANTI-DENGAN-SECRET-ACAK-ANDA';
        if (empty($secret)) {
            $secret = 'GANTI-DENGAN-SECRET-ACAK-ANDA';
        }
        $data['daily_barcode_code'] = strtoupper(substr(hash('sha256', $secret . date('Y-m-d')), 0, 8));

        // ---- Dashboard v1.4.0: sapaan, ringkasan hari ini, grafik 7 hari,
        // pengajuan menunggu, aktivitas absen terbaru. ----
        $data['sapaan'] = sapaan_waktu();
        $data['nama_admin'] = $data['rowuser'] ? $data['rowuser']->nama_lengkap : 'Administrator';
        $data['tanggal_hari_ini'] = format_hari_tanggal($today);
        $data['tanggal_hari_ini_id'] = tgl_id($today);
        $data['persen_hadir'] = $data['totalkaryawan'] > 0
            ? (int) round($data['total_hadir_hari_ini'] * 100 / $data['totalkaryawan']) : 0;
        $data['izin_hari_ini'] = 0;
        if ($this->db->table_exists('pengajuan_izin')) {
            $data['izin_hari_ini'] = (int) $this->db->where('status', 'Disetujui')
                ->where('tanggal_mulai <=', $today)->where('tanggal_selesai >=', $today)
                ->count_all_results('pengajuan_izin');
        }
        $data['pending'] = hitung_pengajuan_pending();

        // Grafik kehadiran 7 hari terakhir (karyawan unik Check In per hari).
        $grafik_label = array(); $grafik_data = array();
        $mulai7 = date('Y-m-d', strtotime('-6 day'));
        $per_hari = array();
        $this->db->select('DATE(waktu) AS tgl, COUNT(DISTINCT username) AS jml');
        $this->db->from('absen');
        $this->db->where('checkinout', 'In');
        $this->db->where('DATE(waktu) >=', $mulai7);
        $this->db->group_by('DATE(waktu)');
        foreach ($this->db->get()->result() as $row) { $per_hari[$row->tgl] = (int) $row->jml; }
        for ($i = 6; $i >= 0; $i--) {
            $tgl = date('Y-m-d', strtotime('-' . $i . ' day'));
            $grafik_label[] = hari((int) date('N', strtotime($tgl))) . ' ' . date('d/m', strtotime($tgl));
            $grafik_data[] = isset($per_hari[$tgl]) ? $per_hari[$tgl] : 0;
        }
        $data['grafik7_label'] = $grafik_label;
        $data['grafik7_data'] = $grafik_data;

        // Pengajuan menunggu terbaru (izin, lembur, tukar shift).
        $menunggu = array();
        if ($this->db->table_exists('pengajuan_izin')) {
            $this->db->where('status', 'Pending')->order_by('created_at', 'desc')->limit(5);
            foreach ($this->db->get('pengajuan_izin')->result() as $row) {
                $menunggu[] = array('jenis' => $row->jenis, 'username' => $row->username,
                    'tanggal' => $row->tanggal_mulai, 'dibuat' => $row->created_at,
                    'url' => site_url('admin/izin'));
            }
        }
        if ($this->db->table_exists('lembur')) {
            $this->db->where('status', 'Pending')->order_by('created_at', 'desc')->limit(5);
            foreach ($this->db->get('lembur')->result() as $row) {
                $menunggu[] = array('jenis' => 'Lembur', 'username' => $row->username,
                    'tanggal' => $row->tanggal, 'dibuat' => $row->created_at,
                    'url' => site_url('admin/lembur'));
            }
        }
        if ($this->db->table_exists('tukar_shift')) {
            $this->db->where('status', 'Pending')->order_by('created_at', 'desc')->limit(5);
            foreach ($this->db->get('tukar_shift')->result() as $row) {
                $menunggu[] = array('jenis' => 'Tukar Shift', 'username' => $row->username,
                    'tanggal' => $row->tanggal, 'dibuat' => $row->created_at,
                    'url' => site_url('admin/jadwal'));
            }
        }
        usort($menunggu, function ($a, $b) { return strcmp((string) $b['dibuat'], (string) $a['dibuat']); });
        $data['pengajuan_menunggu'] = array_slice($menunggu, 0, 5);

        // Aktivitas absen terbaru.
        $this->db->order_by('waktu', 'desc')->limit(8);
        $data['absen_terbaru'] = $this->db->get('absen')->result();
		$data['content'] = 'view_index';
		$data['title'] = 'Admin';
		$this->load->view('admin/template', $data);
	}

	public function ganti_password()
	{
		$data['content'] = 'view_ganti_password';
		$data['title'] = 'Ganti Password';
		$this->load->view('admin/template', $data);
	}
	
	public function update_password()
	{
		$username = $this->session->userdata('username');
		$this->load->model('model_login');
		$rowlogin = $this->model_login->selectdataby(
            [
                'username' => $username,
            ]
        );
		if ($rowlogin) {
			if ($this->model_login->verify_password($username, (string) $this->input->post('lama'), $rowlogin->password)) {
				if ($this->input->post('baru') == $this->input->post('konfirmasi')) {
					$data = array(
						'password'=>password_hash((string) $this->input->post('baru'), PASSWORD_DEFAULT),
						);
					$this->load->model('model_login');
					$this->model_login->updatedata($data, $username);
					$this->session->set_flashdata('message', '
					<div class="alert alert-success" role="alert">
						Password berhasil diubah
					</div>');
					redirect(site_url('admin/home/ganti_password'));	
				} else {
					$this->session->set_flashdata('message', '
					<div class="alert alert-danger" role="alert">
						Password Baru Tidak Sama Dengan Konfirmasi
					</div>');
					redirect(site_url('admin/home/ganti_password'));	
				}
			} else {
				$this->session->set_flashdata('message', '
				<div class="alert alert-danger" role="alert">
					Password lama salah
				</div>');
				redirect(site_url('admin/home/ganti_password'));
	
			}
		} else {

			$this->session->set_flashdata('message', '
			<div class="alert alert-danger" role="alert">
				Username/Email tidak ditemukan
			</div>');
			redirect(site_url('admin/home/ganti_password'));

		}
	}
    public function update_lokasi_absensi()
    {
        $this->config->load('absensi', TRUE);
        $this->load->model('Model_audit');
        $lat = trim((string) $this->input->post('office_lat'));
        $lng = trim((string) $this->input->post('office_lng'));
        $radius = trim((string) $this->input->post('office_radius'));
        $secret = $this->config->item('absensi_barcode_secret', 'absensi');
        if (empty($secret)) {
            $secret = 'GANTI-DENGAN-SECRET-ACAK-ANDA';
        }

        if ($lat === '' || $lng === '' || $radius === '' || !is_numeric($lat) || !is_numeric($lng) || !is_numeric($radius)) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger" role="alert">Latitude, Longitude, dan Radius harus diisi dengan angka yang valid.</div>');
            redirect(site_url('admin/home'));
            return;
        }

        if ((float) $lat < -90 || (float) $lat > 90 || (float) $lng < -180 || (float) $lng > 180 || (int) $radius <= 0) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger" role="alert">Koordinat/radius di luar rentang yang valid.</div>');
            redirect(site_url('admin/home'));
            return;
        }
        // Tulis ulang config TANPA menghapus pengaturan lain
        // (nama perusahaan, jam masuk, secret).
        $company = $this->config->item('absensi_company_name', 'absensi') ?: 'Nama Perusahaan Anda';
        $brand = $this->config->item('absensi_brand_name', 'absensi') ?: 'ABSENSI QR+GPS';
        $work_start = $this->config->item('absensi_work_start', 'absensi') ?: '08:00:00';
        $config_path = APPPATH . 'config/absensi.php';
        $content = "<?php\n";
        $content .= "defined('BASEPATH') OR exit('No direct script access allowed');\n\n";
        $content .= "// Pengaturan aplikasi absensi. Lihat PANDUAN-INSTALASI.md.\n";
        $content .= "\$config['absensi_brand_name'] = " . var_export($brand, true) . ";\n";
        $content .= "\$config['absensi_company_name'] = " . var_export($company, true) . ";\n";
        $content .= "\$config['absensi_office_lat'] = " . var_export((float) $lat, true) . ";\n";
        $content .= "\$config['absensi_office_lng'] = " . var_export((float) $lng, true) . ";\n";
        $content .= "\$config['absensi_max_radius_m'] = " . var_export((int) $radius, true) . ";\n";
        $content .= "\$config['absensi_work_start'] = " . var_export($work_start, true) . ";\n";
        $content .= "\$config['absensi_barcode_secret'] = " . var_export($secret, true) . ";\n";

        if (file_put_contents($config_path, $content, LOCK_EX) === false) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger" role="alert">Gagal menyimpan lokasi absensi. Periksa permission file config.</div>');
        } else {
            $this->Model_audit->log($this->session->userdata('username'), 'Update Lokasi Absensi', 'lat=' . $lat . ', lng=' . $lng . ', radius=' . $radius);
            $this->session->set_flashdata('message', '<div class="alert alert-success" role="alert">Lokasi pusat absensi berhasil disimpan.</div>');
        }

        redirect(site_url('admin/home'));
    }


}
