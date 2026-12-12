<br />
<strong><?= e($title) ?></strong><br />
<hr />
<?php if($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
<?php endif; ?>

<div class="table-responsive">
<table class="table table-bordered table-striped" id="dataTable" width="100%">
    <thead>
        <tr>
            <th>No</th>
            <th>Nama Pengguna</th>
            <th>Jenis</th>
            <th>Tanggal</th>
            <th>Alasan</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php $no=1; foreach ($izin as $row): ?>
        <tr>
            <td><?= $no++; ?></td>
            <td><?= e($row->username) ?></td>
            <td><?= e($row->jenis) ?></td>
            <td><?= tgl_id($row->tanggal_mulai) ?> s/d <?= tgl_id($row->tanggal_selesai) ?></td>
            <td><?= e($row->alasan) ?></td>
            <td><?= e($row->status) ?></td>
            <td>
                <?php if ($row->status == 'Pending'): ?>
                    <form method="post" action="<?= site_url('admin/izin/approve/'.$row->id_izin); ?>" style="display:inline">
                        <?= csrf_field_html() ?>
                        <button type="submit" class="btn btn-sm btn-success">Setuju</button>
                    </form>
                    <form method="post" action="<?= site_url('admin/izin/reject/'.$row->id_izin); ?>" style="display:inline" onsubmit="return confirm('Tolak pengajuan ini?');">
                        <?= csrf_field_html() ?>
                        <button type="submit" class="btn btn-sm btn-danger">Tolak</button>
                    </form>
                <?php else: ?>
                    -
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php $cfg_export = array('perusahaan' => $lembaga, 'judul' => $title, 'periode' => 'Seluruh pengajuan izin/cuti/sakit', 'tanggalCetak' => tgl_id(date('Y-m-d H:i:s'), true), 'ringkasan' => count($izin) . ' pengajuan', 'berkas' => 'data-izin-' . date('Y-m-d'), 'kolom' => ':not(:last-child)'); ?>
<script type="text/javascript">
    $(document).ready(function() {
        $('#dataTable').DataTable({ dom: 'Bfrtip', paging: true, searching: true, bInfo: true,
            language: window.bahasaDataTable,
            buttons: window.tombolExportLaporan(<?= json_encode($cfg_export) ?>) });
    });
</script>
