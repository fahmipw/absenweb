<br />
<strong><?= e($title) ?></strong><br />
<hr />
<?php if ($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
    <?php $this->session->unset_userdata('message'); ?>
<?php endif; ?>
<form action="" method="get">
	<div class="row">
		<div class="col-md-6">
			<div class="form-group">
				<label for="bulan">Bulan</label>
				<select name="bulan" id="bulan" class="form-control">
					<?php for ($i = 1; $i <= 12; $i++) { ?>
						<option value="<?= $i; ?>" <?= $i == $bulan ? "selected" : "" ?>><?= bulan($i); ?></option>
					<?php } ?>
				</select>
			</div>
		</div>
		<div class="col-md-6">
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

<script type="text/javascript">
    window.csrfAbsensi = { name: <?= json_encode($this->security->get_csrf_token_name()) ?>, hash: <?= json_encode($this->security->get_csrf_hash()) ?> };
    $(document).ready(function() {
        $('#dataTable').DataTable({
            serverSide: true, processing: true, pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            dom: 'lfrtip', paging: true, searching: true, bInfo: true,
            language: window.bahasaDataTable,
            order: [],
            ajax: window.ajaxDataTableServer('<?= site_url('karyawan/absen/rekap_datatable') ?>', function (d) {
                d.bulan = <?= (int) $bulan ?>; d.tahun = <?= (int) $tahun ?>;
            }),
            columnDefs: [{ targets: [0], orderable: false, searchable: false }]
        });
    });
</script>
