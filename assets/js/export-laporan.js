/* ============================================================
   ABSENSI QR+GPS — Export laporan informatif (khusus admin)
   Kop surat gaya surat resmi: logo sejajar di kiri nama perusahaan,
   teks rata tengah
   bertingkat (baris atas kecil, nama perusahaan BESAR tebal,
   alamat, email), garis tebal +
   tipis di bawah kop, lalu judul laporan, periode, tanggal cetak,
   keterangan filter aktif, ringkasan total.
   Footer: keterangan sumber dokumen.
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
    var alamat = cfg.alamat || '';
    var logo = cfg.logo || '';
    var filter = cfg.filter || [];
    if (typeof filter === 'string') { filter = filter ? [filter] : []; }

    // --- Susunan kop surat (gaya surat resmi) ---
    function barisDari(teks) {
        return String(teks || '').split(/\r?\n/).map(function (b) { return b.trim(); })
            .filter(function (b) { return b; });
    }
    var kopAtasBaris = barisDari(cfg.kopAtas);
    var alamatBaris = barisDari(alamat);
    var emailBaris = cfg.email ? 'Email : ' + cfg.email : '';
    var perusahaanKop = String(perusahaan).toUpperCase();

    // Keterangan di bawah garis kop: judul, periode, tanggal cetak,
    // filter aktif (termasuk nama karyawan), ringkasan.
    var infoBaris = [judul, 'Periode: ' + periode, 'Tanggal cetak: ' + tanggalCetak];
    filter.forEach(function (f) { if (f) { infoBaris.push(f); } });
    if (ringkasan) { infoBaris.push('Ringkasan: ' + ringkasan); }

    // Versi teks polos (Salin + judul pesan tombol bawaan).
    var kopBaris = kopAtasBaris.concat(alamatBaris);
    if (emailBaris) { kopBaris.push(emailBaris); }
    kopBaris = kopBaris.concat(infoBaris);
    var kopTeks = kopBaris.join('\n');
    var kopData = {
        kopAtasBaris: kopAtasBaris, perusahaanKop: perusahaanKop,
        alamatBaris: alamatBaris, emailBaris: emailBaris,
        infoBaris: infoBaris, judul: judul, filter: filter
    };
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
            // Excel dibuat sendiri (Buttons bawaan tidak bisa
            // menyematkan logo + kop rata tengah bergaris).
            text: 'Excel',
            action: function (e, dt) {
                window.buatExcelKop(dt, {
                    perusahaan: perusahaan, kopBaris: kopBaris, kakiTeks: kakiTeks,
                    berkas: berkas, kolom: kolom, logo: logo, filter: filter,
                    kop: kopData
                });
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
                // Kop surat resmi: logo sejajar di kiri nama perusahaan,
                // teks lain rata tengah
                // bertingkat, garis tebal + tipis, lalu info laporan.
                var idxJudul = -1, idxPesan = -1;
                for (var k = 0; k < doc.content.length; k++) {
                    if (doc.content[k].style === 'title') { idxJudul = k; }
                    if (doc.content[k].style === 'message' && idxPesan < 0) { idxPesan = k; }
                }
                if (idxJudul >= 0) {
                    var teksKop = [];
                    kopData.kopAtasBaris.forEach(function (b) {
                        teksKop.push({ text: b, fontSize: 11, alignment: 'center' });
                    });
                    var namaKop = { text: kopData.perusahaanKop, fontSize: 16, bold: true, alignment: 'center', margin: [0, 1, 0, 1] };
                    if (logo) {
                        // Satu baris: (logo) NAMA PERUSAHAAN, grupnya
                        // tetap di tengah halaman.
                        teksKop.push({
                            columns: [
                                { text: '', width: '*' },
                                { image: logo, width: 44, height: 44, fit: [44, 44] },
                                { text: kopData.perusahaanKop, fontSize: 16, bold: true, width: 'auto', margin: [8, 13, 0, 0] },
                                { text: '', width: '*' }
                            ],
                            columnGap: 0
                        });
                    } else {
                        teksKop.push(namaKop);
                    }
                    kopData.alamatBaris.forEach(function (b) {
                        teksKop.push({ text: b, fontSize: 10, alignment: 'center' });
                    });
                    if (kopData.emailBaris) { teksKop.push({ text: kopData.emailBaris, fontSize: 10, alignment: 'center' }); }
                    var blokKop = { stack: teksKop };
                    var garisKop = {
                        canvas: [
                            { type: 'line', x1: 0, y1: 0, x2: 762, y2: 0, lineWidth: 2.5, lineColor: '#000000' },
                            { type: 'line', x1: 0, y1: 3.5, x2: 762, y2: 3.5, lineWidth: 0.8, lineColor: '#000000' }
                        ],
                        margin: [0, 6, 0, 2]
                    };
                    var blokInfo = { stack: [], margin: [0, 4, 0, 8] };
                    kopData.infoBaris.forEach(function (b, i) {
                        var barisFilter = filter.indexOf(b) >= 0;
                        blokInfo.stack.push({
                            text: b, fontSize: i === 0 ? 12 : 10,
                            bold: i === 0 || barisFilter,
                            // Blok keterangan filter (Nama/Jabatan/dll)
                            // rata kiri; judul/periode/ringkasan tengah.
                            alignment: barisFilter ? 'left' : 'center',
                            color: '#1e293b'
                        });
                    });
                    var jmlGanti = (idxPesan > idxJudul) ? (idxPesan - idxJudul + 1) : 1;
                    doc.content.splice(idxJudul, jmlGanti, blokKop, garisKop, blokInfo);
                }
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
                    'body{font-family:Arial,sans-serif;color:#000}' +
                    '.kop-surat{text-align:center}' +
                    '.kop-nama-baris{display:flex;align-items:center;justify-content:center;gap:12px}' +
                    '.kop-nama-baris img{width:56px;height:56px;object-fit:contain}' +
                    '.kop-surat .kop-teks{text-align:center}' +
                    '.kop-atas{font-size:15px;line-height:1.25}' +
                    '.kop-perusahaan{font-size:22px;font-weight:800;line-height:1.2;margin:1px 0}' +
                    '.kop-alamat,.kop-email{font-size:13px;line-height:1.3}' +
                    '.kop-garis{border-top:3px solid #000;border-bottom:1px solid #000;height:2px;margin-top:8px}' +
                    '.info-laporan{text-align:center;margin:10px 0 4px}' +
                    '.info-laporan .info-judul{font-size:16px;font-weight:800}' +
                    '.info-laporan div{font-size:12.5px;line-height:1.45;color:#1e293b}' +
                    '.info-laporan .info-filter{font-weight:700;text-align:left}' +
                    'table{border-collapse:collapse;width:100%;font-size:11px;margin-top:12px}' +
                    'th{background:#0e7490!important;color:#fff!important;padding:6px;text-align:left}' +
                    'td{padding:5px 6px;border-bottom:1px solid #dbe7ee}';
                doc.head.appendChild(gaya);
                var h1 = doc.querySelector('h1');
                if (!h1) { return; }
                var pesan = h1.nextElementSibling;
                function el(tag, kelas, teks) {
                    var e = doc.createElement(tag);
                    if (kelas) { e.className = kelas; }
                    if (teks !== undefined) { e.textContent = teks; }
                    return e;
                }
                var kop = el('div', 'kop-surat');
                var teks = el('div', 'kop-teks');
                kopData.kopAtasBaris.forEach(function (b) { teks.appendChild(el('div', 'kop-atas', b)); });
                if (logo) {
                    // Satu baris: (logo) NAMA PERUSAHAAN.
                    var barisNama = el('div', 'kop-nama-baris');
                    var img = doc.createElement('img');
                    img.src = logo;
                    img.alt = 'Logo perusahaan';
                    barisNama.appendChild(img);
                    barisNama.appendChild(el('span', 'kop-perusahaan', kopData.perusahaanKop));
                    teks.appendChild(barisNama);
                } else {
                    teks.appendChild(el('div', 'kop-perusahaan', kopData.perusahaanKop));
                }
                kopData.alamatBaris.forEach(function (b) { teks.appendChild(el('div', 'kop-alamat', b)); });
                if (kopData.emailBaris) { teks.appendChild(el('div', 'kop-email', kopData.emailBaris)); }
                kop.appendChild(teks);
                var garis = el('div', 'kop-garis');
                var info = el('div', 'info-laporan');
                kopData.infoBaris.forEach(function (b, i) {
                    var kelas = i === 0 ? 'info-judul'
                        : (filter.indexOf(b) >= 0 ? 'info-filter' : '');
                    info.appendChild(el('div', kelas, b));
                });
                h1.parentNode.insertBefore(kop, h1);
                h1.parentNode.insertBefore(garis, h1);
                h1.parentNode.insertBefore(info, h1);
                h1.remove();
                if (pesan && pesan.tagName !== 'TABLE') { pesan.remove(); }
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
                    // Keterangan filter dari server (nama karyawan hasil
                    // pencarian/dropdown) menimpa keterangan statis halaman.
                    var filterExport = (json.filter && json.filter.length)
                        ? json.filter.slice() : (cfg.filter || []).slice();
                    if (dt.search()) {
                        // Filter lewat kotak pencarian (mis. nama karyawan)
                        // ikut dicatat di keterangan bawah kop.
                        filterExport.push('Pencarian: "' + dt.search() + '"');
                    }
                    var cfgExport = $.extend({}, cfg, {
                        kolom: terlihat,
                        filter: filterExport,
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

/* ============================================================
   Excel (.xlsx) berlogo kop surat.
   DataTables Buttons bawaan tidak bisa menyematkan gambar, jadi
   berkas dibuat sendiri dengan JSZip: logo sejajar di kiri nama perusahaan,
nama perusahaan + alamat + keterangan filter di bawahnya,
   lalu tabel. Hanya dipakai bila logo perusahaan terisi.
   ============================================================ */
