<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// API REST untuk aplikasi Flutter (karyawan). Autentikasi Bearer token
// dari POST api/login. Seluruh validasi absen memakai Absen_service
// yang sama dengan web: QR harian, radius GPS, wajib jaringan kantor,
// deteksi fake GPS berlapis termasuk gps_mock native Android.
class Api extends CI_Controller
{
    private $user = null;

    public function __construct()
    {
        parent::__construct();
        $this->config->load('absensi', TRUE);
        $this->load->model('Model_api');
        $this->load->model('Model_login');
    }

    public function index()
    {
        $this->json(200, array(
            'status' => 'success',
            'message' => 'API Absensi QR+GPS aktif.',
            'brand' => brand_name(),
            'perusahaan' => nama_perusahaan(),
        ));
    }

    // POST api/login {email, password, device?}
    public function login()
    {
        if (!$this->post_only()) { return; }
        $in = $this->input_json();
        $email = strtolower(trim((string) $this->ambil($in, 'email')));
        $password = (string) $this->ambil($in, 'password');
        if ($email === '' || $password === '') {
            $this->json(400, array('status' => 'error', 'message' => 'Email dan password wajib diisi.'));
            return;
        }
        $user = $this->Model_login->cek_email($email);
        if (!$user || !$this->Model_login->verify_password($email, $password, $user->password)) {
            $this->load->model('Model_audit');
            $this->Model_audit->log($email, 'Login API Gagal', 'ip=' . ip_pengunjung());
            $this->json(401, array('status' => 'error', 'message' => 'Email atau password salah.'));
            return;
        }
        if (strtolower((string) $user->level) !== 'karyawan') {
            $this->json(403, array('status' => 'error', 'message' => 'Aplikasi ini khusus karyawan. Admin memakai panel web.'));
            return;
        }
        $token = $this->Model_api->buat_token($email, (string) $this->ambil($in, 'device'));
        $this->json(200, array(
            'status' => 'success',
            'message' => 'Login berhasil.',
            'token' => $token,
            'user' => $this->profil_user($user),
        ));
    }

    // POST api/logout (Bearer)
    public function logout()
    {
        if (!$this->auth()) { return; }
        $this->Model_api->hapus_token($this->token_header());
        $this->json(200, array('status' => 'success', 'message' => 'Logout berhasil.'));
    }

    // GET api/profil (Bearer)
    public function profil()
    {
        if (!$this->auth()) { return; }
        $this->json(200, array('status' => 'success', 'user' => $this->profil_user($this->user)));
    }

    // GET api/dashboard (Bearer): status hari ini + ringkasan bulan ini.
    public function dashboard()
    {
        if (!$this->auth()) { return; }
        $email = $this->user->email;
        $hari_ini = date('Y-m-d');
        $this->load->model('Model_shift');

        $absen_hari_ini = $this->db->where('email', $email)
            ->where('DATE(waktu)', $hari_ini)
            ->order_by('waktu', 'asc')->get('absen')->result();
        $check_in = null; $check_out = null;
        foreach ($absen_hari_ini as $r) {
            if ($r->checkinout === 'In') { $check_in = $r; }
            if ($r->checkinout === 'Out') { $check_out = $r; }
        }
        $shift = $this->Model_shift->shift_pada($email, $hari_ini);
        $libur = $this->Model_shift->libur_pada($hari_ini);

        $awal_bulan = date('Y-m-01');
        $akhir_bulan = date('Y-m-t');
        $hadir = $this->db->select('COUNT(DISTINCT DATE(waktu)) AS jml')
            ->from('absen')->where('email', $email)->where('checkinout', 'In')
            ->where('DATE(waktu) >=', $awal_bulan)->where('DATE(waktu) <=', $akhir_bulan)
            ->get()->row();
        $terlambat = $this->db->select('COUNT(DISTINCT DATE(waktu)) AS jml')
            ->from('absen')->where('email', $email)->where('checkinout', 'In')
            ->like('status_absen', 'Terlambat')
            ->where('DATE(waktu) >=', $awal_bulan)->where('DATE(waktu) <=', $akhir_bulan)
            ->get()->row();
        $pending = 0;
        foreach (array('pengajuan_izin', 'lembur', 'tukar_shift') as $t) {
            if ($this->db->table_exists($t)) {
                $pending += $this->db->where('email', $email)->where('status', 'Pending')
                    ->count_all_results($t);
            }
        }

        $this->json(200, array(
            'status' => 'success',
            'user' => $this->profil_user($this->user),
            'brand' => brand_name(),
            'perusahaan' => nama_perusahaan(),
            'tanggal' => $hari_ini,
            'shift_hari_ini' => $shift ? array(
                'nama' => $shift->nama,
                'jam_mulai' => substr($shift->jam_mulai, 0, 5),
                'jam_selesai' => substr($shift->jam_selesai, 0, 5),
            ) : null,
            'libur_hari_ini' => $libur ? $libur->nama : null,
            'check_in' => $check_in ? $this->baris_absen($check_in) : null,
            'check_out' => $check_out ? $this->baris_absen($check_out) : null,
            'ringkasan_bulan_ini' => array(
                'hadir' => (int) $hadir->jml,
                'terlambat' => (int) $terlambat->jml,
                'pengajuan_pending' => $pending,
            ),
        ));
    }

