/* Departemen: langkah yang dipegang sendiri, lengkap dengan semua programnya. */
(() => {
  const { data, state, esc } = O;

  /** Tanpa departemen terpilih: siapa memegang langkah mana. */
  function semua() {
    const u = O.unit();
    const sel = (d, l) => {
      const k = O.ukurLangkah(l.kode, u, { kodeDept: d.kode });
      if (!k.semua.length) return '<td class="o-sel"><span class="o-kosong">–</span></td>';
      const teks = k.dinilai.length ? `${k.dinilai.length - k.bawah.length}/${k.dinilai.length}` : `${k.semua.length}`;
      const arti = k.dinilai.length ? `${k.dinilai.length - k.bawah.length} dari ${k.dinilai.length} indikator sesuai target` : `${k.semua.length} indikator tanpa target`;
      return `<td class="o-sel" data-kolom="${esc(l.nama)}"><button type="button" class="o-${O.jenisLencana(k.status)}" title="${arti}" aria-label="${d.kode}, ${esc(l.nama)}: ${arti}" ${O.ke({ dept: d.kode, langkah: l.kode })}>${teks}</button></td>`;
    };
    const baris = data.departemen.map((d) => `<tr><th scope="row"><button type="button" class="o-taut" ${O.ke({ dept: d.kode })}>${d.kode}</button>${d.nama === d.kode ? '' : `<span class="o-sub">${esc(d.nama)}</span>`}</th>${data.langkah.map((l) => sel(d, l)).join('')}</tr>`).join('');
    return { judul: 'Semua departemen', isi: O.kartu({
      judul: 'Siapa memegang langkah mana', kanan: '<span class="o-legenda">Indikator sesuai target dari yang dinilai. Abu-abu: belum ada target</span>',
      isi: `<table class="table bordered-table o-tabel o-matriks-langkah mb-0"><thead><tr><th scope="col">Departemen</th>${data.langkah.map((l, n) => `<th scope="col" class="text-center">${n + 1}. ${esc(l.nama)}</th>`).join('')}</tr></thead><tbody>${baris}</tbody></table>`,
    }) };
  }

  /** Semua indikator departemen pada langkah ini, dikelompokkan per program. */
  function program(kode, u) {
    const daftar = O.indikatorLangkah(kode); const nama = [...new Set(daftar.map((i) => i.program))];
    const baris = (i) => {
      const t = O.titik(i);
      return `<tr><td>${O.taut(esc(i.nama), `indikator|${i.kode}`)}<span class="o-sub">${O.target(i) ? `Target ${O.target(i)}` : 'Belum ada target'}</span></td>
        <td><span class="d-block mb-4 text-nowrap"><span class="fw-semibold text-primary-light">${O.format(i, O.nilai(i, t, u))}</span> ${O.delta(O.perubahan(i, t, u))}</span>${O.lencanaStatus(O.status(i, t, u))}</td>
        <td class="d-none d-xl-table-cell">${O.percik(data.minggu.map((_, n) => O.nilai(i, n, u)))}</td>
        <td class="o-kolom-siapa">${O.siapa(i)}</td></tr>`;
    };
    return `<table class="table bordered-table o-tabel o-tabel-program mb-0"><thead><tr><th scope="col">Indikator</th><th scope="col">Nilai</th><th scope="col" class="d-none d-xl-table-cell">8 periode</th><th scope="col" class="o-kolom-siapa">Siapa menindak</th></tr></thead>
      <tbody>${nama.map((n) => `<tr class="o-kelompok"><th scope="colgroup" colspan="4">${esc(n)}</th></tr>${daftar.filter((i) => i.program === n).map(baris).join('')}`).join('')}</tbody></table>`;
  }

  /** Indikator departemen lain yang ikut dipengaruhi departemen ini. */
  function mendukung(d) {
    if (!d.mendukung.length) return '';
    return `<div class="mt-24">${O.kartu({ judul: 'Indikator departemen lain yang kami dukung', isi: O.tabelIndikator(d.mendukung.map((k) => data.indikator[k]), O.unit(), { denganLangkah: true }) })}</div>`;
  }

  O.halaman.departemen = () => {
    if (!state.dept) return semua();
    const d = O.dept(state.dept); const kode = O.langkahAktif();
    return {
      judul: d.nama,
      kanan: `<button type="button" class="o-taut text-sm" ${O.ke({ dept: '' })}>Semua departemen</button>`,
      isi: O.rantai(O.bacaMingguan) + O.isiLangkah(O.duaKolom(O.diMana(O.bacaLokasi), program(kode, O.unit()))) + mendukung(d),
    };
  };
})();
