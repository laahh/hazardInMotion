{{-- Panel jadwal per perusahaan (dimuat saat baris dibuka). --}}
<script>
// Overview Roster: jadwal tiap perusahaan dimuat saat barisnya dibuka; navigasi
// bulan, filter, cari, dan paginasi di dalam panel memuat ulang panel itu saja.
(function () {
    'use strict';

    function muat(panel, url) {
        var isi = panel.querySelector('[data-ro-isi]');
        isi.setAttribute('aria-busy', 'true');
        if (!isi.querySelector('.ro-sc-detail__panel')) {
            isi.innerHTML = '<div class="ro-memuat">Memuat jadwal…</div>';
        } else {
            isi.style.opacity = '.55';
        }
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.text(); })
            .then(function (html) {
                isi.innerHTML = html;
                panel.dataset.roDimuat = '1';
                pasang(panel);
            })
            .catch(function () {
                isi.innerHTML = '<div class="ro-memuat text-danger-600">Gagal memuat jadwal. <a href="#" data-ro-ulang class="text-primary-600 fw-semibold">Coba lagi</a></div>';
                isi.querySelector('[data-ro-ulang]').addEventListener('click', function (e) { e.preventDefault(); muat(panel, url); });
            })
            .finally(function () { isi.style.opacity = ''; isi.removeAttribute('aria-busy'); });
    }

    function pasang(panel) {
        panel.querySelectorAll('[data-ro-muat]').forEach(function (a) {
            a.addEventListener('click', function (e) {
                e.preventDefault();
                if (!a.classList.contains('disabled')) { muat(panel, a.href); }
            });
        });
        var form = panel.querySelector('[data-ro-filter]');
        if (!form) { return; }
        var kirim = function () { muat(panel, form.action + '?' + new URLSearchParams(new FormData(form)).toString()); };
        form.addEventListener('submit', function (e) { e.preventDefault(); kirim(); });
        form.querySelectorAll('[data-ro-auto]').forEach(function (el) { el.addEventListener('change', kirim); });
    }

    document.querySelectorAll('.collapse[data-ro-url]').forEach(function (panel) {
        var baris = document.querySelector('[data-ro-baris="' + panel.id + '"]');
        panel.addEventListener('show.bs.collapse', function () {
            if (baris) { baris.classList.add('is-buka'); }
            if (!panel.dataset.roDimuat) { muat(panel, panel.dataset.roUrl); }
        });
        panel.addEventListener('hide.bs.collapse', function () { if (baris) { baris.classList.remove('is-buka'); } });
        // Dibuka sejak awal (?pt=…): langsung muat.
        if (panel.classList.contains('show')) { muat(panel, panel.dataset.roUrl); }
    });
})();
</script>
