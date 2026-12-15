<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Model_login extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensure_email_schema();
    }

    // Database lama (sebelum v1.6.0) masih memakai kolom username.
    // Migrasikan otomatis sekali agar simpan jadwal/absen tidak error
    // "Unknown column email" bila update-v1.6.0-email.sql belum diimport.
    public function ensure_email_schema()
    {
        if (!$this->db->table_exists('login') || !$this->db->field_exists('username', 'login')) {
            return;
        }
        $ref_tables = array('absen', 'pengajuan_izin', 'jadwal_karyawan', 'lembur', 'tukar_shift', 'audit_log');
        $this->db->query("UPDATE `login` SET `email` = CONCAT(`username`, '@contoh.com') WHERE `email` IS NULL OR `email` = ''");
        // Lepas FK absen -> login(username) bila ada.
        $fk = $this->db->query(
            "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'absen'
               AND REFERENCED_TABLE_NAME = 'login' LIMIT 1"
        )->row();
        if ($fk) {
            $this->db->query('ALTER TABLE `absen` DROP FOREIGN KEY `' . $fk->CONSTRAINT_NAME . '`');
        }
        foreach ($ref_tables as $t) {
            if ($this->db->table_exists($t) && $this->db->field_exists('username', $t)) {
                $this->db->query("UPDATE `$t` x JOIN `login` l ON l.`username` = x.`username` SET x.`username` = l.`email`");
            }
        }
        // Email jadi primary key, username dihapus.
        $indexes = $this->db->query(
            "SELECT DISTINCT INDEX_NAME FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'login'
               AND INDEX_NAME <> 'PRIMARY' AND COLUMN_NAME = 'email'"
        )->result();
        $drop = array('DROP PRIMARY KEY');
        foreach ($indexes as $ix) { $drop[] = 'DROP INDEX `' . $ix->INDEX_NAME . '`'; }
        $drop[] = 'DROP COLUMN `username`';
        $drop[] = 'ADD PRIMARY KEY (`email`)';
        $this->db->query('ALTER TABLE `login` ' . implode(', ', $drop));
        foreach ($ref_tables as $t) {
            if ($this->db->table_exists($t) && $this->db->field_exists('username', $t)) {
                $this->db->query("ALTER TABLE `$t` CHANGE `username` `email` varchar(191) NOT NULL");
            }
        }
        // Pasang lagi FK absen -> login(email); abaikan bila ada data yatim.
        if ($this->db->table_exists('absen')) {
            $debug = $this->db->db_debug;
            $this->db->db_debug = false;
            $this->db->query("ALTER TABLE `absen` ADD CONSTRAINT `fk_absen_login` FOREIGN KEY (`email`)
                REFERENCES `login` (`email`) ON DELETE CASCADE ON UPDATE CASCADE");
            $this->db->db_debug = $debug;
        }
    }

    public function getdata()
    {
        return $this->db->get('login')->result();
    }

    public function getdataby($array)
    {
        $this->db->where($array);
        return $this->db->get('login')->result();
    }

    public function countdata()
    {
        return $this->db->get('login')->num_rows();
    }

    public function countdataby($array)
    {
        $this->db->where($array);
        return $this->db->get('login')->num_rows();
    }
	
	public function insertdata($data)
	{
		$this->db->insert('login', $data);
		$this->db->insert_id();
    }

    public function deletedata($id)
    {
        $this->db->where('email', $id);
        $this->db->delete('login');
    }

    public function deletedataby($array)
    {
        $this->db->where($array);
        $this->db->delete('login');
    }

	public function selectdata($id)
	{
		$this->db->where('email', $id);
		return $this->db->get('login')->row();
	}

	public function selectdataby($array)
	{
		$this->db->where($array);
		return $this->db->get('login')->row();
	}
	
	public function updatedata($data, $id)
	{
		$this->db->where('email', $id);
		$this->db->update('login', $data);
	}
	
	// Periksa password terhadap nilai tersimpan.
	// Akun lama yang password-nya masih teks biasa tetap bisa login;
	// setelah berhasil, password-nya otomatis diganti menjadi hash.
	public function verify_password($email, $plain, $stored)
	{
		if ($stored === null || $stored === '') {
			return false;
		}
		$info = password_get_info($stored);
		if (!empty($info['algo'])) {
			if (!password_verify($plain, $stored)) {
				return false;
			}
			if (password_needs_rehash($stored, PASSWORD_DEFAULT)) {
				$this->updatedata(array('password' => password_hash($plain, PASSWORD_DEFAULT)), $email);
			}
			return true;
		}
		// Password lama (teks biasa): cocokkan, lalu upgrade ke hash.
		if (!hash_equals((string) $stored, (string) $plain)) {
			return false;
		}
		$this->updatedata(array('password' => password_hash($plain, PASSWORD_DEFAULT)), $email);
		return true;
	}
	
	public function cek_email($email)
	{
		$this->db->where('email', $email);
		return $this->db->get('login')->row();
        //print_r($this->db->get('login')->row()); exit;
    }

    public function uploadfile()
    {
        $config['upload_path']          = 'assets/upload/ttd/';
        // Tanda tangan hanya boleh gambar; file lain (mis. .php) ditolak.
        $config['allowed_types']        = 'jpg|jpeg|png';
        $config['file_name']            = 'ttd_' . str_replace('.', '', uniqid('', TRUE));
        $config['overwrite']            = false;
        $config['max_size']             = 1024; // 1MB
        $config['max_width']            = 2048;
        $config['max_height']           = 2048;
        $config['detect_mime']          = true;

        $this->load->library('upload', $config);

        if ($this->upload->do_upload('ttd')) {
            return $this->upload->data("file_name");
        }

        return "default.jpg";
    }

    public function deletefile($id)
    {
        $user = $this->selectdata($id);
        if ($user->ttd != "default.jpg") {
            $filename = explode(".", $user->ttd)[0];
            return array_map('unlink', glob(FCPATH . "assets/upload/ttd/$filename.*"));
        }
    }

    // Buat admin awal HANYA bila belum ada akun admin sama sekali.
    // Tidak pernah menimpa/mereset password akun yang sudah ada.
    public function ensure_default_admin()
    {
        $this->db->where_in('level', array('admin', 'superadmin'));
        if ($this->db->get('login')->num_rows() > 0) {
            return;
        }
        $this->db->where('email', 'admin@contoh.com');
        if ($this->db->get('login')->num_rows() > 0) {
            return;
        }
        $this->db->insert('login', array(
            'email' => 'admin@contoh.com',
            'password' => password_hash('admin123', PASSWORD_DEFAULT),
            'level' => 'admin',
            'nama_lengkap' => 'Administrator',
            'alamat' => '-',
            'telepon' => '-',
            'jkel' => '-',
            'nik' => '-',
            'email' => 'admin@contoh.com',
            'ttd' => 'default.jpg',
            'jabatan' => 'Administrator',
            'waktu' => date('Y-m-d H:i:s'),
        ));
    }


}
