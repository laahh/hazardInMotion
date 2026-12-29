/* OHS 360: potongan tampilan di atas komponen WowDash (kartu, lencana, tabel, grafik ApexCharts). */
(() => {
  const { esc, angka, data } = O;
  let antrean = [];
  let terpasang = [];
  let nomor = 0;
  const tabelTercatat = new Map();

  const kartu = ({ judul, kanan = '', isi, badan = 'p-24' }) => `<div class="card h-100">
    ${judul ? `<div class="card-header border-bottom py-16 px-24 d-flex flex-wrap align-items-center justify-content-between gap-2"><h2 class="o-judul mb-0">${judul}</h2>${kanan}</div>` : ''}
    <div class="card-body ${badan}">${isi}</div></div>`;

  /** Panah menunjukkan arah angka, warna menunjukkan baik atau buruk. */
  function delta(p, des = 0) {
    if (!p) return '';
    if (p.beda === 0) return '<span class="o-delta" title="Sama dengan periode lalu">=</span>';
    const teks = angka(Math.abs(p.beda), des || (p.beda % 1 ? 1 : 0));
    return `<span class="o-delta ${p.membaik ? 'o-teks-baik' : 'o-teks-kritis'}" title="${p.membaik ? 'Membaik' : 'Memburuk'} dari periode lalu">${p.beda > 0 ? '▲' : '▼'} ${teks}</span>`;
  }

  const lencana = (teks, jenis) => `<span class="o-lencana o-${jenis}">${esc(teks)}</span>`;
  const NAMA = { baik: 'Sesuai target', perhatian: 'Perlu perhatian', kritis: 'Kritis', tanpa: 'Tanpa target', kosong: 'Belum ada data' };
  const lencanaStatus = (s) => lencana(NAMA[s], { tanpa: 'netral', kosong: 'netral' }[s] ?? s);
  const lencanaBatas = (x) => lencana(O.batas(x.sisaJam), x.sisaJam < 0 ? 'kritis' : x.sisaJam <= 24 ? 'perhatian' : 'netral');
  const teksBatas = (x) => `<span class="o-teks-${x.sisaJam < 0 ? 'kritis' : x.sisaJam <= 24 ? 'perhatian' : 'netral'}">${O.batas(x.sisaJam)}</span>`;
  const taut = (teks, buka, kelas = '') => `<button type="button" class="o-taut ${kelas}" data-buka="${esc(buka)}">${teks}</button>`;
  const batang = (persen, jenis = 'baik') => `<span class="o-batang"><span class="o-isi-${jenis}" style="width:${Math.max(0, Math.min(100, persen))}%"></span></span>`;

  /** Satu balok per indikator atau tugas. Yang bermasalah lebih tinggi, jadi terbaca tanpa bergantung pada warna. */
  const sisir = (daftar) => `<span class="o-sisir" aria-hidden="true">${daftar.map((s) => `<i class="s-${s === 'kosong' ? 'tanpa' : s}"></i>`).join('')}</span>`;
  /** Batang nilai dengan tanda posisi target. */
  function peluru(ind, v, status) {
    const t = O.targetPersen(ind);
    if (t === null || v === null) return '';
    return `<span class="o-peluru" aria-hidden="true"><span class="o-isi-${status}" style="width:${Math.max(0, Math.min(100, v))}%"></span><i style="left:${Math.min(100, t)}%"></i></span>`;
  }

  /** Garis kecil di dalam tabel; angkanya ada di rincian. */
  function percik(nilai) {
    const isi = nilai.map((v, i) => [i, v]).filter(([, v]) => v !== null);
    if (isi.length < 2) return '';
    const [min, max] = [Math.min(...isi.map((x) => x[1])), Math.max(...isi.map((x) => x[1]))];
    const xy = isi.map(([i, v]) => [4 + (i * 82) / (nilai.length - 1), max === min ? 12 : 21 - ((v - min) / (max - min)) * 18]);
    const [ax, ay] = xy.at(-1);
    return `<svg class="o-percik" viewBox="0 0 90 24" width="90" height="24" aria-hidden="true"><polyline points="${xy.map((p) => p.map((n) => n.toFixed(1)).join()).join(' ')}"/><circle cx="${ax}" cy="${ay}" r="3"/></svg>`;
  }

  /* ---------- Tabel: cari, urutkan, 25 baris lalu tampilkan semua, CSV ---------- */
  /** kolom: [{ judul, isi(baris), nilai?(baris), kanan?, kelas? }] */
  function tabel({ kolom, baris, cari = false, nama = 'data', batasBaris = 25, kosong = 'Tidak ada data pada filter ini.' }) {
    const id = `t${++nomor}`;
    tabelTercatat.set(id, { kolom, baris, batasBaris, nama, kosong, kata: '', urut: null, semua: false });
    const alat = cari ? `<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-16">
      <input type="search" class="form-control o-cari-tabel" data-cari-tabel="${id}" placeholder="Cari di tabel ini" aria-label="Cari di tabel ini">
      <button type="button" class="btn btn-outline-primary-600 btn-sm" data-csv="${id}">Unduh CSV</button></div>` : '';
    return `<div id="${id}">${alat}<div class="o-wadah-tabel">${isiTabel(id)}</div></div>`;
  }
  const teksPolos = (html) => String(html).replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();

  function barisTersaring(t) {
    const kata = t.kata.toLowerCase();
    const hasil = kata ? t.baris.filter((b) => t.kolom.some((k) => teksPolos(k.nilai?.(b) ?? k.isi(b)).toLowerCase().includes(kata) || teksPolos(k.isi(b)).toLowerCase().includes(kata))) : t.baris;
    if (!t.urut) return hasil;
    const ambil = (b) => { const k = t.kolom[t.urut.k]; return k.nilai ? k.nilai(b) : teksPolos(k.isi(b)); };
    return [...hasil].sort((a, b) => {
      const [x, y] = [ambil(a), ambil(b)];
      return t.urut.arah * (typeof x === 'number' && typeof y === 'number' ? x - y : String(x ?? '').localeCompare(String(y ?? ''), 'id', { numeric: true }));
    });
  }

  function isiTabel(id) {
    const t = tabelTercatat.get(id);
    const hasil = barisTersaring(t);
    if (!hasil.length) return `<p class="mb-0 py-16">${t.kata ? `Tidak ada yang cocok dengan “${esc(t.kata)}”.` : t.kosong}</p>`;
    const tampil = t.semua ? hasil : hasil.slice(0, t.batasBaris);
    const kepala = t.kolom.map((k, i) => `<th scope="col" class="${k.kanan ? 'text-end' : ''} ${k.kelas ?? ''}" ${t.urut?.k === i ? `aria-sort="${t.urut.arah > 0 ? 'ascending' : 'descending'}"` : ''}>${k.judul ? `<button type="button" data-urut="${id}|${i}">${k.judul}</button>` : ''}</th>`).join('');
    const badan = tampil.map((b) => `<tr>${t.kolom.map((k) => `<td class="${k.kanan ? 'text-end' : ''} ${k.kelas ?? ''}">${k.isi(b)}</td>`).join('')}</tr>`).join('');
    const sisa = hasil.length - tampil.length;
    return `<table class="table o-tabel mb-0"><thead><tr>${kepala}</tr></thead><tbody>${badan}</tbody></table>
      ${sisa > 0 ? `<button type="button" class="o-taut mt-16" data-semua="${id}">Tampilkan semua (${angka(hasil.length)})</button>` : ''}`;
  }

  function ubahTabel(id, ubah) {
    Object.assign(tabelTercatat.get(id), ubah);
    document.querySelector(`#${id} .o-wadah-tabel`).innerHTML = isiTabel(id);
  }
  function urutkan(id, k) {
    const { urut } = tabelTercatat.get(id);
    ubahTabel(id, { urut: { k, arah: urut?.k === k ? -urut.arah : 1 } });
    document.querySelector(`[data-urut="${id}|${k}"]`)?.focus();
  }
  function unduhCsv(id) {
    const t = tabelTercatat.get(id);
    const sel = (v) => `"${(/^[=+\-@]/.test(v) ? `'${v}` : v).replace(/"/g, '""')}"`;
    const isi = [t.kolom.map((k) => sel(teksPolos(k.judul))), ...barisTersaring(t).map((b) => t.kolom.map((k) => sel(teksPolos(k.isi(b)))))];
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([`\ufeff${isi.map((r) => r.join(',')).join('\r\n')}`], { type: 'text/csv' }));
    a.download = `ohs360-contoh-${t.nama}.csv`;
    a.click();
    setTimeout(() => URL.revokeObjectURL(a.href), 1000);
  }

  /* ---------- Grafik ApexCharts ---------- */
  const warna = (v) => getComputedStyle(document.documentElement).getPropertyValue(v).trim();
  function grafik(tinggi, opsi) {
    const id = `g${++nomor}`;
    antrean.push({ id, tinggi, opsi });
    return `<div id="${id}" style="min-height:${tinggi}px"></div>`;
  }
  const dasar = (tinggi) => ({
    chart: { height: tinggi, fontFamily: 'Inter, sans-serif', foreColor: warna('--text-secondary-light'), toolbar: { show: false }, zoom: { enabled: false }, animations: { enabled: false }, parentHeightOffset: 0 },
    grid: { borderColor: warna('--border-color'), strokeDashArray: 0, padding: { left: 8, right: 8, top: 0, bottom: 0 } },
    legend: { position: 'top', horizontalAlign: 'left', fontSize: '14px', markers: { radius: 3 }, itemMargin: { horizontal: 12 } },
    states: { hover: { filter: { type: 'none' } }, active: { filter: { type: 'none' } } },
    tooltip: { theme: document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light' },
  });
  function pasangGrafik() {
    terpasang = terpasang.filter((g) => { if (document.getElementById(g.id)) return true; g.bagan.destroy(); return false; });
    antrean.splice(0).forEach(({ id, tinggi, opsi }) => {
      const el = document.getElementById(id);
      if (!el) return;
      const d = dasar(tinggi); const o = opsi(warna);
      const bagan = new ApexCharts(el, { ...d, ...o, chart: { ...d.chart, ...o.chart }, tooltip: { ...d.tooltip, ...o.tooltip }, legend: { ...d.legend, ...o.legend }, grid: { ...d.grid, ...o.grid } });
      bagan.render();
      terpasang.push({ id, bagan });
    });
  }

  /** Batang tegak dengan angka di atasnya. */
  function grafikBatang({ nama, label, nilai, tinggi = 160, warnaBatang = '--o-isi-utama', tulis = (v) => angka(v), denganLabel = true }) {
    const ada = nilai.filter((v) => v !== null);
    return grafik(tinggi, (w) => ({
      fill: { opacity: 1 }, chart: { type: 'bar' }, series: [{ name: nama, data: nilai }], colors: [w(warnaBatang)],
      plotOptions: { bar: { columnWidth: '38%', borderRadius: 4, borderRadiusApplication: 'end', dataLabels: { position: 'top' } } },
      dataLabels: { enabled: true, offsetY: -22, formatter: (v) => (v === null ? '' : tulis(v)), style: { fontSize: '13px', fontWeight: 600, colors: [w('--text-primary-light')] } },
      xaxis: { categories: label, axisBorder: { show: false }, axisTicks: { show: false }, labels: { show: denganLabel, rotate: 0, trim: false, hideOverlappingLabels: false } },
      yaxis: { show: false, min: 0, max: Math.max(...ada, 1) * 1.3 }, grid: { yaxis: { lines: { show: false } }, padding: { left: 0, right: 0, top: 0 } },
      tooltip: { y: { formatter: (v) => (v === null ? 'Belum ada data' : tulis(v)) } },
    }));
  }

  function grafikTren(ind, daftarUnit, tinggi = 230) {
    const label = (ind.periode === 'bulan' ? data.bulan : data.minggu.map((m) => m.label));
    const nilai = label.map((_, t) => O.nilai(ind, t, daftarUnit));
    const ada = nilai.filter((v) => v !== null);
    const [min, max] = [Math.min(...ada), Math.max(...ada)];
    const jarak = Math.max((max - min) * 0.45, 1);
    const akhir = nilai.findLastIndex((v) => v !== null);
    // Cukup titik terakhir dan tertinggi yang ditulis; sisanya lewat tooltip.
    const ditulis = new Set([akhir, nilai.indexOf(max)]);
    return grafik(tinggi, (w) => ({
      chart: { type: 'area' }, series: [{ name: ind.nama, data: nilai }], colors: [w('--o-isi-utama')],
      stroke: { width: 2.5, curve: 'straight' }, fill: { type: 'gradient', gradient: { shade: 'light', shadeIntensity: 0, opacityFrom: 0.32, opacityTo: 0.04, stops: [0, 100] } },
      markers: { size: 0, strokeWidth: 0, hover: { size: 5 }, discrete: [{ seriesIndex: 0, dataPointIndex: akhir, fillColor: w('--o-isi-utama'), strokeColor: w('--white'), size: 6 }] },
      dataLabels: { enabled: true, offsetY: -8, background: { enabled: false }, style: { fontSize: '13px', fontWeight: 600, colors: [w('--text-primary-light')] }, formatter: (v, { dataPointIndex: n }) => (v === null || !ditulis.has(n) ? '' : O.format(ind, v)) },
      xaxis: { categories: label, axisBorder: { show: false }, axisTicks: { show: false }, tooltip: { enabled: false } },
      yaxis: { show: false, min: Math.max(0, min - jarak), max: max + jarak, tickAmount: 3 },
      grid: { padding: { left: 24, right: 24, top: 0 } }, tooltip: { y: { formatter: (v) => (v === null ? 'Belum ada data' : O.format(ind, v)) } },
    }));
  }

  Object.assign(O, { kartu, delta, lencana, lencanaStatus, lencanaBatas, teksBatas, taut, batang, sisir, peluru, percik, tabel, ubahTabel, urutkan, unduhCsv, grafik, grafikBatang, grafikTren, pasangGrafik });
})();
