<?php

// Escape output untuk mencegah XSS dari data yang diisi user.
function e($value) {
    return html_escape((string) $value);
}

// Field tersembunyi token CSRF untuk form POST manual (bukan form_open).
function csrf_field_html() {
    $ci = &get_instance();
    return '<input type="hidden" name="' . html_escape($ci->security->get_csrf_token_name())
        . '" value="' . html_escape($ci->security->get_csrf_hash()) . '">';
}


// Format tanggal Indonesia dd/mm/yyyy (opsional + jam HH:mm).
// Nilai kosong/tidak valid ditampilkan sebagai '-'.
function tgl_id($nilai, $dengan_jam = false) {
    if ($nilai === null || trim((string) $nilai) === '' || strpos((string) $nilai, '0000-00-00') === 0) {
        return '-';
    }
    $ts = strtotime((string) $nilai);
    if ($ts === false) { return '-'; }
    return date($dengan_jam ? 'd/m/Y H:i' : 'd/m/Y', $ts);
}

// Baca tanggal dari form format Indonesia dd/mm/yyyy (format lama
// yyyy-mm-dd tetap diterima) -> 'Y-m-d', atau '' bila tidak valid.
function parse_tanggal_input($nilai) {
    $nilai = trim((string) $nilai);
    foreach (array('d/m/Y', 'Y-m-d') as $format) {
        $dt = DateTime::createFromFormat('!' . $format, $nilai);
        if ($dt && $dt->format($format) === $nilai) { return $dt->format('Y-m-d'); }
    }
    return '';
}

// Sapaan menurut jam server (WIB mengikuti timezone aplikasi).
function sapaan_waktu() {
    $jam = (int) date('G');
    if ($jam < 11) { return 'Selamat pagi'; }
    if ($jam < 15) { return 'Selamat siang'; }
    if ($jam < 19) { return 'Selamat sore'; }
    return 'Selamat malam';
}

// Badge berwarna + ikon untuk status pengajuan (izin/lembur/tukar shift):
// Pending kuning/oranye ikon jam, Disetujui hijau ikon centang,
// Ditolak merah ikon silang. Teks status tetap tampil.
function badge_status_pengajuan($status) {
    $peta = array(
        'Pending' => array('badge-status-pending', 'fa-clock'),
        'Disetujui' => array('badge-status-disetujui', 'fa-check'),
        'Ditolak' => array('badge-status-ditolak', 'fa-times'),
    );
    if (!isset($peta[$status])) {
        return '<span class="badge badge-secondary">' . e($status) . '</span>';
    }
    return '<span class="badge badge-status ' . $peta[$status][0] . '">'
        . '<i class="fas ' . $peta[$status][1] . '" aria-hidden="true"></i>'
        . e($status) . '</span>';
}

// Dropdown "Tanggapi" tunggal untuk kolom aksi tabel pengajuan: isinya
// Setuju/Tolak (pengajuan Pending), Edit, dan Hapus sesuai menu.
// Tidak ada tombol Edit/Hapus terpisah. $items = HTML item dropdown.
function dropdown_tanggapi($items) {
    return '<div class="dropdown aksi-dropdown">'
        . '<button type="button" class="btn btn-sm btn-aksi-dropdown dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">Tanggapi</button>'
        . '<div class="dropdown-menu dropdown-menu-right aksi-dropdown-menu">' . $items . '</div></div>';
}

// Jumlah pengajuan menunggu persetujuan admin, per jenis + total.
// Aman bila tabel belum ada (instalasi lama).
function hitung_pengajuan_pending() {
    $ci = &get_instance();
    $hasil = array('izin' => 0, 'lembur' => 0, 'tukar_shift' => 0, 'total' => 0);
    $peta = array('izin' => 'pengajuan_izin', 'lembur' => 'lembur', 'tukar_shift' => 'tukar_shift');
    foreach ($peta as $kunci => $tabel) {
        if ($ci->db->table_exists($tabel)) {
            // Hanya hitung pengajuan milik pengguna yang masih ada,
            // agar badge sama dengan daftar yang tampil (baris yatim tidak dihitung).
            $hasil[$kunci] = (int) $ci->db->from($tabel)
                ->join('login', 'login.email = ' . $tabel . '.email', 'inner')
                ->where($tabel . '.status', 'Pending')->count_all_results();
        }
    }
    $hasil['total'] = $hasil['izin'] + $hasil['lembur'] + $hasil['tukar_shift'];
    return $hasil;
}

// Nama brand aplikasi dari config (sidebar, landing, login, export).
function brand_name() {
    $ci = &get_instance();
    $ci->config->load('absensi', TRUE);
    $nama = $ci->config->item('absensi_brand_name', 'absensi');
    return !empty($nama) ? $nama : 'ABSENSI QR+GPS';
}

// Brand dengan gaya tebal/tipis: kata terakhir dibuat tipis,
// sisanya mengikuti ketebalan induknya (seperti tampilan bawaan).
function brand_name_html() {
    return e(trim(brand_name()));
}

// Nama perusahaan dari config (untuk kop laporan/export).
function nama_perusahaan() {
    $ci = &get_instance();
    $ci->config->load('absensi', TRUE);
    $nama = $ci->config->item('absensi_company_name', 'absensi');
    return !empty($nama) ? $nama : 'Nama Perusahaan Anda';
}


// Baris kop surat perusahaan: baris atas dan email.
function kop_perusahaan() {
    $ci = &get_instance();
    $ci->config->load('absensi', TRUE);
    return array(
        'kopAtas' => trim((string) $ci->config->item('absensi_company_kop_atas', 'absensi')),
        'email' => trim((string) $ci->config->item('absensi_company_email', 'absensi')),
    );
}

