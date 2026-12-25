{{-- Filter cakupan, chart, halaman, dan modal per site. --}}
<script>
// Cakupan upload: saring status (Semua/Belum/Menunggu/Sudah), perusahaan, site,
// dan cari. Bila satu site dipilih, status tiap perusahaan = status site itu dan
// angka perbandingan di atas dihitung ulang hanya untuk site tersebut.
(function () {
    'use strict';

    var kartu = document.getElementById('roCakupan');
    if (!kartu || !kartu.querySelector('[data-cak-cari]')) { return; }

    var STATUS = ['sudah', 'sebagian', 'menunggu', 'belum'];
    var tombol = kartu.querySelectorAll('[data-cak-status]');
    var cari = kartu.querySelector('[data-cak-cari]');
    var pilihPt = kartu.querySelector('[data-cak-pt]');
    var pilihSite = kartu.querySelector('[data-cak-site]');
    var reset = kartu.querySelector('[data-cak-reset]');
    var konteks = kartu.querySelector('[data-cak-konteks]');
    var kosong = kartu.querySelector('[data-cak-kosong]');
    var baris = Array.prototype.map.call(kartu.querySelectorAll('[data-cak-baris]'), function (tr) {
        return {
            tr: tr,
            nama: tr.dataset.nama,
            status: tr.dataset.status,
            karyawan: parseInt(tr.dataset.karyawan, 10) || 0,
            site: JSON.parse(tr.dataset.site || '[]'),
            cari: tr.dataset.cari,
            chip: tr.querySelectorAll('[data-cak-chip]'),
            jumlah: tr.querySelector('[data-cak-jumlah]'),
            badge: tr.querySelector('.rov-cak-status'),
            pasti: tr.dataset.kurangPasti === '1',
            // Isi asli sel angka (semua site) — dikembalikan saat filter site dilepas.
            sel: ['karyawan', 'kurang', 'roster'].reduce(function (o, k) {
                var td = tr.querySelector('[data-cak-sel="' + k + '"]');
                o[k] = { td: td, asli: td.innerHTML };
                return o;
            }, {}),
        };
    });

    // Angka baris untuk satu site: karyawan aktif, kurang, dan di roster site itu.
    function isiAngkaSite(b, s) {
        // Tab bawaan modal Detail ikut angka kurang yang sedang tampil.
        var tombol = b.tr.querySelector('[data-cak-kurang]');
        if (!s) {
            ['karyawan', 'kurang', 'roster'].forEach(function (k) { b.sel[k].td.innerHTML = b.sel[k].asli; });
            tombol.dataset.cakTab = (parseInt(b.tr.dataset.kurang, 10) || 0) === 0 ? 'sudah' : 'belum';
            return;
        }
        tombol.dataset.cakTab = s[4] === 0 ? 'sudah' : 'belum';
        b.sel.karyawan.td.innerHTML = '<span class="rov-angka">' + angka(s[2]) + '</span>';
        b.sel.kurang.td.innerHTML = s[4] === 0
            ? '<span class="rov-cak-lengkap" title="Semua karyawan aktif site ini sudah ada di roster"><iconify-icon icon="solar:check-circle-bold"></iconify-icon>0</span>'
            : '<span class="rov-cak-kurang-angka">' + (b.pasti ? '' : '≈ ') + angka(s[4]) + '</span>';
        b.sel.roster.td.innerHTML = s[3] > 0 ? '<span class="rov-angka">' + angka(s[3]) + '</span>' : '<span class="ro-pt-site">—</span>';
    }
    var LABEL = { sudah: 'Sudah', sebagian: 'Sudah, belum semua karyawan', menunggu: 'Menunggu approval', belum: 'Belum upload' };
    var IKON = { sudah: 'solar:check-circle-bold', sebagian: 'solar:pie-chart-2-bold', menunggu: 'solar:hourglass-bold', belum: 'solar:minus-circle-linear' };

    // Badge status baris = status efektif (status site itu bila satu site dipilih).
    function isiBadge(b, efektif, site) {
        b.badge.className = 'rov-cak-status is-' + efektif;
        b.badge.innerHTML = '<iconify-icon icon="' + IKON[efektif] + '"></iconify-icon>' + LABEL[efektif];
        b.badge.title = site === '' ? '' : 'Status roster untuk site ' + site;
    }
    var status = '';
    var halaman = 1, PER_HALAMAN = 15;
    var pager = kartu.querySelector('[data-cak-halaman]');

    // Baris tab Gabungan, dicari lewat nama perusahaan.
    var gabung = {};
    Array.prototype.forEach.call(kartu.querySelectorAll('[data-gab-baris]'), function (tr) {
        gabung[tr.dataset.gabBaris] = {
            tr: tr,
            badge: tr.querySelector('.rov-cak-status'),
            aktif: tr.querySelector('[data-gab="aktif"]'),
            kurang: tr.querySelector('[data-gab="kurang"]'),
            bar: tr.querySelector('[data-gab="bar"]'),
            persen: tr.querySelector('[data-gab="persen"]'),
            detail: tr.querySelector('[data-cak-kurang]'),
        };
    });
    function isiGabung(g, b, efektif, karyawan, kurang) {
        var p = karyawan > 0 ? Math.max(0, karyawan - kurang) / karyawan * 100 : 0;
        isiBadge({ badge: g.badge }, efektif, pilihSite.value);
        g.aktif.textContent = angka(karyawan);
        g.kurang.textContent = (kurang > 0 && !b.pasti ? '≈ ' : '') + angka(kurang);
        g.kurang.className = kurang > 0 ? 'rov-cak-kurang-angka' : 'rov-cak-lengkap';
        g.bar.style.width = p + '%';
        g.persen.textContent = Math.round(p) + '%';
        g.detail.dataset.cakTab = kurang === 0 ? 'sudah' : 'belum';
    }

    // ── Chart: status upload (donut) & cakupan per site (batang) ──
    var donut = null, grafikSite = null, kunciSite = '';
    function gambarDonut(n) {
        var el = kartu.querySelector('[data-grafik-status]');
        if (!el || typeof ApexCharts === 'undefined') { return; }
        var seri = STATUS.map(function (s) { return n[s]; });
        if (donut) { donut.updateSeries(seri); return; }
        donut = new ApexCharts(el, {
            chart: { type: 'donut', height: 260, events: { dataPointSelection: function (e, c, cfg) {
                var t = kartu.querySelector('[data-cak-status="' + STATUS[cfg.dataPointIndex] + '"]');
                if (t) { setTimeout(function () { t.click(); }, 0); }
            } } },
            series: seri,
            labels: STATUS.map(function (s) { return LABEL[s]; }),
            colors: ['#10B981', '#3B82F6', '#F59E0B', '#CBD5E1'],
            dataLabels: { enabled: false },
            stroke: { width: 2 },
            legend: { position: 'bottom', fontSize: '12px', formatter: function (nama, o) { return nama + ': ' + o.w.globals.series[o.seriesIndex]; } },
            plotOptions: { pie: { donut: { size: '76%', labels: { show: true, name: { fontSize: '12px', offsetY: -2 }, value: { fontSize: '22px', fontWeight: 700, offsetY: 4 }, total: { show: true, showAlways: true, label: 'Perusahaan' } } } } },
        });
        donut.render();
    }
    function gambarPerSite() {
        var el = kartu.querySelector('[data-grafik-site]');
        if (!el || typeof ApexCharts === 'undefined') { return; }
        var pt = pilihPt.value, peta = {};
        baris.forEach(function (b) {
            if (pt !== '' && b.nama !== pt) { return; }
            b.site.forEach(function (s) {
                var x = peta[s[0]] = peta[s[0]] || { nama: s[0], sudah: 0, kurang: 0 };
                var kurang = Math.min(s[2], Math.max(0, s[4]));
                x.sudah += s[2] - kurang;
                x.kurang += kurang;
            });
        });
        var data = Object.keys(peta).map(function (k) { return peta[k]; })
            .sort(function (a, b) { return (b.sudah + b.kurang) - (a.sudah + a.kurang); });
        var kunci = JSON.stringify(data);
        if (kunci === kunciSite) { return; }
        kunciSite = kunci;
        if (grafikSite) { grafikSite.destroy(); grafikSite = null; }
        if (!data.length) { el.innerHTML = '<div class="ro-memuat">Tidak ada data site.</div>'; return; }
        el.innerHTML = '';
        grafikSite = new ApexCharts(el, {
            chart: { type: 'bar', stacked: true, height: Math.max(250, data.length * 30 + 70), toolbar: { show: false }, events: { dataPointSelection: function (e, c, cfg) {
                var nama = data[cfg.dataPointIndex].nama;
                setTimeout(function () { pilihSite.value = pilihSite.value === nama ? '' : nama; terapkan(true); }, 0);
            } } },
            series: [
                { name: 'Sudah di roster', data: data.map(function (x) { return x.sudah; }) },
                { name: 'Belum di roster', data: data.map(function (x) { return x.kurang; }) },
            ],
            xaxis: { categories: data.map(function (x) { return x.nama; }), labels: { formatter: function (v) { return angka(Math.round(v)); } } },
            colors: ['#10B981', '#EF4444'],
            plotOptions: { bar: { horizontal: true, barHeight: '65%', borderRadius: 3 } },
            dataLabels: { enabled: false },
            legend: { position: 'top', horizontalAlign: 'left', fontSize: '12px' },
            grid: { borderColor: '#EEF2F7' },
            tooltip: { shared: true, intersect: false, y: { formatter: function (v) { return angka(v) + ' karyawan'; } } },
        });
        grafikSite.render();
    }

    function angka(n) { return n.toLocaleString('id-ID'); }
    function persen(n, t) { return t > 0 ? (n / t * 100).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) : '0'; }
    function nol() { return { sudah: 0, sebagian: 0, menunggu: 0, belum: 0 }; }

    var nKurang = 0;
    function isiKpi(nPt, nSite, nKar) {
        var kpi = kartu.querySelector('[data-cak-kpi]');
        var disetujui = nPt.sudah + nPt.sebagian;
        var total = disetujui + nPt.menunggu + nPt.belum;
        var set = function (k, v) { kpi.querySelector('[data-cak-n="' + k + '"]').textContent = v; };
        set('total', angka(total));
        var karTotal = nKar.sudah + nKar.sebagian + nKar.menunggu + nKar.belum;
        var karRoster = Math.max(0, karTotal - nKurang);
        set('kar_total', angka(karTotal));
        set('kar_roster', angka(karRoster));
        set('upload', angka(disetujui + nPt.menunggu));
        set('disetujui', angka(disetujui));
        set('menunggu', angka(nPt.menunggu));
        set('belum', angka(nPt.belum));
        set('kurang', angka(nKurang));
        // Comply rate per karyawan, bukan per perusahaan.
        set('rate', persen(karRoster, karTotal));
        kpi.querySelector('[data-cak-seg="sudah"]').style.width = (karTotal > 0 ? karRoster / karTotal * 100 : 0) + '%';
    }

    function terapkan(keAwal) {
        if (keAwal !== false) { halaman = 1; }
        var cocok = [];
        var q = cari.value.trim().toLowerCase();
        var pt = pilihPt.value;
        var site = pilihSite.value;
        var nPt = nol(), nSite = nol(), nKar = nol(), tampil = 0;
        nKurang = 0;

        baris.forEach(function (b) {
            // Status & karyawan efektif: per site terpilih, atau per perusahaan.
            var efektif = b.status, karyawan = b.karyawan, situs = b.site, kurang = parseInt(b.tr.dataset.kurang, 10) || 0, siteIni = null;
            var dasar = (pt === '' || b.nama === pt) && (q === '' || b.cari.indexOf(q) !== -1);
            if (dasar && site !== '') {
                var s = b.site.filter(function (x) { return x[0] === site; })[0];
                dasar = !!s;
                if (s) {
                    // Roster site ini disetujui tapi masih ada karyawan aktif site ini yang belum terjadwal.
                    efektif = s[1] === 'sudah' && s[4] > 0 ? 'sebagian' : s[1];
                    karyawan = s[2]; situs = [s]; kurang = s[4]; siteIni = s;
                }
            }
            if (dasar) {
                nKurang += kurang;
                nPt[efektif]++;
                nKar[efektif] += karyawan;
                situs.forEach(function (x) { nSite[x[1]]++; });
            }
            var lihat = dasar && (status === '' || efektif === status);
            b.tr.classList.add('d-none');
            var g = gabung[b.nama];
            if (g) { g.tr.classList.add('d-none'); }
            if (lihat) {
                tampil++;
                cocok.push(b);
                if (g) { isiGabung(g, b, efektif, karyawan, kurang); }
            }

            if (lihat) { isiBadge(b, efektif, site); isiAngkaSite(b, siteIni); }
            b.chip.forEach(function (c) { c.classList.toggle('d-none', site !== '' && c.dataset.cakChip !== site); });
            if (b.jumlah) { b.jumlah.classList.toggle('d-none', site !== ''); }
        });

        halaman = window.rovHalaman(pager, cocok.length, halaman, PER_HALAMAN, function (h) { halaman = h; terapkan(false); });
        cocok.slice((halaman - 1) * PER_HALAMAN, halaman * PER_HALAMAN).forEach(function (b) {
            b.tr.classList.remove('d-none');
            if (gabung[b.nama]) { gabung[b.nama].tr.classList.remove('d-none'); }
        });

        isiKpi(nPt, nSite, nKar);
        gambarDonut(nPt);
        gambarPerSite();
        STATUS.forEach(function (s) { kartu.querySelector('[data-cak-hitung="' + s + '"]').textContent = angka(nPt[s]); });
        kartu.querySelector('[data-cak-hitung=""]').textContent = angka(nPt.sudah + nPt.sebagian + nPt.menunggu + nPt.belum);
        kosong.classList.toggle('d-none', tampil > 0);
        var kosongGab = kartu.querySelector('[data-gab-kosong]');
        if (kosongGab) { kosongGab.classList.toggle('d-none', tampil > 0); }

        var label = [];
        if (pt !== '') { label.push(pt); }
        if (site !== '') { label.push('Site ' + site); }
        konteks.textContent = label.length ? 'Menampilkan: ' + label.join(' · ') : '';
        konteks.classList.toggle('d-none', label.length === 0);
        reset.classList.toggle('d-none', label.length === 0 && q === '' && status === '');
    }

    tombol.forEach(function (b) {
        b.addEventListener('click', function () {
            status = b.dataset.cakStatus;
            tombol.forEach(function (x) { x.classList.toggle('is-aktif', x === b); });
            terapkan(true);
        });
    });
    cari.addEventListener('input', function () { terapkan(true); });
    pilihPt.addEventListener('change', function () { terapkan(true); });
    pilihSite.addEventListener('change', function () { terapkan(true); });
    reset.addEventListener('click', function () {
        status = '';
        cari.value = '';
        pilihPt.value = '';
        pilihSite.value = '';
        tombol.forEach(function (x) { x.classList.toggle('is-aktif', x.dataset.cakStatus === ''); });
        terapkan(true);
    });

    terapkan(true);

    // ── Modal "Cakupan per site" (kartu Belum upload / Comply rate) ──────────
    // Dirakit dari data-site tiap baris: [nama, status, aktif, di roster, kurang].
    // Karyawan aktif tanpa site tidak ditampilkan, jadi total modal bisa lebih
    // kecil dari angka KPI.
    var siteModalEl = document.getElementById('roSiteModal');
    if (!siteModalEl || typeof bootstrap === 'undefined') { return; }
    var siteModal = bootstrap.Modal.getOrCreateInstance(siteModalEl);
    var siteIsi = siteModalEl.querySelector('[data-site-isi]');
    var siteData = [], sitePilih = '', siteTab = 'kurang';

    function esc(t) {
        return String(t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
    }

    function rakitSite() {
        var peta = {};
        function tambah(nama, pt, status, aktif, kurang) {
            if (aktif <= 0) { return; }
            kurang = Math.min(aktif, Math.max(0, kurang));
            var s = peta[nama] = peta[nama] || { nama: nama, aktif: 0, kurang: 0, ptBelum: 0, pt: [] };
            s.aktif += aktif;
            s.kurang += kurang;
            if (status === 'belum') { s.ptBelum++; }
            s.pt.push({ nama: pt, status: status === 'sudah' && kurang > 0 ? 'sebagian' : status, aktif: aktif, kurang: kurang });
        }
        baris.forEach(function (b) {
            b.site.forEach(function (s) { tambah(s[0], b.nama, s[1], s[2], s[4]); });
        });

        return Object.keys(peta).map(function (k) { return peta[k]; })
            .sort(function (a, b) { return b.kurang - a.kurang || b.aktif - a.aktif || a.nama.localeCompare(b.nama); });
    }

    function htmlGrafik() {
        var maks = Math.max.apply(null, siteData.map(function (s) { return s.aktif; }).concat([1]));
        return siteData.map(function (s) {
            var sudah = s.aktif - s.kurang;
            var lebar = s.aktif / maks * 100;
            var seg = '';
            if (sudah > 0) { seg += '<span class="rov-st-sudah" style="width:' + (sudah / s.aktif * lebar) + '%"></span>'; }
            if (s.kurang > 0) { seg += '<span class="rov-st-kurang" style="width:' + (s.kurang / s.aktif * lebar) + '%"></span>'; }
            var info = s.nama + ': ' + angka(s.aktif) + ' karyawan aktif, ' + angka(sudah) + ' sudah di roster, ' + angka(s.kurang) + ' belum';
            return '<button type="button" class="rov-st-bar' + (s.nama === sitePilih ? ' is-aktif' : '') + '" data-st-site="' + esc(s.nama) + '" title="' + esc(info) + '" aria-label="' + esc(info) + '" aria-pressed="' + (s.nama === sitePilih) + '">'
                + '<span class="rov-st-bar__nama">' + esc(s.nama) + '</span>'
                + '<span class="rov-st-bar__trek">' + seg + '</span>'
                + '<span class="rov-st-bar__angka"><b>' + angka(s.kurang) + '</b> belum · ' + persen(sudah, s.aktif) + '% sudah · ' + angka(s.ptBelum) + ' PT belum upload</span>'
                + '</button>';
        }).join('');
    }

    function htmlDetail() {
        var s = siteData.filter(function (x) { return x.nama === sitePilih; })[0];
        if (!s) { return ''; }
        var nKurang = s.pt.filter(function (p) { return p.kurang > 0; }).length;
        var daftar = s.pt.filter(function (p) {
            return siteTab === '' || (siteTab === 'kurang' ? p.kurang > 0 : p.kurang === 0);
        }).sort(function (a, b) { return b.kurang - a.kurang || b.aktif - a.aktif || a.nama.localeCompare(b.nama); });

        var tab = [['', 'Semua', s.pt.length], ['kurang', 'Masih kurang', nKurang], ['lengkap', 'Sudah lengkap', s.pt.length - nKurang]]
            .map(function (t) {
                return '<button type="button" class="rov-cak-tab' + (siteTab === t[0] ? ' is-aktif' : '') + '" data-st-tab="' + t[0] + '">' + t[1] + ' <b>' + angka(t[2]) + '</b></button>';
            }).join(' ');

        var isi = daftar.map(function (p) {
            var sudah = p.aktif - p.kurang;
            return '<tr>'
                + '<td class="ps-0"><div class="ro-pt-nama">' + esc(p.nama) + '</div></td>'
                + '<td><span class="rov-cak-status is-' + p.status + '"><iconify-icon icon="' + IKON[p.status] + '"></iconify-icon>' + LABEL[p.status] + '</span></td>'
                + '<td class="text-end">' + angka(p.aktif) + '</td>'
                + '<td class="text-end">' + angka(sudah) + '</td>'
                + '<td class="text-end">' + (p.kurang > 0 ? '<span class="rov-cak-kurang-angka">' + angka(p.kurang) + '</span>' : '<span class="rov-cak-lengkap"><iconify-icon icon="solar:check-circle-bold"></iconify-icon>0</span>') + '</td>'
                + '<td class="pe-0"><div class="d-flex align-items-center gap-8"><span class="rov-st-mini">'
                + (sudah > 0 ? '<span class="rov-st-sudah" style="width:' + (sudah / p.aktif * 100) + '%"></span>' : '')
                + (p.kurang > 0 ? '<span class="rov-st-kurang" style="width:' + (p.kurang / p.aktif * 100) + '%"></span>' : '')
                + '</span><span class="text-sm text-secondary-light">' + persen(sudah, p.aktif) + '%</span></div></td>'
                + '</tr>';
        }).join('') || '<tr><td colspan="6" class="text-center text-secondary-light py-16">Tidak ada perusahaan.</td></tr>';

        return '<div class="rov-st-detail">'
            + '<div class="rov-st-detail__kepala"><div class="rov-st-detail__judul">Perusahaan di site ' + esc(s.nama)
            + ' <span class="text-secondary-light fw-normal">· ' + angka(s.aktif) + ' karyawan aktif, ' + angka(s.kurang) + ' belum di roster</span></div>'
            + '<div class="d-flex flex-wrap gap-6">' + tab + '</div></div>'
            + '<div class="table-responsive"><table class="table rov-st-tabel mb-0"><thead><tr>'
            + '<th class="ps-0">Perusahaan</th><th>Status site ini</th><th class="text-end">Aktif</th><th class="text-end">Sudah di roster</th><th class="text-end">Kurang</th><th class="pe-0">Progres</th>'
            + '</tr></thead><tbody>' + isi + '</tbody></table></div></div>';
    }

    function gambarSite() {
        var aktif = 0, kurang = 0, ptBelum = 0;
        siteData.forEach(function (s) { aktif += s.aktif; kurang += s.kurang; });
        baris.forEach(function (b) { if (b.status === 'belum' && b.site.length > 0) { ptBelum++; } });
        siteIsi.innerHTML = '<div class="rov-st-ringkas">'
            + '<div><span>Site</span><b>' + angka(siteData.length) + '</b></div>'
            + '<div><span>Karyawan aktif</span><b>' + angka(aktif) + '</b></div>'
            + '<div><span>Sudah di roster</span><b>' + angka(aktif - kurang) + '</b> <span class="d-inline text-success-main fw-semibold">' + persen(aktif - kurang, aktif) + '%</span></div>'
            + '<div><span>Belum di roster</span><b class="text-danger-main">' + angka(kurang) + '</b> <span class="d-inline">' + angka(ptBelum) + ' PT belum upload</span></div>'
            + '</div>'
            + '<div class="rov-st-legenda"><span><i class="rov-st-sudah"></i>Sudah di roster (disetujui / menunggu)</span><span><i class="rov-st-kurang"></i>Belum di roster</span>'
            + '<span class="text-secondary-light">Urut dari kurang terbanyak · klik site untuk daftar perusahaan</span></div>'
            + '<div class="rov-st-grafik">' + htmlGrafik() + '</div>'
            + htmlDetail();
    }

    siteIsi.addEventListener('click', function (e) {
        var bar = e.target.closest('[data-st-site]');
        if (bar) {
            sitePilih = bar.dataset.stSite;
            gambarSite();
            var detail = siteIsi.querySelector('.rov-st-detail');
            if (detail) { detail.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
            return;
        }
        var t = e.target.closest('[data-st-tab]');
        if (t) {
            siteTab = t.dataset.stTab;
            gambarSite();
        }
    });

    kartu.querySelectorAll('[data-cak-site-buka]').forEach(function (b) {
        b.addEventListener('click', function () {
            siteData = rakitSite();
            // Bawaan: site filter tabel bila dipilih, kalau tidak site dengan kurang terbanyak.
            sitePilih = pilihSite.value !== '' && siteData.some(function (s) { return s.nama === pilihSite.value; })
                ? pilihSite.value : (siteData[0] ? siteData[0].nama : '');
            siteTab = 'kurang';
            siteModalEl.querySelector('[data-site-konteks]').textContent = 'Semua perusahaan · ' + angka(siteData.length) + ' site';
            gambarSite();
            siteModal.show();
        });
    });
})();
</script>
