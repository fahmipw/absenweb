<br />
<strong><?= e($title) ?></strong><br />
<hr />
<?php if ($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
<?php endif; ?>

<p class="text-muted">Shift lintas hari didukung: bila jam selesai lebih kecil dari jam mulai
(mis. 23:00–07:00), shift dianggap berakhir keesokan harinya. Toleransi adalah
kelonggaran menit sebelum karyawan dicatat terlambat.</p>

<div class="card mb-4">
    <div class="card-header font-weight-bold">Tambah Shift</div>
    <div class="card-body">
        <form method="post" action="<?= site_url('admin/shift/save') ?>">
            <?= csrf_field_html() ?>
            <div class="row">
                <div class="col-md-3 form-group"><label>Nama Shift</label>
                    <input type="text" name="nama" class="form-control" required placeholder="Shift Pagi"></div>
                <div class="col-md-2 form-group"><label>Jam Mulai</label>
                    <input type="time" name="jam_mulai" class="form-control" required></div>
                <div class="col-md-2 form-group"><label>Jam Selesai</label>
                    <input type="time" name="jam_selesai" class="form-control" required></div>
                <div class="col-md-2 form-group"><label>Toleransi (menit)</label>
                    <input type="number" name="toleransi_menit" class="form-control" value="10" min="0" max="240"></div>
                <div class="col-md-2 form-group"><label>Aktif</label>
                    <select name="aktif" class="form-control"><option value="1">Ya</option><option value="0">Tidak</option></select></div>
                <div class="col-md-1 form-group"><label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-plus"></i></button></div>
            </div>
        </form>
    </div>
</div>

<div class="table-responsive">
<table class="table table-bordered table-striped">
    <thead>
        <tr><th>No</th><th>Nama Shift</th><th>Jam Mulai</th><th>Jam Selesai</th><th>Toleransi</th><th>Status</th><th>Aksi</th></tr>
    </thead>
    <tbody>
        <?php $no = 1; foreach ($shift as $row): ?>
        <tr>
            <td><?= $no++ ?></td>
            <td><?= e($row->nama) ?><?= strtotime($row->jam_selesai) <= strtotime($row->jam_mulai) ? ' <span class="badge badge-info">lintas hari</span>' : '' ?></td>
            <td><?= e(substr($row->jam_mulai, 0, 5)) ?></td>
            <td><?= e(substr($row->jam_selesai, 0, 5)) ?></td>
            <td><?= (int) $row->toleransi_menit ?> menit</td>
            <td><?= $row->aktif ? '<span class="badge badge-success">Aktif</span>' : '<span class="badge badge-secondary">Nonaktif</span>' ?></td>
            <td>
                <button type="button" class="btn btn-sm btn-warning" data-toggle="modal" data-target="#editShift<?= (int) $row->id ?>"><i class="fas fa-pen"></i></button>
                <form method="post" action="<?= site_url('admin/shift/delete/' . (int) $row->id) ?>" style="display:inline" onsubmit="return confirm('Hapus shift ini? Jadwal yang memakainya ikut terhapus.');">
                    <?= csrf_field_html() ?>
                    <button type="submit" class="btn btn-sm btn-danger" title="Hapus"><i class="fas fa-trash text-white"></i></button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php foreach ($shift as $row): ?>
<div class="modal fade" id="editShift<?= (int) $row->id ?>" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form method="post" action="<?= site_url('admin/shift/update/' . (int) $row->id) ?>">
            <?= csrf_field_html() ?>
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Edit Shift</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
                <div class="modal-body">
                    <div class="form-group"><label>Nama Shift</label>
                        <input type="text" name="nama" class="form-control" required value="<?= e($row->nama) ?>"></div>
                    <div class="row">
                        <div class="col-6 form-group"><label>Jam Mulai</label>
                            <input type="time" name="jam_mulai" class="form-control" required value="<?= e(substr($row->jam_mulai, 0, 5)) ?>"></div>
                        <div class="col-6 form-group"><label>Jam Selesai</label>
                            <input type="time" name="jam_selesai" class="form-control" required value="<?= e(substr($row->jam_selesai, 0, 5)) ?>"></div>
                    </div>
                    <div class="row">
                        <div class="col-6 form-group"><label>Toleransi (menit)</label>
                            <input type="number" name="toleransi_menit" class="form-control" min="0" max="240" value="<?= (int) $row->toleransi_menit ?>"></div>
                        <div class="col-6 form-group"><label>Aktif</label>
                            <select name="aktif" class="form-control">
                                <option value="1" <?= $row->aktif ? 'selected' : '' ?>>Ya</option>
                                <option value="0" <?= !$row->aktif ? 'selected' : '' ?>>Tidak</option>
                            </select></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endforeach; ?>