// Alamat perusahaan dari config (kop surat laporan/export).
function alamat_perusahaan() {
    $ci = &get_instance();
    $ci->config->load('absensi', TRUE);
    return trim((string) $ci->config->item('absensi_company_address', 'absensi'));
}

// Path relatif logo perusahaan yang valid & filenya ada, atau ''.
function logo_perusahaan() {
    $ci = &get_instance();
    $ci->config->load('absensi', TRUE);
    $path = trim(str_replace('\\', '/', (string) $ci->config->item('absensi_company_logo', 'absensi')));
    if ($path === '' || strpos($path, '..') !== false || preg_match('#^(https?:)?//#i', $path)) {
        return '';
    }
    $path = ltrim($path, '/');
    return is_file(FCPATH . $path) ? $path : '';
}

function logo_perusahaan_url() {
    $path = logo_perusahaan();
    return $path === '' ? '' : base_url($path);
}

// Logo sebagai data URI untuk disematkan di kop PDF/Excel/cetak
// (tanpa tergantung URL publik). '' bila tidak ada logo/gambar tidak valid.
function logo_perusahaan_data_uri() {
    $path = logo_perusahaan();
    if ($path === '') { return ''; }
    $full = FCPATH . $path;
    if (filesize($full) > 2 * 1024 * 1024) { return ''; }
    $info = @getimagesize($full);
    $mime = $info && isset($info['mime']) ? $info['mime'] : '';
    if (!in_array($mime, array('image/png', 'image/jpeg', 'image/gif'), true)) { return ''; }
    $isi = @file_get_contents($full);
    return $isi === false ? '' : 'data:' . $mime . ';base64,' . base64_encode($isi);
}

// Tulis ulang application/config/absensi.php mempertahankan SEMUA
// pengaturan yang ada (termasuk secret barcode), hanya menimpa
// kunci pada $override. Dipakai halaman Pengaturan & dashboard.
function simpan_config_absensi($override) {
    $ci = &get_instance();
    $ci->config->load('absensi', TRUE);
    $nilai = array(
        'absensi_brand_name' => $ci->config->item('absensi_brand_name', 'absensi') ?: 'ABSENSI QR+GPS',
        'absensi_company_name' => $ci->config->item('absensi_company_name', 'absensi') ?: 'Nama Perusahaan Anda',
        'absensi_company_address' => (string) $ci->config->item('absensi_company_address', 'absensi'),
        'absensi_company_logo' => (string) $ci->config->item('absensi_company_logo', 'absensi'),
        'absensi_company_kop_atas' => (string) $ci->config->item('absensi_company_kop_atas', 'absensi'),
        'absensi_company_email' => (string) $ci->config->item('absensi_company_email', 'absensi'),
        'absensi_office_lat' => $ci->config->item('absensi_office_lat', 'absensi'),
        'absensi_office_lng' => $ci->config->item('absensi_office_lng', 'absensi'),
        'absensi_max_radius_m' => $ci->config->item('absensi_max_radius_m', 'absensi'),
        'absensi_work_start' => $ci->config->item('absensi_work_start', 'absensi') ?: '08:00:00',
        'absensi_wajib_jaringan_kantor' => (bool) $ci->config->item('absensi_wajib_jaringan_kantor', 'absensi'),
        'absensi_ip_kantor' => (string) $ci->config->item('absensi_ip_kantor', 'absensi'),
        'absensi_barcode_secret' => $ci->config->item('absensi_barcode_secret', 'absensi') ?: 'GANTI-DENGAN-SECRET-ACAK-ANDA',
    );
    if ($nilai['absensi_office_lat'] === NULL || $nilai['absensi_office_lat'] === '') { $nilai['absensi_office_lat'] = -6.175392; }
    if ($nilai['absensi_office_lng'] === NULL || $nilai['absensi_office_lng'] === '') { $nilai['absensi_office_lng'] = 106.827153; }
    if ($nilai['absensi_max_radius_m'] === NULL || $nilai['absensi_max_radius_m'] === '') { $nilai['absensi_max_radius_m'] = 100; }
    $nilai['absensi_office_lat'] = (float) $nilai['absensi_office_lat'];
    $nilai['absensi_office_lng'] = (float) $nilai['absensi_office_lng'];
    $nilai['absensi_max_radius_m'] = (int) $nilai['absensi_max_radius_m'];
    foreach ($override as $kunci => $isi) { $nilai[$kunci] = $isi; }
    $nilai['absensi_wajib_jaringan_kantor'] = !empty($nilai['absensi_wajib_jaringan_kantor']);
    $nilai['absensi_ip_kantor'] = implode(', ', daftar_ip_kantor_dari_teks(
        isset($nilai['absensi_ip_kantor']) ? $nilai['absensi_ip_kantor'] : ''));
    $content = "<?php\n";
    $content .= "defined('BASEPATH') OR exit('No direct script access allowed');\n\n";
    $content .= "// Pengaturan aplikasi absensi. Diubah lewat menu Sistem > Pengaturan.\n";
    $content .= "// Lihat PANDUAN-INSTALASI.md. Jangan bagikan secret barcode.\n";
    foreach ($nilai as $kunci => $isi) {
        $content .= "\$config['" . $kunci . "'] = " . var_export($isi, true) . ";\n";
    }
    $ok = file_put_contents(APPPATH . 'config/absensi.php', $content, LOCK_EX) !== false;
    if ($ok && function_exists('opcache_invalidate')) {
        @opcache_invalidate(APPPATH . 'config/absensi.php', true);
    }
    return $ok;
}

// Daftar IP publik kantor dari teks config/form (dipisah koma,
// titik koma, atau baris baru). Hanya IP valid yang dikembalikan.
function daftar_ip_kantor_dari_teks($teks) {
    $hasil = array();
    foreach (preg_split('/[\s,;]+/', trim((string) $teks)) as $ip) {
        $ip = trim($ip);
        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP) && !in_array($ip, $hasil, true)) {
            $hasil[] = $ip;
        }
    }
    return $hasil;
}

