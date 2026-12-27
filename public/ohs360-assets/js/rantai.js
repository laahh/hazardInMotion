/* OHS 360: rantai enam langkah dan kerangka isinya. Dipakai sama oleh semua sudut pandang. */
(() => {
  const { data, state, esc, angka } = O;
  const NAMA_JENIS = { tanpa: 'netral', kosong: 'netral' };
  const jenis = (s) => NAMA_JENIS[s] ?? s;
  const ke = (ubah) => `data-ke='${esc(JSON.stringify(ubah))}'`;

  /** baca(kode) -> { angka, ket, ubah?, lencana, status } untuk setiap langkah. */
  function rantai(baca) {
    const aktif = O.langkahAktif(); const punya = O.dipegang();
    const sel = data.langkah.map((l, n) => {
      const kepala = `<span class="o-langkah-nama"><span class="o-nomor">${n + 1}</span>${esc(l.nama)}</span>`;
      if (!punya.includes(l.kode)) return `<li><div class="o-langkah o-langkah-mati">${kepala}<span class="o-ket">Tidak ada program ${state.dept}</span></div></li>`;
      const b = baca(l.kode);
      return `<li><button type="button" class="o-langkah ${l.kode === aktif ? 'aktif' : ''}" ${ke({ langkah: l.kode })} ${l.kode === aktif ? 'aria-current="step"' : ''}>
        ${kepala}<span class="o-langkah-angka">${b.angka} ${b.ubah ?? ''}</span><span class="o-ket">${esc(b.ket)}</span>${O.lencana(b.lencana, jenis(b.status))}</button></li>`;
    }).join('');
    return `<nav aria-label="Enam langkah"><ol class="o-rantai">${sel}</ol></nav>`;
  }

  /** Bacaan mingguan: angka utama, atau hitungan indikator bila sedang disaring per departemen. */
  function bacaMingguan(kode) {
    const u = O.unit(); const k = O.ukurLangkah(kode, u);
    const lencana = k.bawah.length ? `${k.bawah.length}${state.dept ? '' : `/${k.dinilai.length}`} di bawah target` : k.dinilai.length ? 'Sesuai target' : 'Tanpa target';
    if (state.dept) return { angka: k.dinilai.length ? `${k.dinilai.length - k.bawah.length}/${k.dinilai.length}` : angka(k.semua.length), ket: k.dinilai.length ? 'indikator sesuai target' : 'indikator dipantau', lencana, status: k.status };
    const x = O.utama(kode, u);
    return { angka: x.teks, ubah: O.delta(x.ubah), ket: x.ket, lencana, status: k.status };
  }

  /** Judul langkah, isi, lalu jalan ke langkah sebelum dan sesudahnya. */
  function isiLangkah(isi, kanan = '') {
    const kode = O.langkahAktif(); const l = O.langkah(kode); const punya = O.dipegang(); const n = punya.indexOf(kode);
    const kaki = punya.length > 1;
    const tombol = (k, kelas, teks) => (k ? `<button type="button" class="btn ${kelas}" ${ke({ langkah: k })}>${teks}</button>` : '<span></span>');
    return `<section class="card o-isi-langkah" aria-labelledby="judul-langkah">
      <header class="o-isi-kepala"><div><h2 class="o-judul-langkah mb-0" id="judul-langkah">${O.nomorLangkah(kode)}. ${esc(l.nama)}</h2><p class="mb-0">${esc(l.tanya)}</p></div>${kanan}</header>
      ${isi}
      ${kaki ? `<footer class="o-isi-kaki">${tombol(punya[n - 1], 'btn-outline-primary-600', `<i class="ri-arrow-left-line"></i> ${esc(O.langkah(punya[n - 1])?.nama)}`)}${tombol(punya[n + 1], 'btn-primary-600', `Lanjut: ${esc(O.langkah(punya[n + 1])?.nama)} <i class="ri-arrow-right-line"></i>`)}</footer>` : ''}</section>`;
  }

  /**
   * "Di mana": daftar site; setelah site dipilih menjadi daftar mitra di site itu.
   * baca(unit) -> { nilai, lencana, status, urut }
   */
  function diMana(baca, kelas = '') {
    const perMitra = Boolean(state.site);
    const kelompok = perMitra
      ? O.unit({ site: state.site }).map((u) => ({ nama: O.mitraPendek(data.unit[u].mitra), unit: [u], dipilih: state.mitra === data.unit[u].mitra, ubah: { mitra: state.mitra === data.unit[u].mitra ? '' : data.unit[u].mitra } }))
      : O.site.map((s) => ({ nama: s, unit: O.unit({ site: s, mitra: state.mitra }), ubah: { site: s } })).filter((k) => k.unit.length);
    const baris = kelompok.map((k) => ({ ...k, ...baca(k.unit) })).sort((a, b) => b.urut - a.urut);
    return `<div class="${kelas}"><h3 class="o-judul-kecil">Di mana${perMitra ? ` di ${esc(state.site)}` : ''}</h3>
      ${perMitra ? `<button type="button" class="o-taut text-sm mb-8" ${ke({ site: '', mitra: '' })}><i class="ri-arrow-left-line"></i> Semua site</button>` : ''}
      ${baris.map((k) => `<button type="button" class="o-lokasi ${k.dipilih ? 'aktif' : ''}" ${ke(k.ubah)} ${perMitra ? `aria-pressed="${k.dipilih}"` : ''}>
        <span class="fw-semibold text-primary-light">${esc(k.nama)}</span><span class="o-lokasi-nilai">${k.nilai}</span>${O.lencana(k.lencana, jenis(k.status))}</button>`).join('')}</div>`;
  }

  /** Bacaan "Di mana" untuk sudut pandang mingguan. */
  function bacaLokasi(u) {
    const kode = O.langkahAktif(); const k = O.ukurLangkah(kode, u);
    const urutan = { kritis: 2000, perhatian: 1000, baik: 100, tanpa: 0 }[k.status];
    return { nilai: state.dept ? '' : O.utama(kode, u).teks, lencana: k.dinilai.length ? (k.bawah.length ? `${k.bawah.length} di bawah target` : 'Sesuai') : 'Tanpa target', status: k.status, urut: urutan + k.kejadian * 100 + k.bawah.length };
  }

  const duaKolom = (kiri, kanan) => `<div class="o-dua">${kiri}<div class="o-apa">${kanan}</div></div>`;

  /** Tindakan paling mendesak untuk satu indikator pada filter sekarang. */
  const tindakanIndikator = (i) => O.tindakan({ site: state.site, mitra: state.mitra }).filter((x) => x.jenis === 'gap' && x.indikator === i.kode);
  function siapa(i) {
    const [x, ...lain] = tindakanIndikator(i);
    if (!x) return O.diBawahTarget(i, O.titik(i), O.unit()) ? O.lencana('Belum ada tindakan', 'kritis') : '–';
    return `${O.taut(esc(x.pic), `tindakan|${x.id}`)} ${O.lencanaBatas(x)}<span class="o-sub">${esc(x.saran)}${lain.length ? ` Ada ${lain.length} tindakan lain.` : ''}</span>`;
  }
  function terlemah(i) {
    const u = O.unit(); const [x] = O.urutUnit(i, O.titik(i), u);
    return x && u.length > 1 ? `terlemah di ${O.namaUnit(x.u)}` : '';
  }

  Object.assign(O, { rantai, bacaMingguan, isiLangkah, diMana, bacaLokasi, duaKolom, siapa, terlemah, ke, jenisLencana: jenis });
})();
