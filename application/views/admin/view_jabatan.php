<?php if($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
    <?php $this->session->unset_userdata('message'); ?>
<?php endif; ?>
<a class="btn btn-primary" href="<?= site_url('admin/jabatan/add'); ?>"><i class="fas fa-plus"></i> Tambah</a>
<hr>
<div class="table-responsive">
<table class="table table-bordered table-striped" id="dataTable" width="100%">
    <thead>
        <tr><th>No</th><th>Nama Jabatan</th><th>Aksi</th></tr>
    </thead>
    <tbody></tbody>
</table>
</div>
<script type="text/javascript">
    window.csrfAbsensi = { name: <?= json_encode($this->security->get_csrf_token_name()) ?>, hash: <?= json_encode($this->security->get_csrf_hash()) ?> };
    $(document).ready(function() {
        $('#dataTable').DataTable({
            serverSide: true,
            processing: true,
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            dom: 'lfrtip', paging: true, searching: true, bInfo: true,
            language: window.bahasaDataTable,
            order: [[1, 'asc']],
            ajax: window.ajaxDataTableServer('<?= site_url('admin/jabatan/datatable') ?>'),
            columnDefs: [{ targets: '_all', defaultContent: '' }, { targets: [0, 2], orderable: false, searchable: false }]
        });
    });
</script>
