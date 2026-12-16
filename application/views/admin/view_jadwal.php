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
                    <input type="text" class="form-control mb-2 cari-karyawan" data-target="daftar-jadwal" placeholder="Cari nama/jabatan karyawan...">
                    <div class="border rounded p-2" id="daftar-jadwal" style="max-height:180px; overflow-y:auto;">
                        <div class="form-check border-bottom pb-1 mb-1">
                            <input type="checkbox" class="form-check-input pilih-semua" data-target="daftar-jadwal" id="semua-jadwal">
                            <label class="form-check-label font-weight-bold" for="semua-jadwal">Pilih semua</label>
                        </div>
                        <?php foreach ($karyawan as $u): ?>
                            <div class="form-check item-karyawan">
                                <input type="checkbox" class="form-check-input" name="emails[]" value="<?= e($u->email) ?>" id="karyawan-jadwal-<?= e(md5($u->email)) ?>">
                                <label class="form-check-label" for="karyawan-jadwal-<?= e(md5($u->email)) ?>"><?= e($u->nama_lengkap) ?><?php if (!empty($u->jabatan)): ?> <small class="text-muted">&mdash; <?= e($u->jabatan) ?></small><?php endif; ?></label>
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
                    <input type="text" class="form-control mb-2 cari-karyawan" data-target="daftar-hapus" placeholder="Cari nama/jabatan karyawan...">
                    <div class="border rounded p-2" id="daftar-hapus" style="max-height:180px; overflow-y:auto;">
                        <div class="form-check border-bottom pb-1 mb-1">
                            <input type="checkbox" class="form-check-input pilih-semua" data-target="daftar-hapus" id="semua-hapus">
                            <label class="form-check-label font-weight-bold" for="semua-hapus">Pilih semua</label>
                        </div>
                        <?php foreach ($karyawan as $u): ?>
                            <div class="form-check item-karyawan">
                                <input type="checkbox" class="form-check-input" name="emails[]" value="<?= e($u->email) ?>" id="karyawan-hapus-<?= e(md5($u->email)) ?>">
                                <label class="form-check-label" for="karyawan-hapus-<?= e(md5($u->email)) ?>"><?= e($u->nama_lengkap) ?><?php if (!empty($u->jabatan)): ?> <small class="text-muted">&mdash; <?= e($u->jabatan) ?></small><?php endif; ?></label>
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
                    $items_tukar .= '<form method="post" action="' . site_url('admin/jadwal/approve_tukar/' . (int) $row->id) . '">'
                        . csrf_field_html() . '<button type="submit" class="dropdown-item aksi-setuju"><i class="fas fa-check"></i> Setuju</button></form>'
                        . '<form method="post" action="' . site_url('admin/jadwal/reject_tukar/' . (int) $row->id) . '" onsubmit="return confirm(\'Tolak pengajuan tukar shift ini?\');">'
                        . csrf_field_html() . '<button type="submit" class="dropdown-item aksi-tolak"><i class="fas fa-times"></i> Tolak</button></form>'
                        . '<div class="dropdown-divider"></div>';
                }
                $items_tukar .= '<button type="button" class="dropdown-item" data-toggle="modal" data-target="#editTukar' . (int) $row->id . '"><i class="fas fa-pen"></i> Edit</button>'
                    . '<form method="post" action="' . site_url('admin/jadwal/delete_tukar/' . (int) $row->id) . '" onsubmit="return confirm(\'Hapus pengajuan tukar shift ini?\');">'
                    . csrf_field_html() . '<button type="submit" class="dropdown-item aksi-hapus"><i class="fas fa-trash"></i> Hapus</button></form>';
                echo dropdown_tanggapi($items_tukar);
                ?>
                <div class="modal fade" id="editTukar<?= (int) $row->id ?>" tabindex="-1" role="dialog" aria-hidden="true">
                    <div class="modal-dialog" role="document"><div class="modal-content text-left">
                        <form method="post" action="<?= site_url('admin/jadwal/edit_tukar/' . (int) $row->id) ?>">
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

