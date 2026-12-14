<hr />
<?php if ($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
    <?php $this->session->unset_userdata('message'); ?>
<?php endif; ?>
<form action="" method="get">
	<div class="row">
		<div class="col-md-6">
			<div class="form-group">
				<label for="username">Nama Karyawan</label>
				<select name="username" id="username" class="form-control selectpicker" data-live-search="true">
					<option value="">Semua Karyawan</option>
					<?php foreach ($tabellogin as $rowkaryawan) { ?>
						<option value="<?= e($rowkaryawan->username) ?>" <?= $rowkaryawan->username == $username ? "selected" : "" ?>><?= e($rowkaryawan->nik . ' - ' . $rowkaryawan->nama_lengkap) ?></option>
					<?php } ?>
				</select>
			</div>
		</div>
		<div class="col-md-3">
			<div class="form-group">
				<label for="bulan">Bulan</label>
				<select name="bulan" id="bulan" class="form-control">
					<?php for ($i = 1; $i <= 12; $i++) { ?>
						<option value="<?= $i; ?>" <?= $i == $bulan ? "selected" : "" ?>><?= bulan($i); ?></option>
					<?php } ?>
				</select>
			</div>
		</div>
		<div class="col-md-3">
			<div class="form-group">
				<label for="tahun">Tahun</label>
				<input type="number" class="form-control" name="tahun" id="tahun" step="1" max="<?= date('Y'); ?>" value="<?= e($tahun) ?>">
			</div>
		</div>
	</div>
	<button class="btn btn-primary" type="submit"><i class="fa fa-search" aria-hidden="true"></i> Filter</button>
</form>

<hr>
<h6 class="font-weight-bold">Ringkasan <?= bulan($bulan) . ' ' . e($tahun) ?></h6>
<div class="table-responsive">
    <table class="table table-sm table-bordered table-striped" width="100%" cellspacing="0">
        <thead>
            <tr>
                <th>Nama Karyawan</th>
                <th>Hadir</th>
                <th>Terlambat</th>
                <th>Izin/Cuti/Sakit</th>
                <th>Tidak Hadir</th>
                <th>Libur</th>
                <th>Total Lembur</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rekap_ringkasan)): ?>
                <tr><td colspan="7" class="text-center">Belum ada data karyawan.</td></tr>
            <?php endif; ?>
            <?php foreach ($rekap_ringkasan as $r): ?>
                <tr>
                    <td><?= e($r['nama']) ?></td>
                    <td><?= (int) $r['hadir'] ?></td>
                    <td><?= (int) $r['terlambat'] ?></td>
                    <td><?= (int) $r['izin'] ?></td>
                    <td><?= (int) $r['tidak_hadir'] ?></td>
                    <td><?= (int) $r['libur'] ?></td>
                    <td><?= e(isset($r['lembur']) ? $r['lembur'] : '-') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<hr>
<div class="table-responsive">
    <table class="table table-sm table-bordered table-striped nw" id="dataTable" width="100%" cellspacing="0">
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Hari</th>
                <th>ID Karyawan</th>
                <th>Nama Karyawan</th>
                <th>Jabatan</th>
                <th>Shift</th>
                <th>Check In</th>
                <th>Check Out</th>
                <th>Durasi Kerja</th>
                <th>Lembur</th>
                <th>Status</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
</div>

<?php
    $total_hadir = $total_terlambat = $total_izin = $total_tidak = 0;
    foreach ($rekap_ringkasan as $r) {
        $total_hadir += (int) $r['hadir']; $total_terlambat += (int) $r['terlambat'];
        $total_izin += (int) $r['izin']; $total_tidak += (int) $r['tidak_hadir'];
    }
    // Keterangan filter di bawah kop: nama karyawan bila difilter.
    // Blok keterangan rata kiri di bawah kop: Nama / Jabatan.
    $filter_karyawan = array('Nama : Semua Karyawan');
    if (!empty($username)) {
        foreach ($tabellogin as $rk) {
            if ($rk->username == $username) {
                $filter_karyawan = array('Nama : ' . $rk->nama_lengkap);
                if (!empty($rk->jabatan)) {
                    $filter_karyawan[] = 'Jabatan : ' . $rk->jabatan;
                }
                break;
            }
        }
    }
    $filter_karyawan[] = 'Filter periode: ' . bulan($bulan) . ' ' . $tahun;
    $cfg_export = cfg_export_laporan(
        $title,
        bulan($bulan) . ' ' . $tahun . ' (01/' . sprintf('%02d', $bulan) . '/' . $tahun . ' s/d ' . date('d/m/Y', strtotime($tahun . '-' . $bulan . '-01 +1 month -1 day')) . ')',
        'rekap-absensi-' . $tahun . '-' . sprintf('%02d', $bulan),
        $filter_karyawan,
        count($rekap_ringkasan) . ' karyawan, hadir ' . $total_hadir . ' hari, terlambat ' . $total_terlambat . ' kali, izin/cuti/sakit ' . $total_izin . ' hari, tidak hadir ' . $total_tidak . ' hari'
    );
?>
<script type="text/javascript">
    window.csrfAbsensi = { name: <?= json_encode($this->security->get_csrf_token_name()) ?>, hash: <?= json_encode($this->security->get_csrf_hash()) ?> };
    $(document).ready(function() {
        var filterTambahan = function (d) { d.bulan = <?= (int) $bulan ?>; d.tahun = <?= (int) $tahun ?>; d.username = <?= json_encode($username) ?>; };
        $('#dataTable').DataTable({
            serverSide: true, processing: true, pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            dom: 'Blfrtip', paging: true, searching: true, bInfo: true,
            language: window.bahasaDataTable,
            order: [],
            ajax: window.ajaxDataTableServer('<?= site_url('admin/absen/rekap_datatable') ?>', filterTambahan),
            columnDefs: [{ targets: [0], orderable: false, searchable: false }],
            buttons: window.tombolExportServer(<?= json_encode($cfg_export) ?>, {
                url: '<?= site_url('admin/absen/rekap_export') ?>', kolomTabel: [0,1,2,3,4,5,6,7,8,9,10,11,12], extraFn: filterTambahan
            })
        });
    });
</script>
