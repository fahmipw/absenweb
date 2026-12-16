<?php
defined('BASEPATH') or exit('No direct script access allowed');

class User extends CI_Controller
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
		$this->load->helper('url');
	}

	public function index()
	{
        // Baris tabel dimuat server-side lewat datatable().
        // Pilihan filter: master jabatan + jabatan yang benar-benar
        // dipakai pengguna (mis. "Admin") agar tidak ada yang terlewat.
        $daftar = array();
        if ($this->db->table_exists('jabatan')) {
            foreach ($this->db->order_by('nama_jabatan', 'asc')->get('jabatan')->result() as $j) {
                $daftar[$j->nama_jabatan] = $j->nama_jabatan;
            }
        }
        foreach ($this->db->select('jabatan')->distinct()->where('jabatan !=', '')
            ->order_by('jabatan', 'asc')->get('login')->result() as $j) {
            $daftar[$j->jabatan] = $j->jabatan;
        }
        $data['arr_jabatan'] = array_values($daftar);
		$data['content'] = 'view_user';
		$data['title'] = 'Data Karyawan Anda';
		$this->load->view('admin/template', $data);
	}

    // ---------- DataTables server-side: Kelola Pengguna ----------
    private function user_query($search, $jabatan = '')
    {
        // Password tidak pernah ikut dipilih/dikirim ke klien.
        $this->db->select('level, nik, nama_lengkap, jabatan, jkel, alamat, telepon, tanggal_lahir, email');
        $this->db->from('login');
        if ($jabatan !== '') {
            $this->db->where('jabatan', $jabatan);
        }
        dt_search(array('nama_lengkap', 'level', 'nik', 'jabatan',
            'jkel', 'alamat', 'telepon', 'tanggal_lahir', 'email'), $search);
    }

    private function filter_jabatan()
    {
        return trim((string) $this->input->post('jabatan'));
    }

    private function user_order_map()
    {
        return array(1 => 'nama_lengkap', 2 => 'level', 3 => 'nik',
            4 => 'jabatan', 5 => 'jkel', 6 => 'alamat',
            7 => 'telepon', 8 => 'tanggal_lahir', 9 => 'email');
    }

    public function datatable()
    {
        $req = dt_request();
        $jabatan = $this->filter_jabatan();
        $this->user_query('');
        $total = $this->db->count_all_results();
        $this->user_query($req['search'], $jabatan);
        $filtered = $this->db->count_all_results();
        $this->user_query($req['search'], $jabatan);
        dt_order($this->user_order_map(), $req, array(array('nama_lengkap', 'asc')));
        $this->db->limit($req['length'], $req['start']);
        $rows = $this->db->get()->result();

        $saya = strtolower((string) $this->session->userdata('email'));
        $jml_admin = $this->jumlah_admin();
        $data = array();
        foreach ($rows as $i => $row) {
            $terlindung = strtolower($row->email) === $saya
                || (in_array(strtolower((string) $row->level), array('admin', 'superadmin'), true) && $jml_admin <= 1);
            $tombol_hapus = $terlindung
                ? '<button type="button" class="btn btn-danger" disabled title="Akun ini tidak bisa dihapus (akun Anda sendiri / admin terakhir)"><i class="fas fa-trash text-white"></i></button>'
                : '<form method="post" action="' . site_url('admin/user/delete/' . urlencode($row->email)) . '" onsubmit="return confirm(\'Hapus data pengguna ini? Data tidak bisa dikembalikan.\');">'
                    . csrf_field_html()
                    . '<button type="submit" class="btn btn-danger" title="Hapus"><i class="fas fa-trash text-white"></i></button></form>';
            $data[] = array(
                $req['start'] + $i + 1,
                e($row->nama_lengkap), e($row->level), e($row->nik),
                e($row->jabatan), e($row->jkel),
                e($row->alamat), e($row->telepon), tgl_id($row->tanggal_lahir), e($row->email),
                '<div class="d-flex">'
                    . '<a class="btn btn-warning mr-1" href="' . site_url('admin/user/edit/' . urlencode($row->email)) . '"><i class="fas fa-pen"></i></a>'
                    . $tombol_hapus . '</div>',
            );
        }
        dt_respond($req, $total, $filtered, $data);
    }

    public function export_data()
    {
        $req = dt_request();
        $jabatan = $this->filter_jabatan();
        $this->user_query($req['search'], $jabatan);
        dt_order($this->user_order_map(), $req, array(array('nama_lengkap', 'asc')));
        $rows = $this->db->get()->result();
        $out = array();
        foreach ($rows as $i => $row) {
            $out[] = array($i + 1, $row->nama_lengkap, $row->level, $row->nik,
                $row->jabatan, $row->jkel, $row->alamat,
                $row->telepon, tgl_id($row->tanggal_lahir), $row->email);
        }
        dt_export_respond(
            array('No.', 'Nama Karyawan', 'Level', 'ID Karyawan', 'Jabatan', 'Jenis Kelamin', 'Alamat', 'Telepon', 'Tanggal Lahir', 'Email'),
            $out, count($out) . ' pengguna',
            array('Filter jabatan: ' . ($jabatan !== '' ? $jabatan : 'Semua Jabatan')));
    }

	public function detail()
	{
		$id = urldecode((string) $this->uri->segment(4));
        $this->load->model('model_login');
        $data['tabellogin'] = $this->model_login->getdata();
		$data['content'] = 'view_detail_user';
		$data['title'] = 'Detail Pengguna';
		$this->load->view('admin/template', $data);
    }

    public function add()
    {
        $this->load->model('model_jabatan');
        $data['arr_jabatan'] = $this->model_jabatan->getdata();
        $data['arr_level'] = [
            'admin',
            'karyawan'
        ];
        $data['arr_jkel'] = [
            'Laki-laki',
            'Perempuan'
        ];
        $data['content'] = 'view_add_user';
        $data['title'] = 'Tambah Pengguna';
        $this->load->view('admin/template', $data);
    }

	public function save()
    {
        $this->load->model('model_login');
        $email = trim((string) $this->input->post('email'));
        $level = trim((string) $this->input->post('level'));
        $tanggal_lahir = $this->parse_tanggal_lahir($this->input->post('tanggal_lahir'));
        $password_input = (string) $this->input->post('password');
        if ($email === '' || trim((string) $this->input->post('nama_lengkap')) === ''
            || !in_array($level, array('admin', 'karyawan'), true)
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || !$this->tanggal_lahir_valid($tanggal_lahir)) {
            $this->session->set_flashdata('user_message', '<script>Swal.fire("Gagal", "Nama, email valid, tanggal lahir valid, dan level wajib diisi dengan benar. Password boleh kosong (otomatis tanggal lahir ddmmyyyy).", "error");</script>');
            redirect(site_url('admin/user/add'));
            return;
        }
        if ($this->model_login->selectdata($email)) {
            $this->session->set_flashdata('user_message', '<script>Swal.fire("Gagal", "Email sudah dipakai pengguna lain.", "error");</script>');
            redirect(site_url('admin/user/add'));
            return;
        }
        $telepon = trim((string) $this->input->post('telepon'));
        if (!$this->telepon_valid($telepon)) {
            $this->session->set_flashdata('user_message', '<script>Swal.fire("Gagal", "Nomor telepon hanya boleh berisi angka, boleh diawali + dan memakai spasi, strip, atau tanda kurung (7-15 digit).", "error");</script>');
            redirect(site_url('admin/user/add'));
            return;
        }
        $jabatan = $this->input->post('jabatan');
        $nik = $this->buat_id_karyawan($jabatan);
        // Password kosong = password awal tanggal lahir ddmmyyyy.
        $password_awal = $password_input !== '' ? $password_input
            : date('dmY', strtotime($tanggal_lahir));

		$data = array(
            'email' => $email,
            'password' => password_hash($password_awal, PASSWORD_DEFAULT),
            'tanggal_lahir' => $tanggal_lahir,
            'wajib_ganti_password' => 1,
            'level' => $level,
            'nama_lengkap' => $this->input->post('nama_lengkap'),
            'alamat' => $this->input->post('alamat'),
            'telepon' => $telepon,
            'jkel' => $this->input->post('jkel'),
            'jabatan' => $jabatan,
            'nik' => $nik,
            'ttd' => (!empty($_FILES["ttd"]["name"])) ? $this->model_login->uploadfile() : "",
            'waktu' => date('Y-m-d H:i:s'),
		);

		$this->load->model('model_login');
		$this->model_login->insertdata($data);
		$pesan_awal = $password_input !== ''
			? ' Password awal wajib diganti pengguna saat login pertama.'
			: '';
		$this->session->set_flashdata('user_message',
			'<script>Swal.fire("Berhasil", ' . json_encode('Data berhasil disimpan.' . $pesan_awal) . ', "success");</script>');
		redirect(site_url('admin/user'));
	}

    public function edit()
    {
        $id = urldecode((string) $this->uri->segment(4));
        $this->load->model('model_jabatan');
        $data['arr_jabatan'] = $this->model_jabatan->getdata();
        $data['arr_level'] = [
            'admin',
            'karyawan'
        ];
        $data['arr_jkel'] = [
            'Laki-laki',
            'Perempuan'
        ];
        $this->load->model('model_login');
        $data['rowuser'] = $this->model_login->selectdata($id);
        $data['content'] = 'view_edit_user';
        $data['title'] = 'Ubah Pengguna';
        $this->load->view('admin/template', $data);
    }

	public function update()
    {
        $this->load->model('model_login');
        $id = urldecode((string) $this->uri->segment(4));
        $oldUser = $this->model_login->selectdata($id);
        $email = trim((string) $this->input->post('email'));
        $level = trim((string) $this->input->post('level'));
        $pemilik_email = $this->model_login->selectdataby(array('email' => $email));
        if (!$oldUser || $email === '' || trim((string) $this->input->post('nama_lengkap')) === ''
            || !in_array($level, array('admin', 'karyawan'), true) || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || ($pemilik_email && $pemilik_email->email !== $id)) {
            $this->session->set_flashdata('user_message', '<script>Swal.fire("Gagal", "Data tidak valid atau email sudah dipakai pengguna lain.", "error");</script>');
            redirect(site_url('admin/user/edit/' . urlencode($id)));
            return;
        }
        // Perlindungan sama seperti hapus: admin terakhir tidak boleh
        // diturunkan jadi karyawan, dan admin tidak menurunkan dirinya.
        if (in_array(strtolower((string) $oldUser->level), array('admin', 'superadmin'), true)
            && $level === 'karyawan') {
            if (strtolower($id) === strtolower((string) $this->session->userdata('email'))) {
                $this->tolak('Anda tidak bisa menurunkan level akun Anda sendiri. Minta admin lain yang melakukannya bila memang perlu.');
                return;
            }
            if ($this->jumlah_admin() <= 1) {
                $this->tolak('Tidak bisa menurunkan admin terakhir. Buat akun admin lain dulu.');
                return;
            }
        }
        $telepon = trim((string) $this->input->post('telepon'));
        if (!$this->telepon_valid($telepon)) {
            $this->session->set_flashdata('user_message', '<script>Swal.fire("Gagal", "Nomor telepon hanya boleh berisi angka, boleh diawali + dan memakai spasi, strip, atau tanda kurung (7-15 digit).", "error");</script>');
            redirect(site_url('admin/user/edit/' . urlencode($id)));
            return;
        }
        $tanggal_lahir = $this->parse_tanggal_lahir($this->input->post('tanggal_lahir'));
        if ($tanggal_lahir !== '' && !$this->tanggal_lahir_valid($tanggal_lahir)) {
            $this->session->set_flashdata('user_message', '<script>Swal.fire("Gagal", "Tanggal lahir tidak valid. Isi dengan format dd/mm/yyyy, contoh 05/03/1998.", "error");</script>');
            redirect(site_url('admin/user/edit/' . urlencode($id)));
            return;
        }
        // ID Karyawan tidak bisa diubah manual (termasuk lewat POST
        // langsung): selalu pertahankan ID lama apa adanya.
        $nik = $oldUser->nik;

        $data = array(
            'level' => $level,
            'nama_lengkap' => $this->input->post('nama_lengkap'),
            'alamat' => $this->input->post('alamat'),
            'telepon' => $telepon,
            'jkel' => $this->input->post('jkel'),
            'jabatan' => $this->input->post('jabatan'),
            'nik' => $nik,
            'email' => $this->input->post('email'),
            'tanggal_lahir' => $tanggal_lahir !== '' ? $tanggal_lahir : null,
            'waktu' => date('Y-m-d H:i:s'),
        );
        // Password kosong = tidak diganti. Password baru selalu di-hash.
        $password_baru = trim((string) $this->input->post('password'));
        if ($password_baru !== '') {
            $data['password'] = password_hash($password_baru, PASSWORD_DEFAULT);
            // Password yang diset admin = password awal, wajib diganti
            // saat login berikutnya (kecuali admin mengubah akunnya sendiri).
            if (strtolower($id) !== strtolower((string) $this->session->userdata('email'))) {
                $data['wajib_ganti_password'] = 1;
            }
        }
        if (!empty($_FILES["ttd"]["name"])) {
            $data['ttd'] = $this->model_login->uploadfile();
        }

        $this->model_login->updatedata($data, $id);
        if ($email !== $id) {
            foreach (array('absen', 'pengajuan_izin', 'jadwal_karyawan', 'lembur', 'tukar_shift', 'audit_log') as $tabel) {
                if ($this->db->table_exists($tabel)) {
                    $this->db->where('email', $id)->update($tabel, array('email' => $email));
                }
            }
            if ($this->session->userdata('email') === $id) {
                $this->session->set_userdata('email', $email);
            }
        }
        $this->session->set_flashdata('user_message', '
				<script>Swal.fire("Berhasil", "Data berhasil diubah", "success");</script>
				');
        redirect(site_url('admin/user'));
    }

	// Input tanggal lahir format Indonesia dd/mm/yyyy (mis. 05/03/1998),
	// disimpan tetap sebagai date Y-m-d. Format Y-m-d lama tetap diterima.
	// Kosong -> '', tidak valid -> null, valid -> Y-m-d.
	private function parse_tanggal_lahir($tanggal)
	{
		$tanggal = trim((string) $tanggal);
		if ($tanggal === '') {
			return '';
		}
		foreach (array('d/m/Y', 'Y-m-d') as $format) {
			$dt = DateTime::createFromFormat($format, $tanggal);
			if ($dt && $dt->format($format) === $tanggal) {
				$tahun = (int) $dt->format('Y');
				return ($tahun >= 1900 && $dt <= new DateTime('today'))
					? $dt->format('Y-m-d') : null;
			}
		}
		return null;
	}

	private function tanggal_lahir_valid($tanggal)
	{
		return is_string($tanggal) && $tanggal !== ''
			&& $this->parse_tanggal_lahir($tanggal) === $tanggal;
	}

	// Nomor telepon: hanya angka, boleh + di awal, spasi/strip/tanda
	// kurung secukupnya, 7-15 digit, maksimal 20 karakter (kolom telepon).
	// Huruf atau simbol lain ditolak di server, bukan hanya di browser.
	private function telepon_valid($telepon)
	{
		$telepon = trim((string) $telepon);
		if ($telepon === '' || strlen($telepon) > 20) {
			return false;
		}
		if (!preg_match('/^\+?\(?[0-9][0-9\s\-()]*[0-9]\)?$/', $telepon)) {
			return false;
		}
		$jml_digit = strlen(preg_replace('/\D/', '', $telepon));
		return $jml_digit >= 7 && $jml_digit <= 15;
	}

	// ID karyawan otomatis: 4 huruf pertama jabatan (tanpa spasi/simbol,
	// mis. "IT Programmer" -> ITPR) + 5 angka acak. Dicek ke database dan
	// diulang bila bentrok, jadi ID selalu unik. Data lama tidak diubah.
	private function buat_id_karyawan($jabatan)
	{
		$huruf = preg_replace('/[^A-Za-z]/', '', (string) $jabatan);
		$prefix = strtoupper(substr($huruf, 0, 4));
		if ($prefix === '') {
			$prefix = 'KARY';
		}
		for ($percobaan = 0; $percobaan < 100; $percobaan++) {
			$nik = $prefix . random_int(10000, 99999);
			$ada = $this->db->where('nik', $nik)->count_all_results('login');
			if ($ada === 0) {
				return $nik;
			}
		}
		// Sangat jarang: 100x bentrok berturut-turut. Lebarkan angkanya.
		do {
			$nik = $prefix . random_int(100000, 999999);
		} while ($this->db->where('nik', $nik)->count_all_results('login') > 0);
		return $nik;
	}

	private function jumlah_admin()
	{
		return $this->db->where_in('level', array('admin', 'superadmin'))
			->count_all_results('login');
	}

	private function tolak($pesan)
	{
		$this->session->set_flashdata('user_message',
			'<script>Swal.fire("Tidak bisa", ' . json_encode($pesan) . ', "error");</script>');
		redirect(site_url('admin/user'));
	}

	public function delete()
	{
		if (strtoupper($this->input->method()) !== 'POST') {
			show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405);
			return;
		}
		$id = urldecode((string) $this->uri->segment(4));
		$this->load->model('model_login');
		$target = $this->model_login->selectdata($id);
		if (!$target) {
			$this->tolak('Pengguna tidak ditemukan.');
			return;
		}
		// Perlindungan: jangan sampai terkunci keluar dari aplikasi.
		if (strtolower($id) === strtolower((string) $this->session->userdata('email'))) {
			$this->tolak('Anda tidak bisa menghapus akun Anda sendiri. Minta admin lain yang menghapusnya bila memang perlu.');
			return;
		}
		if (in_array(strtolower((string) $target->level), array('admin', 'superadmin'), true)
			&& $this->jumlah_admin() <= 1) {
			$this->tolak('Tidak bisa menghapus admin terakhir. Buat akun admin lain dulu sebelum menghapus admin ini.');
			return;
		}
		// Bersihkan data terkait agar menu lain (jadwal/izin/lembur/tukar
		// shift) tidak menyisakan baris yatim atas nama pengguna terhapus.
		// Tabel absen sudah ON DELETE CASCADE, sisanya dibersihkan manual.
		foreach (array('jadwal_karyawan', 'pengajuan_izin', 'lembur', 'tukar_shift') as $tabel) {
			if ($this->db->table_exists($tabel)) {
				$this->db->where('email', $id)->delete($tabel);
			}
		}
		$this->model_login->deletedata($id);

		$this->session->set_flashdata('user_message', '<script>Swal.fire("Berhasil", "Data berhasil dihapus", "success");</script>');
		redirect(site_url('admin/user'));
	}
}