    // POST api/absen (Bearer): checkinout In/Out, barcode_code,
    // latitude, longitude, accuracy_gps, gps_mock (0/1 dari native),
    // gps_samples (JSON), keterangan, device_info.
    public function absen()
    {
        if (!$this->auth() || !$this->post_only()) { return; }
        if (!empty($this->user->wajib_ganti_password)) {
            $this->json(403, array('status' => 'error', 'message' => 'Password awal wajib diganti dulu lewat web sebelum absen dari aplikasi.'));
            return;
        }
        $in = $this->input_json();
        $samples = $this->ambil($in, 'gps_samples');
        if (is_array($samples)) { $samples = json_encode($samples); }
        $this->load->library('absen_service');
        list($kode, $payload) = $this->absen_service->proses($this->user->email, array(
            'checkinout' => $this->ambil($in, 'checkinout'),
            'keterangan' => $this->ambil($in, 'keterangan'),
            'barcode_code' => $this->ambil($in, 'barcode_code'),
            'latitude' => $this->ambil($in, 'latitude'),
            'longitude' => $this->ambil($in, 'longitude'),
            'accuracy_gps' => $this->ambil($in, 'accuracy_gps'),
            'gps_mock' => $this->ambil($in, 'gps_mock'),
            'gps_samples' => $samples,
            'device_info' => $this->ambil($in, 'device_info'),
            // API selalu memvalidasi jaringan kantor, termasuk di demo.
            '_abaikan_jaringan_demo' => false,
        ));
        $this->json($kode, $payload);
    }

    // GET api/riwayat?bulan=12&tahun=2026 (Bearer)
    public function riwayat()
    {
        if (!$this->auth()) { return; }
        $bulan = (int) $this->input->get('bulan') ?: (int) date('n');
        $tahun = (int) $this->input->get('tahun') ?: (int) date('Y');
        if ($bulan < 1 || $bulan > 12 || $tahun < 2000 || $tahun > 2100) {
            $this->json(400, array('status' => 'error', 'message' => 'Bulan/tahun tidak valid.'));
            return;
        }
        $awal = sprintf('%04d-%02d-01', $tahun, $bulan);
        $akhir = date('Y-m-t', strtotime($awal));
        $rows = $this->db->where('email', $this->user->email)
            ->where('DATE(waktu) >=', $awal)->where('DATE(waktu) <=', $akhir)
            ->order_by('waktu', 'desc')->get('absen')->result();
        $data = array();
        foreach ($rows as $r) { $data[] = $this->baris_absen($r); }
        $this->json(200, array('status' => 'success', 'bulan' => $bulan, 'tahun' => $tahun, 'data' => $data));
    }

