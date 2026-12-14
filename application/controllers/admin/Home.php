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
        $data['company_address'] = alamat_perusahaan();
        $kop = kop_perusahaan();
        $data['company_kop_atas'] = $kop['kopAtas'];
        $data['company_email'] = $kop['email'];
        $data['company_city'] = $kop['kota'];
        $data['company_postal'] = $kop['kodePos'];
        $data['company_logo_url'] = logo_perusahaan_url();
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
        // (brand, nama/alamat/logo perusahaan, jam masuk, secret).
        if (!$this->tulis_config_absensi(array(
            'absensi_office_lat' => (float) $lat,
            'absensi_office_lng' => (float) $lng,
            'absensi_max_radius_m' => (int) $radius,
        ))) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger" role="alert">Gagal menyimpan lokasi absensi. Periksa permission file config.</div>');
        } else {
            $this->Model_audit->log($this->session->userdata('username'), 'Update Lokasi Absensi', 'lat=' . $lat . ', lng=' . $lng . ', radius=' . $radius);
            $this->session->set_flashdata('message', '<div class="alert alert-success" role="alert">Lokasi pusat absensi berhasil disimpan.</div>');
        }

        redirect(site_url('admin/home'));
    }



    // Tulis ulang application/config/absensi.php mempertahankan SEMUA
    // pengaturan yang ada, hanya menimpa kunci pada $override.
    private function tulis_config_absensi($override)
    {
        $this->config->load('absensi', TRUE);
        $nilai = array(
            'absensi_brand_name' => $this->config->item('absensi_brand_name', 'absensi') ?: 'ABSENSI QR+GPS',
            'absensi_company_name' => $this->config->item('absensi_company_name', 'absensi') ?: 'Nama Perusahaan Anda',
            'absensi_company_address' => (string) $this->config->item('absensi_company_address', 'absensi'),
            'absensi_company_logo' => (string) $this->config->item('absensi_company_logo', 'absensi'),
            'absensi_company_kop_atas' => (string) $this->config->item('absensi_company_kop_atas', 'absensi'),
            'absensi_company_email' => (string) $this->config->item('absensi_company_email', 'absensi'),
            'absensi_company_city' => (string) $this->config->item('absensi_company_city', 'absensi'),
            'absensi_company_postal' => (string) $this->config->item('absensi_company_postal', 'absensi'),
            'absensi_office_lat' => $this->config->item('absensi_office_lat', 'absensi'),
            'absensi_office_lng' => $this->config->item('absensi_office_lng', 'absensi'),
            'absensi_max_radius_m' => $this->config->item('absensi_max_radius_m', 'absensi'),
            'absensi_work_start' => $this->config->item('absensi_work_start', 'absensi') ?: '08:00:00',
            'absensi_barcode_secret' => $this->config->item('absensi_barcode_secret', 'absensi') ?: 'GANTI-DENGAN-SECRET-ACAK-ANDA',
        );
        if ($nilai['absensi_office_lat'] === NULL || $nilai['absensi_office_lat'] === '') { $nilai['absensi_office_lat'] = -6.175392; }
        if ($nilai['absensi_office_lng'] === NULL || $nilai['absensi_office_lng'] === '') { $nilai['absensi_office_lng'] = 106.827153; }
        if ($nilai['absensi_max_radius_m'] === NULL || $nilai['absensi_max_radius_m'] === '') { $nilai['absensi_max_radius_m'] = 100; }
        $nilai['absensi_office_lat'] = (float) $nilai['absensi_office_lat'];
        $nilai['absensi_office_lng'] = (float) $nilai['absensi_office_lng'];
        $nilai['absensi_max_radius_m'] = (int) $nilai['absensi_max_radius_m'];
        foreach ($override as $kunci => $isi) { $nilai[$kunci] = $isi; }

        $content = "<?php\n";
        $content .= "defined('BASEPATH') OR exit('No direct script access allowed');\n\n";
        $content .= "// Pengaturan aplikasi absensi. Lihat PANDUAN-INSTALASI.md.\n";
        foreach ($nilai as $kunci => $isi) {
            $content .= "\$config['" . $kunci . "'] = " . var_export($isi, true) . ";\n";
        }
        return file_put_contents(APPPATH . 'config/absensi.php', $content, LOCK_EX) !== false;
    }

    // Simpan alamat + logo perusahaan untuk kop surat laporan.
    public function update_kop_surat()
    {
        $this->load->model('Model_audit');
        $alamat = trim((string) $this->input->post('company_address'));
        $kop_atas = trim((string) $this->input->post('company_kop_atas'));
        $email_kop = trim((string) $this->input->post('company_email'));
        $kota_kop = trim((string) $this->input->post('company_city'));
        $kode_pos = trim((string) $this->input->post('company_postal'));
        if (mb_strlen($kop_atas) > 255 || mb_strlen($email_kop) > 100
            || mb_strlen($kota_kop) > 60 || mb_strlen($kode_pos) > 10
            || ($email_kop !== '' && !filter_var($email_kop, FILTER_VALIDATE_EMAIL))) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger" role="alert">Periksa isian kop surat: email harus valid dan teks tidak terlalu panjang.</div>');
            redirect(site_url('admin/home'));
            return;
        }
        if (mb_strlen($alamat) > 255) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger" role="alert">Alamat perusahaan maksimal 255 karakter.</div>');
            redirect(site_url('admin/home'));
            return;
        }
        $logo_lama = logo_perusahaan();
        $logo_baru = $logo_lama;
        $file_baru = '';

        if (!empty($_FILES['company_logo']['name'])) {
            $f = $_FILES['company_logo'];
            $info = (isset($f['tmp_name']) && is_uploaded_file($f['tmp_name']))
                ? @getimagesize($f['tmp_name']) : false;
            $ekstensi = array('image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif');
            if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !$info
                || !isset($ekstensi[$info['mime']]) || (int) $f['size'] > 2 * 1024 * 1024) {
                $this->session->set_flashdata('message', '<div class="alert alert-danger" role="alert">Logo harus berupa gambar PNG, JPG, atau GIF maksimal 2 MB.</div>');
                redirect(site_url('admin/home'));
                return;
            }
            $dir = FCPATH . 'uploads/logo/';
            if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
            if (!is_file($dir . '.htaccess')) {
                @file_put_contents($dir . '.htaccess', "Options -ExecCGI -Indexes\n<FilesMatch \"\\.(php|phtml|phps|cgi|pl|asp|aspx|shtml|htaccess)$\">\n    Require all denied\n</FilesMatch>\n");
            }
            if (!is_file($dir . 'index.html')) { @file_put_contents($dir . 'index.html', ''); }
            $nama_file = 'logo-perusahaan-' . date('YmdHis') . '.' . $ekstensi[$info['mime']];
            if (!move_uploaded_file($f['tmp_name'], $dir . $nama_file)) {
                $this->session->set_flashdata('message', '<div class="alert alert-danger" role="alert">Gagal mengunggah logo. Periksa permission folder uploads/logo.</div>');
                redirect(site_url('admin/home'));
                return;
            }
            $file_baru = $dir . $nama_file;
            $logo_baru = 'uploads/logo/' . $nama_file;
        } elseif ($this->input->post('hapus_logo')) {
            $logo_baru = '';
        }

        if (!$this->tulis_config_absensi(array(
            'absensi_company_address' => $alamat,
            'absensi_company_logo' => $logo_baru,
            'absensi_company_kop_atas' => $kop_atas,
            'absensi_company_email' => $email_kop,
            'absensi_company_city' => $kota_kop,
            'absensi_company_postal' => $kode_pos,
        ))) {
            if ($file_baru !== '') { @unlink($file_baru); }
            $this->session->set_flashdata('message', '<div class="alert alert-danger" role="alert">Gagal menyimpan kop surat. Periksa permission file config.</div>');
            redirect(site_url('admin/home'));
            return;
        }
        // Logo lama hasil upload dibersihkan setelah config berhasil ditulis.
        if ($logo_lama !== '' && $logo_lama !== $logo_baru
            && strpos($logo_lama, 'uploads/logo/') === 0 && is_file(FCPATH . $logo_lama)) {
            @unlink(FCPATH . $logo_lama);
        }
        $this->Model_audit->log($this->session->userdata('username'), 'Update Kop Surat',
            'alamat=' . ($alamat !== '' ? $alamat : '(kosong)') . ', logo=' . ($logo_baru !== '' ? $logo_baru : '(tidak ada)'));
        $this->session->set_flashdata('message', '<div class="alert alert-success" role="alert">Kop surat laporan berhasil disimpan.</div>');
        redirect(site_url('admin/home'));
    }

}
