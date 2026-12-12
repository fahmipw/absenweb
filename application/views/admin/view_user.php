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
                <th>Password</th>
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
        <?php
        $no = 1;
        foreach ($tabellogin as $rowlogin) {
        ?>
            <tr>
                <td>
                    <div class="d-flex">
                        <a class="btn btn-warning mr-1" href="<?php echo site_url('admin/user/edit/' . urlencode($rowlogin->username)); ?>"><i class="fas fa-pen"></i></a>
                        <form method="post" action="<?php echo site_url('admin/user/delete/' . urlencode($rowlogin->username)); ?>" onsubmit="return confirm('Hapus data pengguna ini? Data tidak bisa dikembalikan.');">
                            <?= csrf_field_html() ?>
                            <button type="submit" class="btn btn-danger" title="Hapus"><i class="fas fa-trash text-white"></i></button>
                        </form>
                    </div>
                </td>
                <td><?php echo $no++; ?></td>
                <td><?php echo e($rowlogin->username) ?></td>
                <td>&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</td>
                <td><?php echo e($rowlogin->level) ?></td>
                <td><?php echo e($rowlogin->nik) ?></td>
                <td><?php echo e($rowlogin->nama_lengkap) ?></td>
                <td><?php echo e($rowlogin->jabatan) ?></td>
                <td><?php echo e($rowlogin->jkel) ?></td>
                <td><?php echo e($rowlogin->alamat) ?></td>
                <td><?php echo e($rowlogin->telepon) ?></td>
                <td><?php echo e($rowlogin->email) ?></td>
            </tr>
        <?php
        }
        ?>
    </table>
</div>
<script type="text/javascript">
    $(document).ready(function() {
        $('#dataTable').DataTable({
            fixedColumns: true,
            dom: 'Bfrtip',
            paging: true,
            searching: true,
            bInfo: true,
            buttons: [
                'copy',
                {
                    extend: 'excel',
                    title: <?= json_encode($title . ' | ' . $lembaga) ?>
                },
                {
                    extend: 'pdf',
                    title: <?= json_encode($title . ' | ' . $lembaga) ?>
                },
                {
                    extend: 'print',
                    title: <?= json_encode($title . ' | ' . $lembaga) ?>
                }, 'colvis'
            ]
        });
    });
</script>
