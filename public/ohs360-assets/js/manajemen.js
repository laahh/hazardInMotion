/* Manajemen: langkah mana yang bocor, di mana, dan siapa yang menindak. Ringkasan saja. */
(() => {
  const { data, state, esc, angka } = O;
  const BATAS = 5;

  function masalah(daftar) {
    const isi = daftar.length ? O.tabel({
      baris: daftar, batasBaris: BATAS, nama: 'masalah', kolom: [
        { judul: 'Indikator', isi: (i) => `${O.taut(esc(i.nama), `indikator|${i.kode}`)}<span class="o-sub">${[i.dept, O.terlemah(i)].filter(Boolean).join(', ')}</span>`, nilai: (i) => i.nama },
        { judul: 'Nilai', kelas: 'o-kolom-nilai', isi: (i) => O.nilaiTarget(i), nilai: (i) => O.nilai(i, O.titik(i), O.unit()) },
        { judul: 'Siapa menindak', isi: O.siapa },
      ],
    }) : '<p class="mb-0">Tidak ada indikator di bawah target pada langkah ini.</p>';
    return `<h3 class="o-judul-kecil">Apa yang bocor</h3>${isi}`;
  }

  /** Arah angka utama langkah ini. */
  function tren(kode, u) {
    const l = O.langkah(kode); const minggu = data.minggu.slice(0, state.minggu + 1);
    const isi = l.utama
      ? O.grafikTren(data.indikator[l.utama], u, 220)
      : O.grafikBatang({ nama: 'Insiden', label: minggu.map((m) => m.label), nilai: minggu.map((_, m) => O.insiden(m, u).length), warnaBatang: '--o-isi-kritis', tinggi: 220 });
    const satuan = l.utama && data.indikator[l.utama].periode === 'bulan' ? '8 bulan' : `${l.utama ? 8 : minggu.length} minggu`;
    return `<h3 class="o-judul-kecil">${esc(l.ket[0].toUpperCase() + l.ket.slice(1))}, ${satuan}</h3>${isi}`;
  }

  /** Langkah terakhir dibuka dengan kejadiannya. */
  function kejadian(u) {
    const baris = O.insiden(state.minggu, u).map((x) => `<li><span class="fw-semibold text-primary-light">${esc(x.kategori)}</span> ${x.hipo ? O.lencana('HIPO', 'kritis') : ''}<span class="o-sub">${O.namaUnit(x.unit)}, ${esc(x.mekanisme.toLowerCase())}</span></li>`).join('');
    return `<div class="d-flex justify-content-between align-items-baseline"><h3 class="o-judul-kecil">Kejadian ${data.minggu[state.minggu].label}</h3>${O.taut('Insiden 8 minggu', 'insiden|')}</div>
      ${baris ? `<ul class="o-kejadian">${baris}</ul>` : '<p class="mb-24">Tidak ada insiden minggu ini.</p>'}`;
  }
  function laju() {
    const tulis = (v) => angka(v, v % 1 ? (v < 0.1 ? 2 : 1) : 0);
    return `<h3 class="o-judul-kecil mt-24">2026 dibanding 2025, semua site</h3><dl class="o-laju">${data.laju.map((l) => `<div title="${esc(l.arti)}"><dt>${l.nama}</dt><dd><span class="o-nilai-angka">${tulis(l.ini)}</span><span class="o-delta ${l.ini <= l.lalu ? 'o-teks-baik' : 'o-teks-kritis'}">${l.ini <= l.lalu ? '▼' : '▲'} dari ${tulis(l.lalu)}</span></dd></div>`).join('')}</dl>`;
  }

  function simpulan(u) {
    const x = O.palingBocor(u);
    const bocor = x ? `<b>${esc(x.l.nama)}</b> paling bocor: ${x.k.bawah.length} dari ${x.k.dinilai.length} indikator di bawah target.` : 'Semua indikator yang dinilai sesuai target.';
    if (state.dept) return bocor;
    const [kini, lalu] = [O.insiden(state.minggu, u).length, O.insiden(state.minggu - 1, u).length];
    const arah = kini === lalu ? 'sama dengan' : `${kini < lalu ? 'turun' : 'naik'} ${Math.abs(kini - lalu)} dari`;
    return `${bocor} ${kini ? `<b>${kini} insiden</b>` : 'Tidak ada insiden'} minggu ini, ${arah} minggu lalu.`;
  }

  O.halaman.manajemen = () => {
    const kode = O.langkahAktif(); const u = O.unit(); const daftar = masalah(O.ukurLangkah(kode, u).bawah);
    const isi = state.dept ? `<div class="o-apa">${daftar}</div>`
      : `<div class="o-dua"><div>${tren(kode, u)}${kode === 'insiden' ? laju() : ''}</div><div class="o-apa">${kode === 'insiden' ? kejadian(u) : ''}${daftar}</div></div>`;
    return { judul: state.dept ? `Ringkasan OHS, ${state.dept}` : 'Ringkasan OHS', simpulan: simpulan(u), isi: O.papanMingguan() + O.isiLangkah(isi) };
  };
})();