<form action="" method="get" class="mb-3 form-filter-standby">
    <div class="form-row align-items-end">
        <div class="form-group col-md-4 col-sm-12 mb-2">
            <label for="filter-nama-jadwal">Nama Karyawan</label>
            <select name="email" id="filter-nama-jadwal" class="form-control">
                <option value="">Semua Karyawan</option>
                <?php foreach ($karyawan as $u): ?>
                    <option value="<?= e($u->email) ?>" <?= $u->email === $filter_email ? 'selected' : '' ?>><?= e($u->nama_lengkap) ?><?php if (!empty($u->jabatan)): ?> — <?= e($u->jabatan) ?><?php endif; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group col-md-2 col-6 mb-2">
            <label for="filter-bulan-jadwal">Bulan</label>
            <select name="bulan" id="filter-bulan-jadwal" class="form-control">
                <?php for ($i = 1; $i <= 12; $i++): ?>
                    <option value="<?= $i ?>" <?= $i == $bulan ? 'selected' : '' ?>><?= bulan($i) ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="form-group col-md-2 col-6 mb-2">
            <label for="filter-tahun-jadwal">Tahun</label>
            <input type="number" name="tahun" id="filter-tahun-jadwal" class="form-control" value="<?= e($tahun) ?>">
        </div>
        <div class="form-group col-md-4 col-12 mb-2">
            <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Filter</button>
            <a href="<?= site_url('admin/jadwal') ?>" class="btn btn-secondary reset-filter-standby"><i class="fas fa-undo"></i> Reset Filter</a>
        </div>
    </div>
</form>

<h6 class="font-weight-bold judul-tabel-jadwal">Jadwal Karyawan — <?= e(bulan($bulan) . ' ' . $tahun) ?><?php if ($filter_nama !== ''): ?> <small class="text-muted font-weight-normal">(<?= e($filter_nama) ?>)</small><?php endif; ?></h6>

<div class="table-responsive">
<table class="table table-sm table-bordered table-striped" id="dataTable" width="100%">
    <thead><tr><th>Tanggal</th><th>Hari</th><th>Nama Karyawan</th><th>Shift</th><th>Jam</th><th>Aksi</th></tr></thead>
    <tbody></tbody>
</table>
</div>
<script type="text/javascript">
    document.querySelectorAll('.pilih-semua').forEach(function (cb) {
        cb.addEventListener('change', function () {
            document.querySelectorAll('#' + cb.dataset.target + ' input[name="emails[]"]').forEach(function (item) {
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
<?php $cfg_export = cfg_export_laporan($title, bulan($bulan) . ' ' . $tahun, 'jadwal-shift-' . $tahun . '-' . sprintf('%02d', $bulan), 'Filter periode: ' . bulan($bulan) . ' ' . $tahun . ($filter_nama !== '' ? ' · Nama: ' . $filter_nama : ' · Nama: Semua Karyawan'), '', ':not(:last-child)'); ?>
<script type="text/javascript">
    window.csrfAbsensi = { name: <?= json_encode($this->security->get_csrf_token_name()) ?>, hash: <?= json_encode($this->security->get_csrf_hash()) ?> };
    $(document).ready(function() {
        var filterTambahan = function (d) { d.bulan = <?= (int) $bulan ?>; d.tahun = <?= (int) $tahun ?>; d.email = <?= json_encode($filter_email) ?>; };
        $('#dataTable').DataTable({
            serverSide: true, processing: true, pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            dom: 'Blfrtip', paging: true, searching: true, bInfo: true,
            language: window.bahasaDataTable,
            order: [[0, "asc"]],
            ajax: window.ajaxDataTableServer('<?= site_url('admin/jadwal/datatable') ?>', filterTambahan),
            columnDefs: [{ targets: '_all', defaultContent: '' }, { targets: [1, 5], orderable: false, searchable: false }],
            buttons: window.tombolExportServer(<?= json_encode($cfg_export) ?>, {
                url: '<?= site_url('admin/jadwal/export_data') ?>', kolomTabel: [0,1,2,3,4], extraFn: filterTambahan
            })
        });
    });
</script>