// IP pengunjung dari REMOTE_ADDR saja (header proxy seperti
// X-Forwarded-For sengaja tidak dipercaya, bisa dipalsukan).
function ip_pengunjung() {
    $ip = isset($_SERVER['REMOTE_ADDR']) ? trim((string) $_SERVER['REMOTE_ADDR']) : '';
    if (stripos($ip, '::ffff:') === 0) { $ip = substr($ip, 7); }
    return $ip;
}

// Konfigurasi kop surat export seragam untuk semua laporan admin:
// logo + nama perusahaan + alamat + judul + periode + tanggal cetak
// + keterangan filter aktif (termasuk nama karyawan bila difilter).
function cfg_export_laporan($judul, $periode, $berkas, $filter = '', $ringkasan = '', $kolom = ':visible') {
    if (is_array($filter)) {
        $filter = array_values(array_filter(array_map('trim', $filter)));
    } elseif (trim((string) $filter) !== '') {
        $filter = array(trim((string) $filter));
    } else {
        $filter = array();
    }
    $kop = kop_perusahaan();
    return array(
        'kopAtas' => $kop['kopAtas'],
        'email' => $kop['email'],
        'brand' => brand_name(),
        'perusahaan' => nama_perusahaan(),
        'alamat' => alamat_perusahaan(),
        'logo' => logo_perusahaan_data_uri(),
        'judul' => $judul,
        'periode' => $periode,
        'tanggalCetak' => tgl_id(date('Y-m-d H:i:s'), true),
        'filter' => $filter,
        'ringkasan' => $ringkasan,
        'berkas' => $berkas,
        'kolom' => $kolom,
    );
}

function getnama($email) {
    $ci = &get_instance();
    $query = $ci->db->query("SELECT nama_lengkap FROM login WHERE email = ?", array($email));
    $data = $query->row();
    return $data ? $data->nama_lengkap : $email;
}

function getjabatan($email) {
    $ci = &get_instance();
    $query = $ci->db->query("SELECT jabatan FROM login WHERE email = ?", array($email));
    $data = $query->row();
    return $data && !empty($data->jabatan) ? $data->jabatan : '-';
}

function checkabsensi($email, $tgl, $checkinout) {
    $ci = &get_instance();
    $sql = "SELECT waktu, keterangan FROM absen WHERE email = ? AND DATE(waktu) = ? AND checkinout = ?";
    $query = $ci->db->query($sql, array($email, $tgl, $checkinout));
    $data = $query->row();
    if (!$data) {
        return '|';
    }
    return (isset($data->waktu) ? $data->waktu : '') . '|' . (isset($data->keterangan) ? $data->keterangan : '');
}

function rmspace($string) {
	return preg_replace('/\s+/', '', $string);
}

function format_tanggal($waktu)
{
	$tanggal = date('j', strtotime($waktu));
	$bulan_array = array(
		1 => 'Januari',
		2 => 'Februari',
		3 => 'Maret',
		4 => 'April',
		5 => 'Mei',
		6 => 'Juni',
		7 => 'Juli',
		8 => 'Agustus',
		9 => 'September',
		10 => 'Oktober',
		11 => 'November',
		12 => 'Desember',
	);
	$bl = date('n', strtotime($waktu));
	$bulan = $bulan_array[$bl];
	$tahun = date('Y', strtotime($waktu));
	return "$tanggal $bulan $tahun";
}

function format_hari_tanggal($waktu)
{
	$hari_array = array(
		'Minggu',
		'Senin',
		'Selasa',
		'Rabu',
		'Kamis',
		'Jumat',
		'Sabtu'
	);
	$hr = date('w', strtotime($waktu));
	$hari = $hari_array[$hr];
	$tanggal = date('j', strtotime($waktu));
	$bulan_array = array(
		1 => 'Januari',
		2 => 'Februari',
		3 => 'Maret',
		4 => 'April',
		5 => 'Mei',
		6 => 'Juni',
		7 => 'Juli',
		8 => 'Agustus',
		9 => 'September',
		10 => 'Oktober',
		11 => 'November',
		12 => 'Desember',
	);
	$bl = date('n', strtotime($waktu));
	$bulan = $bulan_array[$bl];
	$tahun = date('Y', strtotime($waktu));
	$jam = date('H:i:s', strtotime($waktu));
	return "$hari, $tanggal $bulan $tahun";
}

function getRomawi($bln) {
	switch ($bln) {
		case 1: return "I"; break;
		case 2: return "II"; break;
		case 3: return "III"; break;
		case 4: return "IV"; break;
		case 5: return "V"; break;
		case 6: return "VI"; break;
		case 7: return "VII"; break;
		case 8: return "VIII"; break;
		case 9: return "IX"; break;
		case 10: return "X"; break;
		case 11: return "XI"; break;
		case 12: return "XII"; break;
	}
}

function time_elapsed_string($datetime, $full = false)
{
	$now = new DateTime;
	$ago = new DateTime($datetime);
	$diff = $now->diff($ago);

	$diff->w = floor($diff->d / 7);
	$diff->d -= $diff->w * 7;

	$string = array(
		'y' => 'year',
		'm' => 'month',
		'w' => 'week',
		'd' => 'day',
		'h' => 'hour',
		'i' => 'minute',
		's' => 'second',
	);
	foreach ($string as $k => &$v) {
		if ($diff->$k) {
			$v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
		} else {
			unset($string[$k]);
		}
	}

	if (!$full) $string = array_slice($string, 0, 1);
	return $string ? implode(', ', $string) . ' ago' : 'just now';
}

function countDays($a, $b) {
	$start = new DateTime($a);
	$end = new DateTime($b);
	$end->modify('+1 day');
	$interval = $end->diff($start);
	$days = $interval->days;
	$period = new DatePeriod($start, new DateInterval('P1D'), $end);
	$holidays = array('2012-09-07');
	return $days; // 4
}

