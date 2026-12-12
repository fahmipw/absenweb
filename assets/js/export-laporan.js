/* ============================================================
   ABSENSI QR+GPS — Export laporan informatif (khusus admin)
   Kop: nama perusahaan, judul laporan, periode, tanggal cetak,
   ringkasan total. Footer: keterangan sumber dokumen.
   Dipakai DataTables Buttons: Copy, Excel, PDF, Print.
   ============================================================ */
window.tombolExportLaporan = function (cfg) {
    cfg = cfg || {};
    var perusahaan = cfg.perusahaan || 'Nama Perusahaan Anda';
    var judul = cfg.judul || 'Laporan';
    var periode = cfg.periode || '-';
    var tanggalCetak = cfg.tanggalCetak || '';
    var ringkasan = cfg.ringkasan || '';
    var berkas = cfg.berkas || 'laporan-absensi';
    var kolom = cfg.kolom || ':visible';

    var kopBaris = [
        judul,
        'Periode: ' + periode,
        'Tanggal cetak: ' + tanggalCetak
    ];
    if (ringkasan) { kopBaris.push('Ringkasan: ' + ringkasan); }
    var kopTeks = kopBaris.join('\n');
    var brand = cfg.brand || 'ABSENSI QR+GPS';
    var kakiTeks = 'Dokumen ini dihasilkan otomatis oleh aplikasi ' + brand + ' ' +
        perusahaan + ' pada ' + tanggalCetak + '.';

    var opsiEkspor = { columns: kolom };

    return [
        {
            extend: 'copy',
            text: 'Salin',
            title: perusahaan,
            messageTop: kopTeks,
            messageBottom: kakiTeks,
            exportOptions: opsiEkspor
        },
        {
            extend: 'excel',
            text: 'Excel',
            title: perusahaan,
            messageTop: kopTeks,
            messageBottom: kakiTeks,
            filename: berkas,
            exportOptions: opsiEkspor,
            customize: function (xlsx) {
                var sheet = xlsx.xl.worksheets['sheet1.xml'];
                // Judul perusahaan (baris 1) ditebalkan & diperbesar.
                var baris1 = sheet.querySelector('row[r="1"] c');
                if (baris1) { baris1.setAttribute('s', '2'); }
            }
        },
        {
            extend: 'pdf',
            text: 'PDF',
            title: perusahaan,
            messageTop: kopTeks,
            messageBottom: kakiTeks,
            filename: berkas,
            orientation: 'landscape',
            pageSize: 'A4',
            exportOptions: opsiEkspor,
            customize: function (doc) {
                doc.styles.title = { fontSize: 16, bold: true, color: '#0a3d52', alignment: 'center' };
                doc.styles.message = { fontSize: 10, color: '#334155', alignment: 'center' };
                // Kepala tabel biru-teal mengikuti tema aplikasi.
                var tabel = null;
                for (var i = 0; i < doc.content.length; i++) {
                    if (doc.content[i].table) { tabel = doc.content[i]; break; }
                }
                if (tabel && tabel.table.body.length) {
                    tabel.table.body[0].forEach(function (sel) {
                        sel.fillColor = '#0e7490';
                        sel.color = '#ffffff';
                        sel.bold = true;
                    });
                    tabel.layout = {
                        hLineColor: function () { return '#dbe7ee'; },
                        vLineColor: function () { return '#dbe7ee'; }
                    };
                }
                doc.footer = function (halaman, total) {
                    return {
                        text: perusahaan + ' — halaman ' + halaman + ' dari ' + total,
                        alignment: 'center', fontSize: 8, color: '#64748b', margin: [0, 8, 0, 0]
                    };
                };
            }
        },
        {
            extend: 'print',
            text: 'Cetak',
            title: perusahaan,
            messageTop: kopTeks,
            messageBottom: kakiTeks,
            exportOptions: opsiEkspor,
            customize: function (win) {
                var doc = win.document;
                var gaya = doc.createElement('style');
                gaya.textContent =
                    'body{font-family:Arial,sans-serif;color:#1e293b}' +
                    'h1{font-size:18px;text-align:center;color:#0a3d52;margin-bottom:2px}' +
                    'div{text-align:center;color:#334155;font-size:12px;white-space:pre-line}' +
                    'table{border-collapse:collapse;width:100%;font-size:11px;margin-top:12px}' +
                    'th{background:#0e7490!important;color:#fff!important;padding:6px;text-align:left}' +
                    'td{padding:5px 6px;border-bottom:1px solid #dbe7ee}';
                doc.head.appendChild(gaya);
            }
        },
        { extend: 'colvis', text: 'Kolom' }
    ];
};

