<hr />
<?php if ($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
    <?php $this->session->unset_userdata('message'); ?>
<?php endif; ?>
<?php if (!empty($filter_error)): ?>
	<div class="alert alert-danger"><?= e($filter_error) ?></div>
<?php endif; ?>
<form action="" method="get" class="form-filter-standby">
	<div class="row">
		<div class="col-md-4">
			<div class="form-group">
				<label for="email">Nama Karyawan</label>
				<select name="email" id="email" class="form-control selectpicker" data-live-search="true">
					<option value="">Semua Karyawan</option>
					<?php foreach ($tabellogin as $rowkaryawan) { ?>
						<option value="<?= e($rowkaryawan->email) ?>" <?= $rowkaryawan->email == $email ? "selected" : "" ?>><?= e($rowkaryawan->nik . ' - ' . $rowkaryawan->nama_lengkap) ?></option>
					<?php } ?>
				</select>
			</div>
		</div>
		<div class="col-md-2">
			<div class="form-group">
				<label for="bulan_dari">Dari Bulan</label>
				<select name="bulan_dari" id="bulan_dari" class="form-control">
					<?php for ($i = 1; $i <= 12; $i++) { ?>
						<option value="<?= $i; ?>" <?= $i == $bulan_dari ? "selected" : "" ?>><?= bulan($i); ?></option>
					<?php } ?>
				</select>
			</div>
		</div>
		<div class="col-md-2">
			<div class="form-group">
				<label for="tahun_dari">Tahun</label>
				<input type="number" class="form-control" name="tahun_dari" id="tahun_dari" step="1" max="<?= date('Y'); ?>" value="<?= e($tahun_dari) ?>">
			</div>
		</div>
		<div class="col-md-2">
			<div class="form-group">
				<label for="bulan_sampai">Sampai Bulan</label>
				<select name="bulan_sampai" id="bulan_sampai" class="form-control">
					<?php for ($i = 1; $i <= 12; $i++) { ?>
						<option value="<?= $i; ?>" <?= $i == $bulan_sampai ? "selected" : "" ?>><?= bulan($i); ?></option>
					<?php } ?>
				</select>
			</div>
		</div>
		<div class="col-md-2">
			<div class="form-group">
				<label for="tahun_sampai">Tahun</label>
				<input type="number" class="form-control" name="tahun_sampai" id="tahun_sampai" step="1" max="<?= date('Y'); ?>" value="<?= e($tahun_sampai) ?>">
			</div>
		</div>
	</div>
	<button class="btn btn-primary" type="submit"><i class="fa fa-search" aria-hidden="true"></i> Filter</button>
	<a href="<?= site_url('admin/absen/rekap') ?>" class="btn btn-secondary reset-filter-standby"><i class="fas fa-undo"></i> Reset Filter</a>
</form>

<hr>
<h6 class="font-weight-bold">Ringkasan <?= e($periode_label) ?></h6>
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
    if (!empty($email)) {
        foreach ($tabellogin as $rk) {
            if ($rk->email == $email) {
                $filter_karyawan = array('Nama : ' . $rk->nama_lengkap);
                if (!empty($rk->jabatan)) {
                    $filter_karyawan[] = 'Jabatan : ' . $rk->jabatan;
                }
                break;
            }
        }
    }
    $filter_karyawan[] = 'Filter periode: ' . $periode_label;
    $cfg_export = cfg_export_laporan(
        $title,
        $periode_label . ' ' . rekap_periode_tanggal($bulan_dari, $tahun_dari, $bulan_sampai, $tahun_sampai),
        'rekap-absensi-' . $tahun_dari . '-' . sprintf('%02d', $bulan_dari) . (($bulan_dari === $bulan_sampai && $tahun_dari === $tahun_sampai) ? '' : '_sd_' . $tahun_sampai . '-' . sprintf('%02d', $bulan_sampai)),
        $filter_karyawan,
        count($rekap_ringkasan) . ' karyawan, hadir ' . $total_hadir . ' hari, terlambat ' . $total_terlambat . ' kali, izin/cuti/sakit ' . $total_izin . ' hari, tidak hadir ' . $total_tidak . ' hari'
    );
?>
<script type="text/javascript">
    window.csrfAbsensi = { name: <?= json_encode($this->security->get_csrf_token_name()) ?>, hash: <?= json_encode($this->security->get_csrf_hash()) ?> };
    $(document).ready(function() {
        var filterTambahan = function (d) { d.bulan_dari = <?= (int) $bulan_dari ?>; d.tahun_dari = <?= (int) $tahun_dari ?>; d.bulan_sampai = <?= (int) $bulan_sampai ?>; d.tahun_sampai = <?= (int) $tahun_sampai ?>; d.email = <?= json_encode($email) ?>; };
        $('#dataTable').DataTable({
            serverSide: true, processing: true, pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            dom: 'Blfrtip', paging: true, searching: true, bInfo: true,
            language: window.bahasaDataTable,
            order: [],
            ajax: window.ajaxDataTableServer('<?= site_url('admin/absen/rekap_datatable') ?>', filterTambahan),
            columnDefs: [{ targets: '_all', defaultContent: '' }, { targets: [0], orderable: false, searchable: false }],
            buttons: window.tombolExportServer(<?= json_encode($cfg_export) ?>, {
                url: '<?= site_url('admin/absen/rekap_export') ?>', kolomTabel: [0,1,2,3,4,5,6,7,8,9,10,11,12], extraFn: filterTambahan
            })
        });
    });
</script>
