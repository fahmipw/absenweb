<hr />
<?php if($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
<?php endif; ?>

<div class="table-responsive">
<table class="table table-bordered table-striped" id="dataTable" width="100%">
    <thead>
        <tr>
            <th>No</th>
            <th>Nama Karyawan</th>
            <th>Jenis</th>
            <th>Tanggal</th>
            <th>Alasan</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>
</div>
<?php $cfg_export = cfg_export_laporan($title, !empty($status) ? 'Pengajuan berstatus ' . $status : 'Seluruh pengajuan izin/cuti/sakit', 'data-izin-' . date('Y-m-d'), 'Filter status: ' . (!empty($status) ? $status : 'Semua status'), '', ':not(:last-child)'); ?>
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
            order: [],
            ajax: window.ajaxDataTableServer('<?= site_url('admin/izin/datatable') ?>', filterTambahan),
            columnDefs: [{ targets: '_all', defaultContent: '' }, { targets: [0, 6], orderable: false, searchable: false }],
            buttons: window.tombolExportServer(<?= json_encode($cfg_export) ?>, {
                url: '<?= site_url('admin/izin/export_data') ?>',
                kolomTabel: [0,1,2,3,4,5], extraFn: filterTambahan
            })
        });
    });
</script>
