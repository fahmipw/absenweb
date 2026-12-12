<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Absen extends CI_Controller
{

    function __construct()
    {
        parent::__construct();
        $folder = ($this->session->userdata('level') == "superadmin") ? "admin" : $this->session->userdata('level');
        if (strtolower($folder) != "karyawan") {
            $this->session->set_flashdata('pesan', 'Anda Belum Login');
            redirect(site_url('home/login'));
            exit;
        }
        $this->load->helper('url');
        $this->config->load('absensi', TRUE);
    }

    public function index()
    {
        $this->load->model('model_absen');
        $data['tabelabsen'] = $this->model_absen->getdataby([
            'username' => $this->session->userdata('username'),
            'DATE(waktu)' => date('Y-m-d'),
        ]);
        $data['content'] = 'view_absen';
        $data['title'] = 'Data Absen Anda Hari Ini';
        $this->load->view('karyawan/template', $data);
    }

    public function rekap()
    {
        $data['bulan'] = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
        $data['tahun'] = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
        $data['username'] = $this->session->userdata('username');

        $this->load->model('model_login');
        $data['tabellogin'] = $this->model_login->getdataby([
            'username' => $data['username'],
        ]);
        $data['content'] = 'view_rekap_absen';
        $data['title'] = 'Rekap Absen';
        $this->load->view('karyawan/template', $data);
    }

    public function save()
    {
        $username = $this->session->userdata('username');
        $checkinout = trim($this->input->post('checkinout'));
        $keterangan = trim($this->input->post('keterangan'));
        $barcode_code = strtoupper(trim($this->input->post('barcode_code')));
        $lat = trim($this->input->post('latitude'));
        $lng = trim($this->input->post('longitude'));
        $accuracy = trim((string) $this->input->post('accuracy_gps'));

        $this->load->model('model_absen');
        $this->model_absen->ensure_absen_columns();

        $this->load->library('user_agent');
        $device_info = $this->agent->agent_string();

        if (empty($barcode_code)) {
            $this->output->set_content_type('application/json');
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Anda harus melakukan scan barcode terlebih dahulu!']);
            return;
        }

        if (!$this->is_valid_barcode($barcode_code)) {
            $this->output->set_content_type('application/json');
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Kode barcode tidak valid atau sudah kedaluwarsa. Silakan scan ulang barcode hari ini!']);
            return;
        }

        if (empty($lat) || empty($lng)) {
            $this->output->set_content_type('application/json');
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Izin lokasi wajib diaktifkan untuk melakukan absen!']);
            return;
        }

        if (!is_numeric($lat) || !is_numeric($lng)
            || (float) $lat < -90 || (float) $lat > 90
            || (float) $lng < -180 || (float) $lng > 180) {
            $this->output->set_content_type('application/json');
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Koordinat lokasi tidak valid. Aktifkan GPS lalu coba lagi!']);
            return;
        }

        // Hitung jarak radius (Haversine formula)
        $office_lat = $this->config->item('absensi_office_lat', 'absensi');
        $office_lng = $this->config->item('absensi_office_lng', 'absensi');
        $office_radius = $this->config->item('absensi_max_radius_m', 'absensi');
        if ($office_lat === NULL || $office_lat === '') { $office_lat = -6.175392; }
        if ($office_lng === NULL || $office_lng === '') { $office_lng = 106.827153; }
        if ($office_radius === NULL || $office_radius === '' || (float) $office_radius <= 0) { $office_radius = 100; }

        $target_lat = (float) $office_lat;
        $target_lng = (float) $office_lng;
        $allowed_radius = (float) $office_radius;
        $earth_radius = 6371000;

        $dLat = deg2rad($lat - $target_lat);
        $dLon = deg2rad($lng - $target_lng);
        $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($target_lat)) * cos(deg2rad($lat)) * sin($dLon/2) * sin($dLon/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        $distance = $earth_radius * $c;

        // Audit: deteksi akurasi GPS buruk / potensi fake GPS
        $this->load->model('Model_audit');
        if ((!empty($accuracy) && (float) $accuracy > 150) || $distance == 0) {
            $this->Model_audit->log($username, 'Suspicious GPS', 'accuracy=' . $accuracy . 'm, distance=' . round($distance) . 'm');
        }

        if ($distance > $allowed_radius) {
            $this->output->set_content_type('application/json');
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Anda berada di luar radius ' . $allowed_radius . ' meter dari lokasi absensi! Jarak Anda: ' . round($distance) . ' meter.']);
            return;
        }

        $data = array(
            'id_absen' => uniqid(),
            'username' => $username,
            'waktu' => date('Y-m-d H:i:s'),
            'checkinout' => $checkinout,
            'keterangan' => $keterangan,
            'barcode_code' => $barcode_code,
            'device_info' => $device_info,
            'latitude' => $lat,
            'longitude' => $lng,
            'accuracy_gps' => is_numeric($accuracy) ? $accuracy : null,
            'distance_m' => round($distance, 2),
            'status_absen' => ($checkinout == 'Out') ? 'Pulang' : $this->get_attendance_status(),
        );

        $checkexisting = $this->model_absen->countdataby([
            'username' => $username,
            'DATE(waktu)' => date('Y-m-d'),
            'checkinout' => $checkinout,
        ]);
        if ($checkexisting > 0) {
            $this->output->set_content_type('application/json');
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Anda sudah absen Check-' . $checkinout . ' hari ini']);
            return;
        }

        $this->model_absen->insertdata($data);
        $this->output->set_content_type('application/json');
        $this->output->set_status_header(200);
        $message = ($checkinout == 'Out') ? 'Pulang' : 'Absen berhasil disubmit';
        echo json_encode(['status' => 'success', 'message' => $message]);
    }

    public function delete()
    {
        $id = $this->uri->segment(4);
        $this->load->model('model_absen');
        $this->model_absen->deletedata($id);

        redirect(site_url('karyawan/absen'));
    }

    private function get_daily_barcode_code()
    {
        $secret = $this->config->item('absensi_barcode_secret', 'absensi');
        if (empty($secret)) {
            $secret = 'GANTI-DENGAN-SECRET-ACAK-ANDA';
        }

        $hash = hash('sha256', $secret . date('Y-m-d'));
        return strtoupper(substr($hash, 0, 8));
    }

    private function is_valid_barcode($code)
    {
        return strtoupper(trim($code)) === $this->get_daily_barcode_code();
    }

    private function get_attendance_status()
    {
        $current_time = date('H:i:s');
        $work_start_time = $this->config->item('absensi_work_start', 'absensi') ?: '08:00:00';
        
        if ($current_time <= $work_start_time) {
            return 'Hadir';
        } else {
            $start = strtotime($work_start_time);
            $now = strtotime($current_time);
            $diff = $now - $start;
            
            $hours = floor($diff / 3600);
            $minutes = floor(($diff % 3600) / 60);
            
            if ($hours > 0) {
                return 'Hadir & Terlambat (' . $hours . ' Jam ' . $minutes . ' Menit)';
            } else {
                return 'Hadir & Terlambat (' . $minutes . ' Menit)';
            }
        }
    }
}
