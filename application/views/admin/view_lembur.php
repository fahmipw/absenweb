<br />
<strong><?= e($title) ?></strong><br />
<hr />
<?php if ($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
<?php endif; ?>

<p class="text-muted">Lembur berasal dari pengajuan karyawan, catatan otomatis saat Check Out
melewati jam selesai shift (minimal 30 menit), dan kerja di hari libur. Semua berstatus
<strong>Pending</strong> sampai Anda setujui; hanya yang disetujui masuk total lembur rekap.</p>

<form action="" method="get" class="form-inline mb-3">
    <label class="mr-2">Status</label>
    <select name="status" class="form-control mr-2">
        <option value="">Semua</option>
        <?php foreach (array('Pending', 'Disetujui', 'Ditolak') as $st): ?>
            <option value="<?= e($st) ?>" <?= $this->input->get('status') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Filter</button>
</form>

<div class="table-responsive">
<table class="table table-sm table-bordered table-striped" id="dataTable" width="100%">
    <thead>
        <tr><th>Tanggal</th><th>Karyawan</th><th>Jenis</th><th>Mulai</th><th>Selesai</th><th>Durasi</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr>
    </thead>
    <tbody>
        <?php foreach ($lembur as $row): ?>
        <tr>
            <td data-order="<?= e($row->tanggal) ?>"><?= tgl_id($row->tanggal) ?></td>
            <td><?= e(getnama($row->username)) ?> (<?= e($row->username) ?>)</td>
            <td><?= e($row->jenis) ?></td>
            <td><?= tgl_id($row->jam_mulai, true) ?></td>
            <td><?= tgl_id($row->jam_selesai, true) ?></td>
            <td><?= e(format_menit($row->durasi_menit)) ?></td>
            <td><?= e($row->alasan) ?></td>
            <td><?= e($row->status) ?></td>
            <td>
                <?php if ($row->status === 'Pending'): ?>
                    <form method="post" action="<?= site_url('admin/lembur/approve/' . (int) $row->id) ?>" style="display:inline">
                        <?= csrf_field_html() ?><button type="submit" class="btn btn-sm btn-success">Setuju</button>
                    </form>
                    <form method="post" action="<?= site_url('admin/lembur/reject/' . (int) $row->id) ?>" style="display:inline" onsubmit="return confirm('Tolak lembur ini?');">
                        <?= csrf_field_html() ?><button type="submit" class="btn btn-sm btn-danger">Tolak</button>
                    </form>
                <?php endif; ?>
                <form method="post" action="<?= site_url('admin/lembur/delete/' . (int) $row->id) ?>" style="display:inline" onsubmit="return confirm('Hapus data lembur ini?');">
                    <?= csrf_field_html() ?>
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="fas fa-trash"></i></button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php $cfg_export = array('perusahaan' => $lembaga, 'judul' => $title, 'periode' => 'Seluruh data lembur', 'tanggalCetak' => tgl_id(date('Y-m-d H:i:s'), true), 'ringkasan' => count($lembur) . ' catatan lembur', 'berkas' => 'data-lembur-' . date('Y-m-d'), 'kolom' => ':not(:last-child)'); ?>
<script type="text/javascript">
    $(document).ready(function() {
        $('#dataTable').DataTable({ dom: 'Bfrtip', paging: true, searching: true, bInfo: true,
            language: window.bahasaDataTable,
            buttons: window.tombolExportLaporan(<?= json_encode($cfg_export) ?>) });
    });
</script>