    // GET api/pengajuan (Bearer): izin + lembur + tukar shift saya.
    public function pengajuan()
    {
        if (!$this->auth()) { return; }
        $email = $this->user->email;
        $this->load->model('Model_izin');
        $this->load->model('Model_shift');
        $izin = array();
        foreach ($this->Model_izin->getdata(array('email' => $email)) as $r) {
            $izin[] = array(
                'id' => $r->id_izin, 'jenis' => $r->jenis,
                'tanggal_mulai' => $r->tanggal_mulai, 'tanggal_selesai' => $r->tanggal_selesai,
                'alasan' => $r->alasan, 'status' => $r->status,
            );
        }
        $lembur = array();
        foreach ($this->Model_shift->get_lembur(array('email' => $email)) as $r) {
            $lembur[] = array(
                'id' => (int) $r->id, 'tanggal' => $r->tanggal,
                'jam_mulai' => $r->jam_mulai, 'jam_selesai' => $r->jam_selesai,
                'durasi_menit' => (int) $r->durasi_menit, 'jenis' => $r->jenis,
                'alasan' => $r->alasan, 'status' => $r->status,
            );
        }
        $tukar = array();
        foreach ($this->Model_shift->get_tukar(array('tukar_shift.email' => $email)) as $r) {
            $tukar[] = array(
                'id' => (int) $r->id, 'tanggal' => $r->tanggal,
                'shift_baru' => isset($r->nama_shift_baru) ? $r->nama_shift_baru : null,
                'alasan' => $r->alasan, 'status' => $r->status,
            );
        }
        $shift = array();
        foreach ($this->Model_shift->get_shift(true) as $s) {
            $shift[] = array(
                'id' => (int) $s->id, 'nama' => $s->nama,
                'jam_mulai' => substr($s->jam_mulai, 0, 5),
                'jam_selesai' => substr($s->jam_selesai, 0, 5),
            );
        }
        $this->json(200, array(
            'status' => 'success',
            'izin' => $izin, 'lembur' => $lembur, 'tukar_shift' => $tukar,
            'daftar_shift' => $shift,
        ));
    }

    // POST api/izin (Bearer) {jenis, tanggal_mulai, tanggal_selesai, alasan}
    public function izin()
    {
        if (!$this->auth() || !$this->post_only()) { return; }
        $in = $this->input_json();
        $jenis = trim((string) $this->ambil($in, 'jenis'));
        $mulai = parse_tanggal_input($this->ambil($in, 'tanggal_mulai'));
        $selesai = parse_tanggal_input($this->ambil($in, 'tanggal_selesai'));
        $alasan = trim((string) $this->ambil($in, 'alasan'));
        if (!in_array($jenis, array('Izin', 'Cuti', 'Sakit'), true)
            || !DateTime::createFromFormat('Y-m-d', (string) $mulai)
            || !DateTime::createFromFormat('Y-m-d', (string) $selesai)
            || $selesai < $mulai) {
            $this->json(400, array('status' => 'error', 'message' => 'Jenis dan tanggal pengajuan wajib diisi dengan benar.'));
            return;
        }
        $this->load->model('Model_izin');
        $this->Model_izin->insertdata(array(
            'id_izin' => uniqid('IZN'),
            'email' => $this->user->email,
            'jenis' => $jenis,
            'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai,
            'alasan' => $alasan,
            'status' => 'Pending',
            'created_at' => date('Y-m-d H:i:s'),
        ));
        $this->json(201, array('status' => 'success', 'message' => 'Pengajuan ' . $jenis . ' berhasil dikirim.'));
    }

