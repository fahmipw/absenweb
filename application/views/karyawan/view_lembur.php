<hr />
<?php if ($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
<?php endif; ?>

<p class="text-muted">Ajukan lembur di sini, atau biarkan sistem mencatat otomatis saat
Check Out melewati jam selesai shift / bekerja di hari libur. Lembur masuk total
rekap setelah disetujui admin.</p>

<div class="card mb-4">
    <div class="card-header font-weight-bold">Ajukan Lembur</div>
    <div class="card-body">
        <form method="post" action="<?= site_url('karyawan/lembur/save') ?>">
            <?= csrf_field_html() ?>
            <div class="row">
                <div class="col-md-3 form-group"><label>Tanggal</label>
                    <input type="text" data-kalender inputmode="numeric" maxlength="10" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" placeholder="dd/mm/yyyy" title="Format tanggal dd/mm/yyyy, contoh 17/12/2026" name="tanggal" class="form-control" required value="<?= date('d/m/Y') ?>"></div>
                <div class="col-md-2 form-group"><label>Jam Mulai</label>
                    <input type="time" name="jam_mulai" class="form-control" required></div>
                <div class="col-md-2 form-group"><label>Jam Selesai</label>
                    <input type="time" name="jam_selesai" class="form-control" required></div>
                <div class="col-md-3 form-group"><label>Alasan</label>
                    <input type="text" name="alasan" class="form-control" placeholder="Alasan lembur"></div>
                <div class="col-md-2 form-group"><label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary btn-block">Kirim Pengajuan</button></div>
            </div>
            <small class="text-muted">Jam selesai lebih kecil dari jam mulai berarti lembur lewat tengah malam.</small>
        </form>
    </div>
</div>

<div class="table-responsive">
<table class="table table-sm table-bordered table-striped">
    <thead><tr><th>Tanggal</th><th>Jenis</th><th>Mulai</th><th>Selesai</th><th>Durasi</th><th>Alasan</th><th>Status</th></tr></thead>
    <tbody>
        <?php if (empty($lembur)): ?>
            <tr><td colspan="7" class="text-center">Belum ada data lembur.</td></tr>
        <?php endif; ?>
        <?php foreach ($lembur as $row): ?>
        <tr>
            <td data-order="<?= e($row->tanggal) ?>"><?= tgl_id($row->tanggal) ?></td>
            <td><?= e($row->jenis) ?></td>
            <td><?= tgl_id($row->jam_mulai, true) ?></td>
            <td><?= tgl_id($row->jam_selesai, true) ?></td>
            <td><?= e(format_menit($row->durasi_menit)) ?></td>
            <td><?= e($row->alasan) ?></td>
            <td><?= badge_status_pengajuan($row->status) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
