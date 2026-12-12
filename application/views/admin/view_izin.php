<br />
<strong><?= e($title) ?></strong><br />
<hr />
<?php if($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
<?php endif; ?>

<div class="table-responsive">
<table class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>No</th>
            <th>Nama Pengguna</th>
            <th>Jenis</th>
            <th>Tanggal</th>
            <th>Alasan</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php $no=1; foreach ($izin as $row): ?>
        <tr>
            <td><?= $no++; ?></td>
            <td><?= e($row->username) ?></td>
            <td><?= e($row->jenis) ?></td>
            <td><?= e($row->tanggal_mulai) ?> s/d <?= e($row->tanggal_selesai) ?></td>
            <td><?= e($row->alasan) ?></td>
            <td><?= e($row->status) ?></td>
            <td>
                <?php if ($row->status == 'Pending'): ?>
                    <form method="post" action="<?= site_url('admin/izin/approve/'.$row->id_izin); ?>" style="display:inline">
                        <?= csrf_field_html() ?>
                        <button type="submit" class="btn btn-sm btn-success">Setuju</button>
                    </form>
                    <form method="post" action="<?= site_url('admin/izin/reject/'.$row->id_izin); ?>" style="display:inline" onsubmit="return confirm('Tolak pengajuan ini?');">
                        <?= csrf_field_html() ?>
                        <button type="submit" class="btn btn-sm btn-danger">Tolak</button>
                    </form>
                <?php else: ?>
                    -
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
