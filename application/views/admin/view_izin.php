<hr />
<?php if($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
<?php endif; ?>

<div class="table-responsive">
<table class="table table-bordered table-striped" id="dataTable" width="100%">
    <thead>
        <tr>
            <th>No</th>
            <th>Nama Karyawan</th>
            <th>Jenis</th>
            <th>Tanggal</th>
            <th>Alasan</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>
</div>

<!-- Modal edit pengajuan: satu modal dipakai semua baris (data dari tombol edit). -->
<div class="modal fade" id="editIzin" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document"><div class="modal-content text-left">
        <form method="post" id="formEditIzin" action="">
            <?= csrf_field_html() ?>
            <div class="modal-header"><h5 class="modal-title">Edit Pengajuan Izin / Cuti / Sakit</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
            <div class="modal-body">
                <div class="form-group"><label>Karyawan</label>
                    <input type="text" class="form-control" id="editIzinKaryawan" readonly></div>
                <div class="form-group"><label>Jenis</label>
                    <select name="jenis" id="editIzinJenis" class="form-control" required>
                        <option value="Izin">Izin</option>
                        <option value="Cuti">Cuti</option>
                        <option value="Sakit">Sakit</option>
                    </select></div>
                <div class="form-row">
                    <div class="form-group col-md-6"><label>Tanggal Mulai</label>
                        <input type="text" data-kalender inputmode="numeric" maxlength="10" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" placeholder="dd/mm/yyyy" title="Format tanggal dd/mm/yyyy, contoh 17/12/2026" name="tanggal_mulai" id="editIzinMulai" class="form-control" required></div>
                    <div class="form-group col-md-6"><label>Tanggal Selesai</label>
                        <input type="text" data-kalender inputmode="numeric" maxlength="10" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" placeholder="dd/mm/yyyy" title="Format tanggal dd/mm/yyyy, contoh 17/12/2026" name="tanggal_selesai" id="editIzinSelesai" class="form-control" required></div>
                </div>
                <div class="form-group"><label>Alasan</label>
                    <textarea name="alasan" id="editIzinAlasan" class="form-control" rows="3"></textarea></div>
                <div class="form-group"><label>Status</label>
                    <select name="status" id="editIzinStatus" class="form-control" required>
                        <option value="Pending">Pending</option>
                        <option value="Disetujui">Disetujui</option>
                        <option value="Ditolak">Ditolak</option>
                    </select>
                    <small class="form-text text-muted">Status Disetujui langsung terhitung di rekap absensi karyawan.</small></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div></div>
</div>
<?php $cfg_export = cfg_export_laporan($title, !empty($status) ? 'Pengajuan berstatus ' . $status : 'Seluruh pengajuan izin/cuti/sakit', 'data-izin-' . date('d/m/Y'), 'Filter status: ' . (!empty($status) ? $status : 'Semua status'), '', ':not(:last-child)'); ?>
<script type="text/javascript">
    window.csrfAbsensi = { name: <?= json_encode($this->security->get_csrf_token_name()) ?>, hash: <?= json_encode($this->security->get_csrf_hash()) ?> };
    $(document).ready(function() {
        var filterTambahan = function (d) { d.status = <?= json_encode($status) ?>; };
        $('#dataTable').DataTable({
            serverSide: true,
            processing: true,
            pageLength: 10,
            lengthMenu: [10, 25, 50, 100],
            dom: 'Blfrtip', paging: true, searching: true, bInfo: true,
            language: window.bahasaDataTable,
            order: [],
            ajax: window.ajaxDataTableServer('<?= site_url('admin/izin/datatable') ?>', filterTambahan),
            columnDefs: [{ targets: '_all', defaultContent: '' }, { targets: [0, 6], orderable: false, searchable: false }],
            buttons: window.tombolExportServer(<?= json_encode($cfg_export) ?>, {
                url: '<?= site_url('admin/izin/export_data') ?>',
                kolomTabel: [0,1,2,3,4,5], extraFn: filterTambahan
            })
        });

        // Tombol edit per baris (server-side, jadi pakai delegasi event).
        $('#dataTable').on('click', '.btn-edit-izin', function () {
            var b = $(this);
            $('#formEditIzin').attr('action', '<?= site_url('admin/izin/edit') ?>/' + encodeURIComponent(b.data('id')));
            $('#editIzinKaryawan').val(b.data('karyawan'));
            $('#editIzinJenis').val(b.data('jenis'));
            $('#editIzinMulai').val(b.data('mulai'));
            $('#editIzinSelesai').val(b.data('selesai'));
            $('#editIzinAlasan').val(b.data('alasan'));
            $('#editIzinStatus').val(b.data('status'));
            $('#editIzin').modal('show');
        });
    });
</script>
