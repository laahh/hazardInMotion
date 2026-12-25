{{-- Modal detail karyawan per perusahaan. --}}
<script>
// Modal "Kurang": karyawan aktif yang belum / sudah di roster untuk satu
// perusahaan. Tab, bulan, cari, dan halaman dimuat ulang di modal yang sama.
(function () {
    'use strict';

    var modalEl = document.getElementById('roCakModal');
    if (!modalEl || typeof bootstrap === 'undefined') { return; }
    var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    var isi = modalEl.querySelector('[data-cak-modal-isi]');
    var judul = modalEl.querySelector('#roCakModalJudul');
    var minta = 0;

    function muat(url) {
        var no = ++minta;
        isi.style.opacity = isi.querySelector('.rm-xl') ? '.55' : '';
        if (!isi.querySelector('.rm-xl')) { isi.innerHTML = '<div class="ro-memuat">Memuat…</div>'; }
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.text(); })
            .then(function (html) { if (no === minta) { isi.innerHTML = html; } })
            .catch(function () {
                if (no !== minta) { return; }
                isi.innerHTML = '<div class="ro-memuat text-danger-600">Gagal memuat. <a href="#" class="text-primary-600 fw-semibold" data-ulang>Coba lagi</a></div>';
                isi.querySelector('[data-ulang]').addEventListener('click', function (e) { e.preventDefault(); muat(url); });
            })
            .finally(function () { isi.style.opacity = ''; });
    }

    isi.addEventListener('click', function (e) {
        var a = e.target.closest('a[data-ro-muat]');
        if (!a) { return; }
        e.preventDefault();
        if (!a.classList.contains('disabled')) { muat(a.href); }
    });
    isi.addEventListener('submit', function (e) {
        var form = e.target.closest('form[data-ro-filter]');
        if (!form) { return; }
        e.preventDefault();
        muat(form.action + '?' + new URLSearchParams(new FormData(form)).toString());
    });

    document.querySelectorAll('[data-cak-kurang]').forEach(function (b) {
        b.addEventListener('click', function () {
            var pt = b.dataset.cakKurang;
            var pilihSite = document.querySelector('[data-cak-site]');
            var site = pilihSite ? pilihSite.value : '';
            judul.textContent = 'Karyawan aktif vs roster — ' + pt + (site ? ' · Site ' + site : '');
            isi.innerHTML = '<div class="ro-memuat">Memuat…</div>';
            modal.show();
            var param = { pt: pt, tampil: b.dataset.cakTab || 'belum' };
            if (site) { param.site = site; }
            muat(modalEl.dataset.url + '?' + new URLSearchParams(param).toString());
        });
    });
})();
</script>
