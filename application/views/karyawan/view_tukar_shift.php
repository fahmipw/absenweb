<hr />
<?php if ($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-header font-weight-bold">Ajukan Tukar Shift</div>
    <div class="card-body">
        <form method="post" action="<?= site_url('karyawan/tukar/save') ?>">
            <?= csrf_field_html() ?>
            <div class="row">
                <div class="col-md-3 form-group"><label>Tanggal</label>
                    <input type="text" data-kalender inputmode="numeric" maxlength="10" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" placeholder="dd/mm/yyyy" title="Format tanggal dd/mm/yyyy, contoh 17/12/2026" name="tanggal" class="form-control" required></div>
                <div class="col-md-3 form-group"><label>Shift Tujuan</label>
                    <select name="shift_id_baru" class="form-control" required>
                        <?php foreach ($shift as $s): ?>
                            <option value="<?= (int) $s->id ?>"><?= e($s->nama) ?> (<?= e(substr($s->jam_mulai, 0, 5)) ?>–<?= e(substr($s->jam_selesai, 0, 5)) ?>)</option>
                        <?php endforeach; ?>
                    </select></div>
                <div class="col-md-4 form-group"><label>Alasan</label>
                    <input type="text" name="alasan" class="form-control" placeholder="Alasan tukar shift"></div>
                <div class="col-md-2 form-group"><label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary btn-block">Kirim Pengajuan</button></div>
            </div>
        </form>
        <?php if (!empty($tukar)): ?>
        <hr>
        <h6 class="font-weight-bold">Pengajuan Saya</h6>
        <table class="table table-sm table-bordered">
            <thead><tr><th>Tanggal</th><th>Shift Tujuan</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($tukar as $row): ?>
                <tr>
                    <td data-order="<?= e($row->tanggal) ?>"><?= tgl_id($row->tanggal) ?></td>
                    <td><?= e($row->nama_shift_baru) ?></td>
                    <td><?= e($row->alasan) ?></td>
                    <td><?= badge_status_pengajuan($row->status) ?></td>
                    <td class="text-nowrap">
                        <?php if ($row->status === 'Pending'): ?>
                        <button type="button" class="btn btn-sm btn-warning" title="Edit" data-toggle="modal" data-target="#editTukarSaya<?= (int) $row->id ?>"><i class="fas fa-edit"></i></button>
                        <form method="post" action="<?= site_url('karyawan/tukar/delete/' . (int) $row->id) ?>" style="display:inline" onsubmit="return confirm('Hapus pengajuan tukar shift ini?');">
                            <?= csrf_field_html() ?><button type="submit" class="btn btn-sm btn-danger" title="Hapus"><i class="fas fa-trash"></i></button>
                        </form>
                        <div class="modal fade" id="editTukarSaya<?= (int) $row->id ?>" tabindex="-1" role="dialog" aria-hidden="true">
                            <div class="modal-dialog" role="document"><div class="modal-content text-left">
                                <form method="post" action="<?= site_url('karyawan/tukar/edit/' . (int) $row->id) ?>">
                                    <?= csrf_field_html() ?>
                                    <div class="modal-header"><h5 class="modal-title">Edit Pengajuan Tukar Shift</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
                                    <div class="modal-body">
                                        <div class="form-group"><label>Tanggal</label>
                                            <input type="text" data-kalender inputmode="numeric" maxlength="10" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" placeholder="dd/mm/yyyy" title="Format tanggal dd/mm/yyyy, contoh 17/12/2026" name="tanggal" class="form-control" value="<?= e(tgl_id($row->tanggal)) ?>" required></div>
                                        <div class="form-group"><label>Shift Tujuan</label>
                                            <select name="shift_id_baru" class="form-control" required>
                                                <?php foreach ($shift as $sh): ?>
                                                    <option value="<?= (int) $sh->id ?>" <?= (int) $sh->id === (int) $row->shift_id_baru ? 'selected' : '' ?>><?= e($sh->nama) ?> (<?= e(substr($sh->jam_mulai, 0, 5)) ?>–<?= e(substr($sh->jam_selesai, 0, 5)) ?>)</option>
                                                <?php endforeach; ?>
                                            </select></div>
                                        <div class="form-group"><label>Alasan</label>
                                            <input type="text" name="alasan" class="form-control" value="<?= e($row->alasan) ?>"></div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-primary">Simpan</button>
                                    </div>
                                </form>
                            </div></div>
                        </div>
                        <?php else: ?>-<?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
