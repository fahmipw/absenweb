<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Master shift, jadwal karyawan (roster), hari libur, lembur, tukar shift.
// Tabel dibuat otomatis bila belum ada (instalasi lama cukup update file),
// dan shift contoh di-seed sekali saat tabel shift masih kosong.
class Model_shift extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensure_tables();
    }

    public function ensure_tables()
    {
        if (!$this->db->table_exists('shift_kerja')) {
            $this->db->query("CREATE TABLE shift_kerja (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                nama VARCHAR(100) NOT NULL,
                jam_mulai TIME NOT NULL,
                jam_selesai TIME NOT NULL,
                toleransi_menit INT NOT NULL DEFAULT 0,
                aktif TINYINT NOT NULL DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        if ($this->db->count_all('shift_kerja') == 0) {
            $this->db->insert_batch('shift_kerja', array(
                array('nama' => 'Shift Pagi',  'jam_mulai' => '07:00:00', 'jam_selesai' => '15:00:00', 'toleransi_menit' => 10),
                array('nama' => 'Shift Siang', 'jam_mulai' => '15:00:00', 'jam_selesai' => '23:00:00', 'toleransi_menit' => 10),
                array('nama' => 'Shift Malam', 'jam_mulai' => '23:00:00', 'jam_selesai' => '07:00:00', 'toleransi_menit' => 10),
            ));
        }
        if (!$this->db->table_exists('jadwal_karyawan')) {
            $this->db->query("CREATE TABLE jadwal_karyawan (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(191) NOT NULL,
                tanggal DATE NOT NULL,
                shift_id INT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_jadwal_user_tgl (email, tanggal),
                KEY idx_jadwal_tanggal (tanggal)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        if (!$this->db->table_exists('hari_libur')) {
            $this->db->query("CREATE TABLE hari_libur (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                tanggal DATE NOT NULL,
                nama VARCHAR(191) NOT NULL,
                UNIQUE KEY uq_libur_tanggal (tanggal)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        if (!$this->db->table_exists('lembur')) {
            $this->db->query("CREATE TABLE lembur (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(191) NOT NULL,
                tanggal DATE NOT NULL,
                jam_mulai DATETIME NOT NULL,
                jam_selesai DATETIME NOT NULL,
                durasi_menit INT NOT NULL DEFAULT 0,
                jenis VARCHAR(50) NOT NULL DEFAULT 'Pengajuan',
                alasan TEXT,
                status VARCHAR(50) NOT NULL DEFAULT 'Pending',
                catatan_admin TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT NULL,
                KEY idx_lembur_user_tgl (email, tanggal)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        if (!$this->db->table_exists('tukar_shift')) {
            $this->db->query("CREATE TABLE tukar_shift (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(191) NOT NULL,
                tanggal DATE NOT NULL,
                shift_id_baru INT NOT NULL,
                alasan TEXT,
                status VARCHAR(50) NOT NULL DEFAULT 'Pending',
                catatan_admin TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT NULL,
                KEY idx_tukar_user_tgl (email, tanggal)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        // Shift asal sebelum tukar disetujui, untuk mengembalikan jadwal
        // bila persetujuan diubah/dibatalkan lewat edit/hapus pengajuan.
        if (!$this->db->field_exists('shift_id_lama', 'tukar_shift')) {
            $this->db->query("ALTER TABLE tukar_shift ADD COLUMN shift_id_lama INT NULL AFTER shift_id_baru");
        }
    }

    // ---------- Shift ----------
    public function get_shift($only_active = false)
    {
        if ($only_active) { $this->db->where('aktif', 1); }
        $this->db->order_by('jam_mulai', 'asc');
        return $this->db->get('shift_kerja')->result();
    }

    public function select_shift($id)
    {
        $this->db->where('id', (int) $id);
        return $this->db->get('shift_kerja')->row();
    }

    public function insert_shift($data) { $this->db->insert('shift_kerja', $data); return $this->db->insert_id(); }
    public function update_shift($data, $id) { $this->db->where('id', (int) $id); $this->db->update('shift_kerja', $data); }
    public function delete_shift($id)
    {
        // Jadwal yang memakai shift ini ikut terhapus agar tidak yatim.
        $this->db->where('shift_id', (int) $id);
        $this->db->delete('jadwal_karyawan');
        $this->db->where('id', (int) $id);
        $this->db->delete('shift_kerja');
    }

    // Shift lintas hari bila jam selesai <= jam mulai (mis. 23:00-07:00).
    public static function lintas_hari($shift)
    {
        return strtotime($shift->jam_selesai) <= strtotime($shift->jam_mulai);
    }

    // Datetime mulai & selesai shift pada tanggal kerja tertentu.
    public static function rentang_shift($shift, $tanggal)
    {
        $mulai = strtotime($tanggal . ' ' . $shift->jam_mulai);
        $selesai = strtotime($tanggal . ' ' . $shift->jam_selesai);
        if ($selesai <= $mulai) { $selesai = strtotime('+1 day', $selesai); }
        return array($mulai, $selesai);
    }

    // ---------- Jadwal ----------
    public function set_jadwal($email, $tanggal, $shift_id)
    {
        $this->db->query(
            "INSERT INTO jadwal_karyawan (email, tanggal, shift_id) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE shift_id = VALUES(shift_id)",
            array($email, $tanggal, (int) $shift_id)
        );
    }

    public function get_jadwal_bulan($awal, $akhir, $email = null)
    {
        $this->db->select('jadwal_karyawan.*, shift_kerja.nama AS nama_shift, shift_kerja.jam_mulai, shift_kerja.jam_selesai, shift_kerja.toleransi_menit');
        $this->db->from('jadwal_karyawan');
        $this->db->join('shift_kerja', 'shift_kerja.id = jadwal_karyawan.shift_id', 'left');
        $this->db->where('jadwal_karyawan.tanggal >=', $awal);
        $this->db->where('jadwal_karyawan.tanggal <=', $akhir);
        if ($email !== null) { $this->db->where('jadwal_karyawan.email', $email); }
        $this->db->order_by('jadwal_karyawan.tanggal', 'asc');
        return $this->db->get()->result();
    }

    // Shift terjadwal seorang karyawan pada tanggal tertentu, atau null.
    public function shift_pada($email, $tanggal)
    {
        $this->db->select('shift_kerja.*');
        $this->db->from('jadwal_karyawan');
        $this->db->join('shift_kerja', 'shift_kerja.id = jadwal_karyawan.shift_id', 'inner');
        $this->db->where('jadwal_karyawan.email', $email);
        $this->db->where('jadwal_karyawan.tanggal', $tanggal);
        return $this->db->get()->row();
    }

    public function delete_jadwal($id)
    {
        $this->db->where('id', (int) $id);
        $this->db->delete('jadwal_karyawan');
    }

    // Hapus jadwal massal: karyawan terpilih x rentang tanggal.
    // Bila $hanya_libur, hanya tanggal Sabtu/Minggu & hari libur kalender
    // yang dihapus (mis. membatalkan jadwal akhir pekan yang terlanjur dibuat).
    public function delete_jadwal_massal($emails, $mulai, $selesai, $hanya_libur = false)
    {
        $this->db->where_in('email', $emails);
        $this->db->where('tanggal >=', $mulai);
        $this->db->where('tanggal <=', $selesai);
        if ($hanya_libur) {
            $this->db->group_start();
            $this->db->where('DAYOFWEEK(tanggal) IN (1, 7)', null, false);
            $this->db->or_where('tanggal IN (SELECT tanggal FROM hari_libur)', null, false);
            $this->db->group_end();
        }
        $this->db->delete('jadwal_karyawan');
        return $this->db->affected_rows();
    }

    // ---------- Hari libur ----------
    public function get_libur($awal = null, $akhir = null)
    {
        if ($awal) { $this->db->where('tanggal >=', $awal); }
        if ($akhir) { $this->db->where('tanggal <=', $akhir); }
        $this->db->order_by('tanggal', 'asc');
        return $this->db->get('hari_libur')->result();
    }

    public function libur_pada($tanggal)
    {
        $this->db->where('tanggal', $tanggal);
        return $this->db->get('hari_libur')->row();
    }

    public function insert_libur($tanggal, $nama)
    {
        $this->db->query(
            "INSERT INTO hari_libur (tanggal, nama) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE nama = VALUES(nama)",
            array($tanggal, $nama)
        );
    }

    public function delete_libur($id)
    {
        $this->db->where('id', (int) $id);
        $this->db->delete('hari_libur');
    }

    // ---------- Lembur ----------
    public function get_lembur($where = array())
    {
        if (!empty($where)) { $this->db->where($where); }
        $this->db->order_by('tanggal', 'desc');
        $this->db->order_by('id', 'desc');
        return $this->db->get('lembur')->result();
    }

    public function select_lembur($id)
    {
        $this->db->where('id', (int) $id);
        return $this->db->get('lembur')->row();
    }

    public function insert_lembur($data) { $this->db->insert('lembur', $data); return $this->db->insert_id(); }
    public function update_lembur($data, $id) { $this->db->where('id', (int) $id); $this->db->update('lembur', $data); }
    public function delete_lembur($id) { $this->db->where('id', (int) $id); $this->db->delete('lembur'); }

    // Catat kandidat lembur otomatis (status Pending, divalidasi admin).
    // Satu baris per karyawan+tanggal+jenis agar tidak dobel.
    public function catat_lembur_otomatis($email, $tanggal, $mulai_ts, $selesai_ts, $jenis, $alasan)
    {
        if ($selesai_ts <= $mulai_ts) { return false; }
        $menit = max(1, (int) ceil(($selesai_ts - $mulai_ts) / 60));
        $this->db->where('email', $email);
        $this->db->where('tanggal', $tanggal);
        $this->db->where('jenis', $jenis);
        $ada = $this->db->get('lembur')->row();
        $data = array(
            'jam_mulai' => date('Y-m-d H:i:s', $mulai_ts),
            'jam_selesai' => date('Y-m-d H:i:s', $selesai_ts),
            'durasi_menit' => $menit,
            'alasan' => $alasan,
        );
        if ($ada) {
            if ($ada->status !== 'Pending') { return false; } // sudah diputuskan admin
            $this->update_lembur($data, $ada->id);
            return $ada->id;
        }
        return $this->insert_lembur(array_merge($data, array(
            'email' => $email,
            'tanggal' => $tanggal,
            'jenis' => $jenis,
            'status' => 'Pending',
            'created_at' => date('Y-m-d H:i:s'),
        )));
    }

    // ---------- Tukar shift ----------
    public function get_tukar($where = array())
    {
        $this->db->select('tukar_shift.*, shift_kerja.nama AS nama_shift_baru, login.nama_lengkap AS nama_karyawan, login.jabatan AS jabatan_karyawan');
        $this->db->from('tukar_shift');
        $this->db->join('shift_kerja', 'shift_kerja.id = tukar_shift.shift_id_baru', 'left');
        // Inner join: baris tukar shift yatim (pengguna sudah dihapus) tidak tampil.
        $this->db->join('login', 'login.email = tukar_shift.email', 'inner');
        if (!empty($where)) { $this->db->where($where); }
        $this->db->order_by('tukar_shift.created_at', 'desc');
        return $this->db->get()->result();
    }

    public function select_tukar($id)
    {
        $this->db->where('id', (int) $id);
        return $this->db->get('tukar_shift')->row();
    }

    public function insert_tukar($data) { $this->db->insert('tukar_shift', $data); return $this->db->insert_id(); }
    public function update_tukar($data, $id) { $this->db->where('id', (int) $id); $this->db->update('tukar_shift', $data); }
    public function delete_tukar($id) { $this->db->where('id', (int) $id); $this->db->delete('tukar_shift'); }

    // Baris jadwal seorang karyawan pada satu tanggal, atau null.
    public function jadwal_pada($email, $tanggal)
    {
        $this->db->where('email', $email);
        $this->db->where('tanggal', $tanggal);
        return $this->db->get('jadwal_karyawan')->row();
    }

    public function delete_jadwal_user_tgl($email, $tanggal)
    {
        $this->db->where('email', $email);
        $this->db->where('tanggal', $tanggal);
        $this->db->delete('jadwal_karyawan');
    }
}
