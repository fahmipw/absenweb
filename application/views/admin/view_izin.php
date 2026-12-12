<br />
<strong><?= $title ?></strong><br />
<hr />
<?php if($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
<?php endif; ?>

<div class="table-responsive">
<table class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>No</th>
            <th>Username</th>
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
            <td><?= $row->username; ?></td>
            <td><?= $row->jenis; ?></td>
            <td><?= $row->tanggal_mulai; ?> s/d <?= $row->tanggal_selesai; ?></td>
            <td><?= $row->alasan; ?></td>
            <td><?= $row->status; ?></td>
            <td>
                <?php if ($row->status == 'Pending'): ?>
                    <a class="btn btn-sm btn-success" href="<?= site_url('admin/izin/approve/'.$row->id_izin); ?>">Setuju</a>
                    <a class="btn btn-sm btn-danger" href="<?= site_url('admin/izin/reject/'.$row->id_izin); ?>">Tolak</a>
                <?php else: ?>
                    -
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
