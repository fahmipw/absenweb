<?php
$baris_profil = array(
    array('Nama Karyawan', 'fa-user', $profil['nama_lengkap']),
    array('ID Karyawan', 'fa-id-badge', $profil['nik']),
    array('Jabatan', 'fa-briefcase', $profil['jabatan']),
    array('Jenis Kelamin', 'fa-venus-mars', $profil['jkel']),
    array('Tanggal Lahir', 'fa-birthday-cake', $profil['tanggal_lahir']),
    array('Email', 'fa-envelope', $profil['email']),
    array('No. HP', 'fa-phone', $profil['telepon']),
    array('Alamat', 'fa-map-marker-alt', $profil['alamat']),
);
$inisial = strtoupper(substr(trim($profil['nama_lengkap']), 0, 1));
if ($inisial === '' || $inisial === '-') { $inisial = '?'; }
?>
<style>
.profil-kepala{background:linear-gradient(135deg,#0a3d52,#0e7490 60%,#14b8a6);color:#fff;border-radius:1rem 1rem 0 0;padding:1.4rem 1.5rem;display:flex;align-items:center;gap:1rem;flex-wrap:wrap}
.profil-avatar{width:4rem;height:4rem;border-radius:50%;background:rgba(255,255,255,.18);border:2px solid rgba(255,255,255,.45);display:flex;align-items:center;justify-content:center;font-size:1.7rem;font-weight:800;flex:0 0 auto}
.profil-kepala .profil-nama{font-size:1.3rem;font-weight:800;line-height:1.25;word-break:break-word}
.profil-kepala .profil-sub{color:rgba(255,255,255,.82);font-weight:600;font-size:.92rem}
.profil-baris{display:flex;gap:1rem;padding:.95rem 1.5rem;border-bottom:1px solid #e6eff4;align-items:flex-start}
.profil-baris:last-child{border-bottom:none}
.profil-label{flex:0 0 11rem;color:#64748b;font-weight:700;font-size:.9rem}
.profil-label i{color:#0e7490;width:1.2rem;text-align:center;margin-right:.35rem}
.profil-nilai{flex:1 1 auto;font-weight:700;color:#1e293b;word-break:break-word;min-width:0}
@media(max-width:575.98px){
  .profil-baris{flex-direction:column;gap:.2rem;padding:.85rem 1.1rem}
  .profil-label{flex:none}
  .profil-kepala{padding:1.1rem}
}
</style>

<div class="card shadow mb-4">
    <div class="profil-kepala">
        <div class="profil-avatar" aria-hidden="true"><?= e($inisial) ?></div>
        <div>
            <div class="profil-nama"><?= e($profil['nama_lengkap']) ?></div>
            <div class="profil-sub"><?= e($profil['jabatan']) ?> &middot; ID <?= e($profil['nik']) ?></div>
        </div>
    </div>
    <div>
        <?php foreach ($baris_profil as $b): ?>
        <div class="profil-baris">
            <div class="profil-label"><i class="fas <?= e($b[1]) ?>" aria-hidden="true"></i><?= e($b[0]) ?></div>
            <div class="profil-nilai"><?= e($b[2]) ?></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
