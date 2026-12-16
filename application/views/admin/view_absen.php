<style>
	.status-pill { display: inline-block; padding: 4px 8px; border-radius: 999px; font-size: 12px; }
	.status-pill.success { background: #e8f5e9; color: #2e7d32; }
	.status-pill.warning { background: #fff3e0; color: #ef6c00; }
</style>
<hr />
<?php if($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
    <?php $this->session->unset_userdata('message'); ?>
<?php endif; ?>
<hr>
<div class="table-responsive">
    <table class="table table-sm table-bordered table-striped nw" id="dataTable" width="100%" cellspacing="0">
        <thead>
            <tr>
                <th>No</th>
                <th>ID Absen</th>
                <th>Nama Karyawan</th>
                <th>Jabatan</th>
                <th>Waktu Absen</th>
                <th>Check In/Out</th>
                <th>Kode QR</th>
                <th>Status</th>
                <th>Keterangan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
</div>

<?php $cfg_export = cfg_export_laporan($title, 'Seluruh data absensi tercatat', 'data-absen-' . date('Y-m-d'), '', '', ':not(:last-child)'); ?>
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
            order: [[4, "desc"]],
            ajax: window.ajaxDataTableServer('<?= site_url('admin/absen/datatable') ?>'),
            columnDefs: [{ targets: '_all', defaultContent: '' }, { targets: [0, 9], orderable: false, searchable: false }],
            buttons: window.tombolExportServer(<?= json_encode($cfg_export) ?>, {
                url: '<?= site_url('admin/absen/export_data') ?>',
                kolomTabel: [0,1,2,3,4,5,6,7,8]
            })
        });
    });
</script>
