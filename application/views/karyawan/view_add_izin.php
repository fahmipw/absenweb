<br />
<strong><?= e($title) ?></strong><br />
<hr />
<?php if($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
<?php endif; ?>

<form method="POST" action="<?= site_url('karyawan/izin/save'); ?>">
<?= csrf_field_html() ?>
    <div class="form-group">
        <label>Jenis</label>
        <select name="jenis" class="form-control" required>
            <option value="">Pilih</option>
            <option value="Izin">Izin</option>
            <option value="Cuti">Cuti</option>
            <option value="Sakit">Sakit</option>
        </select>
    </div>
    <div class="form-group">
        <label>Tanggal Mulai</label>
        <input type="date" name="tanggal_mulai" class="form-control" required>
    </div>
    <div class="form-group">
        <label>Tanggal Selesai</label>
        <input type="date" name="tanggal_selesai" class="form-control" required>
    </div>
    <div class="form-group">
        <label>Alasan</label>
        <textarea name="alasan" class="form-control" rows="3"></textarea>
    </div>
    <button type="submit" class="btn btn-primary">Kirim</button>
    <a class="btn btn-secondary" href="<?= site_url('karyawan/izin'); ?>">Kembali</a>
</form>
