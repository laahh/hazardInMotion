/* OHS 360: papan enam langkah (kolom) dan site, mitra, atau departemen (baris), lalu isi langkah di bawahnya. */
(() => {
  const { data, state, esc, angka } = O;
  const NAMA_JENIS = { tanpa: 'netral', kosong: 'netral' };
  const jenis = (s) => NAMA_JENIS[s] ?? s;
  const ke = (ubah) => `data-ke='${esc(JSON.stringify(ubah))}'`;
  const BOBOT = { kritis: 100, perhatian: 10 };

  /**
   * kepala: nama baris pertama (seluruh lingkup). baca(kode) -> { angka, ubah?, ket, visual, catatan, status } untuk kepala langkah.
   * baris: [{ nama, sub?, ubah, dipilih?, sel(kode) -> { angka, visual?, arti, ubah } | null }]
   */
  function papan({ kepala, kembali = '', baca, baris, legenda = '' }) {
    const aktif = O.langkahAktif(); const punya = O.dipegang();
    const kolom = data.langkah.map((l) => (punya.includes(l.kode) ? 'minmax(0, 1fr)' : 'minmax(0, .62fr)')).join(' ');
    const langkah = data.langkah.map((l, n) => {
      const nomor = `<span class="o-rel"><span class="o-nomor">${n + 1}</span></span><span class="o-langkah-nama">${esc(l.nama)}</span>`;
      if (!punya.includes(l.kode)) return `<li><div class="o-langkah o-langkah-mati">${nomor}<span class="o-ket">Tidak ada program ${esc(state.dept)}</span></div></li>`;
      const b = baca(l.kode);
      return `<li><button type="button" class="o-langkah ${l.kode === aktif ? 'aktif' : ''}" ${ke({ langkah: l.kode })} ${l.kode === aktif ? 'aria-current="step"' : ''}>
        ${nomor}<span class="o-langkah-angka"><span class="o-angka">${b.angka}</span> ${b.ubah ?? ''}</span><span class="o-ket">${esc(b.ket)}</span>
        <span class="o-langkah-visual">${b.visual ?? ''}</span><span class="o-catatan o-teks-${jenis(b.status)}">${esc(b.catatan)}</span></button></li>`;
    }).join('');
    const sel = (b) => data.langkah.map((l) => {
      const x = punya.includes(l.kode) ? b.sel(l.kode) : null; const kelas = l.kode === aktif ? 'aktif' : '';
      if (!x) return `<span class="o-petak ${kelas}"><span class="o-kosong">–</span></span>`;
      return `<button type="button" class="o-petak ${kelas}" ${ke(x.ubah)} title="${esc(x.arti)}" aria-label="${esc(`${b.nama}, ${l.nama}: ${x.angka.replace(/<[^>]*>/g, '')}, ${x.arti}`)}"><span class="o-petak-angka">${x.angka}</span>${x.visual ?? ''}</button>`;
    }).join('');
    return `<section class="card o-papan" style="--kolom:${kolom}" aria-label="Papan enam langkah">
      <nav class="o-baris-papan o-kepala-papan" aria-label="Enam langkah"><div class="o-pojok">${kembali}<span class="o-pojok-nama">${esc(kepala)}</span></div><ol class="o-rantai">${langkah}</ol></nav>
      ${baris.map((b) => `<div class="o-baris-papan o-situs ${b.dipilih ? 'dipilih' : ''}"><button type="button" class="o-situs-nama" ${ke(b.ubah)} ${b.dipilih === undefined ? '' : `aria-pressed="${b.dipilih}"`}>${esc(b.nama)}${b.sub ? `<span class="o-sub">${esc(b.sub)}</span>` : ''}</button>${sel(b)}</div>`).join('')}
      ${legenda ? `<footer class="o-kaki-papan">${legenda}</footer>` : ''}</section>`;
  }

  /** Baris papan: daftar site; setelah site dipilih menjadi mitra di site itu. sel(unit, kode) mengisi petak. */
  function barisLokasi(sel, urut) {
    const kelompok = state.site
      ? O.unit({ site: state.site }).map((u) => { const m = data.unit[u].mitra; const dipilih = state.mitra === m; return { nama: O.mitraPendek(m), unit: [u], dipilih, ubah: { mitra: dipilih ? '' : m }, buka: { mitra: m } }; })
      : O.site.map((s) => ({ nama: s, unit: O.unit({ site: s, mitra: state.mitra }), ubah: { site: s }, buka: { site: s } })).filter((k) => k.unit.length);
    return kelompok.map((k) => ({ ...k, urut: urut(k.unit), sel: (kode) => { const x = sel(k.unit, kode); return x && { ...x, ubah: { ...k.buka, langkah: kode } }; } })).sort((a, b) => b.urut - a.urut);
  }
  const lingkup = () => ({
    kepala: state.site || (state.mitra ? O.mitraPendek(state.mitra) : 'Semua site'),
    kembali: state.site ? `<button type="button" class="o-taut o-kembali-site" ${ke({ site: '', mitra: '' })}><i class="ri-arrow-left-line"></i> Semua site</button>` : '',
  });

  /* ---------- Bacaan mingguan: Manajemen dan Departemen ---------- */
  const artiUkur = (k) => (k.bawah.length ? `${k.bawah.length} dari ${k.dinilai.length} di bawah target` : k.dinilai.length ? 'Sesuai target' : 'Belum ada target');
  const KOSONG = '<span class="o-kosong">–</span>';
  /** Merah hanya bila memang ada indikator kritis, supaya tulisan dan baloknya sewarna. */
  const nada = (k) => (k.rinci.includes('kritis') ? 'kritis' : 'netral');
  const petakRasio = (k) => ({ angka: k.dinilai.length ? rasio(k) : KOSONG, visual: O.sisir(k.rinci), arti: artiUkur(k) });
  const rasio = (k) => (k.dinilai.length ? `${k.dinilai.length - k.bawah.length}/${k.dinilai.length}` : angka(k.semua.length));

  /** Yang belum punya target hanya ikut digambar saat melihat satu departemen, supaya papan utama tetap tenang. */
  const garis = (k) => O.sisir(state.dept ? k.rinci : k.rinci.filter((s) => s !== 'tanpa' && s !== 'kosong'));

  function bacaMingguan(kode) {
    const u = O.unit(); const k = O.ukurLangkah(kode, u);
    const dasar = { visual: garis(k), catatan: artiUkur(k), status: nada(k) };
    if (state.dept) return { ...dasar, angka: rasio(k), ket: k.dinilai.length ? 'indikator sesuai target' : 'indikator dipantau' };
    const x = O.utama(kode, u);
    return { ...dasar, angka: x.teks, ubah: O.delta(x.ubah), ket: x.ket };
  }
  function petakMingguan(u, kode) {
    const k = O.ukurLangkah(kode, u);
    if (state.dept) return petakRasio(k);
    const { v, teks } = O.utama(kode, u);
    return { angka: v === null ? KOSONG : teks, visual: garis(k), arti: artiUkur(k) };
  }
  const beratUnit = (u) => O.jumlah(O.dipegang().flatMap((kode) => O.ukurLangkah(kode, u).rinci.map((s) => BOBOT[s] ?? 0)));
  const legenda = (denganTanpa) => `<span>Satu balok untuk satu indikator:</span> ${[['kritis', 'Kritis'], ['perhatian', 'Perlu perhatian'], ['baik', 'Sesuai target'], ...(denganTanpa ? [['tanpa', 'Belum ada target']] : [])].map(([s, t]) => `<span class="o-kunci">${O.sisir([s])}${t}</span>`).join('')}`;
  const papanMingguan = () => papan({ ...lingkup(), baca: bacaMingguan, baris: barisLokasi(petakMingguan, beratUnit), legenda: legenda(Boolean(state.dept)) });

  /** Judul langkah, isi, lalu jalan ke langkah sebelum dan sesudahnya. */
  function isiLangkah(isi, kanan = '') {
    const kode = O.langkahAktif(); const l = O.langkah(kode); const punya = O.dipegang(); const n = punya.indexOf(kode);
    const tombol = (k, kelas, teks) => (k ? `<button type="button" class="btn ${kelas}" ${ke({ langkah: k })}>${teks}</button>` : '<span></span>');
    return `<section class="card o-isi-langkah" aria-labelledby="judul-langkah">
      <header class="o-isi-kepala"><div><h2 class="o-judul-langkah mb-0" id="judul-langkah">${O.nomorLangkah(kode)}. ${esc(l.nama)}</h2><p class="mb-0">${esc(l.tanya)}</p></div>${kanan}</header>
      <div class="o-isi-badan">${isi}</div>
      ${punya.length > 1 ? `<footer class="o-isi-kaki">${tombol(punya[n - 1], 'btn-outline-primary-600', `<i class="ri-arrow-left-line"></i> ${esc(O.langkah(punya[n - 1])?.nama)}`)}${tombol(punya[n + 1], 'btn-primary-600', `Lanjut: ${esc(O.langkah(punya[n + 1])?.nama)} <i class="ri-arrow-right-line"></i>`)}</footer>` : ''}</section>`;
  }

  /** Tindakan paling mendesak untuk satu indikator pada filter sekarang. */
  const tindakanIndikator = (i) => O.tindakan({ site: state.site, mitra: state.mitra }).filter((x) => x.jenis === 'gap' && x.indikator === i.kode);
  function siapa(i) {
    const [x, ...lain] = tindakanIndikator(i);
    if (!x) return O.diBawahTarget(i, O.titik(i), O.unit()) ? '<span class="o-teks-kritis fw-medium">Belum ada tindakan</span>' : '–';
    return `${O.taut(esc(x.pic), `tindakan|${x.id}`)} <span class="o-batas">${O.teksBatas(x)}</span><span class="o-sub">${esc(x.saran)}${lain.length ? ` Ada ${lain.length} tindakan lain.` : ''}</span>`;
  }
  function terlemah(i) {
    const u = O.unit(); const [x] = O.urutUnit(i, O.titik(i), u);
    return x && u.length > 1 ? `terlemah di ${O.namaUnit(x.u)}` : '';
  }
  /** Nilai, arahnya, dan jaraknya ke target. */
  function nilaiTarget(i, u = O.unit()) {
    const t = O.titik(i); const v = O.nilai(i, t, u);
    return `<span class="o-nilai"><span class="o-nilai-angka">${O.format(i, v)}</span> ${O.delta(O.perubahan(i, t, u))}</span>${O.peluru(i, v, O.status(i, t, u))}<span class="o-sub">${O.target(i) ? `Target ${O.target(i)}` : 'Belum ada target'}</span>`;
  }

  /** Langkah dengan bagian terbesar di bawah target, untuk kalimat pembuka. */
  function palingBocor(u = O.unit()) {
    return O.dipegang().map((kode) => ({ l: O.langkah(kode), k: O.ukurLangkah(kode, u) })).filter(({ k }) => k.bawah.length)
      .sort((a, b) => b.k.bawah.length / b.k.dinilai.length - a.k.bawah.length / a.k.dinilai.length || b.k.bawah.length - a.k.bawah.length)[0];
  }

  Object.assign(O, { papan, papanMingguan, barisLokasi, lingkup, rasio, petakRasio, nada, artiUkur, legenda, isiLangkah, siapa, terlemah, nilaiTarget, palingBocor, ke, jenisLencana: jenis });
})();
