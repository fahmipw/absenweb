<br />
<strong><?= e($title) ?></strong><br />
<hr />
<div class="table-responsive">
<table class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>No</th>
            <th>Waktu</th>
            <th>User</th>
            <th>Aksi</th>
            <th>Detail</th>
            <th>IP</th>
        </tr>
    </thead>
    <tbody>
        <?php $no=1; foreach ($audit as $row): ?>
        <tr>
            <td><?= $no++; ?></td>
            <td><?= e($row->created_at) ?></td>
            <td><?= e($row->username) ?></td>
            <td><?= e($row->action) ?></td>
            <td><?= e($row->detail) ?></td>
            <td><?= e($row->ip_address) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
