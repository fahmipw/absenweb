<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Absen extends CI_Controller
{

    function __construct()
    {
        parent::__construct();
        $folder = ($this->session->userdata('level') == "superadmin") ? "admin" : $this->session->userdata('level');
        if (strtolower($folder) != "admin") {
            $this->session->set_flashdata('pesan', 'Anda Belum Login');
            redirect(site_url('home/login'));
            exit;
        }
        $this->load->helper('url');
        $this->config->load('absensi', TRUE);
    }

    public function index()
    {
        // Baris tabel dimuat server-side lewat datatable() (pagination di server).
        $data['content'] = 'view_absen';
        $data['title'] = 'Data Absen Karyawan';
        $this->load->view('admin/template', $data);
    }

    public function rekap()
    {
        list($data['bulan_dari'], $data['tahun_dari'], $data['bulan_sampai'],
            $data['tahun_sampai'], $jumlah_bulan, $data['filter_error']) = rekap_rentang_parse($_GET);
        $data['bulan'] = $data['bulan_dari'];
        $data['tahun'] = $data['tahun_dari'];
        $data['periode_label'] = rekap_periode_label($data['bulan_dari'], $data['tahun_dari'], $data['bulan_sampai'], $data['tahun_sampai']);
        $data['username'] = isset($_GET['username']) ? trim($_GET['username']) : '';
        $this->load->model('model_login');
        // Rekap hanya untuk karyawan; akun admin/superadmin tidak dihitung.
        $semua = $this->model_login->getdata();
        $data['tabellogin'] = array_values(array_filter($semua, function ($u) {
            return !in_array(strtolower((string) $u->level), array('admin', 'superadmin'), true);
        }));
        $dipilih = $data['tabellogin'];
        if ($data['username'] !== '') {
            $dipilih = array_values(array_filter($dipilih, function ($u) use ($data) {
                return $u->username === $data['username'];
            }));
        }
        // Ringkasan dihitung di sini; baris detail dimuat server-side
        // lewat rekap_datatable() agar HTML tidak memuat semua baris.
        $rekap = rekap_absensi_rentang($dipilih, $data['bulan_dari'], $data['tahun_dari'], $data['bulan_sampai'], $data['tahun_sampai']);
        $data['rekap_ringkasan'] = $rekap['ringkasan'];
        $data['content'] = 'view_rekap_absen';
        $data['title'] = 'Rekap Laporan Absensi Karyawan';
        $this->load->view('admin/template', $data);
    }

    public function laporan()
    {
        $this->rekap();
    }

    // ---------- DataTables server-side: Data Absen ----------
    private function absen_query($search)
    {
        $this->db->select('absen.*, login.nama_lengkap AS nama_karyawan, login.jabatan AS jabatan_karyawan');
        $this->db->from('absen');
        $this->db->join('login', 'login.username = absen.username', 'left');
        dt_search(array('absen.id_absen', 'absen.username', 'login.nama_lengkap',
            'login.jabatan', "DATE_FORMAT(absen.waktu, '%d/%m/%Y %H:%i')",
            'absen.checkinout', 'absen.barcode_code', 'absen.status_absen',
            'absen.keterangan'), $search);
    }

    private function absen_order_map()
    {
        return array(1 => 'absen.id_absen', 2 => 'login.nama_lengkap',
            3 => 'login.jabatan', 4 => 'absen.waktu', 5 => 'absen.checkinout',
            6 => 'absen.barcode_code', 7 => 'absen.status_absen',
            8 => 'absen.keterangan');
    }

    public function datatable()
    {
        $req = dt_request();
        $this->absen_query('');
        $total = $this->db->count_all_results();
        $this->absen_query($req['search']);
        $filtered = $this->db->count_all_results();
        $this->absen_query($req['search']);
        dt_order($this->absen_order_map(), $req, array(array('absen.waktu', 'desc')));
        $this->db->limit($req['length'], $req['start']);
        $rows = $this->db->get()->result();

        $data = array();
        foreach ($rows as $i => $row) {
            $data[] = array(
                $req['start'] + $i + 1,
                e($row->id_absen),
                e($row->nama_karyawan !== null && $row->nama_karyawan !== '' ? $row->nama_karyawan : $row->username),
                e(!empty($row->jabatan_karyawan) ? $row->jabatan_karyawan : '-'),
                tgl_id($row->waktu, true),
                $row->checkinout === 'In' ? 'Check In' : ($row->checkinout === 'Out' ? 'Check Out' : e($row->checkinout)),
                !empty($row->barcode_code) ? e($row->barcode_code) : '-',
                !empty($row->status_absen) ? '<span class="status-pill success">' . e($row->status_absen) . '</span>' : '-',
                e($row->keterangan),
                '<form method="post" action="' . site_url('admin/absen/delete/' . urlencode($row->id_absen)) . '" onsubmit="return confirm(\'Hapus data absen ini? Data tidak bisa dikembalikan.\');">'
                    . csrf_field_html()
                    . '<button type="submit" class="btn btn-danger btn-sm" title="Hapus"><i class="fa fa-trash text-white" aria-hidden="true"></i></button></form>',
            );
        }
        dt_respond($req, $total, $filtered, $data);
    }

    // Export: semua baris sesuai pencarian + urutan saat ini (tanpa paging).
    public function export_data()
    {
        $req = dt_request();
        $this->absen_query($req['search']);
        dt_order($this->absen_order_map(), $req, array(array('absen.waktu', 'desc')));
        $rows = $this->db->get()->result();
        $out = array();
        foreach ($rows as $i => $row) {
            $out[] = array($i + 1, $row->id_absen,
                $row->nama_karyawan !== null && $row->nama_karyawan !== '' ? $row->nama_karyawan : $row->username,
                !empty($row->jabatan_karyawan) ? $row->jabatan_karyawan : '-',
                tgl_id($row->waktu, true),
                $row->checkinout === 'In' ? 'Check In' : ($row->checkinout === 'Out' ? 'Check Out' : $row->checkinout),
                !empty($row->barcode_code) ? $row->barcode_code : '-',
                !empty($row->status_absen) ? $row->status_absen : '-',
                $row->keterangan);
        }
        dt_export_respond(
            array('No', 'ID Absen', 'Nama Karyawan', 'Jabatan', 'Waktu Absen', 'Check In/Out', 'Kode QR', 'Status', 'Keterangan'),
            $out, count($out) . ' catatan absensi');
    }

    // ---------- DataTables server-side: Rekap Laporan ----------
    // Baris rekap adalah hasil hitungan per karyawan per rentang bulan;
    // pencarian, sortir, dan paging dilakukan di server atas hasil rentang.
    private function rekap_dipilih()
    {
        list($bulan, $tahun, $bulan_sampai, $tahun_sampai, $jumlah_bulan, $error) = rekap_rentang_parse($_POST);
        if ($error !== null) {
            $this->output->set_status_header(422)->set_content_type('application/json');
            echo json_encode(array('error' => $error));
            exit;
        }
        $username = trim((string) $this->input->post('username'));
        $this->load->model('model_login');
        $semua = $this->model_login->getdata();
        $karyawan = array_values(array_filter($semua, function ($u) {
            return !in_array(strtolower((string) $u->level), array('admin', 'superadmin'), true);
        }));
        if ($username !== '') {
            $karyawan = array_values(array_filter($karyawan, function ($u) use ($username) {
                return $u->username === $username;
            }));
        }
        $rekap = rekap_absensi_rentang($karyawan, $bulan, $tahun, $bulan_sampai, $tahun_sampai);
        return array($bulan, $tahun, $bulan_sampai, $tahun_sampai, $rekap);
    }

    public function rekap_datatable()
    {
        $req = dt_request();
        list($bulan, $tahun, $bulan_sampai, $tahun_sampai, $rekap) = $this->rekap_dipilih();
        list($total, $filtered, $page) = dt_rekap_page($rekap['rows'], $req);
        $data = array();
        foreach ($page as $r) { $data[] = dt_rekap_cells($r); }
        dt_respond($req, $total, $filtered, $data);
    }

    public function rekap_export()
    {
        $req = dt_request();
        list($bulan, $tahun, $bulan_sampai, $tahun_sampai, $rekap) = $this->rekap_dipilih();
        $out = dt_rekap_export_rows($rekap['rows'], $req);
        // Ringkasan + keterangan kop dihitung dari baris yang benar-benar
        // diekspor, termasuk bila filter nama lewat kotak pencarian
        // DataTables (bukan hanya dropdown Nama Karyawan).
        $terfilter = dt_rekap_filter_rows($rekap['rows'], $req);
        $karyawan = array();
        $total_hadir = $total_terlambat = $total_izin = $total_tidak = 0;
        foreach ($terfilter as $r) {
            $kunci = $r['nik'] . '|' . $r['nama'];
            $karyawan[$kunci] = $r;
            $status = (string) $r['status'];
            if (strpos($status, 'Hadir') === 0) {
                $total_hadir++;
                if (strpos($status, 'Terlambat') !== false) { $total_terlambat++; }
            } elseif ($status === 'Tidak Hadir') {
                $total_tidak++;
            } elseif (strpos($status, '(disetujui)') !== false) {
                $total_izin++;
            }
        }
        // Blok keterangan rata kiri di bawah kop: Nama / Jabatan.
        if (count($karyawan) === 1) {
            $satu = reset($karyawan);
            $filter_nama = array('Nama : ' . $satu['nama']);
            if (!empty($satu['jabatan']) && $satu['jabatan'] !== '-') {
                $filter_nama[] = 'Jabatan : ' . $satu['jabatan'];
            }
        } elseif (count($karyawan) > 1) {
            $filter_nama = array('Nama : ' . count($karyawan) . ' karyawan terfilter');
        } else {
            $filter_nama = array('Nama : -');
        }
        $filter_nama[] = 'Filter periode: ' . rekap_periode_label($bulan, $tahun, $bulan_sampai, $tahun_sampai);
        dt_export_respond(
            array('No', 'Tanggal', 'Hari', 'ID Karyawan', 'Nama Karyawan', 'Jabatan', 'Shift', 'Check In', 'Check Out', 'Durasi Kerja', 'Lembur', 'Status', 'Keterangan'),
            $out,
            count($karyawan) . ' karyawan, hadir ' . $total_hadir . ' hari, terlambat '
                . $total_terlambat . ' kali, izin/cuti/sakit ' . $total_izin
                . ' hari, tidak hadir ' . $total_tidak . ' hari',
            $filter_nama);
    }

    public function save()
    {
        $username = $this->session->userdata('username');
        $checkinout = trim($this->input->post('checkinout'));
        $keterangan = trim($this->input->post('keterangan'));
        $barcode_code = strtoupper(trim($this->input->post('barcode_code')));

        $this->load->model('model_absen');
        $this->model_absen->ensure_absen_columns();

        if (!in_array($checkinout, array('In', 'Out'), true)) {
            $this->session->set_flashdata('message', '<script>Swal.fire("Error", "Pilihan absen tidak valid. Pilih Check In atau Check Out!", "error");</script>');
            redirect(site_url('admin/absen'));
            return;
        }
        // Pasangan Check In/Out: Check Out dini hari nyambung ke Check In
        // shift malam sebelumnya (maks 36 jam).
        $this->db->where('username', $username);
        $this->db->where('waktu >=', date('Y-m-d H:i:s', time() - 36 * 3600));
        $this->db->order_by('waktu', 'asc');
        $in_terbuka = null;
        foreach ($this->db->get('absen')->result() as $row) {
            if ($row->checkinout === 'In') { $in_terbuka = $row; }
            elseif ($row->checkinout === 'Out') { $in_terbuka = null; }
        }
        if ($checkinout === 'Out' && !$in_terbuka) {
            $this->session->set_flashdata('message', '<script>Swal.fire("Error", "Belum ada Check In, jadi belum bisa Check Out.", "error");</script>');
            redirect(site_url('admin/absen'));
            return;
        }
        if ($checkinout === 'In' && $in_terbuka) {
            $this->session->set_flashdata('message', '<script>Swal.fire("Error", "Anda sudah Check In dan belum Check Out.", "error");</script>');
            redirect(site_url('admin/absen'));
            return;
        }

        if (empty($barcode_code) || !$this->is_valid_barcode($barcode_code)) {
            $this->session->set_flashdata('message', '<script>Swal.fire("Gagal", "Kode QR tidak valid", "error");</script>');
            redirect(site_url('admin/absen'));
            return;
        }

        $data = array(
            'id_absen' => uniqid(),
            'username' => $username,
            'waktu' => date('Y-m-d H:i:s'),
            'checkinout' => $checkinout,
            'keterangan' => $keterangan,
            'barcode_code' => $barcode_code,
            'status_absen' => 'Valid Barcode',
        );

        if ($checkinout === 'In') {
            $checkexisting = $this->model_absen->countdataby([
                'username' => $username,
                'DATE(waktu)' => date('Y-m-d'),
                'checkinout' => 'In',
            ]);
            if ($checkexisting > 0) {
                $this->session->set_flashdata('message', '<script>Swal.fire("Error", "Anda sudah Check In hari ini", "error");</script>');
                redirect(site_url('admin/absen'));
                return;
            }
        }

        $this->model_absen->insertdata($data);
        $this->session->set_flashdata('message', '<script>Swal.fire("Berhasil", "Absen berhasil tercatat", "success");</script>');
        redirect(site_url('admin/absen'));
    }

    public function delete()
    {
        if (strtoupper($this->input->method()) !== 'POST') {
            show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405);
            return;
        }
        $id = $this->uri->segment(4);
        $this->load->model('model_absen');
        $this->model_absen->deletedata($id);

        $this->session->set_flashdata('message', '<script>Swal.fire("Berhasil", "Data berhasil dihapus", "success");</script>');
        redirect(site_url('admin/absen'));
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
}
