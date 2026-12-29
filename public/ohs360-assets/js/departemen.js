/* Departemen: langkah yang dipegang sendiri, lengkap dengan semua programnya. */
(() => {
  const { data, state, esc } = O;

  /** Tanpa departemen terpilih: siapa memegang langkah mana. */
  function semua() {
    const u = O.unit();
    const baris = data.departemen.map((d) => {
      const ukur = Object.fromEntries(data.langkah.map((l) => [l.kode, O.ukurLangkah(l.kode, u, { kodeDept: d.kode })]));
      return { nama: d.kode, sub: d.nama === d.kode ? '' : d.nama, ubah: { dept: d.kode }, bocor: O.jumlah(Object.values(ukur).map((k) => k.bawah.length)),
        sel: (kode) => { const k = ukur[kode]; return k.semua.length ? { ...O.petakRasio(k), ubah: { dept: d.kode, langkah: kode } } : null; } };
    });
    const baca = (kode) => { const k = O.ukurLangkah(kode, u, { kodeDept: '' }); return { angka: O.rasio(k), ket: 'indikator sesuai target', visual: O.sisir(k.rinci), catatan: O.artiUkur(k), status: O.nada(k) }; };
    const bermasalah = baris.filter((b) => b.bocor); const puncak = [...bermasalah].sort((a, b) => b.bocor - a.bocor)[0];
    return {
      judul: 'Semua departemen',
      simpulan: puncak ? `<b>${bermasalah.length} dari ${baris.length} departemen</b> punya indikator di bawah target. Terbanyak di <b>${puncak.nama}</b>, ${puncak.bocor} indikator.` : 'Semua indikator yang dinilai sesuai target.',
      isi: O.papan({ kepala: 'Semua departemen', baca, baris, legenda: O.legenda(true) })
        + O.isiLangkah(O.tabelIndikator(O.indikatorLangkah(O.langkahAktif()), u)),
    };
  }

  /** Semua indikator departemen pada langkah ini, dikelompokkan per program. */
  function program(kode, u) {
    const daftar = O.indikatorLangkah(kode); const nama = [...new Set(daftar.map((i) => i.program))];
    const baris = (i) => `<tr><td>${O.taut(esc(i.nama), `indikator|${i.kode}`)}<span class="o-sub">${esc(O.terlemah(i))}</span></td>
        <td class="o-kolom-nilai">${O.nilaiTarget(i, u)}</td>
        <td class="d-none d-lg-table-cell">${O.percik((i.periode === 'bulan' ? data.bulan : data.minggu).map((_, t) => O.nilai(i, t, u)))}</td>
        <td class="o-kolom-siapa">${O.siapa(i)}</td></tr>`;
    return `<table class="table o-tabel o-tabel-program mb-0"><thead><tr><th scope="col">Indikator</th><th scope="col" class="o-kolom-nilai">Nilai</th><th scope="col" class="d-none d-lg-table-cell">8 periode</th><th scope="col" class="o-kolom-siapa">Siapa menindak</th></tr></thead>
      ${nama.map((n) => `<tbody><tr class="o-kelompok"><th scope="colgroup" colspan="4">${esc(n)}</th></tr>${daftar.filter((i) => i.program === n).map(baris).join('')}</tbody>`).join('')}</table>`;
  }

  /** Indikator departemen lain yang ikut dipengaruhi departemen ini. */
  function mendukung(d) {
    if (!d.mendukung.length) return '';
    return `<div class="mt-24">${O.kartu({ judul: 'Indikator departemen lain yang kami dukung', isi: O.tabelIndikator(d.mendukung.map((k) => data.indikator[k]), O.unit(), { denganLangkah: true }) })}</div>`;
  }

  function simpulan(u) {
    const ukur = O.dipegang().map((k) => O.ukurLangkah(k, u)); const dinilai = O.jumlah(ukur.map((k) => k.dinilai.length)); const bawah = O.jumlah(ukur.map((k) => k.bawah.length));
    if (!dinilai) return 'Indikator departemen ini belum punya target.';
    const x = O.palingBocor(u);
    return `<b>${dinilai - bawah} dari ${dinilai} indikator</b> sesuai target.${x && ukur.length > 1 ? ` Paling bocor di <b>${esc(x.l.nama)}</b>.` : ''}`;
  }

  O.halaman.departemen = () => {
    if (!state.dept) return semua();
    const d = O.dept(state.dept); const u = O.unit();
    return {
      judul: d.nama, simpulan: simpulan(u),
      kanan: `<button type="button" class="o-taut" ${O.ke({ dept: '' })}><i class="ri-arrow-left-line"></i> Semua departemen</button>`,
      isi: O.papanMingguan() + O.isiLangkah(program(O.langkahAktif(), u)) + mendukung(d),
    };
  };
})();
