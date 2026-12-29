/* Evaluator: apakah langkah ini membaik, apakah tindakannya berdampak, dan bagaimana dibanding insiden. */
(() => {
  const { data, state, esc, angka } = O;
  const KELAS = { baik: 'o-baik', perhatian: 'o-perhatian', kritis: 'o-kritis' };
  const JARAK = 4; // minggu pembanding pada rantai
  const bagian = (judul, isi, kanan = '') => `<div class="o-bagian"><div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2"><h3 class="o-judul-kecil">${judul}</h3>${kanan}</div>${isi}</div>`;

  /** Persentase pasangan indikator dan unit yang memenuhi target. */
  function capaian(kode, minggu, u = O.unit()) {
    const skor = O.indikatorLangkah(kode).flatMap((i) => u.map((x) => O.skor(i, i.data[x]?.[O.titik(i, minggu)] ?? null))).filter((s) => s !== null);
    return skor.length ? Math.round((skor.filter((s) => s >= 4).length / skor.length) * 100) : null;
  }

  /** Capaian minggu ini dan selisihnya dari empat minggu sebelumnya. */
  function gerak(kode, u = O.unit()) {
    const awal = Math.max(0, state.minggu - JARAK); const kini = capaian(kode, state.minggu, u); const lalu = capaian(kode, awal, u);
    return { kini, beda: kini === null || lalu === null ? 0 : kini - lalu, sejak: data.minggu[awal].label };
  }
  const arti = ({ beda, sejak }) => (beda ? `${beda > 0 ? 'Naik' : 'Turun'} ${Math.abs(beda)} poin dari ${sejak}` : `Sama dengan ${sejak}`);
  const panah = ({ beda }) => (beda ? O.delta({ beda, membaik: beda > 0 }) : '');
  function baca(kode) {
    const g = gerak(kode);
    if (g.kini === null) return { angka: '–', ket: 'belum ada target', catatan: 'Tidak dinilai', status: 'netral' };
    return { angka: `${g.kini}%`, ubah: panah(g), ket: 'capaian target', visual: O.batang(g.kini, 'utama'), catatan: arti(g), status: g.beda < 0 ? 'kritis' : g.beda > 0 ? 'baik' : 'netral' };
  }
  function petak(u, kode) {
    const g = gerak(kode, u);
    return g.kini === null ? null : { angka: `${g.kini}%`, visual: `${O.batang(g.kini, 'utama')}<span class="o-petak-ubah">${panah(g)}</span>`, arti: `capaian target, ${arti(g).toLowerCase()}` };
  }
  const urut = (u) => -(O.rata(O.dipegang().map((k) => capaian(k, state.minggu, u)).filter((v) => v !== null)) ?? 999);
  function simpulan() {
    const semua = O.dipegang().map((k) => gerak(k)).filter((g) => g.kini !== null);
    if (!semua.length) return 'Belum ada target yang bisa dinilai pada filter ini.';
    const [naik, turun] = [semua.filter((g) => g.beda > 0).length, semua.filter((g) => g.beda < 0).length];
    return `Sejak ${semua[0].sejak}, capaian target <b>naik di ${naik} langkah</b> dan <b>turun di ${turun} langkah</b>.`;
  }

  /* ---------- Leading di atas, insiden di bawah, minggu yang sama sejajar ---------- */
  function banding(kode, u) {
    const minggu = data.minggu.slice(0, state.minggu + 1).map((m) => m.label);
    const seri = minggu.map((_, m) => capaian(kode, m, u));
    const atas = seri.some((v) => v !== null)
      ? `<p class="o-label-grafik">Capaian target</p>${O.grafikBatang({ nama: 'Capaian target', label: minggu, nilai: seri, tulis: (v) => `${v}%`, denganLabel: false })}`
      : '<p>Belum ada target pada langkah ini.</p>';
    return bagian('Capaian langkah ini dan jumlah insiden per minggu', `${atas}<p class="o-label-grafik">Insiden diinvestigasi</p>${O.grafikBatang({ nama: 'Insiden', label: minggu, nilai: minggu.map((_, m) => O.insiden(m, u).length), warnaBatang: '--o-isi-kritis' })}`, O.taut('Daftar insiden', 'insiden|'));
  }

  /* ---------- Nilai per indikator dan site ---------- */
  function matriks(kode, u) {
    const nilaiSkor = (i) => O.rata(u.map((x) => O.skor(i, i.data[x]?.[O.titik(i)] ?? null)).filter((s) => s !== null));
    const baris = O.indikatorLangkah(kode).map((i) => ({ i, s: nilaiSkor(i) })).sort((a, b) => (a.s ?? 9) - (b.s ?? 9));
    const kolom = O.site.map((s) => [s, O.unit({ site: s, mitra: state.mitra })]).filter(([s, unit]) => unit.length && (!state.site || s === state.site));
    const sel = (i, unit) => {
      const t = O.titik(i); const v = O.nilai(i, t, unit);
      return `<td class="o-sel">${v === null ? '<span class="o-kosong">–</span>' : `<button type="button" class="${KELAS[O.status(i, t, unit)] ?? 'o-polos'}" data-buka="indikator|${i.kode}${unit.length === 1 ? `|${unit[0]}` : ''}">${O.format(i, v)}</button>`}</td>`;
    };
    const isi = baris.map(({ i, s }) => `<tr><th scope="row">${O.taut(esc(i.nama), `indikator|${i.kode}`)}<span class="o-sub">${i.dept}, ${i.asal === 'score_card' ? 'Score Card' : 'mingguan'}${O.target(i) ? `, target ${O.target(i)}` : ', tanpa target'}</span></th>
      <td class="text-end"><span class="fw-semibold text-primary-light">${s === null ? '–' : angka(s, 1)}</span></td>${kolom.map(([, unit]) => sel(i, unit)).join('')}</tr>`).join('');
    return bagian('Nilai per indikator dan site, terendah dulu', `<table class="table o-tabel o-matriks o-matriks-sc mb-0"><thead><tr><th scope="col">Indikator</th><th scope="col" class="text-end" title="Skala 1 sampai 4">Nilai</th>${kolom.map(([s]) => `<th scope="col" class="text-center o-kolom-site">${s}</th>`).join('')}</tr></thead><tbody>${isi}</tbody></table>`,
      '<span class="o-legenda"><span class="o-kotak o-kritis"></span>Nilai 1 <span class="o-kotak o-perhatian"></span>Nilai 2–3 <span class="o-kotak o-baik"></span>Nilai 4</span>');
  }

  /* ---------- Hasil tindakan: tiga titik sebelum dan sesudah selesai ---------- */
  function ukur(x) {
    const i = data.indikator[x.indikator]; const seri = i.data[x.unit];
    const rata = (a, b) => { const isi = seri.slice(Math.max(0, a), b).filter((v) => v !== null); return isi.length ? Math.round(O.rata(isi) * 10) / 10 : null; };
    const sebelum = rata(x.titik - 3, x.titik); const sesudah = rata(x.titik + 1, x.titik + 4);
    const membaik = sebelum !== null && sesudah !== null && sebelum !== sesudah && (sesudah > sebelum) === (i.arah === 'naik');
    const capai = O.skor(i, sesudah);
    return { ...x, i, sebelum, sesudah, hasil: sebelum === sesudah && capai >= 4 ? 'tetap' : !membaik ? 'belum' : capai >= 4 ? 'efektif' : capai === null ? 'naik' : 'membaik' };
  }
  const HASIL = { efektif: ['Efektif', 'baik'], membaik: ['Membaik, belum capai target', 'perhatian'], naik: ['Membaik, tanpa target', 'info'], tetap: ['Tetap di target', 'netral'], belum: ['Belum berdampak', 'kritis'] };
  const tulis = (x, v) => (v === null ? '–' : x.i.cacah ? angka(v, 1) : O.format(x.i, v));
  O.tabelHasil = (daftar) => O.tabel({
    baris: daftar.map(ukur), nama: 'hasil-tindakan', kosong: 'Belum ada tindakan selesai pada langkah dan filter ini.', kolom: [
      { judul: 'Tindakan', isi: (x) => `<span class="fw-medium text-primary-light">${esc(x.tindakan)}</span><span class="o-sub">${O.namaUnit(x.unit)}, selesai ${O.labelTitik(x.i, x.titik)}</span>`, nilai: (x) => x.tindakan },
      { judul: 'Indikator', isi: (x) => O.taut(esc(x.i.nama), `indikator|${x.i.kode}|${x.unit}`), kelas: 'd-none d-md-table-cell' },
      { judul: 'Sebelum', kanan: true, nilai: (x) => x.sebelum, isi: (x) => tulis(x, x.sebelum) },
      { judul: 'Sesudah', kanan: true, nilai: (x) => x.sesudah, isi: (x) => `<span class="fw-semibold text-primary-light">${tulis(x, x.sesudah)}</span>` },
      { judul: 'Hasil', isi: (x) => O.lencana(...HASIL[x.hasil]) },
    ],
  });
  const hasil = (kode, u) => bagian('Apakah tindakannya berdampak', O.tabelHasil(data.selesai.filter((x) => O.langkahDari[x.indikator] === kode && u.includes(x.unit) && (!state.dept || data.indikator[x.indikator].dept === state.dept))));

  /* ---------- Bahasan khusus per langkah ---------- */
  const jamTidur = () => bagian('Gagal PVT menurut jam tidur, semua site', O.grafikBatang({
    nama: 'Gagal PVT', label: ['< 5 jam', '5–6 jam', '6–7 jam', '7–8 jam', '> 8 jam'], nilai: data.jamTidur.map((x) => x.gagal), tinggi: 330, tulis: (v) => `${angka(v, 1)}%`,
  }));

  function mutuLaporan(u) {
    const f = (k, v) => (k.satuan === '%' ? `${angka(v, 1)}%` : `${angka(v, 1)} ${k.satuan}`);
    const isi = data.kualitas.map((k) => {
      const [safety, lain] = [0, 1].map((n) => O.rata(u.map((x) => k.nilai[x][n]))); const max = Math.max(safety, lain) * 1.05;
      return `<tr><th scope="row">${esc(k.nama)}<span class="o-sub">${k.arah === 'naik' ? 'Makin tinggi makin baik' : 'Makin rendah makin baik'}</span></th>
        <td><span class="o-hadir">${O.batang((safety / max) * 100, 'utama')}<span>${f(k, safety)}</span></span></td><td><span class="o-hadir">${O.batang((lain / max) * 100, 'netral')}<span>${f(k, lain)}</span></span></td></tr>`;
    }).join('');
    return bagian('Mutu laporan pengawas safety dan non-safety', `<table class="table o-tabel o-rapat mb-0"><thead><tr><th scope="col">Ukuran</th><th scope="col">Safety</th><th scope="col">Non-safety</th></tr></thead><tbody>${isi}</tbody></table>`);
  }

  function investigasi(u) {
    const daftar = O.insiden(null, u); const layer = ['Layer 1', 'Layer 2', 'Layer 3', 'Layer 4'];
    if (!daftar.length) return bagian('Hasil investigasi 8 minggu', '<p class="mb-0">Tidak ada insiden pada filter ini.</p>');
    const total = O.jumlah(daftar.map((x) => x.tindakan)); const admin = O.jumlah(daftar.map((x) => x.administratif));
    const batang = (nama, v, dari, j) => `<div class="mb-16"><div class="d-flex justify-content-between mb-8"><span>${nama}</span><span class="fw-semibold text-primary-light">${v} dari ${dari}</span></div>${O.batang((v / dari) * 100, j)}</div>`;
    return bagian('Lapisan yang gagal, 8 minggu', layer.map((l) => batang(l, daftar.filter((x) => x.layer === l).length, daftar.length, 'utama')).join(''))
      + bagian('Jenis tindakan dari investigasi', batang('Administratif dan APD', admin, total, 'perhatian') + batang('Rekayasa dan eliminasi', total - admin, total, 'baik'));
  }
  const KHUSUS = { siap: jamTidur, temuan: mutuLaporan, insiden: investigasi };

  O.halaman.evaluator = () => {
    const kode = O.langkahAktif(); const u = O.unit(); const sc = O.skorScoreCard(u);
    return {
      judul: 'Evaluasi program', sub: `${data.minggu[0].label} sampai ${data.minggu[state.minggu].label}, 2026`,
      kanan: sc === null ? '' : O.taut(`Score Card ${angka(sc, 2)} dari 4`, 'scorecard'),
      simpulan: simpulan(),
      isi: O.papan({ ...O.lingkup(), baca, baris: O.barisLokasi(petak, urut), legenda: '<span>Persentase indikator yang memenuhi target. Panah: perubahan dalam empat minggu</span>' })
        + O.isiLangkah(`<div class="o-tumpuk-bagian"><div class="o-dua o-dua-sama">${banding(kode, u)}<div>${KHUSUS[kode]?.(u) ?? hasil(kode, u)}</div></div>${matriks(kode, u)}${KHUSUS[kode] ? hasil(kode, u) : ''}</div>`),
    };
  };
})();
