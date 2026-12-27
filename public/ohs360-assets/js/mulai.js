/* OHS 360: alamat halaman, filter, menu, pencarian, dan semua klik. */
(() => {
  const { data, state, esc } = O;
  const isi = document.getElementById('isi');
  const SAH = { dept: data.departemen.map((d) => d.kode), site: O.site, mitra: O.mitra };
  const FILTER = ['dept', 'site', 'mitra', 'minggu'];

  function bacaAlamat() {
    const q = new URLSearchParams(location.search);
    const sudut = location.pathname.split('/').pop();
    state.sudut = O.halaman[sudut] ? sudut : isi.dataset.sudutAwal;
    Object.keys(SAH).forEach((k) => { state[k] = SAH[k].includes(q.get(k)) ? q.get(k) : ''; });
    const w = data.minggu.findIndex((m) => m.label === q.get('minggu'));
    state.minggu = w >= 2 ? w : O.AKHIR;
    state.langkah = O.langkah(q.get('langkah')) ? q.get('langkah') : O.BAWAAN.langkah;
    state.shift = q.get('shift') === 'malam' ? 'malam' : 'siang';
  }

  function alamat() {
    const q = new URLSearchParams();
    Object.keys(SAH).forEach((k) => state[k] && q.set(k, state[k]));
    if (state.minggu !== O.AKHIR && state.sudut !== 'intervensi') q.set('minggu', data.minggu[state.minggu].label);
    if (state.langkah !== O.BAWAAN.langkah) q.set('langkah', state.langkah);
    if (state.sudut === 'intervensi' && state.shift === 'malam') q.set('shift', 'malam');
    return `${isi.dataset.url}/${state.sudut}${q.size ? `?${q}` : ''}`;
  }

  function filter() {
    const opsi = (v, t, dipilih) => `<option value="${esc(v)}" ${dipilih ? 'selected' : ''}>${esc(t)}</option>`;
    const pilih = (k, label, isiOpsi) => `<select class="form-select form-select-sm bg-base border o-filter ${state[k] !== O.BAWAAN[k] ? 'terpakai' : ''}" data-filter="${k}" aria-label="${label}">${isiOpsi}</select>`;
    const mitra = [...new Set(O.unit({ site: state.site }).map((u) => data.unit[u].mitra))];
    const terpakai = FILTER.some((k) => state[k] !== O.BAWAAN[k] && !(k === 'dept' && state.sudut === 'departemen'));
    return `<div class="d-flex flex-wrap align-items-center gap-2">
      ${pilih('dept', 'Departemen', opsi('', 'Semua departemen', !state.dept) + data.departemen.map((d) => opsi(d.kode, d.kode, d.kode === state.dept)).join(''))}
      ${pilih('site', 'Site', opsi('', 'Semua site', !state.site) + O.site.map((s) => opsi(s, s, s === state.site)).join(''))}
      ${pilih('mitra', 'Mitra', opsi('', 'Semua mitra', !state.mitra) + mitra.map((m) => opsi(m, O.mitraPendek(m), m === state.mitra)).join(''))}
      ${state.sudut === 'intervensi' ? '' : pilih('minggu', 'Minggu', data.minggu.map((m, i) => (i >= 2 ? opsi(i, `${m.label}, ${m.rentang}`, i === state.minggu) : '')).reverse().join(''))}
      ${terpakai ? '<button type="button" class="o-taut text-sm" data-reset>Hapus filter</button>' : ''}</div>`;
  }

  function tandaiMenu() {
    document.querySelectorAll('#sidebar-menu .active-page, #sidebar-menu .open, #sidebar-menu .show').forEach((el) => el.classList.remove('active-page', 'open', 'show'));
    document.querySelectorAll('#sidebar-menu [data-menu]').forEach((a) => {
      if (JSON.parse(a.dataset.menu).sudut === state.sudut) a.classList.add('active-page');
    });
  }

  /** Menggambar ulang tanpa kehilangan fokus keyboard. */
  function gambar() {
    const el = document.activeElement;
    const kunci = el && isi.contains(el) ? [...el.attributes].filter((a) => a.name.startsWith('data-')).map((a) => `[${a.name}="${CSS.escape(a.value)}"]`).join('') : '';
    const m = data.minggu[state.minggu];
    const h = O.dipegang().length === 0 ? { judul: O.dept(state.dept).nama, isi: O.kartu({ isi: `<p>${esc(O.dept(state.dept).nama)} belum punya indikator di katalog.</p><button type="button" class="o-taut" ${O.ke({ sudut: 'departemen', dept: '' })}>Lihat semua departemen</button>` }) }
      : !O.unit().length ? { judul: 'Tidak ada unit pada filter ini', isi: O.kartu({ isi: '<p class="mb-0">Mitra tersebut tidak bekerja di site yang dipilih. Hapus filter site atau mitra.</p>' }) } : O.halaman[state.sudut]();
    isi.innerHTML = `<div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-24">
        <div><h1 class="o-halaman mb-0">${esc(h.judul)}</h1><p class="mb-0 text-sm">${h.sub ?? `Week ${m.label.slice(1)}, ${m.rentang} 2026`}</p></div>
        <div class="d-flex flex-wrap align-items-center gap-3">${h.kanan ?? ''}${filter()}</div></div>${h.isi}`;
    O.pasangGrafik();
    tandaiMenu();
    document.title = `${h.judul} | OHS 360`;
    if (kunci) isi.querySelector(kunci)?.focus({ preventScroll: true });
  }

  function ke(ubah) {
    const baru = { ...ubah };
    const pindah = ('sudut' in baru && baru.sudut !== state.sudut) || ('dept' in baru && state.sudut === 'departemen');
    const gantiLangkah = 'langkah' in baru;
    Object.assign(state, baru);
    if ('site' in baru && state.mitra && !O.unit().length) state.mitra = '';
    history.pushState(null, '', alamat());
    O.rincian.tutup();
    gambar();
    if (pindah) { scrollTo(0, 0); isi.focus({ preventScroll: true }); } else if (gantiLangkah) keRantai();
  }

  /** Dari tombol "Lanjut" di bawah, kembali ke rantai supaya langkah barunya terbaca dari atas. */
  function keRantai() {
    const rantai = isi.querySelector('.o-rantai');
    if (rantai && rantai.getBoundingClientRect().top < 80) scrollTo(0, 0);
    isi.querySelector('.o-langkah.aktif')?.focus({ preventScroll: true });
  }

  const KLIK = {
    buka: (v) => O.rincian.buka(v),
    kembali: () => O.rincian.kembali(),
    ke: (v) => ke(JSON.parse(v)),
    shift: (v) => ke({ shift: v }),
    statusOrang: (v) => { O.pilihStatusOrang(v); gambar(); },
    reset: () => ke({ site: '', mitra: '', minggu: O.AKHIR, ...(state.sudut !== 'departemen' && { dept: '' }) }),
    status: (v) => { const [id, s] = v.split('|'); data.tindakan.find((x) => x.id === Number(id)).status = s; gambar(); O.rincian.segarkan(); document.querySelector(`[data-status="${v}"]`)?.focus(); },
    urut: (v) => { const [id, k] = v.split('|'); O.urutkan(id, Number(k)); },
    semua: (v) => O.ubahTabel(v, { semua: true }),
    csv: (v) => O.unduhCsv(v),
  };
  document.addEventListener('click', (e) => {
    if (!e.target.closest('#cari')) hasilCari.hidden = true;
    const el = e.target.closest('button');
    const nama = el && Object.keys(KLIK).find((k) => k in el.dataset);
    if (nama) KLIK[nama](el.dataset[nama]);
  });
  document.addEventListener('change', (e) => { const k = e.target.dataset?.filter; if (k) ke({ [k]: k === 'minggu' ? Number(e.target.value) : e.target.value }); });
  document.addEventListener('input', (e) => { const id = e.target.dataset?.cariTabel; if (id) O.ubahTabel(id, { kata: e.target.value.trim(), semua: false }); });

  /* Menu samping: pindah tanpa memuat ulang. Dipasang langsung agar submenu template tidak ikut menutup. */
  document.querySelectorAll('[data-menu]').forEach((a) => a.addEventListener('click', (e) => {
    if (e.metaKey || e.ctrlKey || e.shiftKey) return;
    e.preventDefault(); e.stopPropagation();
    document.querySelector('.sidebar').classList.remove('sidebar-open'); document.body.classList.remove('overlay-active');
    ke(JSON.parse(a.dataset.menu));
  }));

  /* Pencarian di navbar */
  const kotakCari = document.getElementById('cari-apa'); const hasilCari = document.getElementById('cari-hasil');
  const BAHAN = [
    ...data.departemen.map((d) => ({ nama: `${d.kode}, ${d.nama}`, jenis: 'Departemen', aksi: `data-ke='${JSON.stringify({ sudut: 'departemen', dept: d.kode })}'` })),
    ...O.site.map((s) => ({ nama: s, jenis: 'Site', aksi: `data-buka="site|${s}"` })),
    ...Object.values(data.indikator).map((i) => ({ nama: i.nama, jenis: i.dept, aksi: `data-buka="indikator|${i.kode}"` })),
  ];
  kotakCari.addEventListener('input', () => {
    const kata = kotakCari.value.trim().toLowerCase();
    hasilCari.hidden = !kata;
    const cocok = BAHAN.filter((b) => b.nama.toLowerCase().includes(kata)).slice(0, 8);
    hasilCari.innerHTML = cocok.map((b) => `<button type="button" ${b.aksi}><span>${esc(b.nama)}</span><span class="text-sm">${b.jenis}</span></button>`).join('') || '<p class="mb-0 p-12 text-sm">Tidak ditemukan.</p>';
  });
  hasilCari.addEventListener('click', () => { hasilCari.hidden = true; kotakCari.value = ''; });
  document.getElementById('cari').addEventListener('keydown', (e) => {
    if (e.key === 'Escape') hasilCari.hidden = true;
    if (e.key === 'Enter' && e.target === kotakCari) { e.preventDefault(); hasilCari.querySelector('button')?.click(); }
  });

  document.querySelector('[data-theme-toggle]').addEventListener('click', () => setTimeout(gambar));
  addEventListener('popstate', () => { O.rincian.tutup(); bacaAlamat(); gambar(); });
  document.addEventListener('DOMContentLoaded', () => { bacaAlamat(); gambar(); setTimeout(tandaiMenu, 50); });
})();
