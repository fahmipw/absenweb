<br />
<strong><?= $title ?></strong><br />
<hr />
<?php if($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
<?php endif; ?>

<a class="btn btn-primary mb-3" href="<?= site_url('karyawan/izin/add'); ?>">Ajukan Izin/Cuti/Sakit</a>

<div class="table-responsive">
<table class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>No</th>
            <th>Jenis</th>
            <th>Tanggal</th>
            <th>Alasan</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        <?php $no=1; foreach ($izin as $row): ?>
        <tr>
            <td><?= $no++; ?></td>
            <td><?= $row->jenis; ?></td>
            <td><?= $row->tanggal_mulai; ?> s/d <?= $row->tanggal_selesai; ?></td>
            <td><?= $row->alasan; ?></td>
            <td><?= $row->status; ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
