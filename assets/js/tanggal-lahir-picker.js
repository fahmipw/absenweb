// Date picker tanggal lahir format Indonesia (dd/mm/yyyy).
// Kalender memakai bootstrap-datetimepicker + moment locale "id" yang sudah ada di proyek.
// Ketik manual tetap bisa: angka saja, garis miring muncul otomatis.
(function () {
    var el = document.getElementById('tanggal_lahir');
    if (!el) return;

    // Mask ketik manual dd/mm/yyyy.
    el.addEventListener('input', function () {
        var d = el.value.replace(/\D/g, '').slice(0, 8);
        var out = d;
        if (d.length > 4) out = d.slice(0, 2) + '/' + d.slice(2, 4) + '/' + d.slice(4);
        else if (d.length > 2) out = d.slice(0, 2) + '/' + d.slice(2);
        el.value = out;
    });

    if (!window.jQuery || !jQuery.fn.datetimepicker || !window.moment) return;

    // Tombol kalender di kanan field.
    var wrap = document.createElement('div');
    wrap.className = 'input-group tanggal-lahir-group';
    el.parentNode.insertBefore(wrap, el);
    wrap.appendChild(el);
    var append = document.createElement('div');
    append.className = 'input-group-append';
    append.innerHTML = '<button type="button" class="btn btn-tanggal-lahir" aria-label="Buka kalender tanggal lahir" title="Pilih dari kalender"><i class="fas fa-calendar-alt"></i></button>';
    wrap.appendChild(append);

    var $el = jQuery(el);
    $el.datetimepicker({
        format: 'DD/MM/YYYY',
        locale: 'id',
        useCurrent: false,
        viewMode: 'days', // formal seperti kalender lain: mulai dari tanggal, klik judul bulan-tahun untuk pilih tahun
        minDate: moment('1900-01-01'),
        maxDate: moment().endOf('day'),
        allowInputToggle: true,
        keepInvalid: true, // tanggal ketik manual yang salah biar divalidasi server
        icons: {
            time: 'fas fa-clock',
            date: 'fas fa-calendar-alt',
            up: 'fas fa-chevron-up',
            down: 'fas fa-chevron-down',
            previous: 'fas fa-chevron-left',
            next: 'fas fa-chevron-right',
            today: 'fas fa-calendar-check',
            clear: 'fas fa-trash-alt',
            close: 'fas fa-times'
        },
        tooltips: {
            today: 'Hari ini',
            clear: 'Hapus pilihan',
            close: 'Tutup',
            selectMonth: 'Pilih bulan',
            prevMonth: 'Bulan sebelumnya',
            nextMonth: 'Bulan berikutnya',
            selectYear: 'Pilih tahun',
            prevYear: 'Tahun sebelumnya',
            nextYear: 'Tahun berikutnya',
            selectDecade: 'Pilih dekade',
            prevDecade: 'Dekade sebelumnya',
            nextDecade: 'Dekade berikutnya',
            prevCentury: 'Abad sebelumnya',
            nextCentury: 'Abad berikutnya'
        }
    });

    var picker = $el.data('DateTimePicker');
    // Field kosong: kalender dibuka di sekitar tahun kelahiran umum, bukan tahun ini.
    if (picker && !el.value) picker.viewDate(moment('1990-01-01'));
    $el.on('dp.hide', function () {
        if (picker && !el.value) picker.viewDate(moment('1990-01-01'));
    });

    append.querySelector('button').addEventListener('click', function () {
        if (picker) picker.toggle();
        el.focus();
    });
})();
