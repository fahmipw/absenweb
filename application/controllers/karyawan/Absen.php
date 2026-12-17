<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Absen extends CI_Controller
{

    function __construct()
    {
        parent::__construct();
        cek_wajib_ganti_password();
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
            'email' => $this->session->userdata('email'),
            'DATE(waktu)' => date('Y-m-d'),
        ]);
        $data['content'] = 'view_absen';
        $data['title'] = 'Data Absen Anda Hari Ini';
        $this->load->view('karyawan/template', $data);
    }

    public function rekap()
    {
        list($data['bulan_dari'], $data['tahun_dari'], $data['bulan_sampai'],
            $data['tahun_sampai'], $jumlah_bulan, $data['filter_error']) = rekap_rentang_parse($_GET);
        $data['bulan'] = $data['bulan_dari'];
        $data['tahun'] = $data['tahun_dari'];
        $data['periode_label'] = rekap_periode_label($data['bulan_dari'], $data['tahun_dari'], $data['bulan_sampai'], $data['tahun_sampai']);
        $data['email'] = $this->session->userdata('email');

        $this->load->model('model_login');
        $data['tabellogin'] = $this->model_login->getdataby([
            'email' => $data['email'],
        ]);
        // Ringkasan dihitung di sini; baris detail dimuat server-side
        // lewat rekap_datatable().
        $rekap = rekap_absensi_rentang($data['tabellogin'], $data['bulan_dari'], $data['tahun_dari'], $data['bulan_sampai'], $data['tahun_sampai']);
        $data['rekap_ringkasan'] = $rekap['ringkasan'];
        $data['content'] = 'view_rekap_absen';
        $data['title'] = 'Rekap Absensi Saya';
        $this->load->view('karyawan/template', $data);
    }

    // DataTables server-side: Rekap Absensi saya (hasil hitungan rentang bulan,
    // pencarian/sortir/paging di server). Tanpa export untuk karyawan.
    public function rekap_datatable()
    {
        $req = dt_request();
        list($bulan, $tahun, $bulan_sampai, $tahun_sampai, $jumlah_bulan, $error) = rekap_rentang_parse($_POST);
        if ($error !== null) {
            $this->output->set_status_header(422)->set_content_type('application/json');
            echo json_encode(array('error' => $error));
            return;
        }
        $this->load->model('model_login');
        $tabellogin = $this->model_login->getdataby(array(
            'email' => $this->session->userdata('email'),
        ));
        $rekap = rekap_absensi_rentang($tabellogin, $bulan, $tahun, $bulan_sampai, $tahun_sampai);
        list($total, $filtered, $page) = dt_rekap_page($rekap['rows'], $req);
        $data = array();
        foreach ($page as $r) { $data[] = dt_rekap_cells($r); }
        dt_respond($req, $total, $filtered, $data);
    }

    public function save()
    {
        $email = $this->session->userdata('email');
        $checkinout = trim($this->input->post('checkinout'));
        $keterangan = trim($this->input->post('keterangan'));
        $barcode_code = strtoupper(trim($this->input->post('barcode_code')));
        $lat = trim($this->input->post('latitude'));
        $lng = trim($this->input->post('longitude'));
        $accuracy = trim((string) $this->input->post('accuracy_gps'));

        $this->load->model('model_absen');
        $this->model_absen->ensure_absen_columns();

        // Wajib jaringan kantor (bila diaktifkan admin): absen hanya
        // dari IP publik kantor terdaftar. IP dibaca dari REMOTE_ADDR
        // saja, header proxy tidak dipercaya. Di mode demo dilewati.
        $demo = function_exists('demo_mode') && demo_mode();
        if (!$demo && $this->config->item('absensi_wajib_jaringan_kantor', 'absensi')) {
            $ip = ip_pengunjung();
            $daftar_ip = daftar_ip_kantor_dari_teks($this->config->item('absensi_ip_kantor', 'absensi'));
            if (!in_array($ip, $daftar_ip, true)) {
                $this->load->model('Model_audit');
                $this->Model_audit->log($email, 'Absen Ditolak Jaringan',
                    'ip=' . $ip . ' tidak terdaftar sebagai IP kantor, scan ditolak');
                $this->output->set_content_type('application/json');
                $this->output->set_status_header(400);
                echo json_encode(['status' => 'error', 'message' => 'Absen ditolak: Anda tidak tersambung ke jaringan kantor. Sambungkan HP ke Wi-Fi kantor, lalu coba lagi!']);
                return;
            }
        }

        // Validasi logika absen: hanya In/Out yang diterima.
        if (!in_array($checkinout, array('In', 'Out'), true)) {
            $this->output->set_content_type('application/json');
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Pilihan absen tidak valid. Pilih Check In atau Check Out!']);
            return;
        }

        // Pasangan Check In/Out terakhir: Check Out dini hari tetap nyambung
        // ke Check In shift malam hari sebelumnya.
        $this->load->model('Model_shift');
        $now = time();
        $in_terbuka = $this->cari_in_terbuka($email);
        $tanggal_kerja = date('Y-m-d');
        if ($checkinout === 'Out' && $in_terbuka) {
            $tanggal_kerja = date('Y-m-d', strtotime($in_terbuka->waktu));
        }
        if ($checkinout === 'In') {
            // Check In lewat tengah malam untuk shift malam kemarin.
            $shift_kemarin = $this->Model_shift->shift_pada($email, date('Y-m-d', strtotime('-1 day')));
            if ($shift_kemarin && Model_shift::lintas_hari($shift_kemarin)) {
                list($mulai_kemarin, $selesai_kemarin) = Model_shift::rentang_shift($shift_kemarin, date('Y-m-d', strtotime('-1 day')));
                if ($now >= $mulai_kemarin && $now <= $selesai_kemarin && !$this->Model_shift->shift_pada($email, $tanggal_kerja)) {
                    $tanggal_kerja = date('Y-m-d', strtotime('-1 day'));
                }
            }
        }
        $shift_hari_ini = $this->Model_shift->shift_pada($email, $tanggal_kerja);

        // Sedang izin/cuti/sakit yang disetujui pada tanggal kerja: ditolak.
        $this->load->model('Model_izin');
        $izin = $this->Model_izin->approved_on($email, $tanggal_kerja);
        if ($izin) {
            $this->output->set_content_type('application/json');
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Anda sedang ' . $izin->jenis . ' yang disetujui hari ini, jadi tidak perlu absen. Hubungi admin bila ada kekeliruan.']);
            return;
        }

        // Check Out wajib ada Check In yang belum ditutup (maks 36 jam).
        if ($checkinout === 'Out' && !$in_terbuka) {
            $this->output->set_content_type('application/json');
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Anda belum Check In, jadi belum bisa Check Out.']);
            return;
        }
        // Check In ganda: masih ada Check In terbuka / sudah Check In tanggal kerja.
        if ($checkinout === 'In' && $in_terbuka) {
            $this->output->set_content_type('application/json');
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Anda sudah Check In dan belum Check Out.']);
            return;
        }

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

        // Deteksi fake GPS: akurasi sangat buruk (>150m) atau koordinat
        // persis di titik kantor (jarak 0m) pola khas aplikasi lokasi
        // palsu pihak ketiga. Dicatat di Audit Log dan scan DITOLAK,
        // absen tidak tercatat.
        $this->load->model('Model_audit');
        $fake_gps = (!empty($accuracy) && (float) $accuracy > 150) || $distance == 0;
        if ($fake_gps) {
            $this->Model_audit->log($email, 'Suspicious GPS', 'accuracy=' . $accuracy . 'm, distance=' . round($distance) . 'm');
            $this->output->set_content_type('application/json');
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Absen ditolak: lokasi terdeteksi tidak wajar (potensi fake GPS). Matikan aplikasi lokasi palsu, aktifkan GPS, lalu coba lagi di tempat terbuka!']);
            return;
        }

        // Deteksi mock location native aplikasi Android: plugin
        // MockLocation membaca Location.isMock()/isFromMockProvider()
        // yang tidak bisa dibaca browser. gps_mock=1 berarti lokasi
        // berasal dari aplikasi fake GPS. Dicatat dan DITOLAK.
        if ((string) $this->input->post('gps_mock') === '1') {
            $this->Model_audit->log($email, 'Suspicious GPS', 'mock location Android terdeteksi (isMock), scan ditolak');
            $this->output->set_content_type('application/json');
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Absen ditolak: lokasi terdeteksi tidak wajar (potensi fake GPS). Matikan aplikasi lokasi palsu, aktifkan GPS, lalu coba lagi di tempat terbuka!']);
            return;
        }

        // Deteksi perpindahan tidak masuk akal (impossible travel):
        // bandingkan dengan absen terakhir karyawan yang sama. Lompatan
        // jauh (>= 5 km) dengan kecepatan tersirat > 900 km/jam pola
        // khas fake GPS pihak ketiga. Absen pertama tanpa riwayat
        // tidak ditolak karena ini. Dicatat Suspicious GPS, DITOLAK.
        $terakhir = $this->db->select('waktu, latitude, longitude')
            ->from('absen')
            ->where('email', $email)
            ->where('latitude IS NOT NULL', null, false)
            ->where('longitude IS NOT NULL', null, false)
            ->order_by('waktu', 'desc')
            ->limit(1)
            ->get()->row();
        if ($terakhir && is_numeric($terakhir->latitude) && is_numeric($terakhir->longitude)) {
            $dLat2 = deg2rad((float) $lat - (float) $terakhir->latitude);
            $dLon2 = deg2rad((float) $lng - (float) $terakhir->longitude);
            $a2 = sin($dLat2/2) * sin($dLat2/2) + cos(deg2rad((float) $terakhir->latitude)) * cos(deg2rad((float) $lat)) * sin($dLon2/2) * sin($dLon2/2);
            $jarak_lompat = $earth_radius * 2 * atan2(sqrt($a2), sqrt(1-$a2));
            $selang_detik = $now - strtotime($terakhir->waktu);
            $kecepatan = ($selang_detik > 0) ? ($jarak_lompat / 1000) / ($selang_detik / 3600) : PHP_FLOAT_MAX;
            if ($jarak_lompat >= 5000 && $kecepatan > 900) {
                $this->Model_audit->log($email, 'Suspicious GPS', 'impossible travel: lompat ' . round($jarak_lompat / 1000) . 'km dalam ' . max(0, round($selang_detik / 60)) . ' menit (' . round($kecepatan) . ' km/jam) dari absen terakhir');
                $this->output->set_content_type('application/json');
                $this->output->set_status_header(400);
                echo json_encode(['status' => 'error', 'message' => 'Absen ditolak: lokasi terdeteksi tidak wajar (potensi fake GPS). Matikan aplikasi lokasi palsu, aktifkan GPS, lalu coba lagi di tempat terbuka!']);
                return;
            }
        }

        // Deteksi GPS diam/statis + getaran buatan. Sampel GPS WAJIB:
        // browser mengirim beberapa sampel (watchPosition) saat scan.
        // Kurang dari 4 sampel / rentang di bawah 3 detik ditolak minta
        // coba lagi (bukan fallback lolos). >= 4 sampel identik persis
        // variansi 0 dalam >= 3 detik ditolak tanpa syarat tambahan.
        // Getaran sangat kecil (< 1m) + 2 sinyal buatan (akurasi identik
        // terus, altitude kosong terus, speed/heading kosong/0 terus,
        // interval timestamp terlalu teratur) juga ditolak. Absen yang
        // lolos tapi membawa sinyal ringan tetap dicatat Suspicious GPS
        // (tidak ditolak) agar admin bisa melihatnya di Audit Log.
        $sampel_raw = $this->input->post('gps_samples');
        $sampel = is_string($sampel_raw) ? json_decode($sampel_raw, true) : null;
        $titik = array();
        if (is_array($sampel)) {
            foreach (array_slice($sampel, -30) as $smp) {
                if (!is_array($smp) || !isset($smp['lat'], $smp['lng'], $smp['t'])
                    || !is_numeric($smp['lat']) || !is_numeric($smp['lng']) || !is_numeric($smp['t'])) {
                    continue;
                }
                $titik[] = array(
                    'lat' => (float) $smp['lat'], 'lng' => (float) $smp['lng'],
                    't' => (float) $smp['t'],
                    'acc' => (isset($smp['acc']) && is_numeric($smp['acc'])) ? (float) $smp['acc'] : null,
                    'alt' => (isset($smp['alt']) && is_numeric($smp['alt'])) ? (float) $smp['alt'] : null,
                    'spd' => (isset($smp['spd']) && is_numeric($smp['spd'])) ? (float) $smp['spd'] : null,
                    'hdg' => (isset($smp['hdg']) && is_numeric($smp['hdg'])) ? (float) $smp['hdg'] : null,
                );
            }
        }
        $valid = count($titik);
        $rentang_detik = 0;
        if ($valid > 1) {
            $ts = array_column($titik, 't');
            $rentang_detik = (max($ts) - min($ts)) / 1000;
        }
        if ($valid < 4 || $rentang_detik < 3) {
            $this->Model_audit->log($email, 'Suspicious GPS', 'sampel GPS tidak cukup: ' . $valid . ' sampel dalam ' . round($rentang_detik, 1) . ' detik (wajib >=4 sampel / >=3 detik), scan ditolak');
            $this->output->set_content_type('application/json');
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Absen ditolak: data GPS belum cukup untuk verifikasi lokasi. Aktifkan GPS akurasi tinggi, tunggu beberapa detik di tempat terbuka, lalu scan lagi!']);
            return;
        }
        usort($titik, function ($a, $b) { return $a['t'] < $b['t'] ? -1 : 1; });
        $unik = array();
        $acc_list = array();
        $alt_ada = false;
        $spd_hdg_kosong = true;
        foreach ($titik as $tp) {
            $unik[sprintf('%.10F|%.10F', $tp['lat'], $tp['lng'])] = true;
            if ($tp['acc'] !== null) { $acc_list[] = $tp['acc']; }
            if ($tp['alt'] !== null) { $alt_ada = true; }
            if (($tp['spd'] !== null && $tp['spd'] > 0) || ($tp['hdg'] !== null && $tp['hdg'] > 0)) { $spd_hdg_kosong = false; }
        }
        // Sebaran maksimum antar sampel (meter).
        $sebaran = 0;
        for ($i = 0; $i < $valid; $i++) {
            for ($j = $i + 1; $j < $valid; $j++) {
                $dLa = deg2rad($titik[$j]['lat'] - $titik[$i]['lat']);
                $dLo = deg2rad($titik[$j]['lng'] - $titik[$i]['lng']);
                $aa = sin($dLa/2) * sin($dLa/2) + cos(deg2rad($titik[$i]['lat'])) * cos(deg2rad($titik[$j]['lat'])) * sin($dLo/2) * sin($dLo/2);
                $sebaran = max($sebaran, $earth_radius * 2 * atan2(sqrt($aa), sqrt(1-$aa)));
            }
        }
        $sinyal = array();
        if ($acc_list && count(array_unique(array_map(function ($v) { return sprintf('%.3F', $v); }, $acc_list))) === 1) { $sinyal[] = 'akurasi identik terus'; }
        if (!$alt_ada) { $sinyal[] = 'altitude kosong terus'; }
        if ($spd_hdg_kosong) { $sinyal[] = 'speed/heading kosong/0 terus'; }
        $interval = array();
        for ($i = 1; $i < $valid; $i++) { $interval[] = $titik[$i]['t'] - $titik[$i-1]['t']; }
        if (count($interval) >= 3 && (max($interval) - min($interval)) <= 50) { $sinyal[] = 'interval sampel terlalu teratur'; }
        $detail_gps = $valid . ' sampel dalam ' . round($rentang_detik, 1) . ' detik, sebaran ' . round($sebaran, 2) . 'm'
            . ($sinyal ? ', sinyal: ' . implode('; ', $sinyal) : ', tanpa sinyal buatan');
        $tolak_gps = null;
        if (count($unik) === 1) {
            $tolak_gps = 'GPS statis: koordinat identik persis (variansi 0), ' . $detail_gps;
        } elseif ($sebaran < 1 && count($sinyal) >= 2) {
            $tolak_gps = 'GPS getaran buatan: sebaran <1m dengan ' . count($sinyal) . ' sinyal buatan, ' . $detail_gps;
        }
        if ($tolak_gps !== null) {
            $this->Model_audit->log($email, 'Suspicious GPS', $tolak_gps . ', scan ditolak');
            $this->output->set_content_type('application/json');
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Absen ditolak: lokasi terdeteksi tidak wajar (potensi fake GPS). Matikan aplikasi lokasi palsu, aktifkan GPS, lalu coba lagi di tempat terbuka!']);
            return;
        }
        // Lolos tapi ada sinyal ringan: catat untuk admin, tidak ditolak.
        $catat_ringan = null;
        if (($sebaran < 2 && count($sinyal) >= 1) || count($sinyal) >= 2) {
            $catat_ringan = 'sinyal GPS mencurigakan ringan (absen diterima): ' . $detail_gps;
        }

        if ($distance > $allowed_radius) {
            $this->output->set_content_type('application/json');
            $this->output->set_status_header(400);
            echo json_encode(['status' => 'error', 'message' => 'Anda berada di luar radius ' . $allowed_radius . ' meter dari lokasi absensi! Jarak Anda: ' . round($distance) . ' meter.']);
            return;
        }

        $data = array(
            'id_absen' => uniqid(),
            'email' => $email,
            'waktu' => date('Y-m-d H:i:s'),
            'checkinout' => $checkinout,
            'keterangan' => $keterangan,
            'barcode_code' => $barcode_code,
            'device_info' => $device_info,
            'latitude' => $lat,
            'longitude' => $lng,
            'accuracy_gps' => is_numeric($accuracy) ? $accuracy : null,
            'distance_m' => round($distance, 2),
            'status_absen' => ($checkinout == 'Out') ? 'Check Out' : $this->get_attendance_status($shift_hari_ini, $tanggal_kerja),
        );

        if ($checkinout === 'In') {
            $sudah = $this->model_absen->countdataby([
                'email' => $email,
                'DATE(waktu)' => $tanggal_kerja,
                'checkinout' => 'In',
            ]);
            // Check In dini hari untuk shift malam kemarin tercatat di tanggal
            // kalender hari ini, jadi cek juga hari ini.
            if ($tanggal_kerja !== date('Y-m-d')) {
                $sudah += $this->model_absen->countdataby([
                    'email' => $email,
                    'DATE(waktu)' => date('Y-m-d'),
                    'checkinout' => 'In',
                ]);
            }
            if ($sudah > 0) {
                $this->output->set_content_type('application/json');
                $this->output->set_status_header(400);
                echo json_encode(['status' => 'error', 'message' => 'Anda sudah Check In hari ini']);
                return;
            }
        }

        $this->model_absen->insertdata($data);

        if (!empty($catat_ringan)) {
            $this->Model_audit->log($email, 'Suspicious GPS', $catat_ringan);
        }

        $pesan_lembur = '';
        if ($checkinout === 'Out' && $in_terbuka) {
            $pesan_lembur = $this->catat_lembur_setelah_checkout($email, $tanggal_kerja, $shift_hari_ini, strtotime($in_terbuka->waktu), $now);
        }

        $this->output->set_content_type('application/json');
        $this->output->set_status_header(200);
        $message = ($checkinout == 'Out') ? 'Check Out berhasil. Hati-hati di jalan!' : 'Check In berhasil tercatat.';
        if ($pesan_lembur !== '') { $message .= ' ' . $pesan_lembur; }
        echo json_encode(['status' => 'success', 'message' => $message]);
    }

    // Karyawan tidak boleh menghapus catatan absensi (milik sendiri apalagi
    // orang lain). Koreksi absensi dilakukan admin.
    public function delete()
    {
        show_error('Karyawan tidak dapat menghapus data absensi. Hubungi admin bila ada koreksi.', 403);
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

    // Check In terakhir (maks 36 jam) yang belum ada Check Out sesudahnya.
    private function cari_in_terbuka($email)
    {
        $this->db->where('email', $email);
        $this->db->where('waktu >=', date('Y-m-d H:i:s', time() - 36 * 3600));
        $this->db->order_by('waktu', 'asc');
        $terbuka = null;
        foreach ($this->db->get('absen')->result() as $row) {
            if ($row->checkinout === 'In') { $terbuka = $row; }
            elseif ($row->checkinout === 'Out') { $terbuka = null; }
        }
        return $terbuka;
    }

    // Setelah Check Out: catat kandidat lembur (status Pending, divalidasi
    // admin). Hari libur -> seluruh durasi kerja jadi lembur hari libur.
    // Hari biasa -> kelebihan dari jam selesai shift (min. 30 menit).
    private function catat_lembur_setelah_checkout($email, $tanggal_kerja, $shift, $in_ts, $out_ts)
    {
        $libur = $this->Model_shift->libur_pada($tanggal_kerja);
        $akhir_pekan = ((int) date('N', strtotime($tanggal_kerja)) >= 6);
        if (($libur || $akhir_pekan) && !$shift) {
            $nama = $libur ? $libur->nama : 'akhir pekan';
            $id = $this->Model_shift->catat_lembur_otomatis($email, $tanggal_kerja, $in_ts, $out_ts, 'Hari Libur', 'Bekerja di hari libur (' . $nama . '), tercatat otomatis dari Check In/Out.');
            return $id ? 'Kerja di hari libur tercatat sebagai lembur dan menunggu persetujuan admin.' : '';
        }
        if ($shift) {
            list($mulai_shift, $selesai_shift) = Model_shift::rentang_shift($shift, $tanggal_kerja);
            if ($out_ts - $selesai_shift >= 30 * 60) {
                $id = $this->Model_shift->catat_lembur_otomatis($email, $tanggal_kerja, $selesai_shift, $out_ts, 'Otomatis', 'Check Out melewati jam selesai ' . $shift->nama . ', tercatat otomatis.');
                return $id ? 'Kelebihan jam kerja tercatat sebagai lembur dan menunggu persetujuan admin.' : '';
            }
        }
        return '';
    }

    private function get_attendance_status($shift = null, $tanggal_kerja = null)
    {
        $now = time();
        if ($shift) {
            list($mulai_shift, $selesai_shift) = Model_shift::rentang_shift($shift, $tanggal_kerja ?: date('Y-m-d'));
            $batas = $mulai_shift + ((int) $shift->toleransi_menit * 60);
            if ($now <= $batas) {
                return 'Hadir';
            }
            $diff = $now - $mulai_shift;
        } else {
            $work_start_time = $this->config->item('absensi_work_start', 'absensi') ?: '08:00:00';
            $start = strtotime(date('Y-m-d') . ' ' . $work_start_time);
            if ($now <= $start) {
                return 'Hadir';
            }
            $diff = $now - $start;
        }
        $hours = floor($diff / 3600);
        $minutes = floor(($diff % 3600) / 60);
        if ($hours > 0) {
            return 'Hadir & Terlambat (' . $hours . ' Jam ' . $minutes . ' Menit)';
        }
        return 'Hadir & Terlambat (' . $minutes . ' Menit)';
    }
}
