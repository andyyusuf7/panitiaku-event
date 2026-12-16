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

    // ---- Tombol mata: tampilkan atau sembunyikan password ----
    var IKON_MATA = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
    var IKON_MATA_CORET = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';
    document.querySelectorAll('input[type=password]').forEach(function (inp) {
        var wrap = document.createElement('span');
        wrap.className = 'pw-wrap';
        inp.parentNode.insertBefore(wrap, inp);
        wrap.appendChild(inp);
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'pw-toggle';
        btn.setAttribute('aria-label', 'Tampilkan password');
        btn.setAttribute('aria-pressed', 'false');
        btn.innerHTML = IKON_MATA;
        btn.addEventListener('click', function () {
            var tampil = inp.type === 'password';
            inp.type = tampil ? 'text' : 'password';
            btn.setAttribute('aria-pressed', tampil ? 'true' : 'false');
            btn.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
            btn.innerHTML = tampil ? IKON_MATA_CORET : IKON_MATA;
        });
        wrap.appendChild(btn);
    });

    // ---- Form validation (sisi klien) ----
    function tampilError(field, pesan) {
        var box = field.parentElement;
        if (box.classList.contains('pw-wrap')) { box = box.parentElement; }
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

    // ---- AJAX + DOM manipulation: cari, filter, dan urutkan panitia langsung ----
    var cari = document.getElementById('cariPanitia');
    var tbody = document.getElementById('tbPanitia');
    if (cari && tbody) {
        var ids = { divisi_id: 'filterDivisi', kategori: 'filterKategori', tahun: 'filterTahun', urut: 'urutPanitia' };
        var csv = document.getElementById('unduhCsv');
        var jumlah = document.getElementById('jumlahPanitia');
        var t2;
        var susunQuery = function () {
            var p = new URLSearchParams();
            if (cari.value.trim() !== '') { p.set('q', cari.value.trim()); }
            Object.keys(ids).forEach(function (k) {
                var el = document.getElementById(ids[k]);
                if (el && el.value !== '') { p.set(k, el.value); }
            });
            return p.toString();
        };
        var muatPanitia = function () {
            var qs = susunQuery();
            if (csv) { csv.href = base + '/panitia/daftar.php?' + (qs ? qs + '&' : '') + 'csv=1'; }
            fetch(base + '/api/cari_panitia.php?' + qs)
                .then(function (r) { return r.json(); })
                .then(function (j) {
                    tbody.replaceChildren();
                    if (jumlah) { jumlah.textContent = j.data.length + ' panitia'; }
                    if (!j.data.length) {
                        var tr = document.createElement('tr');
                        var td = document.createElement('td');
                        td.colSpan = 8;
                        td.textContent = 'Tidak ada panitia yang cocok.';
                        tr.appendChild(td);
                        tbody.appendChild(tr);
                        return;
                    }
                    j.data.forEach(function (p, i) {
                        var tr = document.createElement('tr');
                        [i + 1, p.nama, p.no_identitas, p.jabatan, p.nama_divisi, p.kategori, p.asal, p.bergabung].forEach(function (v) {
                            var td = document.createElement('td');
                            td.textContent = v;
                            tr.appendChild(td);
                        });
                        tbody.appendChild(tr);
                    });
                });
        };
        cari.addEventListener('input', function () { clearTimeout(t2); t2 = setTimeout(muatPanitia, 250); });
        Object.keys(ids).forEach(function (k) {
            var el = document.getElementById(ids[k]);
            if (el) { el.addEventListener('change', muatPanitia); }
        });
        document.getElementById('formPanitia').addEventListener('submit', function (e) { e.preventDefault(); muatPanitia(); });
    }

    // ---- Grafik batang bertumpuk dengan JavaScript murni (tanpa library) ----
    document.querySelectorAll('[data-chart]').forEach(function (el) {
        var cfg;
        try { cfg = JSON.parse(el.dataset.chart); } catch (err) { return; }
        var total = cfg.labels.map(function (_, i) {
            return cfg.series.reduce(function (s, sr) { return s + (sr.nilai[i] || 0); }, 0);
        });
        var maks = Math.max.apply(null, total.concat([1]));
        var legend = document.createElement('div');
        legend.className = 'chart-legend';
        cfg.series.forEach(function (sr) {
            var item = document.createElement('span');
            var dot = document.createElement('i');
            dot.style.background = sr.warna;
            item.appendChild(dot);
            item.appendChild(document.createTextNode(sr.nama));
            legend.appendChild(item);
        });
        el.appendChild(legend);
        var tunda = [];
        cfg.labels.forEach(function (label, i) {
            var row = document.createElement('div');
            row.className = 'chart-row';
            var lb = document.createElement('span');
            lb.className = 'chart-label';
            lb.textContent = label;
            lb.title = label;
            var track = document.createElement('div');
            track.className = 'chart-track';
            cfg.series.forEach(function (sr) {
                var v = sr.nilai[i] || 0;
                if (v <= 0) { return; }
                var seg = document.createElement('span');
                seg.className = 'chart-seg';
                seg.style.background = sr.warna;
                seg.style.color = sr.teks || '#fff';
                seg.style.width = '0';
                seg.title = sr.nama + ': ' + v;
                seg.textContent = v;
                track.appendChild(seg);
                tunda.push([seg, (v / maks * 100) + '%']);
            });
            var tot = document.createElement('span');
            tot.className = 'chart-total';
            tot.textContent = total[i];
            row.appendChild(lb);
            row.appendChild(track);
            row.appendChild(tot);
            el.appendChild(row);
        });
        setTimeout(function () { tunda.forEach(function (t) { t[0].style.width = t[1]; }); }, 40);
    });

    // ---- Pratinjau gambar sebelum diunggah ----
    document.querySelectorAll('input[type=file][data-preview]').forEach(function (inp) {
        inp.addEventListener('change', function () {
            var img = document.getElementById(inp.dataset.preview);
            if (!img) { return; }
            var f = inp.files && inp.files[0];
            if (f) { img.src = URL.createObjectURL(f); img.hidden = false; } else { img.hidden = true; }
        });
    });

    // ---- Cetak / Ekspor PDF lewat dialog cetak browser ----
    document.querySelectorAll('[data-print]').forEach(function (el) {
        el.addEventListener('click', function () { window.print(); });
    });
    if (document.body.dataset.autoprint) { setTimeout(function () { window.print(); }, 400); }
});