// Bahasa Indonesia untuk DataTables (tanpa file bahasa eksternal).
window.bahasaDataTable = {
    search: 'Cari:',
    lengthMenu: 'Tampilkan _MENU_ data',
    info: 'Menampilkan _START_–_END_ dari _TOTAL_ data',
    infoEmpty: 'Tidak ada data',
    infoFiltered: '(disaring dari _MAX_ data)',
    zeroRecords: 'Data tidak ditemukan',
    emptyTable: 'Belum ada data',
    paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
};

/* ============================================================
   DataTables server-side: konfigurasi ajax POST + token CSRF.
   Halaman mengisi window.csrfAbsensi = {name, hash} sebelum init.
   Token diperbarui dari balasan server (aman bila csrf_regenerate
   suatu saat diaktifkan). extraFn(d) menambah filter halaman
   (bulan/tahun/status) ke setiap permintaan.
   ============================================================ */
window.ajaxDataTableServer = function (url, extraFn) {
    return {
        url: url,
        type: 'POST',
        data: function (d) {
            if (window.csrfAbsensi) { d[window.csrfAbsensi.name] = window.csrfAbsensi.hash; }
            if (extraFn) { extraFn(d); }
        },
        dataSrc: function (json) {
            if (json && json.csrfHash && window.csrfAbsensi) {
                window.csrfAbsensi.hash = json.csrfHash;
            }
            return (json && json.data) || [];
        }
    };
};

/* Tombol export untuk tabel server-side. Berbeda dengan tombol biasa
   yang hanya melihat baris sehalaman, tombol ini meminta SEMUA baris
   sesuai filter halaman + kata pencarian + urutan saat ini ke endpoint
   export server, lalu mengekspornya memakai kop laporan yang sama
   (tombolExportLaporan) lewat tabel sementara.
   cfg: sama seperti tombolExportLaporan.
   sumber: { url, extraFn(d), kolomTabel: [index kolom tabel utama yang
   diekspor, berurutan sama dengan kolom balasan server] }.
   Kolom yang disembunyikan lewat tombol Kolom tidak ikut diekspor. */
window.tombolExportServer = function (cfg, sumber) {
    var jenis = [
        { extend: 'copy', text: 'Salin' },
        { extend: 'excel', text: 'Excel' },
        { extend: 'pdf', text: 'PDF' },
        { extend: 'print', text: 'Cetak' }
    ];
    var tombol = jenis.map(function (j, idx) {
        return {
            text: j.text,
            action: function (e, dt) {
                var urutan = dt.order();
                var data = {
                    search: { value: dt.search() },
                    order: urutan.length ? [{ column: urutan[0][0], dir: urutan[0][1] }] : []
                };
                if (window.csrfAbsensi) { data[window.csrfAbsensi.name] = window.csrfAbsensi.hash; }
                if (sumber.extraFn) { sumber.extraFn(data); }
                $.ajax({
                    url: sumber.url,
                    type: 'POST',
                    data: data,
                    dataType: 'json'
                }).done(function (json) {
                    if (json.csrfHash && window.csrfAbsensi) {
                        window.csrfAbsensi.hash = json.csrfHash;
                    }
                    // Kolom ekspor yang sedang terlihat di tabel utama.
                    var terlihat = [];
                    (sumber.kolomTabel || []).forEach(function (kolomUtama, i) {
                        if (dt.column(kolomUtama).visible()) { terlihat.push(i); }
                    });
                    if (!terlihat.length) { terlihat = ':visible'; }
                    var cfgExport = $.extend({}, cfg, {
                        kolom: terlihat,
                        ringkasan: json.ringkasan || cfg.ringkasan
                    });
                    var $tabel = $('<table style="display:none"></table>');
                    var $thead = $('<thead></thead>');
                    var $tr = $('<tr></tr>');
                    (json.headers || []).forEach(function (h) {
                        $tr.append($('<th></th>').text(h));
                    });
                    $thead.append($tr);
                    $tabel.append($thead);
                    var $tbody = $('<tbody></tbody>');
                    (json.rows || []).forEach(function (baris) {
                        var $r = $('<tr></tr>');
                        baris.forEach(function (sel) {
                            $r.append($('<td></td>').text(sel === null || sel === undefined ? '' : String(sel)));
                        });
                        $tbody.append($r);
                    });
                    $tabel.append($tbody);
                    $('body').append($tabel);
                    var dtSementara = $tabel.DataTable({
                        dom: 'B',
                        paging: false,
                        searching: false,
                        ordering: false,
                        info: false,
                        buttons: window.tombolExportLaporan(cfgExport)
                    });
                    dtSementara.button(idx).trigger();
                    setTimeout(function () {
                        dtSementara.destroy();
                        $tabel.remove();
                    }, 500);
                }).fail(function () {
                    if (window.Swal) {
                        Swal.fire('Gagal', 'Export gagal dimuat dari server. Coba lagi.', 'error');
                    } else {
                        alert('Export gagal dimuat dari server. Coba lagi.');
                    }
                });
            }
        };
    });
    tombol.push({ extend: 'colvis', text: 'Kolom' });
    return tombol;
};
