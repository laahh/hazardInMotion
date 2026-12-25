{{-- Halaman tabel, tab daftar perusahaan, filter tabel jadwal, kotak cari navbar. --}}
<script>
(function () {
    'use strict';

    // Kontrol halaman bersama; mengembalikan nomor halaman yang sudah dijepit.
    window.rovHalaman = function (el, total, halaman, per, pilih) {
        var maks = Math.max(1, Math.ceil(total / per));
        halaman = Math.min(maks, Math.max(1, halaman));
        if (!el) { return halaman; }
        el.className = 'rov-halaman' + (total === 0 ? ' d-none' : '');
        el.innerHTML = '<span>' + ((halaman - 1) * per + 1) + '–' + Math.min(total, halaman * per) + ' dari ' + total + ' perusahaan</span>'
            + '<span><button type="button" data-h="-1"' + (halaman <= 1 ? ' disabled' : '') + '>Sebelumnya</button>'
            + '<button type="button" data-h="1"' + (halaman >= maks ? ' disabled' : '') + '>Berikutnya</button></span>';
        el.querySelectorAll('[data-h]').forEach(function (b) {
            b.addEventListener('click', function () { pilih(halaman + Number(b.dataset.h)); });
        });
        return halaman;
    };

    var wadah = document.getElementById('roDaftar');
    if (!wadah) { return; }

    function bukaTab(nama) {
        wadah.querySelectorAll('[data-daftar-tab]').forEach(function (t) {
            var on = t.dataset.daftarTab === nama;
            t.classList.toggle('is-aktif', on);
            t.setAttribute('aria-selected', on);
        });
        wadah.querySelectorAll('[data-daftar-isi]').forEach(function (p) {
            p.hidden = p.dataset.daftarIsi.split(' ').indexOf(nama) === -1;
        });
    }
    wadah.querySelectorAll('[data-daftar-tab]').forEach(function (t) {
        t.addEventListener('click', function () { bukaTab(t.dataset.daftarTab); });
    });

    // ── Tabel jadwal: saring masa berlaku + cari, 15 perusahaan per halaman ──
    var PER = 15, halaman = 1, status = '';
    var cari = wadah.querySelector('[data-jdw-cari]');
    var tombol = wadah.querySelectorAll('[data-jdw-status]');
    var baris = Array.prototype.slice.call(wadah.querySelectorAll('tr[data-ro-baris]'));

    function terapkan(keAwal) {
        if (!cari) { return; }
        if (keAwal) { halaman = 1; }
        var q = cari.value.trim().toLowerCase();
        var cocok = baris.filter(function (tr) {
            return (status === '' || tr.dataset.status === status) && (q === '' || tr.dataset.roCari.indexOf(q) !== -1);
        });
        halaman = window.rovHalaman(wadah.querySelector('[data-jdw-halaman]'), cocok.length, halaman, PER, function (h) { halaman = h; terapkan(false); });
        var tampil = cocok.slice((halaman - 1) * PER, halaman * PER);
        baris.forEach(function (tr) {
            var sembunyi = tampil.indexOf(tr) === -1;
            tr.classList.toggle('d-none', sembunyi);
            tr.nextElementSibling.classList.toggle('d-none', sembunyi);
        });
        wadah.querySelector('[data-jdw-kosong]').classList.toggle('d-none', cocok.length > 0);
    }
    function pilihStatus(s) {
        status = s;
        tombol.forEach(function (b) { b.classList.toggle('is-aktif', b.dataset.jdwStatus === s); });
        terapkan(true);
    }
    tombol.forEach(function (b) { b.addEventListener('click', function () { pilihStatus(b.dataset.jdwStatus); }); });
    if (cari) { cari.addEventListener('input', function () { terapkan(true); }); }
    terapkan(true);

    // ?pt= : pindah ke halaman yang memuat perusahaan itu.
    var terbuka = baris.findIndex(function (tr) { return tr.classList.contains('is-buka'); });
    if (terbuka >= PER) { halaman = Math.floor(terbuka / PER) + 1; terapkan(false); }

    function keDaftar() { wadah.scrollIntoView({ behavior: 'smooth', block: 'start' }); }

    // Kartu "segera habis" & legenda masa berlaku → tabel jadwal tersaring.
    document.querySelectorAll('[data-masa]').forEach(function (b) {
        b.addEventListener('click', function () {
            bukaTab('jadwal');
            if (cari) { cari.value = ''; }
            pilihStatus(b.dataset.masa);
            keDaftar();
        });
    });

    // Tab Gabungan → buka jadwal perusahaan itu.
    document.querySelectorAll('[data-buka-jadwal]').forEach(function (b) {
        b.addEventListener('click', function () {
            var tr = baris.filter(function (x) { return x.dataset.nama === b.dataset.bukaJadwal; })[0];
            if (!tr) { return; }
            bukaTab('jadwal');
            cari.value = b.dataset.bukaJadwal;
            pilihStatus('');
            bootstrap.Collapse.getOrCreateInstance(document.getElementById(tr.dataset.roBaris), { toggle: false }).show();
            keDaftar();
        });
    });

    // Kotak Search di navbar mengisi kotak cari semua tab daftar.
    var form = document.querySelector('.navbar-search');
    var input = form ? form.querySelector('input[name="search"]') : null;
    if (!input) { return; }
    input.placeholder = 'Cari perusahaan / site…';
    input.setAttribute('aria-label', 'Cari perusahaan atau site');
    input.addEventListener('input', function () {
        [wadah.querySelector('[data-cak-cari]'), cari].forEach(function (k) {
            if (!k) { return; }
            k.value = input.value;
            k.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });
    form.addEventListener('submit', function (e) { e.preventDefault(); keDaftar(); });
})();
</script>
