<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Model_izin extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensure_table();
    }

    public function ensure_table()
    {
        if (!$this->db->table_exists('pengajuan_izin')) {
            $this->db->query("CREATE TABLE pengajuan_izin (
                id_izin VARCHAR(191) NOT NULL PRIMARY KEY,
                username VARCHAR(191) NOT NULL,
                jenis VARCHAR(50) NOT NULL,
                tanggal_mulai DATE NOT NULL,
                tanggal_selesai DATE NOT NULL,
                alasan TEXT,
                status VARCHAR(50) NOT NULL DEFAULT 'Pending',
                catatan_admin TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT NULL,
                KEY fk_izin_login (username)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        }
    }

    public function getdata($array = array())
    {
        if (!empty($array)) {
            $this->db->where($array);
        }
        $this->db->order_by('created_at', 'desc');
        return $this->db->get('pengajuan_izin')->result();
    }

    public function countdataby($array = array())
    {
        if (!empty($array)) {
            $this->db->where($array);
        }
        return $this->db->get('pengajuan_izin')->num_rows();
    }

    public function selectdata($id)
    {
        $this->db->where('id_izin', $id);
        return $this->db->get('pengajuan_izin')->row();
    }

    public function insertdata($data)
    {
        $this->db->insert('pengajuan_izin', $data);
        return $this->db->insert_id();
    }

    public function updatedata($data, $id)
    {
        $this->db->where('id_izin', $id);
        $this->db->update('pengajuan_izin', $data);
    }

    // Baris izin berstatus Disetujui yang mencakup tanggal $tgl (Y-m-d), atau null.
    public function approved_on($username, $tgl)
    {
        $this->db->where('username', $username);
        $this->db->where('status', 'Disetujui');
        $this->db->where('tanggal_mulai <=', $tgl);
        $this->db->where('tanggal_selesai >=', $tgl);
        return $this->db->get('pengajuan_izin')->row();
    }

    public function deletedata($id)
    {
        $this->db->where('id_izin', $id);
        $this->db->delete('pengajuan_izin');
    }
}
