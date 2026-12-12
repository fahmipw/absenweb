<?php if (!empty($secret_belum_diganti)): ?>
<div class="alert alert-danger" role="alert">
    <strong>Penting:</strong> secret barcode masih memakai nilai bawaan.
    Segera ganti <code>absensi_barcode_secret</code> di
    <code>application/config/absensi.php</code> dengan teks acak milik Anda
    (lihat PANDUAN-INSTALASI.md), lalu ganti juga password admin awal.
</div>
<?php endif; ?>
<?php if($this->session->flashdata('message')): ?>
    <?= $this->session->flashdata('message'); ?>
<?php endif; ?>


<div class="row">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Jumlah Karyawan</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= decimal($totalkaryawan, 0); ?></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-users fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Total Hadir Hari Ini</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total_hadir_hari_ini; ?></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-user-check fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Terlambat</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $terlambat; ?></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-clock fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-danger shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Belum Check Out</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $belum_pulang; ?></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-door-open fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Pengajuan Izin Pending</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= (int)$pending_izin; ?></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-calendar-check fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Grafik Absensi Bulanan</h6></div>
            <div class="card-body">
                <canvas id="absensiChart" height="220"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Peta Lokasi Absensi</h6></div>
            <div class="card-body">
                <div id="attendanceMap" style="height:220px;border:1px solid #ddd;border-radius:8px;"></div>
            <form method="post" action="<?= site_url('admin/home/update_lokasi_absensi'); ?>" class="mt-3">
<?= csrf_field_html() ?>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="office_lat">Latitude</label>
                        <input type="text" class="form-control form-control-sm" name="office_lat" id="office_lat" value="<?= htmlspecialchars((string)$office_lat); ?>" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="office_lng">Longitude</label>
                        <input type="text" class="form-control form-control-sm" name="office_lng" id="office_lng" value="<?= htmlspecialchars((string)$office_lng); ?>" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="office_radius">Radius (m)</label>
                        <input type="number" class="form-control form-control-sm" name="office_radius" id="office_radius" value="<?= htmlspecialchars((string)$office_radius); ?>" min="1" required>
                    </div>
                </div>
                <div class="d-flex justify-content-between">
                    <button type="button" class="btn btn-sm btn-secondary" id="previewMapBtn">Tampilkan di Peta</button>
                    <button type="submit" class="btn btn-sm btn-primary">Simpan Lokasi</button>
                </div>
            </form>
            </div>
        </div>
    </div>
</div>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js?v=<?= time() ?>"></script>
<script>
const ctx = document.getElementById('absensiChart');
if (ctx) {
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Ags','Sep','Okt','Nov','Des'],
            datasets: [{ label: 'Absensi', data: <?= json_encode($monthly_counts); ?>, backgroundColor: '#4e73df' }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
}

const mapEl = document.getElementById('attendanceMap');
if (mapEl) {
    // Hapus map lama jika ada
    if (window.attendanceMapInstance) {
        window.attendanceMapInstance.remove();
    }
    const initialLat = <?= json_encode((float)$office_lat); ?>;
    const initialLng = <?= json_encode((float)$office_lng); ?>;
    const initialRadius = <?= json_encode((int)$office_radius); ?>;
    window.attendanceMapLayers = window.attendanceMapLayers || { circle: null, centerMarker: null };
    window.attendanceMapInstance = L.map('attendanceMap').setView([initialLat, initialLng], 17);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png?t=' + new Date().getTime(), { maxZoom: 19 }).addTo(window.attendanceMapInstance);
    window.attendanceMapLayers.circle = L.circle([initialLat, initialLng], { radius: initialRadius, color: 'red', fillColor: '#f03', fillOpacity: 0.15 }).addTo(window.attendanceMapInstance);
    window.attendanceMapLayers.centerMarker = L.marker([initialLat, initialLng]).addTo(window.attendanceMapInstance).bindPopup('<b>Titik Pusat Absensi</b><br>Radius ' + initialRadius + 'm');


    function updateAttendanceMapFromInputs() {
        const latVal = parseFloat(document.getElementById('office_lat').value);
        const lngVal = parseFloat(document.getElementById('office_lng').value);
        const radiusVal = parseInt(document.getElementById('office_radius').value, 10);
        if (isNaN(latVal) || isNaN(lngVal)) return;
        const r = isNaN(radiusVal) ? initialRadius : radiusVal;
        window.attendanceMapInstance.setView([latVal, lngVal], 17);
        if (window.attendanceMapLayers.circle) {
            window.attendanceMapLayers.circle.setLatLng([latVal, lngVal]);
            window.attendanceMapLayers.circle.setRadius(r);
        }
        if (window.attendanceMapLayers.centerMarker) {
            window.attendanceMapLayers.centerMarker.setLatLng([latVal, lngVal]);
            window.attendanceMapLayers.centerMarker.setPopupContent('<b>Titik Pusat Absensi</b><br>Radius ' + r + 'm');
        }
    }

    const previewBtn = document.getElementById('previewMapBtn');
    if (previewBtn) {
        previewBtn.addEventListener('click', updateAttendanceMapFromInputs);
    }
    ['office_lat','office_lng','office_radius'].forEach(function(id){
        const el = document.getElementById(id);
        if (el) el.addEventListener('change', updateAttendanceMapFromInputs);
    });
}
</script>
