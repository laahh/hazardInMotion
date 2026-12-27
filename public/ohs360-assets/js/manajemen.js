/* Manajemen: langkah mana yang bocor, di mana, dan siapa yang menindak. Ringkasan saja. */
(() => {
  const { data, state, esc, angka } = O;
  const BATAS = 5;

  function kolomMasalah(daftar) {
    if (!daftar.length) return '<p class="mb-0">Tidak ada indikator di bawah target pada langkah ini.</p>';
    return O.tabel({
      baris: daftar, batasBaris: BATAS, nama: 'masalah', kolom: [
        { judul: 'Apa yang bocor', isi: (i) => `${O.taut(esc(i.nama), `indikator|${i.kode}`)}<span class="o-sub">${[i.dept, O.terlemah(i)].filter(Boolean).join(', ')}</span>`, nilai: (i) => i.nama },
        { judul: 'Nilai', isi: (i) => `<span class="fw-semibold text-primary-light">${O.format(i, O.nilai(i, O.titik(i), O.unit()))}</span> ${O.delta(O.perubahan(i, O.titik(i), O.unit()))}<span class="o-sub text-nowrap">Target ${O.target(i)}</span>`, nilai: (i) => O.nilai(i, O.titik(i), O.unit()) },
        { judul: 'Siapa menindak', isi: O.siapa },
      ],
    });
  }

  /** Arah angka utama langkah ini. */
  function tren(kode, u) {
    const l = O.langkah(kode);
    if (state.dept) return '';
    const minggu = data.minggu.slice(0, state.minggu + 1);
    const isi = l.utama
      ? O.grafikTren(data.indikator[l.utama], u, 170)
      : O.grafikBatang({ nama: 'Insiden', label: minggu.map((m) => m.label), nilai: minggu.map((_, m) => O.insiden(m, u).length), warnaBatang: '--danger-600' });
    const satuan = l.utama && data.indikator[l.utama].periode === 'bulan' ? '8 bulan' : `${l.utama ? 8 : minggu.length} minggu`;
    return `<h3 class="o-judul-kecil mb-0">${esc(l.ket[0].toUpperCase() + l.ket.slice(1))}, ${satuan}</h3><div class="mb-16">${isi}</div>`;
  }

  /** Langkah terakhir dibuka dengan kejadiannya, lalu laju tahunan. */
  function insiden(u) {
    if (state.dept) return '';
    const daftar = O.insiden(state.minggu, u);
    const baris = daftar.map((x) => `<li><span class="fw-semibold text-primary-light">${esc(x.kategori)}</span> ${x.hipo ? O.lencana('HIPO', 'kritis') : ''}<span class="o-sub">${O.namaUnit(x.unit)}, ${esc(x.mekanisme.toLowerCase())}</span></li>`).join('');
    const laju = `<dl class="o-laju"><div class="o-laju-judul">2026 vs 2025<br>semua site</div>${data.laju.map((l) => `<div title="${esc(l.arti)}"><dt>${l.nama}</dt><dd>${angka(l.ini, l.ini % 1 ? (l.ini < 0.1 ? 2 : 1) : 0)} <span class="o-delta ${l.ini <= l.lalu ? 'o-baik' : 'o-kritis'}">${l.ini <= l.lalu ? '▼' : '▲'} dari ${angka(l.lalu, l.lalu % 1 ? (l.lalu < 0.1 ? 2 : 1) : 0)}</span></dd></div>`).join('')}</dl>`;
    return `<div class="d-flex justify-content-between"><h3 class="o-judul-kecil">Kejadian ${data.minggu[state.minggu].label}</h3>${O.taut('Insiden 8 minggu', 'insiden|')}</div>
      ${baris ? `<ul class="o-kejadian">${baris}</ul>` : '<p>Tidak ada insiden minggu ini.</p>'}${laju}<div class="mb-24"></div>`;
  }

  O.halaman.manajemen = () => {
    const kode = O.langkahAktif(); const u = O.unit();
    return {
      judul: state.dept ? `Ringkasan OHS, ${state.dept}` : 'Ringkasan OHS',
      isi: O.rantai(O.bacaMingguan) + O.isiLangkah(O.duaKolom(O.diMana(O.bacaLokasi), `${tren(kode, u)}${kode === 'insiden' ? insiden(u) : ''}${kolomMasalah(O.ukurLangkah(kode, u).bawah)}`)),
    };
  };
})();
