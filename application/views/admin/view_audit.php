<br />
<strong><?= $title ?></strong><br />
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
            <td><?= $row->created_at; ?></td>
            <td><?= $row->username; ?></td>
            <td><?= $row->action; ?></td>
            <td><?= $row->detail; ?></td>
            <td><?= $row->ip_address; ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>
