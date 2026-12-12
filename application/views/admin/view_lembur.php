<br />
<strong><?= e($title) ?></strong><br />
<hr />
<?php if ($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
<?php endif; ?>

<p class="text-muted">Lembur berasal dari pengajuan karyawan, catatan otomatis saat Check Out
melewati jam selesai shift (minimal 30 menit), dan kerja di hari libur. Semua berstatus
<strong>Pending</strong> sampai Anda setujui; hanya yang disetujui masuk total lembur rekap.</p>

<form action="" method="get" class="form-inline mb-3">
    <label class="mr-2">Status</label>
    <select name="status" class="form-control mr-2">
        <option value="">Semua</option>
        <?php foreach (array('Pending', 'Disetujui', 'Ditolak') as $st): ?>
            <option value="<?= e($st) ?>" <?= $this->input->get('status') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Filter</button>
</form>

<div class="table-responsive">
<table class="table table-sm table-bordered table-striped" id="dataTable" width="100%">
    <thead>
        <tr><th>Tanggal</th><th>Karyawan</th><th>Jenis</th><th>Mulai</th><th>Selesai</th><th>Durasi</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr>
    </thead>
    <tbody></tbody>
</table>
</div>
<?php $cfg_export = array('brand' => brand_name(), 'perusahaan' => $lembaga, 'judul' => $title, 'periode' => !empty($status) ? 'Lembur berstatus ' . $status : 'Seluruh data lembur', 'tanggalCetak' => tgl_id(date('Y-m-d H:i:s'), true), 'ringkasan' => '', 'berkas' => 'data-lembur-' . date('Y-m-d'), 'kolom' => ':not(:last-child)'); ?>
<script type="text/javascript">
    window.csrfAbsensi = { name: <?= json_encode($this->security->get_csrf_token_name()) ?>, hash: <?= json_encode($this->security->get_csrf_hash()) ?> };
    $(document).ready(function() {
        var filterTambahan = function (d) { d.status = <?= json_encode($status) ?>; };
        $('#dataTable').DataTable({
            serverSide: true,
            processing: true,
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            dom: 'Blfrtip', paging: true, searching: true, bInfo: true,
            language: window.bahasaDataTable,
            order: [[0, "desc"]],
            ajax: window.ajaxDataTableServer('<?= site_url('admin/lembur/datatable') ?>', filterTambahan),
            columnDefs: [{ targets: [8], orderable: false, searchable: false }],
            buttons: window.tombolExportServer(<?= json_encode($cfg_export) ?>, {
                url: '<?= site_url('admin/lembur/export_data') ?>',
                kolomTabel: [0,1,2,3,4,5,6,7], extraFn: filterTambahan
            })
        });
    });
</script>

