/* OHS 360: data, filter, dan aturan angka yang dipakai semua sudut pandang. */
window.O = (() => {
  const data = JSON.parse(document.getElementById('data-ohs360').textContent);
  const AKHIR = data.minggu.length - 1;
  const BAWAAN = { sudut: 'manajemen', dept: '', site: '', mitra: '', minggu: AKHIR, langkah: 'masuk', shift: 'siang' };
  const state = { ...BAWAAN };

  const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const angka = (n, des = 0) => n.toLocaleString('id-ID', { minimumFractionDigits: des, maximumFractionDigits: des });
  const rata = (daftar) => (daftar.length ? daftar.reduce((a, b) => a + b, 0) / daftar.length : null);
  const jumlah = (daftar) => daftar.reduce((a, b) => a + b, 0);
  const dept = (kode) => data.departemen.find((d) => d.kode === kode);

  /** Nomor unit (pasangan site-mitra) yang lolos filter. */
  function unit(syarat = state) {
    return data.unit.flatMap((u, i) =>
      (!syarat.site || u.site === syarat.site) && (!syarat.mitra || u.mitra === syarat.mitra) ? [i] : []);
  }

  /** Minggu ke-berapa menjadi titik data: indikator bulanan memakai bulan dari minggu itu. */
  const titik = (ind, minggu = state.minggu) => (ind.periode === 'bulan' ? data.minggu[minggu].bulan : minggu);
  const labelTitik = (ind, t) => (ind.periode === 'bulan' ? data.bulan[t] : data.minggu[t].label);

  /** Gabungan beberapa unit. Cacah dijumlahkan, sisanya dirata-ratakan. Kosong tidak dianggap nol. */
  function nilai(ind, t, daftarUnit) {
    if (t < 0) return null;
    const isi = daftarUnit.map((u) => ind.data[u]?.[t]).filter((v) => v !== null && v !== undefined);
    if (!isi.length) return null;
    return ind.cacah ? jumlah(isi) : Math.round(rata(isi) * 10) / 10;
  }

  /** Nilai 1-4 menurut band Score Card. null bila tidak punya band. */
  function skor(ind, v) {
    if (v === null || !ind.band) return null;
    const a = ind.ambang;
    const naik = (x1, x2, x3) => (v >= x3 ? 4 : v >= x2 ? 3 + (v - x2) / (x3 - x2) : v >= x1 ? 2 + (v - x1) / (x2 - x1) : 1);
    switch (ind.band) {
      case 'naik': return Math.min(4, naik(a[0], a[1], a[2]));
      case 'turun': return v <= a[0] ? 4 : v <= a[1] ? 3 : v <= a[2] ? 2 : 1;
      case 'cacah': return v <= 0 ? 4 : v <= a[0] ? 3 : v <= a[1] ? 2 : 1;
      case 'biner': return v >= 100 ? 4 : 1;
      case 'rekayasa': return v > a[1] ? 4 : v >= a[1] ? 3 : v >= a[0] ? 2 : 1;
      case 'target_naik': return v >= a[0] ? 4 : v >= a[0] * 0.85 ? 2.5 : 1;
      case 'target_turun': return v <= a[0] ? 4 : v <= a[0] * 1.25 ? 2.5 : 1;
      default: return null;
    }
  }

  /** Untuk beberapa unit, cacah dinilai per unit lalu dirata-ratakan agar jumlah besar tidak otomatis kritis. */
  function status(ind, t, daftarUnit) {
    const v = nilai(ind, t, daftarUnit);
    if (v === null) return 'kosong';
    if (!ind.band) return 'tanpa';
    if (ind.band === 'cacah' && daftarUnit.length > 1) {
      const s = rata(daftarUnit.map((u) => ind.data[u]?.[t]).filter((x) => x != null).map((x) => skor(ind, x)));
      return s >= 4 ? 'baik' : s >= 2 ? 'perhatian' : 'kritis';
    }
    const s = skor(ind, v);
    return s >= 4 ? 'baik' : s >= 2 ? 'perhatian' : 'kritis';
  }

  function format(ind, v) {
    if (v === null) return 'Belum ada data';
    if (ind.satuan === '%') return `${angka(v, v % 1 ? 1 : 0)}%`;
    return angka(v, ind.cacah || v % 1 === 0 ? 0 : 1);
  }

  function target(ind) {
    const a = ind.ambang;
    const s = ind.satuan === '%' ? '%' : '';
    switch (ind.band) {
      case 'naik': return a[2] >= 100 ? '100%' : `≥ ${a[2]}%`;
      case 'turun': return a[0] === 0 ? '0%' : `≤ ${a[0]}%`;
      case 'cacah': return '0';
      case 'biner': return '100%';
      case 'rekayasa': return `> ${a[1]}%`;
      case 'target_naik': return a[0] >= 100 ? `100${s}` : `≥ ${a[0]}${s}`;
      case 'target_turun': return `≤ ${a[0]}${s}`;
      default: return null;
    }
  }

  /** Target sebagai angka persen, hanya untuk indikator yang makin tinggi makin baik. */
  function targetPersen(ind) {
    if (ind.satuan !== '%') return null;
    return { naik: ind.ambang?.[2], biner: 100, rekayasa: ind.ambang?.[1], target_naik: ind.ambang?.[0] }[ind.band] ?? null;
  }

  function perubahan(ind, t, daftarUnit) {
    const kini = nilai(ind, t, daftarUnit);
    const lalu = nilai(ind, t - 1, daftarUnit);
    if (kini === null || lalu === null) return null;
    const beda = Math.round((kini - lalu) * 10) / 10;
    return { beda, membaik: beda === 0 ? null : (beda > 0) === (ind.arah === 'naik') };
  }

  const indikator = (kodeDept) => Object.values(data.indikator).filter((i) => !kodeDept || i.dept === kodeDept);
  /** Rata-rata nilai Score Card (1-4). Parameter tanpa band dan data kosong tidak ikut. */
  const skorScoreCard = (daftarUnit, minggu = state.minggu) => rata(indikator().filter((i) => i.asal === 'score_card' && i.band)
    .flatMap((i) => daftarUnit.map((u) => skor(i, i.data[u]?.[titik(i, minggu)] ?? null)))
    .filter((s) => s !== null));

  const insiden = (minggu, daftarUnit) => data.insiden.filter((x) => (minggu === null || x.minggu === minggu) && daftarUnit.includes(x.unit));
  const site = [...new Set(data.unit.map((u) => u.site))];
  const mitra = [...new Set(data.unit.map((u) => u.mitra))];

  const mitraPendek = (nama) => nama.replace(/^PT /, '').replace('Berau Coal', 'BC');
  /** Minecont selalu ditulis per site dan perusahaan, misalnya GMO – PAMA. */
  const namaUnit = (u) => `${data.unit[u].site} – ${mitraPendek(data.unit[u].mitra)}`;

  /** Unit dari yang terburuk menurut arah indikator. */
  const urutUnit = (ind, t, daftarUnit) => daftarUnit
    .map((u) => ({ u, v: ind.data[u]?.[t] ?? null })).filter((x) => x.v !== null)
    .sort((a, b) => (ind.arah === 'naik' ? a.v - b.v : b.v - a.v));
  const diBawahTarget = (ind, t, daftarUnit) => ['kritis', 'perhatian'].includes(status(ind, t, daftarUnit));

  function batas(jam) {
    if (jam === 0) return 'Sekarang';
    const n = Math.abs(jam); const teks = n < 48 ? `${n} jam` : `${Math.round(n / 24)} hari`;
    return jam < 0 ? `Lewat ${teks}` : `${teks} lagi`;
  }

  /** Tindakan yang belum selesai pada lingkup filter, paling mendesak dulu. */
  const tindakan = (syarat = state) => data.tindakan
    .filter((x) => x.status !== 'selesai' && unit(syarat).includes(x.unit) && (!syarat.dept || x.dept === syarat.dept))
    .sort((a, b) => a.sisaJam - b.sisaJam);

  /* ---------- Enam langkah: orang masuk sampai insiden ---------- */
  const langkah = (kode) => data.langkah.find((l) => l.kode === kode);
  const langkahDari = Object.fromEntries(data.langkah.flatMap((l) => l.indikator.map((k) => [k, l.kode])));
  const indikatorLangkah = (kode, kodeDept = state.dept) => langkah(kode).indikator.map((k) => data.indikator[k]).filter((i) => !kodeDept || i.dept === kodeDept);
  const nomorLangkah = (kode) => data.langkah.findIndex((l) => l.kode === kode) + 1;

  /** Langkah yang punya program pada filter departemen; langkah aktif selalu salah satunya. */
  const dipegang = (kodeDept = state.dept) => data.langkah.map((l) => l.kode).filter((k) => indikatorLangkah(k, kodeDept).length);
  function langkahAktif() {
    const punya = dipegang();
    return punya.includes(state.langkah) ? state.langkah : punya[0];
  }

  const URUTAN = { kritis: 0, perhatian: 1, baik: 2, tanpa: 3, kosong: 4 };
  /** Seberapa bocor satu langkah. Kritis bila ada insiden atau separuh indikatornya di bawah target. */
  function ukurLangkah(kode, daftarUnit, { kodeDept = state.dept, minggu = state.minggu } = {}) {
    const semua = indikatorLangkah(kode, kodeDept);
    const nilaiSkor = (i) => skor(i, nilai(i, titik(i, minggu), daftarUnit)) ?? 9;
    const dinilai = semua.filter((i) => ['baik', 'perhatian', 'kritis'].includes(status(i, titik(i, minggu), daftarUnit)));
    const bawah = dinilai.filter((i) => diBawahTarget(i, titik(i, minggu), daftarUnit)).sort((a, b) => nilaiSkor(a) - nilaiSkor(b));
    const kejadian = kode === 'insiden' && !kodeDept ? insiden(minggu, daftarUnit).length : 0;
    const s = kejadian || (dinilai.length && bawah.length / dinilai.length >= 1 / 2) ? 'kritis' : bawah.length ? 'perhatian' : dinilai.length ? 'baik' : 'tanpa';
    /* Status setiap indikator, yang terburuk dulu. */
    const rinci = semua.map((i) => status(i, titik(i, minggu), daftarUnit)).sort((a, b) => URUTAN[a] - URUTAN[b]);
    return { semua, dinilai, bawah, kejadian, rinci, status: s };
  }

  /** Satu angka yang mewakili langkah. Parameter Score Card dihitung bulanan, jadi bulannya ikut ditulis. */
  function utama(kode, daftarUnit, minggu = state.minggu) {
    const l = langkah(kode);
    if (!l.utama) {
      const [kini, lalu] = [insiden(minggu, daftarUnit).length, insiden(minggu - 1, daftarUnit).length];
      return { v: kini, teks: angka(kini), ket: l.ket, ubah: { beda: kini - lalu, membaik: kini === lalu ? null : kini < lalu } };
    }
    const i = data.indikator[l.utama]; const t = titik(i, minggu); const v = nilai(i, t, daftarUnit);
    return { v, teks: v === null ? '–' : format(i, v), ket: i.periode === 'bulan' ? `${l.ket}, ${data.bulan[t]}` : l.ket, ubah: perubahan(i, t, daftarUnit) };
  }

  /** 0 sampai <1, selalu sama untuk kunci yang sama. */
  function acak(kunci) {
    let h = 2166136261;
    for (const c of String(kunci)) h = Math.imul(h ^ c.charCodeAt(0), 16777619);
    h = Math.imul(h ^ (h >>> 15), 2246822507); h = Math.imul(h ^ (h >>> 13), 3266489909);
    return ((h ^ (h >>> 16)) >>> 0) / 4294967296;
  }

  return { data, state, BAWAAN, AKHIR, halaman: {}, esc, angka, rata, jumlah, dept, unit, titik, labelTitik, nilai, skor, status, format, target, targetPersen, perubahan, indikator, skorScoreCard, insiden, site, mitra, mitraPendek, namaUnit, urutUnit, diBawahTarget, batas, tindakan, acak, langkah, langkahDari, indikatorLangkah, nomorLangkah, dipegang, langkahAktif, ukurLangkah, utama };
})();