window.buatExcelKop = function (dt, cfg) {
    function esc(t) {
        return String(t === null || t === undefined ? '' : t)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }
    function teksSel(v) {
        if (v === null || v === undefined) { return ''; }
        var d = document.createElement('div');
        d.innerHTML = String(v);
        return (d.textContent || '').trim();
    }
    function hurufKolom(i) {
        var h = '';
        i += 1;
        while (i > 0) { var m = (i - 1) % 26; h = String.fromCharCode(65 + m) + h; i = Math.floor((i - 1) / 26); }
        return h;
    }

    var idxKolom = dt.columns(cfg.kolom).indexes().toArray();
    var headers = idxKolom.map(function (i) { return teksSel(dt.column(i).header().innerHTML); });
    var rows = [];
    dt.rows({ search: 'applied' }).every(function () {
        var data = this.data();
        rows.push(idxKolom.map(function (i) { return teksSel(data[i]); }));
    });
    var jmlKolom = Math.max(headers.length, 4);
    var kolomTerakhir = hurufKolom(jmlKolom - 1);

    // Baris kop surat resmi: logo sejajar di kiri nama perusahaan,
    // teks rata tengah (merge semua kolom),
    // garis ganda (tebal+tipis = border double)
    // di bawah kop, lalu info laporan rata tengah, tabel, kaki.
    var kop = cfg.kop || {};
    var barisXml = [];
    var merge = [];
    function barisKop(r, teks, style) {
        merge.push('A' + r + ':' + kolomTerakhir + r);
        return '<row r="' + r + '"><c r="A' + r + '" t="inlineStr" s="' + style + '">' +
            '<is><t xml:space="preserve">' + esc(teks) + '</t></is></c></row>';
    }
    var cocokLogo = /^data:image\/(png|jpeg|gif);base64,(.+)$/.exec(cfg.logo || '');
    var r = 1;
    (kop.kopAtasBaris || []).forEach(function (b) { barisXml.push(barisKop(r++, b, 5)); });
    var rNama = r;
    var xmlNama = barisKop(r++, kop.perusahaanKop || cfg.perusahaan, 1);
    if (cocokLogo) {
        // Baris nama lebih tinggi agar logo sejajar di kirinya muat.
        xmlNama = xmlNama.replace('<row r="' + rNama + '">',
            '<row r="' + rNama + '" ht="42" customHeight="1">');
    }
    barisXml.push(xmlNama);
    (kop.alamatBaris || []).forEach(function (b) { barisXml.push(barisKop(r++, b, 2)); });
    if (kop.emailBaris) { barisXml.push(barisKop(r++, kop.emailBaris, 2)); }
    // Baris terakhir kop diberi garis bawah ganda (tebal+tipis).
    barisXml[barisXml.length - 1] = barisXml[barisXml.length - 1]
        .replace(/s="\d+"/, 's="6"');
    (kop.infoBaris || cfg.kopBaris || []).forEach(function (teks, i) {
        // Baris filter (Nama/Jabatan/dll) rata kiri (style 9).
        var style = i === 0 ? 8 : ((cfg.filter && cfg.filter.indexOf(teks) >= 0) ? 9 : 2);
        barisXml.push(barisKop(r++, teks, style));
    });
    r++; // baris kosong pemisah info dan tabel
    var rHeader = r;
    barisXml.push('<row r="' + r + '">' + headers.map(function (h, i) {
        return '<c r="' + hurufKolom(i) + r + '" t="inlineStr" s="3"><is><t xml:space="preserve">' + esc(h) + '</t></is></c>';
    }).join('') + '</row>');
    r++;
    rows.forEach(function (row) {
        barisXml.push('<row r="' + r + '">' + row.map(function (v, i) {
            var ref = hurufKolom(i) + r;
            if (/^-?\d+(\.\d+)?$/.test(v)) { return '<c r="' + ref + '"><v>' + v + '</v></c>'; }
            return '<c r="' + ref + '" t="inlineStr"><is><t xml:space="preserve">' + esc(v) + '</t></is></c>';
        }).join('') + '</row>');
        r++;
    });
    r++;
    barisXml.push(barisKop(r, cfg.kakiTeks, 2));

    // Lebar kolom mengikuti isi terpanjang (dibatasi).
    var lebar = headers.map(function (h, i) {
        var maks = h.length;
        rows.forEach(function (row) { maks = Math.max(maks, String(row[i] || '').length); });
        return Math.min(42, Math.max(10, maks + 2));
    });
    // Posisi logo: sejajar di kiri nama perusahaan yang rata tengah.
    // Lebar teks nama diperkirakan dari jumlah huruf (font 16 tebal).
    var lebarPx = lebar.map(function (w) { return w * 7 + 5; });
    var totalPx = lebarPx.reduce(function (a, b) { return a + b; }, 0);
    var lebarNamaPx = String(kop.perusahaanKop || cfg.perusahaan || '').length * 12;
    var mulaiLogoPx = Math.max(0, Math.round(totalPx / 2 - lebarNamaPx / 2 - 56 - 10));
    var kolomLogo = 0, sisaLogoPx = mulaiLogoPx;
    while (kolomLogo < lebarPx.length - 1 && sisaLogoPx >= lebarPx[kolomLogo]) {
        sisaLogoPx -= lebarPx[kolomLogo];
        kolomLogo++;
    }
    var colsXml = '<cols>' + lebar.map(function (w, i) {
        return '<col min="' + (i + 1) + '" max="' + (i + 1) + '" width="' + w + '" customWidth="1"/>';
    }).join('') + '</cols>';

    var cocok = cocokLogo;
    if (!window.JSZip) { return; }
    var ext = cocok ? (cocok[1] === 'jpeg' ? 'jpg' : cocok[1]) : '';
    var mime = cocok ? 'image/' + cocok[1] : '';

    var sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
        '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" ' +
        'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' +
        '<sheetViews><sheetView workbookViewId="0"/></sheetViews>' +
        '<sheetFormatPr defaultRowHeight="15"/>' + colsXml +
        '<sheetData>' + barisXml.join('') + '</sheetData>' +
        '<mergeCells count="' + merge.length + '">' +
        merge.map(function (m) { return '<mergeCell ref="' + m + '"/>'; }).join('') +
        '</mergeCells>' + (cocok ? '<drawing r:id="rId1"/>' : '') + '</worksheet>';

    var stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
        '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' +
        '<fonts count="5">' +
        '<font><sz val="11"/><name val="Calibri"/></font>' +
        '<font><b/><sz val="16"/><color rgb="FF0A3D52"/><name val="Calibri"/></font>' +
        '<font><sz val="10"/><color rgb="FF334155"/><name val="Calibri"/></font>' +
        '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>' +
        '<font><b/><sz val="10"/><color rgb="FF0A3D52"/><name val="Calibri"/></font>' +
        '</fonts>' +
        '<fills count="3"><fill><patternFill patternType="none"/></fill>' +
        '<fill><patternFill patternType="gray125"/></fill>' +
        '<fill><patternFill patternType="solid"><fgColor rgb="FF0E7490"/><bgColor rgb="FF0E7490"/></patternFill></fill></fills>' +
        '<borders count="2"><border/>' +
        '<border><bottom style="double"><color rgb="FF000000"/></bottom></border></borders>' +
        '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>' +
        '<cellXfs count="10">' +
        '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' +
        '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center"/></xf>' +
        '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center"/></xf>' +
        '<xf numFmtId="0" fontId="3" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>' +
        '<xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center"/></xf>' +
        '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center"/></xf>' +
        '<xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>' +
        '<xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>' +
        '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center"/></xf>' +
        '<xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left"/></xf>' +
        '</cellXfs>' +
        '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>' +
        '</styleSheet>';

    var drawingXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
        '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" ' +
        'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" ' +
        'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' +
        '<xdr:oneCellAnchor><xdr:from><xdr:col>' + kolomLogo + '</xdr:col><xdr:colOff>' + (sisaLogoPx * 9525) + '</xdr:colOff>' +
        '<xdr:row>' + (rNama - 1) + '</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:from>' +
        '<xdr:ext cx="' + (56 * 9525) + '" cy="' + (56 * 9525) + '"/>' +
        '<xdr:pic><xdr:nvPicPr><xdr:cNvPr id="1" name="Logo Perusahaan"/>' +
        '<xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr></xdr:nvPicPr>' +
        '<xdr:blipFill><a:blip r:embed="rId1"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill>' +
        '<xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' + (56 * 9525) + '" cy="' + (56 * 9525) + '"/></a:xfrm>' +
        '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr></xdr:pic>' +
        '<xdr:clientData/></xdr:oneCellAnchor></xdr:wsDr>';

    var zip = new window.JSZip();
    zip.file('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
        '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' +
        '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' +
        '<Default Extension="xml" ContentType="application/xml"/>' +
        (cocok ? '<Default Extension="' + ext + '" ContentType="' + mime + '"/>' : '') +
        '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' +
        '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' +
        '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' +
        (cocok ? '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>' : '') +
        '</Types>');
    zip.file('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
        '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' +
        '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' +
        '</Relationships>');
    zip.file('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
        '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" ' +
        'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' +
        '<sheets><sheet name="Laporan" sheetId="1" r:id="rId1"/></sheets></workbook>');
    zip.file('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
        '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' +
        '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>' +
        '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>' +
        '</Relationships>');
    zip.file('xl/worksheets/sheet1.xml', sheetXml);
    if (cocok) {
        zip.file('xl/worksheets/_rels/sheet1.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' +
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/>' +
            '</Relationships>');
    }
    zip.file('xl/styles.xml', stylesXml);
    if (cocok) {
        zip.file('xl/drawings/drawing1.xml', drawingXml);
        zip.file('xl/drawings/_rels/drawing1.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' +
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/logo.' + ext + '"/>' +
            '</Relationships>');
        zip.file('xl/media/logo.' + ext, cocok[2], { base64: true });
    }

    zip.generateAsync({ type: 'blob' }).then(function (blob) {
        var nama = (cfg.berkas || 'laporan-absensi') + '.xlsx';
        if (window.saveAs) { window.saveAs(blob, nama); return; }
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = nama;
        document.body.appendChild(a);
        a.click();
        setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
    });
};
