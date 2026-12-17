<hr />
<?php if ($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
<?php endif; ?>

<p class="text-muted">Tanggal libur di sini (libur nasional, cuti bersama, libur perusahaan)
tampil sebagai <strong>Libur</strong> di rekap, selain Sabtu/Minggu. Karyawan yang tetap
Check In di hari libur tercatat sebagai lembur hari libur.</p>


<div class="card mb-4">
    <div class="card-header font-weight-bold">Impor Libur Nasional Otomatis</div>
    <div class="card-body">
        <form method="post" action="<?= site_url('admin/libur/impor_nasional') ?>">
            <?= csrf_field_html() ?>
            <div class="row align-items-end">
                <div class="col-md-3 form-group"><label>Tahun</label>
                    <select name="tahun" class="form-control">
                        <option value="<?= (int) date('Y') ?>"><?= (int) date('Y') ?> (tahun ini)</option>
                        <option value="<?= (int) date('Y') + 1 ?>"><?= (int) date('Y') + 1 ?> (tahun depan)</option>
                    </select></div>
                <div class="col-md-4 form-group">
                    <button type="submit" class="btn btn-success btn-block"><i class="fas fa-download"></i> Impor Libur Nasional</button></div>
                <div class="col-md-5 form-group mb-2">
                    <small class="text-muted">Mengambil tanggal merah + cuti bersama Indonesia dari internet. Tanggal yang sudah ada dilewati, tidak dobel. Server perlu koneksi internet.</small></div>
            </div>
        </form>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header font-weight-bold">Tambah Hari Libur</div>
    <div class="card-body">
        <form method="post" action="<?= site_url('admin/libur/save') ?>">
            <?= csrf_field_html() ?>
            <div class="row">
                <div class="col-md-3 form-group"><label>Tanggal</label>
                    <input type="text" data-kalender inputmode="numeric" maxlength="10" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" placeholder="dd/mm/yyyy" title="Format tanggal dd/mm/yyyy, contoh 17/12/2026" name="tanggal" class="form-control" required></div>
                <div class="col-md-7 form-group"><label>Nama Hari Libur</label>
                    <input type="text" name="nama" class="form-control" required placeholder="mis. Hari Raya Idul Fitri"></div>
                <div class="col-md-2 form-group"><label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-plus"></i> Simpan</button></div>
            </div>
        </form>
    </div>
</div>

<form action="" method="get" class="form-inline mb-3">
    <label class="mr-2">Tahun</label>
    <input type="number" name="tahun" class="form-control mr-2" value="<?= e($tahun) ?>" style="width:110px">
    <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Filter</button>
</form>

<div class="table-responsive">
<table class="table table-bordered table-striped">
    <thead><tr><th>No</th><th>Tanggal</th><th>Hari</th><th>Nama Hari Libur</th><th>Aksi</th></tr></thead>
    <tbody>
        <?php if (empty($libur)): ?>
            <tr><td colspan="5" class="text-center">Belum ada hari libur pada tahun ini.</td></tr>
        <?php endif; ?>
        <?php $no = 1; foreach ($libur as $row): ?>
        <tr>
            <td><?= $no++ ?></td>
            <td data-order="<?= e($row->tanggal) ?>"><?= tgl_id($row->tanggal) ?></td>
            <td><?= e(hari((int) date('N', strtotime($row->tanggal)))) ?></td>
            <td><?= e($row->nama) ?></td>
            <td>
                <form method="post" action="<?= site_url('admin/libur/delete/' . (int) $row->id) ?>" style="display:inline" onsubmit="return confirm('Hapus hari libur ini?');">
                    <?= csrf_field_html() ?>
                    <button type="submit" class="btn btn-sm btn-danger" title="Hapus"><i class="fas fa-trash text-white"></i></button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
