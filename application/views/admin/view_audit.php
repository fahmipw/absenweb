<br />
<strong><?= e($title) ?></strong><br />
<hr />
<div class="table-responsive">
<table class="table table-bordered table-striped" id="dataTable" width="100%">
    <thead>
        <tr>
            <th>No</th>
            <th>Waktu</th>
            <th>User</th>
            <th>Aksi</th>
            <th>Detail</th>
            <th>IP</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>
</div>
<?php $cfg_export = array('brand' => brand_name(), 'perusahaan' => $lembaga, 'judul' => $title, 'periode' => 'Seluruh catatan audit', 'tanggalCetak' => tgl_id(date('Y-m-d H:i:s'), true), 'ringkasan' => '', 'berkas' => 'audit-log-' . date('Y-m-d'), 'kolom' => ':visible'); ?>
<script type="text/javascript">
    window.csrfAbsensi = { name: <?= json_encode($this->security->get_csrf_token_name()) ?>, hash: <?= json_encode($this->security->get_csrf_hash()) ?> };
    $(document).ready(function() {
        $('#dataTable').DataTable({
            serverSide: true,
            processing: true,
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            dom: 'Blfrtip', paging: true, searching: true, bInfo: true,
            language: window.bahasaDataTable,
            order: [[1, "desc"]],
            ajax: window.ajaxDataTableServer('<?= site_url('admin/audit/datatable') ?>'),
            columnDefs: [{ targets: [0], orderable: false, searchable: false }],
            buttons: window.tombolExportServer(<?= json_encode($cfg_export) ?>, {
                url: '<?= site_url('admin/audit/export_data') ?>',
                kolomTabel: [0,1,2,3,4,5]
            })
        });
    });
</script>
