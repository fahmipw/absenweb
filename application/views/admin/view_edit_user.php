

<br />
<?php if($this->session->flashdata('user_message')): ?>
    <?= $this->session->flashdata('user_message'); ?>
    <?php $this->session->unset_userdata('user_message'); ?>
<?php endif; ?>
<form id="form1" name="form1" method="post" action="<?= site_url('admin/user/update/' . urlencode($rowuser->email)); ?>" enctype="multipart/form-data">
<?= csrf_field_html() ?>

    <div class="form-group">
        <label for="nik">ID Karyawan </label>
        <input type="text" id="nik" class="form-control" required value="<?= e($rowuser->nik) ?>" readonly />
    </div>
    
    <div class="form-group">
        <label for="nama_lengkap">Nama Lengkap</label>
        <input type="text" name="nama_lengkap" id="nama_lengkap" class="form-control" required value="<?= e($rowuser->nama_lengkap) ?>" />
    </div>

    <div class="form-group">
        <label for="jkel">Jenis Kelamin</label>
        <select name="jkel" id="jkel" class="form-control" required>
            <option value="">Pilih Jenis Kelamin</option>
            <?php foreach ($arr_jkel as $item) : ?>
                <option value="<?= e($item) ?>" <?= $rowuser->jkel == $item ? "selected" : "" ?>><?= e($item) ?></option>
            <?php endforeach ?>
        </select>
    </div>

    <div class="form-group">
        <label for="jabatan">Jabatan</label>
        <select name="jabatan" id="jabatan" class="form-control" required>
            <option value="">Pilih Jabatan</option>
            <?php foreach ($arr_jabatan as $item) : ?>
                <option value="<?= e($item->nama_jabatan) ?>" <?= $rowuser->jabatan == $item->nama_jabatan ? "selected" : "" ?>><?= e($item->nama_jabatan) ?></option>
            <?php endforeach ?>
        </select>
    </div>

    <div class="form-group">
        <label for="email">Email</label>
        <input type="text" name="email" id="email" class="form-control" required readonly value="<?= e($rowuser->email) ?>" />
    </div>

<div class="form-group">
        <label for="tanggal_lahir">Tanggal Lahir</label>
        <input type="text" name="tanggal_lahir" id="tanggal_lahir" class="form-control" inputmode="numeric" autocomplete="bday" maxlength="10" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" title="Tanggal lahir format dd/mm/yyyy, contoh 05/03/1998" placeholder="dd/mm/yyyy, contoh: 05/03/1998" value="<?= e(!empty($rowuser->tanggal_lahir) ? date('d/m/Y', strtotime($rowuser->tanggal_lahir)) : '') ?>" />
    </div>

    <div class="form-group">
        <label for="password">Password</label>
        <input type="password" name="password" id="password" class="form-control" value="" placeholder="Kosongkan bila password tidak diganti" autocomplete="new-password" />
    </div>

    <div class="form-group">
        <label for="level">Level</label>
        <select name="level" id="level" class="form-control" required>
            <option value="">Pilih Level</option>
            <?php foreach ($arr_level as $item) : ?>
                <option value="<?= e($item) ?>" <?= $rowuser->level == $item ? "selected" : "" ?>><?= e($item) ?></option>
            <?php endforeach ?>
        </select>
    </div>

    <div class="form-group">
        <label for="alamat">Alamat </label>
        <textarea name="alamat" id="alamat" class="form-control" required><?= e($rowuser->alamat) ?></textarea>
    </div>

    <div class="form-group">
    <label for="telepon">Nomor Telepon </label>
    <input type="tel" name="telepon" inputmode="tel" autocomplete="tel" maxlength="20" pattern="\+?[0-9\s\-()]{7,20}" title="Nomor telepon hanya boleh berisi angka, boleh diawali +, spasi, strip, atau tanda kurung (7-15 digit)." id="telepon" class="form-control" required placeholder="Contoh: 081234567890" value="<?= e($rowuser->telepon) ?>" />
</div>


    <div class="form-group">
        <label for="email">Email </label>
        <input type="email" name="email" id="email" class="form-control" required value="<?= e($rowuser->email) ?>" />
    </div>

    <div class="form-group" hidden>
        <label for="ttd">TTD </label>
        <input type="file" name="ttd" id="ttd" class="form-control" />
        <img src="<?= asset_url(); ?>upload/ttd/<?= e(basename((string) $rowuser->ttd)) ?>" alt="" width="200px">
    </div>

    <div class="form-group">
        <button type="submit" id="button" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
    </div>

</form>
<br />
<br />

<script>
// Filter langsung nomor telepon: hanya angka, + di awal, spasi, strip, tanda kurung.
(function () {
    var el = document.getElementById('telepon');
    if (!el) return;
    el.addEventListener('input', function () {
        var v = el.value;
        var plus = v.replace(/^\s+/, '').charAt(0) === '+';
        var clean = v.replace(/[^0-9\s\-()]/g, '');
        if (plus) clean = '+' + clean.replace(/^\s+/, '');
        if (clean !== v) {
            var pos = el.selectionStart - (v.length - clean.length);
            el.value = clean;
            try { el.setSelectionRange(Math.max(0, pos), Math.max(0, pos)); } catch (e) {}
        }
    });
})();
</script>
<script>
// Format tanggal lahir Indonesia: ketik angka saja, garis miring otomatis (dd/mm/yyyy).
(function () {
    var el = document.getElementById('tanggal_lahir');
    if (!el) return;
    el.addEventListener('input', function () {
        var d = el.value.replace(/\D/g, '').slice(0, 8);
        var out = d;
        if (d.length > 4) out = d.slice(0,2) + '/' + d.slice(2,4) + '/' + d.slice(4);
        else if (d.length > 2) out = d.slice(0,2) + '/' + d.slice(2);
        el.value = out;
    });
})();
</script>
