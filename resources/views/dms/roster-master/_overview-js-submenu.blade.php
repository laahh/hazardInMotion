{{-- Sub-menu Overview (People / Org chart / Time off) + org chart bagan. --}}
<script>
// Sub-menu Overview: tab People / Org chart / Time off dimuat dari server saat dibuka.
(function () {
  const tabs = document.querySelectorAll('[data-ovt-tab]');
  const panel = (nama) => document.querySelector('[data-ovt-panel="' + nama + '"]');
  const muat = (nama, query) => {
    const tab = document.querySelector('[data-ovt-tab="' + nama + '"]');
    const el = panel(nama);
    if (!tab || !tab.dataset.url || !el) return;
    el.innerHTML = '<div class="rov-kartu p-24 text-center text-secondary-light">Memuat…</div>';
    const url = tab.dataset.url + (query ? '?' + query : '');
    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then((r) => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.text(); })
      .then((html) => { el.innerHTML = html; el.dataset.dimuat = '1'; el.dataset.query = query || ''; })
      .catch((e) => { el.innerHTML = '<div class="rov-kartu p-24 text-center text-danger-main">Gagal memuat (' + e.message + '). Coba lagi.</div>'; });
  };
  const buka = (nama, simpan) => {
    tabs.forEach((t) => { const on = t.dataset.ovtTab === nama; t.classList.toggle('is-aktif', on); t.setAttribute('aria-selected', on); });
    document.querySelectorAll('[data-ovt-panel]').forEach((p) => { p.hidden = p.dataset.ovtPanel !== nama; });
    const el = panel(nama);
    if (nama === 'roster') window.dispatchEvent(new Event('resize'));
    if (nama !== 'roster' && el && !el.dataset.dimuat) muat(nama, '');
    if (simpan) { const u = new URL(location.href); if (nama === 'roster') { u.searchParams.delete('tab'); } else { u.searchParams.set('tab', nama); } history.replaceState(null, '', u); }
  };
  tabs.forEach((t) => t.addEventListener('click', () => buka(t.dataset.ovtTab, true)));

  // Form filter & tombol halaman di dalam panel.
  document.addEventListener('submit', (e) => {
    const f = e.target.closest('[data-ovt-form]');
    if (!f) return;
    e.preventDefault();
    const q = new URLSearchParams(new FormData(f));
    // pt dipertahankan walau kosong: "Semua perusahaan" beda dengan perusahaan bawaan.
    [...q.keys()].forEach((k) => { if (q.get(k) === '' && k !== 'pt') q.delete(k); });
    muat(f.dataset.ovtForm, q.toString());
  });
  // Time off: buka seluruh baris kalender.
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-tof-semua]');
    if (!b) return;
    b.closest('.rov-kartu').querySelectorAll('.tof-kal tbody tr.d-none').forEach((tr) => tr.classList.remove('d-none'));
    b.remove();
  });
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-ovt-hal]');
    if (!b) return;
    const el = b.closest('[data-ovt-panel]');
    const q = new URLSearchParams(el.dataset.query || '');
    q.set('hal', b.dataset.ovtHal);
    muat(el.dataset.ovtPanel, q.toString());
  });
  // Site mengikuti perusahaan; ganti perusahaan/site langsung memuat ulang panel
  // supaya pilihan departemen ikut perusahaan/site yang baru.
  document.addEventListener('change', (e) => {
    // Departemen & bulan langsung diterapkan (input bulan di luar form lewat atribut form=).
    const oto = e.target.closest('[data-ovt-auto], [data-ovt-dept]');
    if (oto && oto.form && ['people', 'time-off'].includes(oto.form.dataset.ovtForm)) { oto.form.requestSubmit(); return; }
    const siteEl = e.target.closest('[data-ovt-site]');
    if (siteEl) {
      const f = siteEl.closest('form');
      const d = f.querySelector('[data-ovt-dept]');
      if (d) d.value = '';
      f.requestSubmit();
      return;
    }
    const pt = e.target.closest('[data-ovt-pt]');
    if (!pt) return;
    const site = pt.closest('form').querySelector('[data-ovt-site]');
    const pilih = pt.selectedOptions[0];
    const opsi = pilih && pilih.dataset.site ? JSON.parse(pilih.dataset.site) : null;
    const semua = opsi || [...new Set([...pt.options].flatMap((o) => (o.dataset.site ? JSON.parse(o.dataset.site) : [])))].sort();
    const esc = (v) => String(v).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    site.innerHTML = '<option value="">Semua site</option>' + semua.map((v) => '<option value="' + esc(v) + '">' + (v === '-' ? 'Tanpa site' : esc(v)) + '</option>').join('');
    const d = pt.closest('form').querySelector('[data-ovt-dept]');
    if (d) d.value = '';
    pt.closest('form').requestSubmit();
  });

  // Org chart bagan: ganti mode, zoom, dan geser dengan seret.
  const zoomOc = (kanvas, nilai) => {
    const pohon = kanvas.querySelector('[data-oc-pohon]');
    const z = Math.min(1.6, Math.max(0.25, nilai));
    kanvas.dataset.zoom = z;
    pohon.style.transform = 'scale(' + z + ')';
    pohon.style.width = (100 / z) + '%';
    const label = kanvas.closest('.rov-kartu').querySelector('[data-oc-zoom-nilai]');
    if (label) label.textContent = Math.round(z * 100) + '%';
  };
  const pasLayar = (kanvas) => {
    const pohon = kanvas.querySelector('[data-oc-pohon]');
    pohon.style.transform = 'none';
    pohon.style.width = 'auto';
    const lebar = pohon.scrollWidth || 1;
    zoomOc(kanvas, Math.min(1, (kanvas.clientWidth - 8) / lebar));
    kanvas.scrollLeft = 0;
    kanvas.scrollTop = 0;
  };
  document.addEventListener('click', (e) => {
    const mode = e.target.closest('[data-oc-mode]');
    if (mode) {
      const kartu = mode.closest('.rov-kartu');
      kartu.querySelectorAll('[data-oc-mode]').forEach((b) => b.classList.toggle('is-aktif', b === mode));
      const bagan = mode.dataset.ocMode === 'bagan';
      kartu.querySelector('[data-oc-kanvas]').hidden = !bagan;
      kartu.querySelector('[data-oc-zoom-alat]').hidden = !bagan;
      kartu.querySelector('[data-oc-daftar]').hidden = bagan;
      return;
    }
    const zb = e.target.closest('[data-oc-zoom]');
    if (zb) {
      const kanvas = zb.closest('.rov-kartu').querySelector('[data-oc-kanvas]');
      const langkah = Number(zb.dataset.ocZoom);
      if (langkah === 0) pasLayar(kanvas); else zoomOc(kanvas, Number(kanvas.dataset.zoom || 1) + langkah * 0.15);
    }
  });
  let geser = null;
  document.addEventListener('pointerdown', (e) => {
    const kanvas = e.target.closest('[data-oc-kanvas]');
    if (!kanvas || e.button !== 0) return;
    geser = { kanvas, x: e.clientX, y: e.clientY, kiri: kanvas.scrollLeft, atas: kanvas.scrollTop };
    kanvas.classList.add('is-geser');
  });
  document.addEventListener('pointermove', (e) => {
    if (!geser) return;
    geser.kanvas.scrollLeft = geser.kiri - (e.clientX - geser.x);
    geser.kanvas.scrollTop = geser.atas - (e.clientY - geser.y);
  });
  document.addEventListener('pointerup', () => { if (geser) { geser.kanvas.classList.remove('is-geser'); geser = null; } });
  // Saat panel Org chart selesai dimuat: bagan langsung pas layar.
  new MutationObserver(() => {
    const kanvas = document.querySelector('[data-ovt-panel="org"] [data-oc-kanvas]');
    if (kanvas && !kanvas.dataset.siap) { kanvas.dataset.siap = '1'; requestAnimationFrame(() => pasLayar(kanvas)); }
  }).observe(document.querySelector('[data-ovt-panel="org"]'), { childList: true, subtree: false });

  const awal = new URL(location.href).searchParams.get('tab');
  if (awal && panel(awal)) buka(awal, false);
})();
</script>
