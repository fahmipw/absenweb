<br />
<strong><?= e($title) ?></strong><br />
<hr />
<?php if ($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-header font-weight-bold">Tetapkan Jadwal (Massal)</div>
    <div class="card-body">
        <form method="post" action="<?= site_url('admin/jadwal/save') ?>">
            <?= csrf_field_html() ?>
            <div class="row">
                <div class="col-md-3 form-group">
                    <label>Karyawan (centang yang dipilih)</label>
                    <input type="text" class="form-control mb-2 cari-karyawan" data-target="daftar-jadwal" placeholder="Cari nama karyawan...">
                    <div class="border rounded p-2" id="daftar-jadwal" style="max-height:180px; overflow-y:auto;">
                        <div class="form-check border-bottom pb-1 mb-1">
                            <input type="checkbox" class="form-check-input pilih-semua" data-target="daftar-jadwal" id="semua-jadwal">
                            <label class="form-check-label font-weight-bold" for="semua-jadwal">Pilih semua</label>
                        </div>
                        <?php foreach ($karyawan as $u): ?>
                            <div class="form-check item-karyawan">
                                <input type="checkbox" class="form-check-input" name="usernames[]" value="<?= e($u->username) ?>" id="karyawan-jadwal-<?= e($u->username) ?>">
                                <label class="form-check-label" for="karyawan-jadwal-<?= e($u->username) ?>"><?= e($u->nama_lengkap) ?> (<?= e($u->username) ?>)</label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="col-md-3 form-group">
                    <label>Shift</label>
                    <select name="shift_id" class="form-control" required>
                        <?php foreach ($shift as $s): ?>
                            <option value="<?= (int) $s->id ?>"><?= e($s->nama) ?> (<?= e(substr($s->jam_mulai, 0, 5)) ?>–<?= e(substr($s->jam_selesai, 0, 5)) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-check mt-3">
                        <input type="checkbox" class="form-check-input" name="lewati_libur" id="lewati_libur" value="1" checked>
                        <label class="form-check-label" for="lewati_libur">Lewati Sabtu/Minggu &amp; hari libur</label>
                    </div>
                </div>
                <div class="col-md-2 form-group"><label>Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai" class="form-control" required value="<?= date('Y-m-d') ?>"></div>
                <div class="col-md-2 form-group"><label>Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai" class="form-control" required value="<?= date('Y-m-d', strtotime('+6 day')) ?>"></div>
                <div class="col-md-2 form-group"><label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary btn-block">Simpan</button></div>
            </div>
            <small class="text-muted">Jadwal pada tanggal yang sama akan ditimpa. Karyawan tanpa jadwal tetap bisa absen memakai jam masuk bawaan pengaturan.</small>
        </form>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header font-weight-bold">Hapus Jadwal (Massal)</div>
    <div class="card-body">
        <form method="post" action="<?= site_url('admin/jadwal/delete_massal') ?>" onsubmit="return confirm('Hapus jadwal karyawan terpilih pada rentang tanggal ini?');">
            <?= csrf_field_html() ?>
            <div class="row">
                <div class="col-md-3 form-group">
                    <label>Karyawan (centang yang dipilih)</label>
                    <input type="text" class="form-control mb-2 cari-karyawan" data-target="daftar-hapus" placeholder="Cari nama karyawan...">
                    <div class="border rounded p-2" id="daftar-hapus" style="max-height:180px; overflow-y:auto;">
                        <div class="form-check border-bottom pb-1 mb-1">
                            <input type="checkbox" class="form-check-input pilih-semua" data-target="daftar-hapus" id="semua-hapus">
                            <label class="form-check-label font-weight-bold" for="semua-hapus">Pilih semua</label>
                        </div>
                        <?php foreach ($karyawan as $u): ?>
                            <div class="form-check item-karyawan">
                                <input type="checkbox" class="form-check-input" name="usernames[]" value="<?= e($u->username) ?>" id="karyawan-hapus-<?= e($u->username) ?>">
                                <label class="form-check-label" for="karyawan-hapus-<?= e($u->username) ?>"><?= e($u->nama_lengkap) ?> (<?= e($u->username) ?>)</label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="col-md-3 form-group">
                    <div class="form-check mt-4">
                        <input type="checkbox" class="form-check-input" name="hanya_libur" id="hanya_libur" value="1" checked>
                        <label class="form-check-label" for="hanya_libur">Hanya Sabtu/Minggu &amp; hari libur</label>
                    </div>
                    <small class="text-muted d-block mt-2">Centang untuk membatalkan jadwal akhir pekan/libur saja; jadwal hari biasa tidak ikut terhapus.</small>
                </div>
                <div class="col-md-2 form-group"><label>Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai" class="form-control" required value="<?= date('Y-m-d') ?>"></div>
                <div class="col-md-2 form-group"><label>Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai" class="form-control" required value="<?= date('Y-m-d', strtotime('+30 day')) ?>"></div>
                <div class="col-md-2 form-group"><label>&nbsp;</label>
                    <button type="submit" class="btn btn-danger btn-block">Hapus</button></div>
            </div>
        </form>
    </div>
</div>

<?php $tukar_pending = array_filter($tukar, function ($t) { return $t->status === 'Pending'; }); ?>
<h6 class="font-weight-bold" id="pengajuan-tukar-shift">Pengajuan Tukar Shift <?= !empty($tukar_pending) ? '<span class="badge badge-warning">' . count($tukar_pending) . ' menunggu</span>' : '' ?></h6>
<div class="table-responsive mb-4">
<table class="table table-sm table-bordered table-striped">
    <thead><tr><th>Karyawan</th><th>Tanggal</th><th>Shift Tujuan</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
        <?php foreach ($tukar as $row): ?>
        <tr>
            <td><?= e(getnama($row->username)) ?> (<?= e($row->username) ?>)</td>
            <td data-order="<?= e($row->tanggal) ?>"><?= tgl_id($row->tanggal) ?></td>
            <td><?= e($row->nama_shift_baru) ?></td>
            <td><?= e($row->alasan) ?></td>
            <td><?= e($row->status) ?></td>
            <td>
                <?php if ($row->status === 'Pending'): ?>
                    <form method="post" action="<?= site_url('admin/jadwal/approve_tukar/' . (int) $row->id) ?>" style="display:inline">
                        <?= csrf_field_html() ?><button type="submit" class="btn btn-sm btn-success">Setuju</button>
                    </form>
                    <form method="post" action="<?= site_url('admin/jadwal/reject_tukar/' . (int) $row->id) ?>" style="display:inline" onsubmit="return confirm('Tolak pengajuan tukar shift ini?');">
                        <?= csrf_field_html() ?><button type="submit" class="btn btn-sm btn-danger">Tolak</button>
                    </form>
                <?php else: ?>-<?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($tukar)): ?><tr><td colspan="6" class="text-center text-muted">Belum ada pengajuan tukar shift.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>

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

<div class="table-responsive">
<table class="table table-sm table-bordered table-striped" id="dataTable" width="100%">
    <thead><tr><th>Tanggal</th><th>Hari</th><th>Karyawan</th><th>Shift</th><th>Jam</th><th>Aksi</th></tr></thead>
    <tbody>
        <?php foreach ($jadwal as $row): ?>
        <tr>
            <td data-order="<?= e($row->tanggal) ?>"><?= tgl_id($row->tanggal) ?></td>
            <td><?= e(hari((int) date('N', strtotime($row->tanggal)))) ?></td>
            <td><?= e(getnama($row->username)) ?> (<?= e($row->username) ?>)</td>
            <td><?= e($row->nama_shift) ?></td>
            <td><?= e(substr($row->jam_mulai, 0, 5)) ?>–<?= e(substr($row->jam_selesai, 0, 5)) ?></td>
            <td>
                <form method="post" action="<?= site_url('admin/jadwal/delete/' . (int) $row->id) ?>" style="display:inline" onsubmit="return confirm('Hapus jadwal ini?');">
                    <?= csrf_field_html() ?>
                    <button type="submit" class="btn btn-sm btn-danger" title="Hapus"><i class="fas fa-trash text-white"></i></button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
<script type="text/javascript">
    document.querySelectorAll('.pilih-semua').forEach(function (cb) {
        cb.addEventListener('change', function () {
            document.querySelectorAll('#' + cb.dataset.target + ' input[name="usernames[]"]').forEach(function (item) {
                if (item.closest('.item-karyawan').style.display !== 'none') { item.checked = cb.checked; }
            });
        });
    });
    document.querySelectorAll('.cari-karyawan').forEach(function (input) {
        input.addEventListener('input', function () {
            var kata = input.value.toLowerCase();
            document.querySelectorAll('#' + input.dataset.target + ' .item-karyawan').forEach(function (item) {
                item.style.display = item.textContent.toLowerCase().indexOf(kata) !== -1 ? '' : 'none';
            });
        });
    });
</script>
<?php $cfg_export = array('perusahaan' => $lembaga, 'judul' => $title, 'periode' => bulan($bulan) . ' ' . $tahun, 'tanggalCetak' => tgl_id(date('Y-m-d H:i:s'), true), 'ringkasan' => count($jadwal) . ' jadwal karyawan', 'berkas' => 'jadwal-shift-' . $tahun . '-' . sprintf('%02d', $bulan), 'kolom' => ':not(:last-child)'); ?>
<script type="text/javascript">
    $(document).ready(function() {
        $('#dataTable').DataTable({ dom: 'Bfrtip', paging: true, searching: true, bInfo: true,
            language: window.bahasaDataTable,
            buttons: window.tombolExportLaporan(<?= json_encode($cfg_export) ?>) });
    });
</script>