    // POST api/lembur (Bearer) {tanggal, jam_mulai, jam_selesai, alasan}
    public function lembur()
    {
        if (!$this->auth() || !$this->post_only()) { return; }
        $in = $this->input_json();
        $tanggal = parse_tanggal_input($this->ambil($in, 'tanggal'));
        $jam_mulai = trim((string) $this->ambil($in, 'jam_mulai'));
        $jam_selesai = trim((string) $this->ambil($in, 'jam_selesai'));
        $alasan = trim((string) $this->ambil($in, 'alasan'));
        $jam_ok = function ($j) { return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $j); };
        if (!DateTime::createFromFormat('Y-m-d', (string) $tanggal) || !$jam_ok($jam_mulai) || !$jam_ok($jam_selesai)) {
            $this->json(400, array('status' => 'error', 'message' => 'Tanggal dan jam lembur wajib diisi dengan benar.'));
            return;
        }
        $mulai = strtotime($tanggal . ' ' . $jam_mulai);
        $selesai = strtotime($tanggal . ' ' . $jam_selesai);
        if ($selesai <= $mulai) { $selesai = strtotime('+1 day', $selesai); }
        $menit = (int) round(($selesai - $mulai) / 60);
        if ($menit <= 0 || $menit > 24 * 60) {
            $this->json(400, array('status' => 'error', 'message' => 'Durasi lembur tidak valid.'));
            return;
        }
        $this->load->model('Model_shift');
        $this->Model_shift->insert_lembur(array(
            'email' => $this->user->email,
            'tanggal' => $tanggal,
            'jam_mulai' => date('Y-m-d H:i:s', $mulai),
            'jam_selesai' => date('Y-m-d H:i:s', $selesai),
            'durasi_menit' => $menit,
            'jenis' => 'Pengajuan',
            'alasan' => $alasan,
            'status' => 'Pending',
            'created_at' => date('Y-m-d H:i:s'),
        ));
        $this->json(201, array('status' => 'success', 'message' => 'Pengajuan lembur berhasil dikirim.'));
    }

    // POST api/tukar_shift (Bearer) {tanggal, shift_id_baru, alasan}
    public function tukar_shift()
    {
        if (!$this->auth() || !$this->post_only()) { return; }
        $in = $this->input_json();
        $tanggal = parse_tanggal_input($this->ambil($in, 'tanggal'));
        $shift_id = (int) $this->ambil($in, 'shift_id_baru');
        $alasan = trim((string) $this->ambil($in, 'alasan'));
        $this->load->model('Model_shift');
        if (!DateTime::createFromFormat('Y-m-d', (string) $tanggal) || !$this->Model_shift->select_shift($shift_id)) {
            $this->json(400, array('status' => 'error', 'message' => 'Tanggal dan shift tujuan wajib dipilih dengan benar.'));
            return;
        }
        $this->Model_shift->insert_tukar(array(
            'email' => $this->user->email,
            'tanggal' => $tanggal,
            'shift_id_baru' => $shift_id,
            'alasan' => $alasan,
            'status' => 'Pending',
            'created_at' => date('Y-m-d H:i:s'),
        ));
        $this->json(201, array('status' => 'success', 'message' => 'Pengajuan tukar shift berhasil dikirim.'));
    }

    // ---------- Pembantu ----------

    private function profil_user($user)
    {
        $tanggal_lahir = null;
        if (!empty($user->tanggal_lahir)) {
            $ts = strtotime($user->tanggal_lahir);
            $tanggal_lahir = $ts ? date('d/m/Y', $ts) : $user->tanggal_lahir;
        }
        return array(
            'email' => $user->email,
            'nama_lengkap' => $user->nama_lengkap,
            'jabatan' => $user->jabatan,
            'nik' => $user->nik,
            'level' => $user->level,
            'alamat' => isset($user->alamat) ? $user->alamat : '',
            'telepon' => isset($user->telepon) ? $user->telepon : '',
            'jkel' => isset($user->jkel) ? $user->jkel : '',
            'tanggal_lahir' => $tanggal_lahir,
            'wajib_ganti_password' => !empty($user->wajib_ganti_password),
        );
    }

    private function baris_absen($r)
    {
        return array(
            'id_absen' => $r->id_absen,
            'waktu' => $r->waktu,
            'checkinout' => $r->checkinout,
            'status_absen' => $r->status_absen,
            'keterangan' => $r->keterangan,
            'distance_m' => $r->distance_m !== null ? (float) $r->distance_m : null,
        );
    }

    private function token_header()
    {
        $h = $this->input->get_request_header('Authorization', TRUE);
        if (!$h && isset($_SERVER['HTTP_AUTHORIZATION'])) { $h = $_SERVER['HTTP_AUTHORIZATION']; }
        if (!$h && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) { $h = $_SERVER['REDIRECT_HTTP_AUTHORIZATION']; }
        if ($h && stripos($h, 'Bearer ') === 0) { return trim(substr($h, 7)); }
        return '';
    }

    private function auth()
    {
        $this->user = $this->Model_api->user_dari_token($this->token_header());
        if (!$this->user) {
            $this->json(401, array('status' => 'error', 'message' => 'Sesi berakhir. Silakan login lagi.'));
            return false;
        }
        return true;
    }

    private function post_only()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            $this->json(405, array('status' => 'error', 'message' => 'Metode tidak diizinkan.'));
            return false;
        }
        return true;
    }

    private function input_json()
    {
        $raw = $this->input->raw_input_stream;
        $data = json_decode((string) $raw, true);
        return is_array($data) ? $data : array();
    }

    // Nilai dari body JSON, fallback form POST biasa.
    private function ambil($in, $key)
    {
        if (array_key_exists($key, $in)) { return $in[$key]; }
        return $this->input->post($key);
    }

    private function json($kode, $payload)
    {
        $this->output->set_content_type('application/json');
        $this->output->set_status_header($kode);
        echo json_encode($payload);
    }
}