function countDaysWW($a, $b) {
	$start = new DateTime($a);
	$end = new DateTime($b);
	$end->modify('+1 day');
	$interval = $end->diff($start);
	$days = $interval->days;
	$period = new DatePeriod($start, new DateInterval('P1D'), $end);
	$holidays = array('2012-09-07');
	foreach($period as $dt) {
		$curr = $dt->format('D');
		if ($curr == 'Sat' || $curr == 'Sun') {
			$days--;
		} elseif (in_array($dt->format('Y-m-d'), $holidays)) {
			$days--;
		}
	}
	return $days; // 4
}

if(!function_exists('bulan'))
{
    function bulan($bulan)
    {
    Switch ($bulan){
        case 1 : $bulan="Januari";
            Break;
        case 2 : $bulan="Februari";
            Break;
        case 3 : $bulan="Maret";
            Break;
        case 4 : $bulan="April";
            Break;
        case 5 : $bulan="Mei";
            Break;
        case 6 : $bulan="Juni";
            Break;
        case 7 : $bulan="Juli";
            Break;
        case 8 : $bulan="Agustus";
            Break;
        case 9 : $bulan="September";
            Break;
        case 10 : $bulan="Oktober";
            Break;
        case 11 : $bulan="November";
            Break;
        case 12 : $bulan="Desember";
            Break;
        }
    return $bulan;
    }
}

if(!function_exists('hari'))
{
    function hari($hari)
    {
    Switch ($hari){
        case 1 : $hari="Senin";
            Break;
        case 2 : $hari="Selasa";
            Break;
        case 3 : $hari="Rabu";
            Break;
        case 4 : $hari="Kamis";
            Break;
        case 5 : $hari="Jumat";
            Break;
        case 6 : $hari="Sabtu";
            Break;
        case 7 : $hari="Minggu";
            Break;
        }
    return $hari;
    }
}

function penyebut($nilai)
{
	$nilai = abs($nilai);
	$huruf = array("", "satu", "dua", "tiga", "empat", "lima", "enam", "tujuh", "delapan", "sembilan", "sepuluh", "sebelas");
	$temp = "";
	if ($nilai < 12) {
		$temp = " " . $huruf[$nilai];
	} else if ($nilai < 20) {
		$temp = penyebut($nilai - 10) . " belas";
	} else if ($nilai < 100) {
		$temp = penyebut($nilai / 10) . " puluh" . penyebut($nilai % 10);
	} else if ($nilai < 200) {
		$temp = " seratus" . penyebut($nilai - 100);
	} else if ($nilai < 1000) {
		$temp = penyebut($nilai / 100) . " ratus" . penyebut($nilai % 100);
	} else if ($nilai < 2000) {
		$temp = " seribu" . penyebut($nilai - 1000);
	} else if ($nilai < 1000000) {
		$temp = penyebut($nilai / 1000) . " ribu" . penyebut($nilai % 1000);
	} else if ($nilai < 1000000000) {
		$temp = penyebut($nilai / 1000000) . " juta" . penyebut($nilai % 1000000);
	} else if ($nilai < 1000000000000) {
		$temp = penyebut($nilai / 1000000000) . " milyar" . penyebut(fmod($nilai, 1000000000));
	} else if ($nilai < 1000000000000000) {
		$temp = penyebut($nilai / 1000000000000) . " trilyun" . penyebut(fmod($nilai, 1000000000000));
	}
	return $temp;
}

function terbilang($nilai)
{
	if ($nilai < 0) {
		$hasil = "minus " . trim(penyebut($nilai));
	} else {
		$hasil = trim(penyebut($nilai));
	}
	return $hasil;
}

if(!function_exists('decimal'))
{
    function decimal($val, $tail=2) 
    {
        return number_format($val, $tail);
    }
}

// Format menit menjadi "X jam Y menit".
function format_menit($menit) {
    $menit = max(0, (int) $menit);
    if ($menit == 0) { return '0 menit'; }
    $jam = intdiv($menit, 60);
    $sisa = $menit % 60;
    if ($jam == 0) { return $sisa . ' menit'; }
    return $jam . ' jam' . ($sisa ? ' ' . $sisa . ' menit' : '');
}

