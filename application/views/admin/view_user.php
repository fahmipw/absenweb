<br />
<?php if($this->session->flashdata('user_message')): ?>
    <?= $this->session->flashdata('user_message'); ?>
    <?php $this->session->unset_userdata('user_message'); ?>
<?php endif; ?>
<div class="toolbar-tabel">
    <a class="btn btn-primary toolbar-tambah" href="<?php echo site_url('admin/user/add'); ?>"><i class="fas fa-plus"></i> Tambah Pengguna</a>
    <div class="toolbar-filter">
        <label for="filterJabatan"><i class="fas fa-filter"></i> Jabatan</label>
        <select id="filterJabatan" class="form-control">
            <option value="">Semua Jabatan</option>
            <?php foreach (($arr_jabatan ?? array()) as $jabatan): ?>
                <option value="<?= e($jabatan) ?>"><?= e($jabatan) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</div>
<div class="table-responsive">
    <table id="dataTable" width="100%" cellspacing="0" class="table table-bordered table-striped table-sm nw">
        <thead>
            <tr>
                <th>No.</th>
                <th>Nama Karyawan</th>
                <th>Level</th>
                <th>ID Karyawan</th>
                <th>Jabatan</th>
                <th>Jenis Kelamin</th>
                <th>Alamat</th>
                <th>Telepon</th>
                <th>Tanggal Lahir</th>
                <th>Email</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
</div>
<?php $cfg_export = cfg_export_laporan($title, 'Data pengguna terdaftar', 'data-pengguna-' . date('Y-m-d'), '', '', ':not(:last-child)'); ?>
<script type="text/javascript">
    window.csrfAbsensi = { name: <?= json_encode($this->security->get_csrf_token_name()) ?>, hash: <?= json_encode($this->security->get_csrf_hash()) ?> };
    $(document).ready(function() {
        var filterTambahan = function (d) { d.jabatan = $('#filterJabatan').val() || ''; };
        var tabel = $('#dataTable').DataTable({
            serverSide: true,
            processing: true,
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            fixedColumns: true,
            dom: 'Blfrtip', paging: true, searching: true, bInfo: true,
            language: window.bahasaDataTable,
            order: [[1, "asc"]],
            ajax: window.ajaxDataTableServer('<?= site_url('admin/user/datatable') ?>', filterTambahan),
            columnDefs: [{ targets: '_all', defaultContent: '' }, { targets: [0, 10], orderable: false, searchable: false }],
            buttons: window.tombolExportServer(<?= json_encode($cfg_export) ?>, {
                url: '<?= site_url('admin/user/export_data') ?>',
                kolomTabel: [0,1,2,3,4,5,6,7,8,9], extraFn: filterTambahan
            })
        });
        $('#filterJabatan').on('change', function () { var y = window.scrollY || window.pageYOffset || 0; tabel.ajax.reload(function () { window.scrollTo(0, y); }, false); });
    });
</script>
