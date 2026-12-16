<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Home extends CI_Controller {

	function __construct() {
		parent :: __construct();
        cek_wajib_ganti_password();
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
		// Jumlah karyawan saja; admin tidak absen dan tidak dihitung
		// di kartu kehadiran Dashboard.
		$data['totalkaryawan'] = (int) $this->db->where('level', 'karyawan')
			->count_all_results('login');
        $data['rowuser'] = $this->model_login->selectdata($this->session->userdata('email'));
        $today = date('Y-m-d');
        // Hanya absen milik pengguna yang masih ada (baris yatim tidak dihitung).
        $today_absen = $this->absen_pengguna_ada(array('DATE(absen.waktu)' => $today));
        // Satu karyawan dihitung sekali, dari Check In pertamanya hari ini
        // (baris duplikat tidak menambah hadir/terlambat).
        $today_asc = $today_absen;
        usort($today_asc, function ($a, $b) { return strcmp((string) $a->waktu, (string) $b->waktu); });
        $today_checkin_by_user = array();
        $today_checkout_by_user = array();
        foreach ($today_asc as $row) {
            if ($row->checkinout == 'In' && !isset($today_checkin_by_user[$row->email])) {
                $today_checkin_by_user[$row->email] = $row;
            }
            if ($row->checkinout == 'Out') {
                $today_checkout_by_user[$row->email] = $row;
            }
        }
        $data['total_hadir_hari_ini'] = count($today_checkin_by_user);
        // Terlambat = subset hadir yang status Check In-nya memang
        // terlambat. Status tersimpan saat Check In adalah penentu utama
        // (dihitung dari shift + toleransi karyawan itu); baris lama tanpa
        // status dihitung ulang dari shift terjadwal + toleransi, tanpa
        // jadwal memakai jam masuk bawaan config. Bukan semua yang hadir.
        $work_start = $this->config->item('absensi_work_start', 'absensi') ?: '08:00:00';
        $shift_hari_ini = array();
        if (!empty($today_checkin_by_user) && $this->db->table_exists('jadwal_karyawan')) {
            $this->db->select('jadwal_karyawan.email, shift_kerja.jam_mulai, shift_kerja.toleransi_menit');
            $this->db->from('jadwal_karyawan');
            $this->db->join('shift_kerja', 'shift_kerja.id = jadwal_karyawan.shift_id', 'left');
            $this->db->where('jadwal_karyawan.tanggal', $today);
            $this->db->where_in('jadwal_karyawan.email', array_keys($today_checkin_by_user));
            foreach ($this->db->get()->result() as $row) {
                if (!empty($row->jam_mulai)) { $shift_hari_ini[$row->email] = $row; }
            }
        }
        $data['terlambat'] = 0;
        foreach ($today_checkin_by_user as $email => $row) {
            if (!empty($row->status_absen)) {
                $terlambat = stripos($row->status_absen, 'Terlambat') !== false;
            } elseif (isset($shift_hari_ini[$email])) {
                $shift = $shift_hari_ini[$email];
                $batas = strtotime($today . ' ' . $shift->jam_mulai)
                    + ((int) $shift->toleransi_menit * 60);
                $terlambat = strtotime($row->waktu) > $batas;
            } else {
                $terlambat = date('H:i:s', strtotime($row->waktu)) > $work_start;
            }
            if ($terlambat) { $data['terlambat']++; }
        }
        // Belum Check Out: sudah Check In hari ini dan belum ada Check Out
        // sesudah Check In pertamanya (Check Out shift malam dini hari
        // sebelum Check In berikutnya tidak ikut menutupnya).
        $data['belum_pulang'] = 0;
        foreach ($today_checkin_by_user as $email => $row) {
            if (!isset($today_checkout_by_user[$email])
                || strtotime($today_checkout_by_user[$email]->waktu) < strtotime($row->waktu)) {
                $data['belum_pulang']++;
            }
        }
        $data['tidak_hadir'] = max(0, $data['totalkaryawan'] - $data['total_hadir_hari_ini']);
        $data['grafik_absensi'] = $this->absen_pengguna_ada(array('DATE(absen.waktu) >=' => date('Y-m-01')));
        $data['absensi_lokasi'] = $this->absen_pengguna_ada(array('absen.latitude !=' => '', 'absen.longitude !=' => ''));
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
        $data['company_logo_url'] = logo_perusahaan_url();
        // Hanya izin milik pengguna yang masih ada (baris yatim tidak dihitung).
        $data['pending_izin'] = $this->db->table_exists('pengajuan_izin')
            ? (int) $this->db->from('pengajuan_izin')->join('login', 'login.email = pengajuan_izin.email', 'inner')
                ->where('pengajuan_izin.status', 'Pending')->count_all_results() : 0;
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
            $data['izin_hari_ini'] = (int) $this->db->from('pengajuan_izin')
                ->join('login', 'login.email = pengajuan_izin.email', 'inner')
                ->where('pengajuan_izin.status', 'Disetujui')
                ->where('pengajuan_izin.tanggal_mulai <=', $today)->where('pengajuan_izin.tanggal_selesai >=', $today)
                ->count_all_results();
        }
        $data['pending'] = hitung_pengajuan_pending();

        // Grafik kehadiran 7 hari terakhir (karyawan unik Check In per hari).
        $grafik_label = array(); $grafik_data = array();
        $mulai7 = date('Y-m-d', strtotime('-6 day'));
        $per_hari = array();
        $this->db->select('DATE(absen.waktu) AS tgl, COUNT(DISTINCT absen.email) AS jml');
        $this->db->from('absen');
        $this->db->join('login', 'login.email = absen.email', 'inner');
        $this->db->where('login.level', 'karyawan');
        $this->db->where('absen.checkinout', 'In');
        $this->db->where('DATE(absen.waktu) >=', $mulai7);
        $this->db->group_by('DATE(absen.waktu)');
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
            $this->db->select('pengajuan_izin.*')->from('pengajuan_izin')->join('login', 'login.email = pengajuan_izin.email', 'inner')
                ->where('pengajuan_izin.status', 'Pending')->order_by('pengajuan_izin.created_at', 'desc')->limit(5);
            foreach ($this->db->get()->result() as $row) {
                $menunggu[] = array('jenis' => $row->jenis, 'email' => $row->email,
                    'tanggal' => $row->tanggal_mulai, 'dibuat' => $row->created_at,
                    'url' => site_url('admin/izin'));
            }
        }
        if ($this->db->table_exists('lembur')) {
            $this->db->select('lembur.*')->from('lembur')->join('login', 'login.email = lembur.email', 'inner')
                ->where('lembur.status', 'Pending')->order_by('lembur.created_at', 'desc')->limit(5);
            foreach ($this->db->get()->result() as $row) {
                $menunggu[] = array('jenis' => 'Lembur', 'email' => $row->email,
                    'tanggal' => $row->tanggal, 'dibuat' => $row->created_at,
                    'url' => site_url('admin/lembur'));
            }
        }
        if ($this->db->table_exists('tukar_shift')) {
            $this->db->select('tukar_shift.*')->from('tukar_shift')->join('login', 'login.email = tukar_shift.email', 'inner')
                ->where('tukar_shift.status', 'Pending')->order_by('tukar_shift.created_at', 'desc')->limit(5);
            foreach ($this->db->get()->result() as $row) {
                $menunggu[] = array('jenis' => 'Tukar Shift', 'email' => $row->email,
                    'tanggal' => $row->tanggal, 'dibuat' => $row->created_at,
                    'url' => site_url('admin/jadwal'));
            }
        }
        usort($menunggu, function ($a, $b) { return strcmp((string) $b['dibuat'], (string) $a['dibuat']); });
        $data['pengajuan_menunggu'] = array_slice($menunggu, 0, 5);

        // Aktivitas absen terbaru (pengguna yang masih ada saja).
        $this->db->select('absen.*, login.nama_lengkap AS nama_karyawan, login.jabatan AS jabatan_karyawan');
        $this->db->from('absen');
        $this->db->join('login', 'login.email = absen.email', 'inner');
        $this->db->where('login.level', 'karyawan');
        $this->db->order_by('absen.waktu', 'desc')->limit(8);
        $data['absen_terbaru'] = $this->db->get()->result();
		$data['content'] = 'view_index';
		$data['title'] = 'Dashboard';
		$this->load->view('admin/template', $data);
	}

	// Baris absen milik pengguna yang masih ada saja; baris yatim
	// (pengguna sudah dihapus, FK tidak terpasang di database lama)
	// tidak ikut hitungan Dashboard.
	private function absen_pengguna_ada($where)
	{
		$this->db->select('absen.*');
		$this->db->from('absen');
		$this->db->join('login', 'login.email = absen.email', 'inner');
		$this->db->where('login.level', 'karyawan');
		$this->db->where($where);
		$this->db->order_by('absen.waktu', 'desc');
		return $this->db->get()->result();
	}

	public function ganti_password()
	{
		$data['content'] = 'view_ganti_password';
		$data['title'] = 'Ganti Password';
		$this->load->view('admin/template', $data);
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
					redirect(site_url('admin/home/ganti_password'));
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
					redirect(site_url($was_wajib ? 'admin/home' : 'admin/home/ganti_password'));	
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
				Email/Email tidak ditemukan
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
            $this->Model_audit->log($this->session->userdata('email'), 'Update Lokasi Absensi', 'lat=' . $lat . ', lng=' . $lng . ', radius=' . $radius);
            $this->session->set_flashdata('message', '<div class="alert alert-success" role="alert">Lokasi pusat absensi berhasil disimpan.</div>');
        }

        redirect(site_url('admin/home'));
    }



    // Tulis ulang config lewat helper bersama (mempertahankan
    // semua pengaturan lain, termasuk secret barcode).
    private function tulis_config_absensi($override)
    {
        return simpan_config_absensi($override);
    }

    // Simpan alamat + logo perusahaan untuk kop surat laporan.
    public function update_kop_surat()
    {
        $this->load->model('Model_audit');
        $alamat = trim((string) $this->input->post('company_address'));
        $kop_atas = trim((string) $this->input->post('company_kop_atas'));
        $email_kop = trim((string) $this->input->post('company_email'));
        if (mb_strlen($kop_atas) > 255 || mb_strlen($email_kop) > 100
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
        $this->Model_audit->log($this->session->userdata('email'), 'Update Kop Surat',
            'alamat=' . ($alamat !== '' ? $alamat : '(kosong)') . ', logo=' . ($logo_baru !== '' ? $logo_baru : '(tidak ada)'));
        $this->session->set_flashdata('message', '<div class="alert alert-success" role="alert">Kop surat laporan berhasil disimpan.</div>');
        redirect(site_url('admin/home'));
    }

}
