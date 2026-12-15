<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Model_login extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensure_email_schema();
        $this->ensure_tanggal_lahir_schema();
    }

    // Database lama (sebelum v1.6.0) masih memakai kolom username.
    // Migrasikan otomatis sekali agar simpan jadwal/absen tidak error
    // "Unknown column email" bila update-v1.6.0-email.sql belum diimport.
    public function ensure_email_schema()
    {
        $debug = $this->db->db_debug;
        try {
            $this->db->db_debug = false;
            if (!$this->db->table_exists('login') || !$this->db->field_exists('username', 'login')) {
                return;
            }
            $q = function ($sql) {
                try { $ok = $this->db->query($sql); } catch (Throwable $e) { $ok = false; log_message('error', 'Migrasi email gagal: ' . $e->getMessage()); return false; }
                if (!$ok) {
                    $err = $this->db->error();
                    log_message('error', 'Migrasi email gagal: ' . (isset($err['message']) ? $err['message'] : $sql));
                }
                return $ok;
            };
            // 1. Kolom email mungkin belum ada di database sangat lama.
            if (!$this->db->field_exists('email', 'login')) {
                $q("ALTER TABLE `login` ADD COLUMN `email` varchar(191) NULL");
            }
            // Index unik email lama dilepas dulu agar perbaikan duplikat tidak gagal.
            $early = $this->db->query(
                "SELECT DISTINCT INDEX_NAME FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'login'
                   AND INDEX_NAME <> 'PRIMARY' AND COLUMN_NAME IN ('email','username')"
            )->result();
            foreach ($early as $ix) { $q('ALTER TABLE `login` DROP INDEX `' . $ix->INDEX_NAME . '`'); }
            // 2. Email kosong/duplikat dibuat unik agar bisa jadi primary key.
            $rows = $this->db->query("SELECT `username`, `email` FROM `login`")->result();
            $seen = array();
            // Tahap 1: email yang sudah terisi dipertahankan pemiliknya.
            foreach ($rows as $r) {
                $e = trim((string) $r->email);
                if ($e !== '' && !isset($seen[strtolower($e)])) { $seen[strtolower($e)] = $r->username; }
            }
            foreach ($rows as $r) {
                $email = trim((string) $r->email);
                if ($email === '') {
                    $email = preg_replace('/[^A-Za-z0-9._-]/', '.', (string) $r->username) . '@contoh.com';
                }
                $base = $email; $n = 1;
                while (isset($seen[strtolower($email)]) && $seen[strtolower($email)] !== $r->username) {
                    $n++;
                    $parts = explode('@', $base, 2);
                    $email = $parts[0] . '+' . preg_replace('/[^A-Za-z0-9._-]/', '.', (string) $r->username) . ($n > 2 ? $n : '') . '@' . (isset($parts[1]) ? $parts[1] : 'contoh.com');
                }
                $seen[strtolower($email)] = $r->username;
                if ($email !== (string) $r->email) {
                    try { $this->db->where('username', $r->username)->update('login', array('email' => $email)); }
                    catch (Throwable $e) { log_message('error', 'Migrasi email update gagal: ' . $e->getMessage()); }
                }
            }
            // 3. Lepas SEMUA FK yang mereferensikan login.
            $fks = $this->db->query(
                "SELECT TABLE_NAME, CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME = 'login'"
            )->result();
            foreach ($fks as $fk) {
                $q('ALTER TABLE `' . $fk->TABLE_NAME . '` DROP FOREIGN KEY `' . $fk->CONSTRAINT_NAME . '`');
            }
            // 4. Pindahkan referensi username -> email, lalu rename kolom.
            $ref_tables = array('absen', 'pengajuan_izin', 'jadwal_karyawan', 'lembur', 'tukar_shift', 'audit_log');
            foreach ($ref_tables as $t) {
                if ($this->db->table_exists($t) && $this->db->field_exists('username', $t)) {
                    $q("UPDATE `$t` x JOIN `login` l ON l.`username` = x.`username` SET x.`username` = l.`email`");
                    if (!$this->db->field_exists('email', $t)) {
                        $q("ALTER TABLE `$t` CHANGE `username` `email` varchar(191) NOT NULL");
                    }
                }
            }
            // 5. Login: email NOT NULL + primary key, username dihapus (bertahap).
            $q("ALTER TABLE `login` MODIFY `email` varchar(191) NOT NULL");
            $indexes = $this->db->query(
                "SELECT DISTINCT INDEX_NAME FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'login'
                   AND INDEX_NAME <> 'PRIMARY' AND COLUMN_NAME IN ('email','username')"
            )->result();
            foreach ($indexes as $ix) { $q('ALTER TABLE `login` DROP INDEX `' . $ix->INDEX_NAME . '`'); }
            $pk = $this->db->query(
                "SELECT COLUMN_NAME FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'login' AND INDEX_NAME = 'PRIMARY'"
            )->result();
            $pk_cols = array_map(function ($x) { return $x->COLUMN_NAME; }, $pk);
            if ($pk_cols !== array('email')) {
                if (!empty($pk_cols)) { $q('ALTER TABLE `login` DROP PRIMARY KEY'); }
                $q('ALTER TABLE `login` ADD PRIMARY KEY (`email`)');
            }
            if ($this->db->field_exists('username', 'login')) {
                $q('ALTER TABLE `login` DROP COLUMN `username`');
            }
            // 6. Pasang ulang FK absen bila data valid; gagal = log saja.
            if ($this->db->table_exists('absen') && $this->db->field_exists('email', 'absen')) {
                $exists = $this->db->query(
                    "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'absen'
                       AND REFERENCED_TABLE_NAME = 'login' LIMIT 1"
                )->row();
                if (!$exists) {
                    $q("ALTER TABLE `absen` ADD CONSTRAINT `fk_absen_login` FOREIGN KEY (`email`)
                        REFERENCES `login` (`email`) ON DELETE CASCADE ON UPDATE CASCADE");
                }
            }
        } catch (Throwable $e) {
            log_message('error', 'Migrasi email exception: ' . $e->getMessage());
        } finally {
            $this->db->db_debug = $debug;
        }
    }

    // Kolom tanggal lahir + penanda wajib ganti password (password awal
    // ddmmyyyy). Database lama ditambah otomatis, aman tanpa 500;
    // akun lama wajib_ganti_password=0 sehingga tidak terkunci.
    public function ensure_tanggal_lahir_schema()
    {
        $debug = $this->db->db_debug;
        try {
            $this->db->db_debug = false;
            if (!$this->db->table_exists('login')) {
                return;
            }
            if (!$this->db->field_exists('tanggal_lahir', 'login')) {
                $this->db->query("ALTER TABLE `login` ADD COLUMN `tanggal_lahir` date NULL DEFAULT NULL");
            }
            if (!$this->db->field_exists('wajib_ganti_password', 'login')) {
                $this->db->query("ALTER TABLE `login` ADD COLUMN `wajib_ganti_password` tinyint(1) NOT NULL DEFAULT 0");
            }
        } catch (Throwable $e) {
            log_message('error', 'Migrasi tanggal lahir exception: ' . $e->getMessage());
        } finally {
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
