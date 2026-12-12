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

function getnama($username) {
    $ci = &get_instance();
    $query = $ci->db->query("SELECT nama_lengkap FROM login WHERE username = ?", array($username));
    $data = $query->row();
    return $data ? $data->nama_lengkap : $username;
}

function getjabatan($username) {
    $ci = &get_instance();
    $query = $ci->db->query("SELECT jabatan FROM login WHERE username = ?", array($username));
    $data = $query->row();
    return $data && !empty($data->jabatan) ? $data->jabatan : '-';
}

function checkabsensi($username, $tgl, $checkinout) {
    $ci = &get_instance();
    $sql = "SELECT waktu, keterangan FROM absen WHERE username = ? AND DATE(waktu) = ? AND checkinout = ?";
    $query = $ci->db->query($sql, array($username, $tgl, $checkinout));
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

// Rekap absensi satu bulan untuk daftar karyawan.
// Mengembalikan array('rows' => [...], 'ringkasan' => [username => [...]]).
// Aturan: Sabtu/Minggu = Libur (tidak dihitung tidak hadir), izin yang
// disetujui tampil sebagai status izin, hari yang belum tiba tidak dihitung,
// durasi kerja dihitung dari absen masuk ke absen pulang.
function rekap_absensi_bulan($users, $bulan, $tahun) {
    $ci = &get_instance();
    $bulan = max(1, min(12, (int) $bulan));
    $tahun = (int) $tahun;
    $awal = sprintf('%04d-%02d-01', $tahun, $bulan);
    $akhir = date('Y-m-t', strtotime($awal));
    $hari_ini = date('Y-m-d');

    $ci->config->load('absensi', TRUE);
    $jam_masuk = $ci->config->item('absensi_work_start', 'absensi') ?: '08:00:00';

    $usernames = array();
    foreach ($users as $u) { $usernames[] = $u->username; }

    // Ambil semua absen & izin sebulan sekaligus (bukan query per hari).
    $absen_map = array(); // [username][tgl]['In'|'Out'] = row
    if (!empty($usernames)) {
        $ci->db->where_in('username', $usernames);
        $ci->db->where('DATE(waktu) >=', $awal);
        $ci->db->where('DATE(waktu) <=', $akhir);
        $ci->db->order_by('waktu', 'asc');
        foreach ($ci->db->get('absen')->result() as $row) {
            if ($row->checkinout !== 'In' && $row->checkinout !== 'Out') { continue; }
            $tgl = date('Y-m-d', strtotime($row->waktu));
            if (!isset($absen_map[$row->username][$tgl][$row->checkinout])) {
                $absen_map[$row->username][$tgl][$row->checkinout] = $row;
            }
        }
    }
    $izin_map = array(); // [username][tgl] = jenis
    if (!empty($usernames) && $ci->db->table_exists('pengajuan_izin')) {
        $ci->db->where_in('username', $usernames);
        $ci->db->where('status', 'Disetujui');
        $ci->db->where('tanggal_mulai <=', $akhir);
        $ci->db->where('tanggal_selesai >=', $awal);
        foreach ($ci->db->get('pengajuan_izin')->result() as $row) {
            $d = max($awal, $row->tanggal_mulai);
            $batas = min($akhir, $row->tanggal_selesai);
            while ($d <= $batas) {
                $izin_map[$row->username][$d] = $row->jenis;
                $d = date('Y-m-d', strtotime($d . ' +1 day'));
            }
        }
    }

    $rows = array();
    $ringkasan = array();
    foreach ($users as $u) {
        $total = array('hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'tidak_hadir' => 0, 'libur' => 0);
        for ($tgl = $awal; $tgl <= $akhir; $tgl = date('Y-m-d', strtotime($tgl . ' +1 day'))) {
            $dow = (int) date('N', strtotime($tgl)); // 6=Sabtu, 7=Minggu
            $akhir_pekan = ($dow >= 6);
            $masuk_row = isset($absen_map[$u->username][$tgl]['In']) ? $absen_map[$u->username][$tgl]['In'] : null;
            $pulang_row = isset($absen_map[$u->username][$tgl]['Out']) ? $absen_map[$u->username][$tgl]['Out'] : null;
            $jenis_izin = isset($izin_map[$u->username][$tgl]) ? $izin_map[$u->username][$tgl] : null;
            $sudah_tiba = ($tgl <= $hari_ini);

            $durasi = '-';
            if ($masuk_row && $pulang_row) {
                $menit = (int) round((strtotime($pulang_row->waktu) - strtotime($masuk_row->waktu)) / 60);
                if ($menit >= 0) {
                    $durasi = intdiv($menit, 60) . ' jam ' . ($menit % 60) . ' menit';
                }
            }

            $terlambat = false;
            if ($masuk_row) {
                $terlambat = (date('H:i:s', strtotime($masuk_row->waktu)) > $jam_masuk);
            }

            if ($masuk_row) {
                $status = $terlambat ? 'Hadir (Terlambat)' : 'Hadir';
                if (!$pulang_row && $tgl < $hari_ini) { $status .= ', belum absen pulang'; }
                $total['hadir']++;
                if ($terlambat) { $total['terlambat']++; }
            } elseif ($jenis_izin) {
                $status = $jenis_izin . ' (disetujui)';
                if ($sudah_tiba && !$akhir_pekan) { $total['izin']++; }
                elseif ($akhir_pekan) { $total['libur']++; }
            } elseif ($akhir_pekan) {
                $status = 'Libur';
                $total['libur']++;
            } elseif (!$sudah_tiba) {
                $status = '-';
            } else {
                $status = 'Tidak Hadir';
                $total['tidak_hadir']++;
            }
            if ($pulang_row && !$masuk_row) {
                $status = 'Absen pulang tanpa absen masuk';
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
                'masuk' => $masuk_row ? date('H:i', strtotime($masuk_row->waktu)) : '-',
                'pulang' => $pulang_row ? date('H:i', strtotime($pulang_row->waktu)) : '-',
                'durasi' => $durasi,
                'status' => $status,
                'keterangan' => implode(' / ', $keterangan),
            );
        }
        $ringkasan[$u->username] = array_merge(array('nama' => $u->nama_lengkap), $total);
    }
    return array('rows' => $rows, 'ringkasan' => $ringkasan);
}

?>
