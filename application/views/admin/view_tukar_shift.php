<hr />
<?php if ($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
<?php endif; ?>

<?php $tukar_pending = array_filter($tukar, function ($t) { return $t->status === 'Pending'; }); ?>
<h6 class="font-weight-bold" id="pengajuan-tukar-shift">Pengajuan Tukar Shift <?= !empty($tukar_pending) ? '<span class="badge badge-warning">' . count($tukar_pending) . ' menunggu</span>' : '' ?></h6>
<div class="table-responsive mb-4">
<table class="table table-sm table-bordered table-striped">
    <thead><tr><th>Nama Karyawan</th><th>Tanggal</th><th>Shift Tujuan</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
        <?php foreach ($tukar as $row): ?>
        <tr>
            <td><?= e($row->nama_karyawan) ?><br><small class="text-muted"><?= e($row->jabatan_karyawan) ?> &middot; <?= e($row->email) ?></small></td>
            <td data-order="<?= e($row->tanggal) ?>"><?= tgl_id($row->tanggal) ?></td>
            <td><?= e($row->nama_shift_baru) ?></td>
            <td><?= e($row->alasan) ?></td>
            <td><?= badge_status_pengajuan($row->status) ?></td>
            <td class="text-nowrap">
                <?php
                // Satu dropdown [Tanggapi ▾]: Setuju/Tolak (Pending), Edit, Hapus.
                $items_tukar = '';
                if ($row->status === 'Pending') {
                    $items_tukar .= '<form method="post" action="' . site_url('admin/tukar/approve/' . (int) $row->id) . '">'
                        . csrf_field_html() . '<button type="submit" class="dropdown-item aksi-setuju"><i class="fas fa-check"></i> Setuju</button></form>'
                        . '<form method="post" action="' . site_url('admin/tukar/reject/' . (int) $row->id) . '" onsubmit="return confirm(\'Tolak pengajuan tukar shift ini?\');">'
                        . csrf_field_html() . '<button type="submit" class="dropdown-item aksi-tolak"><i class="fas fa-times"></i> Tolak</button></form>'
                        . '<div class="dropdown-divider"></div>';
                }
                $items_tukar .= '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#editTukar' . (int) $row->id . '"><i class="fas fa-pen"></i> Edit</button>'
                    . '<form method="post" action="' . site_url('admin/tukar/delete/' . (int) $row->id) . '" onsubmit="return confirm(\'Hapus pengajuan tukar shift ini?\');">'
                    . csrf_field_html() . '<button type="submit" class="dropdown-item aksi-hapus"><i class="fas fa-trash"></i> Hapus</button></form>';
                echo dropdown_tanggapi($items_tukar);
                ?>
                <div class="modal fade" id="editTukar<?= (int) $row->id ?>" tabindex="-1" role="dialog" aria-hidden="true">
                    <div class="modal-dialog" role="document"><div class="modal-content text-left">
                        <form method="post" action="<?= site_url('admin/tukar/edit/' . (int) $row->id) ?>">
                            <?= csrf_field_html() ?>
                            <div class="modal-header"><h5 class="modal-title">Edit Pengajuan Tukar Shift</h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
                            <div class="modal-body">
                                <div class="form-group"><label>Karyawan</label>
                                    <input type="text" class="form-control" value="<?= e($row->nama_karyawan) ?> — <?= e($row->jabatan_karyawan) ?> (<?= e($row->email) ?>)" readonly></div>
                                <div class="form-group"><label>Tanggal</label>
                                    <input type="date" name="tanggal" class="form-control" value="<?= e($row->tanggal) ?>" required></div>
                                <div class="form-group"><label>Shift Tujuan</label>
                                    <select name="shift_id_baru" class="form-control" required>
                                        <?php foreach ($shift as $sh): ?>
                                            <option value="<?= (int) $sh->id ?>" <?= (int) $sh->id === (int) $row->shift_id_baru ? 'selected' : '' ?>><?= e($sh->nama) ?> (<?= e(substr($sh->jam_mulai, 0, 5)) ?>–<?= e(substr($sh->jam_selesai, 0, 5)) ?>)</option>
                                        <?php endforeach; ?>
                                    </select></div>
                                <div class="form-group"><label>Alasan</label>
                                    <input type="text" name="alasan" class="form-control" value="<?= e($row->alasan) ?>"></div>
                                <div class="form-group"><label>Status</label>
                                    <select name="status" class="form-control" required>
                                        <?php foreach (array('Pending', 'Disetujui', 'Ditolak') as $st): ?>
                                            <option value="<?= $st ?>" <?= $row->status === $st ? 'selected' : '' ?>><?= $st ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="form-text text-muted">Status Disetujui langsung mengubah jadwal karyawan; mengubah dari Disetujui mengembalikan jadwal asal.</small></div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">Simpan</button>
                            </div>
                        </form>
                    </div></div>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($tukar)): ?><tr><td colspan="6" class="text-center text-muted">Belum ada pengajuan tukar shift.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
