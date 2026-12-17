// Kalender tanggal Indonesia (semua field tanggal): tampilan meniru kalender bawaan browser
// (popup putih, "December 2026 ▾", panah atas/bawah, Su–Sa, Clear | Today),
// tapi format field tetap Indonesia dd/mm/yyyy dan ketik manual tetap bisa.
(function () {
  function init(el) {
    if (!el || el.dataset.kalenderSiap) return;
    el.dataset.kalenderSiap = '1';
    var maksHariIni = el.id === 'tanggal_lahir';

    // Mask ketik manual dd/mm/yyyy.
    el.addEventListener('input', function () {
        var d = el.value.replace(/\D/g, '').slice(0, 8);
        var out = d;
        if (d.length > 4) out = d.slice(0, 2) + '/' + d.slice(2, 4) + '/' + d.slice(4);
        else if (d.length > 2) out = d.slice(0, 2) + '/' + d.slice(2);
        el.value = out;
    });

    var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December'];
    var DAYS = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
    var today = new Date(); today.setHours(0, 0, 0, 0);
    var view = new Date(today.getFullYear(), today.getMonth(), 1);
    var choosing = false; // panel pilih bulan/tahun terbuka

    function parseValue() {
        var m = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(el.value || '');
        if (!m) return null;
        var d = new Date(+m[3], +m[2] - 1, +m[1]);
        return (d.getDate() === +m[1] && d.getMonth() === +m[2] - 1) ? d : null;
    }
    function fmt(d) {
        function p(n) { return (n < 10 ? '0' : '') + n; }
        return p(d.getDate()) + '/' + p(d.getMonth() + 1) + '/' + d.getFullYear();
    }

    // Field + ikon kalender polos di kanan, seperti field tanggal bawaan.
    var wrap = document.createElement('div');
    wrap.className = 'input-group tanggal-lahir-group';
    el.parentNode.insertBefore(wrap, el);
    wrap.appendChild(el);
    var append = document.createElement('div');
    append.className = 'input-group-append';
    append.innerHTML = '<button type="button" class="btn btn-tanggal-lahir" aria-label="Buka kalender tanggal lahir" title="Pilih dari kalender"><i class="far fa-calendar"></i></button>';
    wrap.appendChild(append);

    var pop = document.createElement('div');
    pop.className = 'kalender-native';
    pop.style.display = 'none';
    document.body.appendChild(pop);
    pop.addEventListener('click', function (e) { e.stopPropagation(); });

    function render() {
        var selected = parseValue();
        var y = view.getFullYear(), mo = view.getMonth();
        var first = new Date(y, mo, 1);
        var start = new Date(y, mo, 1 - first.getDay());
        var html = '<div class="kn-head">'
            + '<button type="button" class="kn-title">' + MONTHS[mo] + ' ' + y
            + ' <span class="kn-caret">&#9662;</span></button>'
            + '<span class="kn-nav">'
            + '<button type="button" class="kn-prev" aria-label="Bulan sebelumnya">&#8593;</button>'
            + '<button type="button" class="kn-next" aria-label="Bulan berikutnya">&#8595;</button>'
            + '</span></div>';

        if (choosing) {
            html += '<div class="kn-choose"><select class="kn-month">';
            for (var i = 0; i < 12; i++) {
                html += '<option value="' + i + '"' + (i === mo ? ' selected' : '') + '>' + MONTHS[i] + '</option>';
            }
            html += '</select><select class="kn-year">';
            for (var yy = today.getFullYear() + 10; yy >= 1900; yy--) {
                html += '<option value="' + yy + '"' + (yy === y ? ' selected' : '') + '>' + yy + '</option>';
            }
            html += '</select></div>';
        }

        html += '<table class="kn-grid"><thead><tr>';
        DAYS.forEach(function (d) { html += '<th>' + d + '</th>'; });
        html += '</tr></thead><tbody>';
        for (var r = 0; r < 6; r++) {
            html += '<tr>';
            for (var c = 0; c < 7; c++) {
                var d = new Date(start.getFullYear(), start.getMonth(), start.getDate() + r * 7 + c);
                var cls = 'kn-day';
                if (d.getMonth() !== mo) cls += ' kn-other';
                if (selected && d.getTime() === selected.getTime()) cls += ' kn-selected';
                if (maksHariIni && d > today) cls += ' kn-disabled';
                html += '<td><button type="button" class="' + cls + '" data-y="' + d.getFullYear()
                    + '" data-m="' + d.getMonth() + '" data-d="' + d.getDate() + '"'
                    + (maksHariIni && d > today ? ' disabled' : '') + '>' + d.getDate() + '</button></td>';
            }
            html += '</tr>';
        }
        html += '</tbody></table>'
            + '<div class="kn-foot"><button type="button" class="kn-clear">Clear</button>'
            + '<button type="button" class="kn-today">Today</button></div>';
        pop.innerHTML = html;

        pop.querySelector('.kn-title').addEventListener('click', function () {
            choosing = !choosing; render(); position();
        });
        pop.querySelector('.kn-prev').addEventListener('click', function () {
            view = new Date(y, mo - 1, 1); render();
        });
        pop.querySelector('.kn-next').addEventListener('click', function () {
            view = new Date(y, mo + 1, 1); render();
        });
        var selM = pop.querySelector('.kn-month'), selY = pop.querySelector('.kn-year');
        if (selM) selM.addEventListener('change', function () {
            view = new Date(view.getFullYear(), +selM.value, 1); render(); position();
        });
        if (selY) selY.addEventListener('change', function () {
            view = new Date(+selY.value, view.getMonth(), 1); choosing = false; render(); position();
        });
        Array.prototype.forEach.call(pop.querySelectorAll('.kn-day'), function (b) {
            b.addEventListener('click', function () {
                el.value = fmt(new Date(+b.dataset.y, +b.dataset.m, +b.dataset.d));
                close(); el.focus();
            });
        });
        pop.querySelector('.kn-clear').addEventListener('click', function () {
            el.value = ''; close(); el.focus();
        });
        pop.querySelector('.kn-today').addEventListener('click', function () {
            el.value = fmt(today); close(); el.focus();
        });
    }

    function position() {
        var r = wrap.getBoundingClientRect();
        pop.style.left = Math.max(8, Math.min(r.left + window.scrollX,
            window.scrollX + document.documentElement.clientWidth - pop.offsetWidth - 8)) + 'px';
        var below = r.bottom + window.scrollY + 4;
        if (r.bottom + pop.offsetHeight + 8 > window.innerHeight && r.top > pop.offsetHeight) {
            pop.style.top = (r.top + window.scrollY - pop.offsetHeight - 4) + 'px';
        } else {
            pop.style.top = below + 'px';
        }
    }
    function open() {
        var sel = parseValue();
        view = sel ? new Date(sel.getFullYear(), sel.getMonth(), 1)
            : new Date(today.getFullYear(), today.getMonth(), 1);
        choosing = false;
        render();
        pop.style.display = 'block';
        position();
    }
    function close() { pop.style.display = 'none'; }
    function toggle() { pop.style.display === 'none' ? open() : close(); }

    append.querySelector('button').addEventListener('click', function (e) {
        e.stopPropagation(); toggle();
    });
    el.addEventListener('click', function () { if (pop.style.display === 'none') open(); });
    document.addEventListener('click', function (e) {
        if (pop.style.display !== 'none' && !pop.contains(e.target) && !wrap.contains(e.target)) close();
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    window.addEventListener('resize', function () { if (pop.style.display !== 'none') position(); });
  }
  // Semua field tanggal: Tanggal Lahir + data-kalender (hari libur, izin,
  // jadwal, lembur, tukar shift) memakai kalender yang sama.
  Array.prototype.forEach.call(
    document.querySelectorAll('#tanggal_lahir, input[data-kalender]'), init);
})();
