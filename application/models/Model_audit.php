<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Model_audit extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensure_table();
    }

    public function ensure_table()
    {
        if (!$this->db->table_exists('audit_log')) {
            $this->db->query("CREATE TABLE audit_log (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(191) NOT NULL,
                action VARCHAR(100) NOT NULL,
                detail TEXT,
                ip_address VARCHAR(50),
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        }
    }

    public function log($username, $action, $detail = '')
    {
        $this->db->insert('audit_log', array(
            'username' => $username,
            'action' => $action,
            'detail' => $detail,
            'ip_address' => $this->input->ip_address(),
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    public function getdata($limit = 100)
    {
        $this->db->order_by('created_at', 'desc');
        $this->db->limit($limit);
        return $this->db->get('audit_log')->result();
    }
}
