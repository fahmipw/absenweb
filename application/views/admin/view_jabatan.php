<br />
<strong><?= e($title) ?></strong><br /><br />
<?php if($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
    <?php $this->session->unset_userdata('message'); ?>
<?php endif; ?>
<a class="btn btn-primary" href="<?= site_url('admin/jabatan/add'); ?>"><i class="fas fa-plus"></i> Tambah</a>
<hr>
<table class="table table-bordered">
    <thead>
        <tr><th>No.</th><th>Nama Jabatan</th><th>Aksi</th></tr>
    </thead>
    <tbody>
        <?php $no = 1; foreach ($jabatan as $row) : ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= e($row->nama_jabatan) ?></td>
                <td>
                    <a class="btn btn-warning" href="<?= site_url('admin/jabatan/edit/'.$row->id) ?>"><i class="fas fa-pen"></i></a>
                    <form method="post" action="<?= site_url('admin/jabatan/delete/'.$row->id) ?>" style="display:inline" onsubmit="return confirm('Hapus jabatan ini?');">
                        <?= csrf_field_html() ?>
                        <button type="submit" class="btn btn-danger" title="Hapus"><i class="fas fa-trash text-white"></i></button>
                    </form>
                </td>
            </tr>
        <?php endforeach ?>
    </tbody>
</table>
