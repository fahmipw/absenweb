<hr />
<?php if ($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
<?php endif; ?>

<form action="" method="get" class="form-inline mb-3">
    <label class="mr-2">Bulan</label>
    <select name="bulan" class="form-control mr-2">
        <?php for ($i = 1; $i <= 12; $i++): ?>
            <option value="<?= $i ?>" <?= $i == $bulan ? 'selected' : '' ?>><?= bulan($i) ?></option>
        <?php endfor; ?>
    </select>
    <label class="mr-2">Tahun</label>
    <input type="number" name="tahun" class="form-control mr-2" value="<?= e($tahun) ?>" style="width:110px">
    <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Filter</button>
</form>

<div class="table-responsive mb-4">
<table class="table table-sm table-bordered table-striped">
    <thead><tr><th>Tanggal</th><th>Hari</th><th>Shift</th><th>Jam</th><th>Keterangan</th></tr></thead>
    <tbody>
        <?php for ($tgl = $awal; $tgl <= $akhir; $tgl = date('Y-m-d', strtotime($tgl . ' +1 day'))):
            $dow = (int) date('N', strtotime($tgl));
            $j = isset($jadwal[$tgl]) ? $jadwal[$tgl] : null;
            $nama_libur = isset($libur[$tgl]) ? $libur[$tgl] : null;
            $is_libur = $dow >= 6 || $nama_libur !== null;
        ?>
        <tr class="<?= $tgl === date('Y-m-d') ? 'table-primary' : '' ?>">
            <td data-order="<?= e($tgl) ?>"><?= tgl_id($tgl) ?><?= $tgl === date('Y-m-d') ? ' <span class="badge badge-primary">hari ini</span>' : '' ?></td>
            <td><?= e(hari($dow)) ?></td>
            <td><?= $j ? e($j->nama_shift) : '-' ?></td>
            <td><?= $j ? e(substr($j->jam_mulai, 0, 5)) . '–' . e(substr($j->jam_selesai, 0, 5)) : '-' ?></td>
            <td><?= $j ? 'Hari kerja' : ($nama_libur ? 'Libur (' . e($nama_libur) . ')' : ($is_libur ? 'Libur' : 'Tanpa jadwal')) ?></td>
        </tr>
        <?php endfor; ?>
    </tbody>
</table>
</div>

<div class="card mb-4">
    <div class="card-header font-weight-bold">Ajukan Tukar Shift</div>
    <div class="card-body">
        <form method="post" action="<?= site_url('karyawan/jadwal/tukar') ?>">
            <?= csrf_field_html() ?>
            <div class="row">
                <div class="col-md-3 form-group"><label>Tanggal</label>
                    <input type="date" name="tanggal" class="form-control" required></div>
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
                        <form method="post" action="<?= site_url('karyawan/jadwal/delete_tukar/' . (int) $row->id) ?>" style="display:inline" onsubmit="return confirm('Hapus pengajuan tukar shift ini?');">
                            <?= csrf_field_html() ?><button type="submit" class="btn btn-sm btn-danger" title="Hapus"><i class="fas fa-trash"></i></button>
                        </form>
                        <div class="modal fade" id="editTukarSaya<?= (int) $row->id ?>" tabindex="-1" role="dialog" aria-hidden="true">
                            <div class="modal-dialog" role="document"><div class="modal-content text-left">
                                <form method="post" action="<?= site_url('karyawan/jadwal/edit_tukar/' . (int) $row->id) ?>">
                                    <?= csrf_field_html() ?>
                                    <div class="modal-header"><h5 class="modal-title">Edit Pengajuan Tukar Shift</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
                                    <div class="modal-body">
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
