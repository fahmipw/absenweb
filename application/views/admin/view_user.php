<br />
<strong><?= e($title) ?></strong><br />
<br />
<?php if($this->session->flashdata('user_message')): ?>
    <?= $this->session->flashdata('user_message'); ?>
    <?php $this->session->unset_userdata('user_message'); ?>
<?php endif; ?>
<a class="btn btn-primary" href="<?php echo site_url('admin/user/add'); ?>"><i class="fas fa-plus"></i> Tambah Pengguna</a>
<hr>
<div class="table-responsive">
    <table id="dataTable" width="100%" cellspacing="0" class="table table-bordered table-striped table-sm nw">
        <thead>
            <tr>
                <th></th>
                <th>No.</th>
                <th>Nama Pengguna</th>
                <th>Level</th>
                <th>ID Karyawan</th>
                <th>Nama</th>
                <th>Jabatan</th>
                <th>Jenis Kelamin</th>
                <th>Alamat</th>
                <th>Telepon</th>
                <th>Email</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
</div>
<?php $cfg_export = array('brand' => brand_name(), 
    'perusahaan' => $lembaga,
    'judul' => $title,
    'periode' => 'Data pengguna terdaftar',
    'tanggalCetak' => tgl_id(date('Y-m-d H:i:s'), true),
    'ringkasan' => '', // diisi server saat export
    'berkas' => 'data-pengguna-' . date('Y-m-d'),
    'kolom' => ':not(:first-child)',
); ?>
<script type="text/javascript">
    window.csrfAbsensi = { name: <?= json_encode($this->security->get_csrf_token_name()) ?>, hash: <?= json_encode($this->security->get_csrf_hash()) ?> };
    $(document).ready(function() {
        $('#dataTable').DataTable({
            serverSide: true,
            processing: true,
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            fixedColumns: true,
            dom: 'Blfrtip', paging: true, searching: true, bInfo: true,
            language: window.bahasaDataTable,
            order: [[5, "asc"]],
            ajax: window.ajaxDataTableServer('<?= site_url('admin/user/datatable') ?>'),
            columnDefs: [{ targets: [0, 1], orderable: false, searchable: false }],
            buttons: window.tombolExportServer(<?= json_encode($cfg_export) ?>, {
                url: '<?= site_url('admin/user/export_data') ?>',
                kolomTabel: [1,2,3,4,5,6,7,8,9,10]
            })
        });
    });
</script>