// Rekap absensi satu bulan untuk daftar karyawan.
// Mengembalikan array('rows' => [...], 'ringkasan' => [email => [...]]).
// Aturan: Sabtu/Minggu & hari libur kalender = Libur (tidak dihitung tidak
// hadir), izin disetujui tampil sebagai status izin, hari belum tiba tidak
// dihitung, durasi dari Check In ke Check Out (termasuk shift malam lintas
// hari: Check Out dini hari dipasangkan ke Check In hari sebelumnya).
// Terlambat dihitung dari jam mulai shift terjadwal + toleransi; karyawan
// tanpa jadwal memakai jam masuk bawaan config. Bila karyawan punya jadwal
// pada bulan itu, hari tanpa jadwal dianggap libur (bukan tidak hadir).
// Total lembur = lembur berstatus Disetujui pada bulan itu.
function rekap_absensi_bulan($users, $bulan, $tahun) {
    $ci = &get_instance();
    $bulan = max(1, min(12, (int) $bulan));
    $tahun = (int) $tahun;
    $awal = sprintf('%04d-%02d-01', $tahun, $bulan);
    $akhir = date('Y-m-t', strtotime($awal));
    $hari_ini = date('Y-m-d');

    $ci->config->load('absensi', TRUE);
    $jam_masuk = $ci->config->item('absensi_work_start', 'absensi') ?: '08:00:00';

    $emails = array();
    foreach ($users as $u) { $emails[] = $u->email; }

    // Absen sebulan + 1 hari sesudahnya (Check Out shift malam akhir bulan),
    // dipasangkan In->Out berurutan per karyawan.
    $pasangan = array(); // [email][tgl In] = array('in'=>row,'out'=>row|null)
    $out_yatim = array(); // [email][tgl] = row Out tanpa In pasangan
    if (!empty($emails)) {
        $ci->db->where_in('email', $emails);
        $ci->db->where('DATE(waktu) >=', date('Y-m-d', strtotime($awal . ' -1 day')));
        $ci->db->where('DATE(waktu) <=', date('Y-m-d', strtotime($akhir . ' +1 day')));
        $ci->db->order_by('waktu', 'asc');
        $per_user = array();
        foreach ($ci->db->get('absen')->result() as $row) {
            if ($row->checkinout !== 'In' && $row->checkinout !== 'Out') { continue; }
            $per_user[$row->email][] = $row;
        }
        foreach ($per_user as $email => $list) {
            $in_terbuka = null;
            foreach ($list as $row) {
                if ($row->checkinout === 'In') {
                    $tgl = date('Y-m-d', strtotime($row->waktu));
                    if (!isset($pasangan[$email][$tgl])) {
                        $pasangan[$email][$tgl] = array('in' => $row, 'out' => null);
                        $in_terbuka = $tgl;
                    }
                } else { // Out
                    if ($in_terbuka !== null
                        && strtotime($row->waktu) - strtotime($pasangan[$email][$in_terbuka]['in']->waktu) <= 36 * 3600) {
                        $pasangan[$email][$in_terbuka]['out'] = $row;
                        $in_terbuka = null;
                    } else {
                        $tgl = date('Y-m-d', strtotime($row->waktu));
                        if (!isset($out_yatim[$email][$tgl])) { $out_yatim[$email][$tgl] = $row; }
                    }
                }
            }
        }
    }

    $izin_map = array();
    if (!empty($emails) && $ci->db->table_exists('pengajuan_izin')) {
        $ci->db->where_in('email', $emails);
        $ci->db->where('status', 'Disetujui');
        $ci->db->where('tanggal_mulai <=', $akhir);
        $ci->db->where('tanggal_selesai >=', $awal);
        foreach ($ci->db->get('pengajuan_izin')->result() as $row) {
            $d = max($awal, $row->tanggal_mulai);
            $batas = min($akhir, $row->tanggal_selesai);
            while ($d <= $batas) {
                $izin_map[$row->email][$d] = $row->jenis;
                $d = date('Y-m-d', strtotime($d . ' +1 day'));
            }
        }
    }

    // Jadwal + shift, hari libur, lembur disetujui (bila tabel sudah ada).
    $jadwal_map = array(); // [email][tgl] = row shift
    $punya_jadwal = array();
    if (!empty($emails) && $ci->db->table_exists('jadwal_karyawan')) {
        $ci->db->select('jadwal_karyawan.email, jadwal_karyawan.tanggal, shift_kerja.nama AS nama_shift, shift_kerja.jam_mulai, shift_kerja.jam_selesai, shift_kerja.toleransi_menit');
        $ci->db->from('jadwal_karyawan');
        $ci->db->join('shift_kerja', 'shift_kerja.id = jadwal_karyawan.shift_id', 'left');
        $ci->db->where_in('jadwal_karyawan.email', $emails);
        $ci->db->where('jadwal_karyawan.tanggal >=', $awal);
        $ci->db->where('jadwal_karyawan.tanggal <=', $akhir);
        foreach ($ci->db->get()->result() as $row) {
            $jadwal_map[$row->email][$row->tanggal] = $row;
            $punya_jadwal[$row->email] = true;
        }
    }
    $libur_map = array(); // [tgl] = nama libur
    if ($ci->db->table_exists('hari_libur')) {
        $ci->db->where('tanggal >=', $awal);
        $ci->db->where('tanggal <=', $akhir);
        foreach ($ci->db->get('hari_libur')->result() as $row) {
            $libur_map[$row->tanggal] = $row->nama;
        }
    }
    $lembur_map = array(); // [email][tgl] = menit disetujui
    $lembur_total = array();
    if (!empty($emails) && $ci->db->table_exists('lembur')) {
        $ci->db->where_in('email', $emails);
        $ci->db->where('status', 'Disetujui');
        $ci->db->where('tanggal >=', $awal);
        $ci->db->where('tanggal <=', $akhir);
        foreach ($ci->db->get('lembur')->result() as $row) {
            $lembur_map[$row->email][$row->tanggal] = (isset($lembur_map[$row->email][$row->tanggal]) ? $lembur_map[$row->email][$row->tanggal] : 0) + (int) $row->durasi_menit;
            $lembur_total[$row->email] = (isset($lembur_total[$row->email]) ? $lembur_total[$row->email] : 0) + (int) $row->durasi_menit;
        }
    }

    $rows = array();
    $ringkasan = array();
    foreach ($users as $u) {
        $total = array('hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'tidak_hadir' => 0, 'libur' => 0, 'lembur_menit' => isset($lembur_total[$u->email]) ? $lembur_total[$u->email] : 0);
        for ($tgl = $awal; $tgl <= $akhir; $tgl = date('Y-m-d', strtotime($tgl . ' +1 day'))) {
            $dow = (int) date('N', strtotime($tgl));
            $akhir_pekan = ($dow >= 6);
            $nama_libur = isset($libur_map[$tgl]) ? $libur_map[$tgl] : null;
            $shift = isset($jadwal_map[$u->email][$tgl]) ? $jadwal_map[$u->email][$tgl] : null;
            // Hari yang terjadwal shift adalah hari kerja, walau Sabtu/Minggu
            // atau hari libur kalender (perusahaan shifting).
            $is_libur = ($akhir_pekan || $nama_libur !== null) && !$shift;
            $pasang = isset($pasangan[$u->email][$tgl]) ? $pasangan[$u->email][$tgl] : null;
            $masuk_row = $pasang ? $pasang['in'] : null;
            $pulang_row = $pasang ? $pasang['out'] : null;
            $jenis_izin = isset($izin_map[$u->email][$tgl]) ? $izin_map[$u->email][$tgl] : null;
            $sudah_tiba = ($tgl <= $hari_ini);
            $lembur_hari = isset($lembur_map[$u->email][$tgl]) ? $lembur_map[$u->email][$tgl] : 0;

            $durasi = '-';
            if ($masuk_row && $pulang_row) {
                $menit = (int) round((strtotime($pulang_row->waktu) - strtotime($masuk_row->waktu)) / 60);
                if ($menit >= 0) { $durasi = format_menit($menit); }
            }

            $terlambat = false;
            if ($masuk_row) {
                if ($shift) {
                    $batas = strtotime($tgl . ' ' . $shift->jam_mulai) + ((int) $shift->toleransi_menit * 60);
                    $terlambat = strtotime($masuk_row->waktu) > $batas;
                } else {
                    $terlambat = (date('H:i:s', strtotime($masuk_row->waktu)) > $jam_masuk);
                }
            }

            if ($masuk_row) {
                $status = $terlambat ? 'Hadir (Terlambat)' : 'Hadir';
                if ($is_libur) { $status .= ' di Hari Libur'; }
                if (!$pulang_row && $tgl < $hari_ini) { $status .= ', belum Check Out'; }
                $total['hadir']++;
                if ($terlambat) { $total['terlambat']++; }
            } elseif ($jenis_izin) {
                $status = $jenis_izin . ' (disetujui)';
                if ($sudah_tiba && !$is_libur) { $total['izin']++; }
                elseif ($is_libur) { $total['libur']++; }
            } elseif ($is_libur) {
                $status = 'Libur' . ($nama_libur ? ' (' . $nama_libur . ')' : '');
                $total['libur']++;
            } elseif (!empty($punya_jadwal[$u->email]) && !$shift) {
                $status = 'Libur (tanpa jadwal)';
                $total['libur']++;
            } elseif (!$sudah_tiba) {
                $status = '-';
            } else {
                $status = 'Tidak Hadir';
                $total['tidak_hadir']++;
            }
            if (!$masuk_row && isset($out_yatim[$u->email][$tgl])) {
                $status = 'Check Out tanpa Check In';
                $pulang_row = $out_yatim[$u->email][$tgl];
            }
            if ($lembur_hari > 0) {
                $status .= ' + Lembur ' . format_menit($lembur_hari);
            }

            $keterangan = array();
            if ($masuk_row && trim((string) $masuk_row->keterangan) !== '') { $keterangan[] = $masuk_row->keterangan; }
            if ($pulang_row && trim((string) $pulang_row->keterangan) !== '') { $keterangan[] = $pulang_row->keterangan; }

            $rows[] = array(
                'tanggal' => $tgl,
                'hari' => hari($dow),
                'nik' => isset($u->nik) ? $u->nik : '-',
                'nama' => $u->nama_lengkap,
                'jabatan' => !empty($u->jabatan) ? $u->jabatan : '-',
                'shift' => $shift ? $shift->nama_shift . ' (' . substr($shift->jam_mulai, 0, 5) . '-' . substr($shift->jam_selesai, 0, 5) . ')' : '-',
                'masuk' => $masuk_row ? date('H:i', strtotime($masuk_row->waktu)) : '-',
                'pulang' => $pulang_row ? date('H:i', strtotime($pulang_row->waktu)) . (date('Y-m-d', strtotime($pulang_row->waktu)) !== $tgl ? ' (+1 hari)' : '') : '-',
                'durasi' => $durasi,
                'lembur' => $lembur_hari > 0 ? format_menit($lembur_hari) : '-',
                'status' => $status,
                'keterangan' => implode(' / ', $keterangan),
            );
        }
        $total['lembur'] = format_menit($total['lembur_menit']);
        $ringkasan[$u->email] = array_merge(array('nama' => $u->nama_lengkap), $total);
    }
    return array('rows' => $rows, 'ringkasan' => $ringkasan);
}


// ---------- Filter rentang bulan rekap (dari–sampai, maks 12 bulan) ----------
// Membaca bulan_dari/tahun_dari/bulan_sampai/tahun_sampai dari array
// sumber (GET/POST); parameter lama bulan/tahun tetap diterima sebagai
// bulan awal. Mengembalikan array(bulan_dari, tahun_dari, bulan_sampai,
// tahun_sampai, jumlah_bulan, error|null). Rentang terbalik atau lebih
// dari 12 bulan menghasilkan error dan rentang dipersempit ke bulan awal.
function rekap_rentang_parse($src) {
    $ambil = function ($kunci, $bawaan) use ($src) {
        return isset($src[$kunci]) && $src[$kunci] !== '' ? (int) $src[$kunci] : $bawaan;
    };
    $bd = max(1, min(12, $ambil('bulan_dari', $ambil('bulan', (int) date('m')))));
    $td = max(2000, min(2100, $ambil('tahun_dari', $ambil('tahun', (int) date('Y')))));
    $bs = max(1, min(12, $ambil('bulan_sampai', $bd)));
    $ts = max(2000, min(2100, $ambil('tahun_sampai', $td)));
    $jumlah = ($ts - $td) * 12 + ($bs - $bd) + 1;
    $error = null;
    if ($jumlah < 1) {
        $error = 'Rentang periode tidak valid: bulan sampai tidak boleh sebelum bulan dari.';
    } elseif ($jumlah > 12) {
        $error = 'Rentang periode maksimal 12 bulan. Persempit rentangnya lalu coba lagi.';
    }
    if ($error !== null) { $bs = $bd; $ts = $td; $jumlah = 1; }
    return array($bd, $td, $bs, $ts, $jumlah, $error);
}

// Label periode: "Desember 2026" atau "Januari 2026 s/d Maret 2026".
function rekap_periode_label($bd, $td, $bs, $ts) {
    if ($bd === $bs && $td === $ts) { return bulan($bd) . ' ' . $td; }
    return bulan($bd) . ' ' . $td . ' s/d ' . bulan($bs) . ' ' . $ts;
}

// Rentang tanggal kop: "(01/01/2026 s/d 31/03/2026)".
function rekap_periode_tanggal($bd, $td, $bs, $ts) {
    $akhir = date('d/m/Y', strtotime(sprintf('%04d-%02d-01', $ts, $bs) . ' +1 month -1 day'));
    return sprintf('(01/%02d/%04d s/d %s)', $bd, $td, $akhir);
}

// Rekap rentang bulan: menggabungkan rekap_absensi_bulan() per bulan.
// Baris tetap berkelompok per karyawan lalu urut tanggal; ringkasan
// dijumlahkan seluruh rentang.
function rekap_absensi_rentang($users, $bd, $td, $bs, $ts) {
    $rows = array(); $ringkasan = array(); $urutan = array();
    $b = $bd; $t = $td;
    while ($t < $ts || ($t === $ts && $b <= $bs)) {
        $hasil = rekap_absensi_bulan($users, $b, $t);
        foreach ($hasil['rows'] as $r) {
            $kunci = $r['nik'] . '|' . $r['nama'];
            if (!isset($urutan[$kunci])) { $urutan[$kunci] = count($urutan); }
            $r['_urutan'] = $urutan[$kunci];
            $rows[] = $r;
        }
        foreach ($hasil['ringkasan'] as $email => $r) {
            if (!isset($ringkasan[$email])) { $ringkasan[$email] = $r; continue; }
            foreach (array('hadir','terlambat','izin','tidak_hadir','libur','lembur_menit') as $k) {
                $ringkasan[$email][$k] += (int) $r[$k];
            }
        }
        $b++; if ($b > 12) { $b = 1; $t++; }
    }
    usort($rows, function ($a, $c) {
        if ($a['_urutan'] !== $c['_urutan']) { return $a['_urutan'] - $c['_urutan']; }
        return strcmp($a['tanggal'], $c['tanggal']);
    });
    foreach ($rows as &$r) { unset($r['_urutan']); }
    unset($r);
    foreach ($ringkasan as &$r) { $r['lembur'] = format_menit($r['lembur_menit']); }
    unset($r);
    return array('rows' => $rows, 'ringkasan' => $ringkasan);
}

// ============================================================
// DataTables server-side processing (pagination/search/sort di server).
// Endpoint menerima POST (draw/start/length/search[value]/order) +
// token CSRF seperti form lain; membalas JSON draw/recordsTotal/
// recordsFiltered/data. csrfHash ikut dikembalikan agar klien bisa
// memperbarui token bila csrf_regenerate suatu saat diaktifkan.
// ============================================================
function dt_request() {
    $ci = &get_instance();
    $draw = (int) $ci->input->post('draw');
    $start = max(0, (int) $ci->input->post('start'));
    $length = (int) $ci->input->post('length');
    if ($length === -1) { $length = 100; } // "semua" dibatasi demi keamanan memori
    $length = max(1, min(100, $length ?: 10));
    $search = $ci->input->post('search');
    $kata = (is_array($search) && isset($search['value'])) ? trim((string) $search['value']) : '';
    $order = $ci->input->post('order');
    $kolom = null;
    $arah = 'asc';
    if (is_array($order) && isset($order[0]['column'])) {
        $kolom = (int) $order[0]['column'];
        $arah = (isset($order[0]['dir']) && strtolower((string) $order[0]['dir']) === 'desc') ? 'desc' : 'asc';
    }
    return array('draw' => $draw, 'start' => $start, 'length' => $length,
        'search' => $kata, 'order_col' => $kolom, 'order_dir' => $arah);
}

// Tambahkan kondisi pencarian (OR LIKE) untuk kolom-kolom whitelist.
// $kolom boleh berupa ekspresi SQL tepercaya dari kode (mis. DATE_FORMAT),
// nilai pencarian selalu di-binding dan wildcard-nya di-escape.
function dt_search($kolom, $kata) {
    if ($kata === '' || empty($kolom)) { return; }
    $ci = &get_instance();
    $pola = '%' . str_replace(array('!', '%', '_'), array('!!', '!%', '!_'), $kata) . '%';
    $bagian = array();
    foreach ($kolom as $k) {
        // Kolom dari whitelist kode; nilai pola di-escape penuh oleh CI.
        $bagian[] = $k . ' LIKE ' . $ci->db->escape($pola) . " ESCAPE '!'";
    }
    $ci->db->where('(' . implode(' OR ', $bagian) . ')', null, false);
}

// Urutan dari permintaan DataTables, dipetakan lewat whitelist
// index kolom => ekspresi SQL. Kolom tak dikenal/tak bisa diurutkan
// memakai urutan bawaan $default (daftar pasangan [ekspresi, arah]).
function dt_order($peta, $req, $default) {
    $ci = &get_instance();
    if ($req['order_col'] !== null && isset($peta[$req['order_col']]) && $peta[$req['order_col']] !== null) {
        $ci->db->order_by($peta[$req['order_col']], $req['order_dir'], false);
        return;
    }
    foreach ($default as $d) {
        $ci->db->order_by($d[0], $d[1], false);
    }
}

function dt_respond($req, $total, $filtered, $data) {
    $ci = &get_instance();
    $ci->output->set_content_type('application/json');
    echo json_encode(array(
        'draw' => (int) $req['draw'],
        'recordsTotal' => (int) $total,
        'recordsFiltered' => (int) $filtered,
        'data' => $data,
        'csrfHash' => $ci->security->get_csrf_hash(),
    ));
}

// Balasan export: SEMUA baris sesuai filter+pencarian (bukan sehalaman),
// sebagai teks polos; kop laporan ditambahkan klien (export-laporan.js).
function dt_export_respond($headers, $rows, $ringkasan, $filter = null) {
    $ci = &get_instance();
    $ci->output->set_content_type('application/json');
    $balasan = array(
        'headers' => $headers,
        'rows' => $rows,
        'ringkasan' => $ringkasan,
        'csrfHash' => $ci->security->get_csrf_hash(),
    );
    // Keterangan filter dari server (mis. nama karyawan hasil pencarian)
    // menimpa keterangan statis halaman agar kop selalu sesuai isi tabel.
    if ($filter !== null) { $balasan['filter'] = $filter; }
    echo json_encode($balasan);
}

// Pagination server-side atas baris hasil hitungan (rekap per bulan):
// pencarian + sortir + potong halaman dilakukan di server atas hasil
// rekap bulan terpilih. Mengembalikan [jumlah_terfilter, baris_halaman]
// dengan kunci 'no' terisi nomor urut global.
function dt_rekap_page($rows, $req) {
    $total = count($rows);
    if ($req['search'] !== '') {
        $kata = $req['search'];
        $rows = array_values(array_filter($rows, function ($r) use ($kata) {
            $teks = tgl_id($r['tanggal']) . ' ' . implode(' ', array_map('strval', $r));
            return stripos($teks, $kata) !== false;
        }));
    }
    $filtered = count($rows);
    $peta = array(1 => 'tanggal', 3 => 'nik', 4 => 'nama', 5 => 'jabatan',
        6 => 'shift', 7 => 'masuk', 8 => 'pulang', 9 => 'durasi',
        10 => 'lembur', 11 => 'status', 12 => 'keterangan');
    if ($req['order_col'] === 2) { // Hari: urut Senin..Minggu
        $arah = $req['order_dir'] === 'desc' ? -1 : 1;
        usort($rows, function ($a, $b) use ($arah) {
            $da = (int) date('N', strtotime($a['tanggal']));
            $db = (int) date('N', strtotime($b['tanggal']));
            if ($da === $db) { return strcmp($a['tanggal'], $b['tanggal']) * $arah; }
            return ($da < $db ? -1 : 1) * $arah;
        });
    } elseif ($req['order_col'] !== null && isset($peta[$req['order_col']])) {
        $kunci = $peta[$req['order_col']];
        $arah = $req['order_dir'] === 'desc' ? -1 : 1;
        usort($rows, function ($a, $b) use ($kunci, $arah) {
            $va = isset($a[$kunci]) ? (string) $a[$kunci] : '';
            $vb = isset($b[$kunci]) ? (string) $b[$kunci] : '';
            $cmp = strcasecmp($va, $vb);
            if ($cmp === 0) { $cmp = strcmp($a['tanggal'], $b['tanggal']); }
            return $cmp * $arah;
        });
    }
    $page = array_slice($rows, $req['start'], $req['length']);
    foreach ($page as $i => $r) { $page[$i]['no'] = $req['start'] + $i + 1; }
    return array($total, $filtered, $page);
}

// Baris rekap (hasil dt_rekap_page / rekap_absensi_bulan) -> sel tampilan.
function dt_rekap_cells($r) {
    return array(
        (int) $r['no'],
        tgl_id($r['tanggal']),
        e($r['hari']),
        e($r['nik']),
        e($r['nama']),
        e($r['jabatan']),
        e(isset($r['shift']) ? $r['shift'] : '-'),
        e($r['masuk']),
        e($r['pulang']),
        e($r['durasi']),
        e(isset($r['lembur']) ? $r['lembur'] : '-'),
        e($r['status']),
        e($r['keterangan']),
    );
}

// Baris rekap mentah yang lolos filter pencarian + urutan tabel.
function dt_rekap_filter_rows($rows, $req) {
    $req['start'] = 0;
    $req['length'] = max(1, count($rows));
    list($total, $filtered, $rows) = dt_rekap_page($rows, $req);
    return $rows;
}

// Baris rekap -> sel teks polos untuk export (semua baris terfilter).
function dt_rekap_export_rows($rows, $req) {
    $rows = dt_rekap_filter_rows($rows, $req);
    $out = array();
    foreach ($rows as $i => $r) {
        $out[] = array($i + 1, tgl_id($r['tanggal']), $r['hari'], $r['nik'],
            $r['nama'], $r['jabatan'], isset($r['shift']) ? $r['shift'] : '-',
            $r['masuk'], $r['pulang'], $r['durasi'],
            isset($r['lembur']) ? $r['lembur'] : '-', $r['status'], $r['keterangan']);
    }
    return $out;
}


// Wajib ganti password awal (ddmmyyyy): selama penanda aktif, pengguna
// hanya boleh membuka halaman ganti password / logout.
function cek_wajib_ganti_password() {
    $ci = &get_instance();
    if (!$ci->session->userdata('wajib_ganti_password')) {
        return;
    }
    $seg = $ci->uri->segment_array();
    $aksi = isset($seg[3]) ? strtolower($seg[3]) : '';
    if (in_array($aksi, array('ganti_password', 'update_password'), true)) {
        return;
    }
    $level = strtolower((string) $ci->session->userdata('level'));
    $folder = ($level === 'superadmin') ? 'admin' : $level;
    if ($folder === '') { return; }
    $ci->session->set_flashdata('message',
        '<div class="alert alert-warning" role="alert">Anda memakai password awal. '
        . 'Buat password baru dulu sebelum memakai aplikasi.</div>');
    redirect(site_url($folder . '/home/ganti_password'));
    exit;
}
?>
