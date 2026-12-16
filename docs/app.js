// PanitiaKu v2 - interaksi JavaScript
// 1 Event handling  2 DOM manipulation  3 Style & animation  4 Form validation  5 AJAX
document.addEventListener('DOMContentLoaded', function () {
    var base = document.body.dataset.base || '';

    // ---- Event handling: menu mobile ----
    var toggle = document.getElementById('navToggle');
    var nav = document.getElementById('mainNav');
    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            var buka = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', buka ? 'true' : 'false');
        });
    }

    // ---- Style & animation: muncul saat di-scroll ----
    var items = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) { en.target.classList.add('show'); io.unobserve(en.target); }
            });
        }, { threshold: 0.12 });
        items.forEach(function (el) { io.observe(el); });
    } else {
        items.forEach(function (el) { el.classList.add('show'); });
    }

    // ---- Style & animation: angka berhitung ----
    function hitungNaik(el, target) {
        var mulai = performance.now(), durasi = 900;
        function langkah(now) {
            var p = Math.min((now - mulai) / durasi, 1);
            el.textContent = Math.round(target * p);
            if (p < 1) requestAnimationFrame(langkah);
        }
        requestAnimationFrame(langkah);
    }
    document.querySelectorAll('[data-stat]').forEach(function (el) {
        hitungNaik(el, parseInt(el.textContent, 10) || 0);
    });

    // ---- AJAX: statistik langsung di beranda (diperbarui tiap 20 detik, hanya pada mode PHP) ----
    var statEls = document.querySelectorAll('[data-stat]');
    if (statEls.length && !document.body.dataset.staticDemo) {
        var muat = function () {
            fetch(base + '/api/stats.php')
                .then(function (r) { return r.json(); })
                .then(function (j) {
                    statEls.forEach(function (el) {
                        var v = j[el.dataset.stat];
                        if (v !== undefined && String(v) !== el.textContent) { el.textContent = v; }
                    });
                    var s = document.getElementById('statusLive');
                    if (s && j.status_label) { s.textContent = j.status_label; }
                })
                .catch(function () { /* abaikan jika gagal */ });
        };
        setInterval(muat, 20000);
    }

    // ---- DOM manipulation + event handling: FAQ accordion ----
    document.querySelectorAll('.faq-q').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var item = btn.parentElement;
            var buka = item.classList.toggle('open');
            btn.setAttribute('aria-expanded', buka ? 'true' : 'false');
        });
    });

    // ---- Form validation (sisi klien) ----
    function tampilError(field, pesan) {
        var box = field.parentElement;
        var s = box.querySelector('.error-msg');
        if (!s) { s = document.createElement('small'); s.className = 'error-msg'; box.appendChild(s); }
        s.textContent = pesan;
        field.classList.toggle('invalid', pesan !== '');
    }
    function cek(field) {
        if (field.type === 'hidden' || field.type === 'submit' || field.disabled) { return true; }
        var pesan = '';
        if (!field.checkValidity()) { pesan = field.dataset.pesan || field.validationMessage; }
        tampilError(field, pesan);
        return pesan === '';
    }
    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        form.setAttribute('novalidate', '');
        var fields = form.querySelectorAll('input, select, textarea');
        fields.forEach(function (f) { f.addEventListener('blur', function () { cek(f); }); });
        form.addEventListener('submit', function (e) {
            if (e.submitter && e.submitter.hasAttribute('formnovalidate')) { return; }
            var ok = true;
            fields.forEach(function (f) { if (!cek(f)) { ok = false; } });
            if (!ok) {
                e.preventDefault();
                var pertama = form.querySelector('.invalid');
                if (pertama) { pertama.focus(); }
            }
        });
    });

    // ---- Konfirmasi sebelum aksi penting ----
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!window.confirm(el.dataset.confirm)) { e.preventDefault(); }
        });
    });

    // ---- AJAX: cek No. Identitas tersedia ----
    var noid = document.getElementById('no_identitas');
    var hint = document.getElementById('identitasHint');
    if (noid && hint) {
        var t1;
        noid.addEventListener('input', function () {
            clearTimeout(t1);
            var v = noid.value.trim();
            if (!/^[A-Za-z0-9-]{6,25}$/.test(v)) { hint.textContent = ''; return; }
            t1 = setTimeout(function () {
                fetch(base + '/api/cek_identitas.php?no_identitas=' + encodeURIComponent(v))
                    .then(function (r) { return r.json(); })
                    .then(function (j) {
                        hint.textContent = j.tersedia ? 'No. Identitas tersedia' : 'No. Identitas sudah terdaftar atas nama lain';
                        hint.className = 'hint ' + (j.tersedia ? 'ok' : 'bad');
                    })
                    .catch(function () { hint.textContent = ''; });
            }, 350);
        });
    }

    // ---- AJAX + DOM manipulation: pencarian & filter divisi panitia langsung ----
    var cari = document.getElementById('cariPanitia');
    var filterDiv = document.getElementById('filterDivisi');
    var tbody = document.getElementById('tbPanitia');
    if (cari && tbody) {
        var t2;
        var muatPanitia = function () {
            var q = encodeURIComponent(cari.value.trim());
            var div = filterDiv ? encodeURIComponent(filterDiv.value) : '';
            fetch(base + '/api/cari_panitia.php?q=' + q + '&divisi_id=' + div)
                .then(function (r) { return r.json(); })
                .then(function (j) {
                    tbody.replaceChildren();
                    if (!j.data.length) {
                        var tr = document.createElement('tr');
                        var td = document.createElement('td');
                        td.colSpan = 5;
                        td.textContent = 'Tidak ada panitia yang cocok.';
                        tr.appendChild(td);
                        tbody.appendChild(tr);
                        return;
                    }
                    j.data.forEach(function (p, i) {
                        var tr = document.createElement('tr');
                        [i + 1, p.nama, p.no_identitas, p.jabatan, p.nama_divisi].forEach(function (v) {
                            var td = document.createElement('td');
                            td.textContent = v;
                            tr.appendChild(td);
                        });
                        tbody.appendChild(tr);
                    });
                });
        };
        cari.addEventListener('input', function () { clearTimeout(t2); t2 = setTimeout(muatPanitia, 250); });
        if (filterDiv) { filterDiv.addEventListener('change', muatPanitia); }
    }

    // ---- Cetak / Ekspor PDF lewat dialog cetak browser ----
    document.querySelectorAll('[data-print]').forEach(function (el) {
        el.addEventListener('click', function () { window.print(); });
    });
    if (document.body.dataset.autoprint) { setTimeout(function () { window.print(); }, 400); }
});
