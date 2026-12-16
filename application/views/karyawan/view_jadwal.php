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
