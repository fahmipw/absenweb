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
    <tbody>
        <?php $no=1; foreach ($audit as $row): ?>
        <tr>
            <td><?= $no++; ?></td>
            <td><?= tgl_id($row->created_at, true) ?></td>
            <td><?= e($row->username) ?></td>
            <td><?= e($row->action) ?></td>
            <td><?= e($row->detail) ?></td>
            <td><?= e($row->ip_address) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php $cfg_export = array('perusahaan' => $lembaga, 'judul' => $title, 'periode' => 'Seluruh catatan audit', 'tanggalCetak' => tgl_id(date('Y-m-d H:i:s'), true), 'ringkasan' => count($audit) . ' catatan audit', 'berkas' => 'audit-log-' . date('Y-m-d'), 'kolom' => ':visible'); ?>
<script type="text/javascript">
    $(document).ready(function() {
        $('#dataTable').DataTable({ dom: 'Bfrtip', paging: true, searching: true, bInfo: true,
            language: window.bahasaDataTable,
            buttons: window.tombolExportLaporan(<?= json_encode($cfg_export) ?>) });
    });
</script>
