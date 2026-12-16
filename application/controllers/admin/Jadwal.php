<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Jadwal extends CI_Controller
{
    function __construct()
    {
        parent::__construct();
        cek_wajib_ganti_password();
        $folder = ($this->session->userdata('level') == "superadmin") ? "admin" : $this->session->userdata('level');
        if (strtolower($folder) != "admin") {
            $this->session->set_flashdata('pesan', 'Anda Belum Login');
            redirect(site_url('home/login'));
            exit;
        }
        $this->load->model('Model_shift');
        $this->load->model('model_login');
        $this->load->model('Model_audit');
    }

    private function karyawan()
    {
        $semua = $this->model_login->getdata();
        $karyawan = array_values(array_filter($semua, function ($u) {
            return !in_array(strtolower((string) $u->level), array('admin', 'superadmin'), true);
        }));
        usort($karyawan, function ($a, $b) { return strcasecmp((string) $a->nama_lengkap, (string) $b->nama_lengkap); });
        return $karyawan;
    }

    public function index()
    {
        $bulan = isset($_GET['bulan']) && $_GET['bulan'] !== '' ? max(1, min(12, (int) $_GET['bulan'])) : (int) date('m');
        $tahun = isset($_GET['tahun']) && $_GET['tahun'] !== '' ? max(2000, min(2100, (int) $_GET['tahun'])) : (int) date('Y');
        $awal = sprintf('%04d-%02d-01', $tahun, $bulan);
        $akhir = date('Y-m-t', strtotime($awal));
        $data['bulan'] = $bulan;
        $data['tahun'] = $tahun;
        $data['karyawan'] = $this->karyawan();
        $data['filter_email'] = $this->filter_email(isset($_GET['email']) ? $_GET['email'] : '');
        $data['filter_nama'] = '';
        foreach ($data['karyawan'] as $u) {
            if ($u->email === $data['filter_email']) { $data['filter_nama'] = $u->nama_lengkap; break; }
        }
        $data['shift'] = $this->Model_shift->get_shift(true);
        // Baris jadwal dimuat server-side lewat datatable() per bulan terpilih.
        $data['tukar'] = $this->Model_shift->get_tukar();
        $data['content'] = 'view_jadwal';
        $data['title'] = 'Jadwal Shift Karyawan';
        $this->load->view('admin/template', $data);
    }

    // ---------- DataTables server-side: Jadwal Karyawan ----------
    private function jadwal_periode()
    {
        $bulan = max(1, min(12, (int) $this->input->post('bulan') ?: (int) date('m')));
        $tahun = max(2000, min(2100, (int) $this->input->post('tahun') ?: (int) date('Y')));
        $awal = sprintf('%04d-%02d-01', $tahun, $bulan);
        return array($awal, date('Y-m-t', strtotime($awal)));
    }

    // Filter nama: hanya email karyawan yang valid, selain itu semua.
    private function filter_email($email)
    {
        $email = trim((string) $email);
        if ($email === '') { return ''; }
        foreach ($this->karyawan() as $u) {
            if ($u->email === $email) { return $email; }
        }
        return '';
    }

    private function jadwal_query($search, $awal, $akhir, $email = '')
    {
        $this->db->select('jadwal_karyawan.*, shift_kerja.nama AS nama_shift, shift_kerja.jam_mulai, shift_kerja.jam_selesai, login.nama_lengkap AS nama_karyawan, login.jabatan AS jabatan_karyawan');
        $this->db->from('jadwal_karyawan');
        $this->db->join('shift_kerja', 'shift_kerja.id = jadwal_karyawan.shift_id', 'left');
        // Inner join: baris jadwal yatim (pengguna sudah dihapus) tidak tampil.
        $this->db->join('login', 'login.email = jadwal_karyawan.email', 'inner');
        $this->db->where('jadwal_karyawan.tanggal >=', $awal);
        $this->db->where('jadwal_karyawan.tanggal <=', $akhir);
        if ($email !== '') { $this->db->where('jadwal_karyawan.email', $email); }
        dt_search(array("DATE_FORMAT(jadwal_karyawan.tanggal, '%d/%m/%Y')",
            'jadwal_karyawan.email', 'login.nama_lengkap', 'shift_kerja.nama'), $search);
    }

    private function jadwal_order_map()
    {
        return array(0 => 'jadwal_karyawan.tanggal',
            2 => 'login.nama_lengkap', 3 => 'shift_kerja.nama',
            4 => 'shift_kerja.jam_mulai');
    }

    public function datatable()
    {
        $req = dt_request();
        list($awal, $akhir) = $this->jadwal_periode();
        $email = $this->filter_email($this->input->post('email'));
        $this->jadwal_query('', $awal, $akhir, $email);
        $total = $this->db->count_all_results();
        $this->jadwal_query($req['search'], $awal, $akhir, $email);
        $filtered = $this->db->count_all_results();
        $this->jadwal_query($req['search'], $awal, $akhir, $email);
        dt_order($this->jadwal_order_map(), $req, array(array('jadwal_karyawan.tanggal', 'asc'), array('login.nama_lengkap', 'asc')));
        $this->db->limit($req['length'], $req['start']);
        $rows = $this->db->get()->result();

        $data = array();
        foreach ($rows as $row) {
            $data[] = array(
                tgl_id($row->tanggal),
                e(hari((int) date('N', strtotime($row->tanggal)))),
                e($row->nama_karyawan) . '<br><small class="text-muted">' . e($row->jabatan_karyawan) . ' &middot; ' . e($row->email) . '</small>',
                e($row->nama_shift),
                e(substr((string) $row->jam_mulai, 0, 5)) . '–' . e(substr((string) $row->jam_selesai, 0, 5)),
                '<form method="post" action="' . site_url('admin/jadwal/delete/' . (int) $row->id) . '" style="display:inline" onsubmit="return confirm(\'Hapus jadwal ini?\');">'
                    . csrf_field_html()
                    . '<button type="submit" class="btn btn-sm btn-danger" title="Hapus"><i class="fas fa-trash text-white"></i></button></form>',
            );
        }
        dt_respond($req, $total, $filtered, $data);
    }

    public function export_data()
    {
        $req = dt_request();
        list($awal, $akhir) = $this->jadwal_periode();
        $email = $this->filter_email($this->input->post('email'));
        $this->jadwal_query($req['search'], $awal, $akhir, $email);
        dt_order($this->jadwal_order_map(), $req, array(array('jadwal_karyawan.tanggal', 'asc'), array('login.nama_lengkap', 'asc')));
        $rows = $this->db->get()->result();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(tgl_id($row->tanggal),
                hari((int) date('N', strtotime($row->tanggal))),
                ($row->nama_karyawan !== null && $row->nama_karyawan !== '' ? $row->nama_karyawan : $row->email),
                $row->nama_shift,
                substr((string) $row->jam_mulai, 0, 5) . '–' . substr((string) $row->jam_selesai, 0, 5));
        }
        $keterangan = count($out) . ' jadwal karyawan';
        if ($email !== '' && !empty($rows)) {
            $keterangan .= ' — ' . $rows[0]->nama_karyawan;
        }
        dt_export_respond(array('Tanggal', 'Hari', 'Nama Karyawan', 'Shift', 'Jam'),
            $out, $keterangan);
    }

    // Penetapan massal: karyawan terpilih x rentang tanggal x satu shift.
    // Opsi lewati akhir pekan & hari libur agar roster rapi.
    public function save()
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $emails = $this->input->post('emails');
        $shift_id = (int) $this->input->post('shift_id');
        $mulai = trim((string) $this->input->post('tanggal_mulai'));
        $selesai = trim((string) $this->input->post('tanggal_selesai'));
        $lewati_libur = (bool) $this->input->post('lewati_libur');

        $valid_user = array();
        foreach ($this->karyawan() as $u) { $valid_user[$u->email] = true; }
        $tgl_mulai = DateTime::createFromFormat('Y-m-d', $mulai);
        $tgl_selesai = DateTime::createFromFormat('Y-m-d', $selesai);
        if (!is_array($emails) || empty($emails) || !$this->Model_shift->select_shift($shift_id)
            || !$tgl_mulai || !$tgl_selesai || $tgl_selesai < $tgl_mulai
            || $tgl_mulai->diff($tgl_selesai)->days > 92) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Data jadwal tidak valid. Pilih karyawan, shift, dan rentang tanggal maksimal 92 hari.</div>');
            redirect(site_url('admin/jadwal'));
            return;
        }
        $jumlah = 0;
        for ($d = $mulai; $d <= $selesai; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
            if ($lewati_libur && ((int) date('N', strtotime($d)) >= 6 || $this->Model_shift->libur_pada($d))) {
                continue;
            }
            foreach ($emails as $email) {
                if (!isset($valid_user[$email])) { continue; }
                $this->Model_shift->set_jadwal($email, $d, $shift_id);
                $jumlah++;
            }
        }
        $this->Model_audit->log($this->session->userdata('email'), 'Tetapkan Jadwal', $jumlah . ' jadwal, shift ID ' . $shift_id . ', ' . $mulai . ' s/d ' . $selesai);
        if ($jumlah === 0) {
            $this->session->set_flashdata('message', '<div class="alert alert-warning">Tidak ada jadwal yang tersimpan. Rentang tanggal terpilih seluruhnya Sabtu/Minggu atau hari libur dan opsi lewati akhir pekan/libur aktif, atau karyawan terpilih tidak valid. Hilangkan centang opsi tersebut bila memang ingin menjadwalkan hari libur.</div>');
        } else {
            $this->session->set_flashdata('message', '<div class="alert alert-success">' . $jumlah . ' jadwal berhasil ditetapkan.</div>');
        }
        redirect(site_url('admin/jadwal'));
    }

    // Hapus massal: karyawan terpilih x rentang tanggal, opsional hanya
    // Sabtu/Minggu & hari libur (membatalkan jadwal akhir pekan).
    public function delete_massal()
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $emails = $this->input->post('emails');
        $mulai = trim((string) $this->input->post('tanggal_mulai'));
        $selesai = trim((string) $this->input->post('tanggal_selesai'));
        $hanya_libur = (bool) $this->input->post('hanya_libur');

        $valid_user = array();
        foreach ($this->karyawan() as $u) { $valid_user[$u->email] = true; }
        $dipilih = array();
        if (is_array($emails)) {
            foreach ($emails as $email) {
                if (isset($valid_user[$email])) { $dipilih[] = $email; }
            }
        }
        $tgl_mulai = DateTime::createFromFormat('Y-m-d', $mulai);
        $tgl_selesai = DateTime::createFromFormat('Y-m-d', $selesai);
        if (empty($dipilih) || !$tgl_mulai || !$tgl_selesai || $tgl_selesai < $tgl_mulai
            || $tgl_mulai->diff($tgl_selesai)->days > 366) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Data hapus jadwal tidak valid. Pilih karyawan dan rentang tanggal maksimal 366 hari.</div>');
            redirect(site_url('admin/jadwal'));
            return;
        }
        $jumlah = $this->Model_shift->delete_jadwal_massal($dipilih, $mulai, $selesai, $hanya_libur);
        $this->Model_audit->log($this->session->userdata('email'), 'Hapus Jadwal Massal', $jumlah . ' jadwal, ' . count($dipilih) . ' karyawan, ' . $mulai . ' s/d ' . $selesai . ($hanya_libur ? ', hanya akhir pekan/libur' : ''));
        $this->session->set_flashdata('message', '<div class="alert alert-success">' . $jumlah . ' jadwal berhasil dihapus.</div>');
        redirect(site_url('admin/jadwal'));
    }

    public function delete($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $this->Model_shift->delete_jadwal($id);
        $this->session->set_flashdata('message', '<div class="alert alert-success">Jadwal berhasil dihapus.</div>');
        redirect(site_url('admin/jadwal'));
    }

    public function approve_tukar($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $row = $this->Model_shift->select_tukar($id);
        if ($row && $row->status === 'Pending') {
            $jadwal_lama = $this->Model_shift->jadwal_pada($row->email, $row->tanggal);
            $this->Model_shift->set_jadwal($row->email, $row->tanggal, $row->shift_id_baru);
            $this->Model_shift->update_tukar(array('status' => 'Disetujui', 'shift_id_lama' => $jadwal_lama ? (int) $jadwal_lama->shift_id : null, 'updated_at' => date('Y-m-d H:i:s')), $id);
            $this->Model_audit->log($this->session->userdata('email'), 'Approve Tukar Shift', 'ID: ' . $id . ' User: ' . $row->email);
            $this->session->set_flashdata('message', '<div class="alert alert-success">Tukar shift disetujui, jadwal karyawan diperbarui.</div>');
        }
        redirect(site_url('admin/jadwal'));
    }

    public function reject_tukar($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $row = $this->Model_shift->select_tukar($id);
        if ($row && $row->status === 'Pending') {
            $this->Model_shift->update_tukar(array('status' => 'Ditolak', 'updated_at' => date('Y-m-d H:i:s')), $id);
            $this->Model_audit->log($this->session->userdata('email'), 'Reject Tukar Shift', 'ID: ' . $id . ' User: ' . $row->email);
            $this->session->set_flashdata('message', '<div class="alert alert-warning">Tukar shift ditolak.</div>');
        }
        redirect(site_url('admin/jadwal'));
    }

    // Kembalikan jadwal ke shift asal bila pengajuan yang sudah
    // disetujui diubah statusnya/dihapus.
    private function kembalikan_jadwal_tukar($row)
    {
        if ($row->status !== 'Disetujui') { return; }
        if (!empty($row->shift_id_lama)) {
            $this->Model_shift->set_jadwal($row->email, $row->tanggal, (int) $row->shift_id_lama);
        } else {
            $jadwal = $this->Model_shift->jadwal_pada($row->email, $row->tanggal);
            if ($jadwal && (int) $jadwal->shift_id === (int) $row->shift_id_baru) {
                $this->Model_shift->delete_jadwal_user_tgl($row->email, $row->tanggal);
            }
        }
    }

    // Edit pengajuan tukar shift: tanggal, shift tujuan, alasan, status.
    // Status Disetujui menerapkan jadwal baru; mengubah dari Disetujui
    // mengembalikan jadwal asal.
    public function edit_tukar($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $row = $this->Model_shift->select_tukar($id);
        $tanggal = trim((string) $this->input->post('tanggal'));
        $shift_id = (int) $this->input->post('shift_id_baru');
        $alasan = trim((string) $this->input->post('alasan'));
        $status = (string) $this->input->post('status');
        if (!$row || !DateTime::createFromFormat('Y-m-d', $tanggal)
            || !$this->Model_shift->select_shift($shift_id)
            || !in_array($status, array('Pending', 'Disetujui', 'Ditolak'), true)) {
            $this->session->set_flashdata('message', '<div class="alert alert-danger">Data pengajuan tukar shift tidak valid.</div>');
            redirect(site_url('admin/jadwal'));
            return;
        }
        $this->kembalikan_jadwal_tukar($row);
        $shift_id_lama = null;
        if ($status === 'Disetujui') {
            $jadwal_lama = $this->Model_shift->jadwal_pada($row->email, $tanggal);
            $shift_id_lama = $jadwal_lama ? (int) $jadwal_lama->shift_id : null;
            $this->Model_shift->set_jadwal($row->email, $tanggal, $shift_id);
        }
        $this->Model_shift->update_tukar(array(
            'tanggal' => $tanggal,
            'shift_id_baru' => $shift_id,
            'shift_id_lama' => $shift_id_lama,
            'alasan' => $alasan,
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ), $id);
        $this->Model_audit->log($this->session->userdata('email'), 'Edit Tukar Shift', 'ID: ' . $id . ' User: ' . $row->email . ' Status: ' . $status);
        $this->session->set_flashdata('message', '<div class="alert alert-success">Pengajuan tukar shift berhasil diubah.</div>');
        redirect(site_url('admin/jadwal'));
    }

    public function delete_tukar($id)
    {
        if (strtoupper($this->input->method()) !== 'POST') { show_error('Aksi ini hanya bisa dilakukan melalui formulir (POST).', 405); return; }
        $row = $this->Model_shift->select_tukar($id);
        if ($row) {
            $this->kembalikan_jadwal_tukar($row);
            $this->Model_shift->delete_tukar($id);
            $this->Model_audit->log($this->session->userdata('email'), 'Hapus Tukar Shift', 'ID: ' . $id . ' User: ' . $row->email);
            $this->session->set_flashdata('message', '<div class="alert alert-success">Pengajuan tukar shift berhasil dihapus.</div>');
        }
        redirect(site_url('admin/jadwal'));
    }
}
