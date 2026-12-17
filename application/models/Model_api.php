<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Token API untuk aplikasi Flutter. Token mentah hanya dikirim sekali
// saat login; database menyimpan hash SHA-256-nya saja.
class Model_api extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensure_table();
    }

    public function ensure_table()
    {
        $debug = $this->db->db_debug;
        try {
            $this->db->db_debug = false;
            if (!$this->db->table_exists('api_tokens')) {
                $this->db->query(
                    "CREATE TABLE IF NOT EXISTS `api_tokens` (
                        `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                        `email` varchar(191) NOT NULL,
                        `token_hash` char(64) NOT NULL,
                        `device` varchar(191) DEFAULT NULL,
                        `created_at` datetime NOT NULL,
                        `expires_at` datetime NOT NULL,
                        `last_used_at` datetime DEFAULT NULL,
                        PRIMARY KEY (`id`),
                        UNIQUE KEY `uq_api_token_hash` (`token_hash`),
                        KEY `idx_api_token_email` (`email`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
                );
            }
        } catch (Throwable $e) {
            log_message('error', 'API token table exception: ' . $e->getMessage());
        } finally {
            $this->db->db_debug = $debug;
        }
    }

    // Buat token baru (berlaku 30 hari). Mengembalikan token mentah.
    public function buat_token($email, $device = '')
    {
        $token = bin2hex(random_bytes(32));
        $this->db->insert('api_tokens', array(
            'email' => $email,
            'token_hash' => hash('sha256', $token),
            'device' => substr((string) $device, 0, 191),
            'created_at' => date('Y-m-d H:i:s'),
            'expires_at' => date('Y-m-d H:i:s', time() + 30 * 24 * 3600),
        ));
        return $token;
    }

    // Baris pengguna pemilik token bila token valid & belum kedaluwarsa.
    public function user_dari_token($token)
    {
        $token = trim((string) $token);
        if ($token === '' || strlen($token) > 200) {
            return null;
        }
        $row = $this->db->select('api_tokens.id AS token_id, api_tokens.email, api_tokens.expires_at')
            ->from('api_tokens')
            ->where('api_tokens.token_hash', hash('sha256', $token))
            ->get()->row();
        if (!$row || strtotime($row->expires_at) < time()) {
            return null;
        }
        $this->db->where('id', $row->token_id)
            ->update('api_tokens', array('last_used_at' => date('Y-m-d H:i:s')));
        $this->load->model('Model_login');
        return $this->Model_login->cek_email($row->email);
    }

    public function hapus_token($token)
    {
        $this->db->where('token_hash', hash('sha256', trim((string) $token)));
        $this->db->delete('api_tokens');
    }
}
