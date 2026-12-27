/* OHS 360: modal rincian bertingkat. Setiap angka di halaman bermuara ke sini, lengkap dengan jalan kembali. */
(() => {
  const { data, state, esc, angka, namaUnit } = O;
  const el = document.getElementById('rincian');
  const modal = new bootstrap.Modal(el);
  let tumpukan = [];

  const fakta = (daftar) => `<dl class="o-fakta">${daftar.filter(Boolean).map(([k, v]) => `<div><dt>${k}</dt><dd>${v}</dd></div>`).join('')}</dl>`;
  const bagian = (judul, isi) => `<section class="mt-24"><h3 class="o-judul-kecil">${judul}</h3>${isi}</section>`;

  /* ---------- Daftar yang dipakai di beberapa rincian ---------- */
  const tabelIndikator = (daftar, daftarUnit, { denganLangkah, ...lain } = {}) => O.tabel({
    baris: daftar, nama: 'indikator', ...lain, kolom: [
      { judul: 'Indikator', isi: (i) => O.taut(esc(i.nama), `indikator|${i.kode}`), nilai: (i) => i.nama },
      { judul: 'Departemen', isi: (i) => i.dept, kelas: 'd-none d-md-table-cell' },
      ...(denganLangkah ? [{ judul: 'Langkah', isi: (i) => esc(O.langkah(O.langkahDari[i.kode]).nama), kelas: 'd-none d-md-table-cell' }] : []),
      { judul: 'Nilai', kanan: true, nilai: (i) => O.nilai(i, O.titik(i), daftarUnit) ?? -1, isi: (i) => `<span class="fw-semibold text-primary-light">${O.format(i, O.nilai(i, O.titik(i), daftarUnit))}</span> ${O.delta(O.perubahan(i, O.titik(i), daftarUnit))}` },
      { judul: 'Target', kanan: true, isi: (i) => O.target(i) ?? '–', kelas: 'text-nowrap d-none d-md-table-cell' },
      { judul: 'Status', isi: (i) => O.lencanaStatus(O.status(i, O.titik(i), daftarUnit)) },
    ],
  });
  const tabelTindakan = (daftar, lain = {}) => O.tabel({
    baris: daftar, nama: 'tindakan', kosong: 'Belum ada tindakan.', ...lain, kolom: [
      { judul: 'Batas', isi: O.lencanaBatas, nilai: (x) => x.sisaJam },
      { judul: 'Masalah', isi: (x) => `${O.taut(esc(x.masalah), `tindakan|${x.id}`)}<span class="o-sub">${x.objek ? `${x.objek}, ` : ''}${namaUnit(x.unit)}</span>`, nilai: (x) => x.masalah },
      { judul: 'PIC', isi: (x) => esc(x.pic), kelas: 'd-none d-md-table-cell' },
      { judul: 'Status', isi: (x) => O.lencana(x.status === 'diproses' ? 'Diproses' : 'Terbuka', x.status === 'diproses' ? 'info' : 'netral') },
    ],
  });
  const tabelInsiden = (daftar) => O.tabel({
    baris: daftar, nama: 'insiden', cari: daftar.length > 6, kosong: 'Tidak ada insiden pada periode ini.', kolom: [
      { judul: 'Minggu', isi: (x) => data.minggu[x.minggu].label },
      { judul: 'Site – mitra', isi: (x) => namaUnit(x.unit) },
      { judul: 'Kategori', isi: (x) => `${esc(x.kategori)}${x.hipo ? ` ${O.lencana('HIPO', 'kritis')}` : ''}` },
      { judul: 'Mekanisme', isi: (x) => esc(x.mekanisme), kelas: 'd-none d-md-table-cell' },
      { judul: 'Lapisan gagal', isi: (x) => x.layer, kelas: 'd-none d-md-table-cell' },
    ],
  });

  const tabelOrang = (daftar, denganStatus = false) => O.tabel({
    baris: daftar, cari: true, nama: 'orang', batasBaris: denganStatus ? 25 : 12, kosong: 'Tidak ada orang dengan status ini.', kolom: [
      { judul: 'SID', isi: (o) => O.taut(O.orang.simpan(o).sid, `orang|${o.sid}`), nilai: (o) => o.sid },
      { judul: 'Jabatan', isi: (o) => o.jabatan }, { judul: 'Site – mitra', isi: (o) => namaUnit(o.unit) },
      { judul: 'Roster', isi: (o) => o.roster, kelas: 'd-none d-md-table-cell' }, { judul: 'Tap masuk', isi: (o) => o.tap ?? '–' },
      ...(denganStatus ? [{ judul: 'Status', isi: (o) => O.lencana(data.statusOrang[o.status].nama, o.status === 'hadir' ? 'baik' : 'netral'), kelas: 'd-none d-md-table-cell' }] : []),
    ],
  });

  /* ---------- Jenis rincian ---------- */
  const JENIS = {
    indikator(kode, kodeUnit) {
      const i = data.indikator[kode]; const t = O.titik(i);
      const u = kodeUnit ? [Number(kodeUnit)] : O.unit();
      const p = O.perubahan(i, t, u); const terkait = O.tindakan({ ...state, dept: '' }).filter((x) => x.indikator === kode && u.includes(x.unit));
      const selesai = data.selesai.filter((x) => x.indikator === kode);
      return {
        judul: esc(i.nama), sub: `Langkah ${O.nomorLangkah(O.langkahDari[kode])}, ${esc(O.langkah(O.langkahDari[kode]).nama)}. ${i.dept}, program ${esc(i.program)}${kodeUnit ? `, ${namaUnit(u[0])}` : ''}`,
        isi: `${fakta([
          [i.periode === 'bulan' ? `Bulan ${data.bulan[t]}` : data.minggu[t].label, `<span class="o-besar">${O.format(i, O.nilai(i, t, u))}</span> ${O.delta(p)}`],
          ['Target', O.target(i) ?? 'Belum ditetapkan'], ['Status', O.lencanaStatus(O.status(i, t, u))], ['Jenis', i.jenis === 'leading' ? 'Leading' : 'Lagging'],
        ])}
        ${bagian(i.periode === 'bulan' ? 'Tren 8 bulan' : 'Tren 8 minggu', O.grafikTren(i, u))}
        ${kodeUnit ? '' : bagian('Per site – mitra, terburuk dulu', O.tabel({
          baris: O.urutUnit(i, t, u), batasBaris: 8, nama: 'per-unit', kosong: 'Belum ada data pada filter ini.', kolom: [
            { judul: 'Site – mitra', isi: (x) => O.taut(namaUnit(x.u), `indikator|${kode}|${x.u}`) },
            { judul: 'Nilai', kanan: true, nilai: (x) => x.v, isi: (x) => `<span class="fw-semibold text-primary-light">${O.format(i, x.v)}</span> ${O.delta(O.perubahan(i, t, [x.u]))}` },
            { judul: 'Status', isi: (x) => O.lencanaStatus(O.status(i, t, [x.u])) },
          ],
        }))}
        ${bagian('Tindakan berjalan', tabelTindakan(terkait))}
        ${selesai.length ? bagian('Hasil tindakan sebelumnya', O.tabelHasil(selesai)) : ''}`,
        kaki: tombolKe(`Buka langkah ${esc(O.langkah(O.langkahDari[kode]).nama)}`, { langkah: O.langkahDari[kode], dept: state.sudut === 'departemen' || state.dept === i.dept ? i.dept : '' }),
      };
    },

    /** Satu site menyusuri enam langkah yang sama. */
    site(nama) {
      const u = O.unit({ site: nama, mitra: state.mitra });
      const baris = data.langkah.map((l) => ({ l, k: O.ukurLangkah(l.kode, u, { kodeDept: '' }), x: O.utama(l.kode, u) }));
      const sc = O.skorScoreCard(u);
      return {
        judul: nama, sub: `${u.map((x) => O.mitraPendek(data.unit[x].mitra)).join(', ')}${sc === null ? '' : `. Score Card ${angka(sc, 2)} dari 4`}`,
        isi: `${O.tabel({ baris, nama: 'langkah-site', kolom: [
          { judul: 'Langkah', isi: ({ l }) => `<button type="button" class="o-taut" ${O.ke({ site: nama, langkah: l.kode, dept: '', ...(state.sudut === 'departemen' && { sudut: 'manajemen' }) })}>${O.nomorLangkah(l.kode)}. ${esc(l.nama)}</button>`, nilai: ({ l }) => O.nomorLangkah(l.kode) },
          { judul: 'Angka utama', isi: ({ x }) => `<span class="fw-semibold text-primary-light">${x.teks}</span> ${esc(x.ket)}` },
          { judul: 'Di bawah target', nilai: ({ k }) => k.bawah.length, isi: ({ k }) => O.lencana(k.dinilai.length ? `${k.bawah.length} dari ${k.dinilai.length}` : 'Belum dinilai', O.jenisLencana(k.status)) },
        ] })}
          ${bagian('Tindakan berjalan', tabelTindakan(O.tindakan({ site: nama, mitra: state.mitra }), { batasBaris: 8 }))}`,
      };
    },

    insiden(minggu) {
      const m = minggu === '' || minggu === undefined ? null : Number(minggu); const daftar = O.insiden(m, O.unit());
      return { judul: m === null ? 'Insiden 8 minggu' : `Insiden ${data.minggu[m].label}`, sub: m === null ? '' : data.minggu[m].rentang, isi: tabelInsiden(m === null ? [...daftar].reverse() : daftar) };
    },

    scorecard() {
      return { judul: 'Rata-rata Score Card per site', sub: 'Skala 1 sampai 4', isi: O.tabel({
        baris: O.site.map((s) => ({ nama: s, skor: O.skorScoreCard(O.unit({ site: s, mitra: state.mitra })) })).filter((k) => k.skor !== null).sort((a, b) => a.skor - b.skor), nama: 'score-card', kosong: 'Site ini tidak dinilai di Score Card.',
        kolom: [{ judul: 'Site', isi: (k) => O.taut(k.nama, `site|${k.nama}`) }, { judul: 'Nilai', nilai: (k) => k.skor, kanan: true, isi: (k) => angka(k.skor, 2) }, { judul: '', isi: (k) => O.batang(k.skor * 25, k.skor >= 3 ? 'baik' : 'perhatian') }],
      }) };
    },

    tindakan(id) {
      const x = data.tindakan.find((t) => t.id === Number(id)); const i = data.indikator[x.indikator];
      const pilihan = ['terbuka', 'diproses', 'selesai'].map((s) => `<button type="button" class="btn btn-sm ${x.status === s ? 'btn-primary-600' : 'btn-outline-primary-600'}" data-status="${x.id}|${s}" aria-pressed="${x.status === s}">${{ terbuka: 'Terbuka', diproses: 'Diproses', selesai: 'Selesai' }[s]}</button>`).join('');
      const gap = `${O.taut(esc(i.nama), `indikator|${i.kode}|${x.unit}`)} <span class="fw-semibold text-primary-light">${O.format(i, O.nilai(i, O.titik(i), [x.unit]))}</span>${O.target(i) ? `, target ${O.target(i)}` : ''}`;
      return {
        judul: esc(x.masalah), sub: `${x.objek ? `${x.objek}, ` : ''}${namaUnit(x.unit)}`,
        isi: `<ol class="o-alur"><li><b>Gap</b><span>${gap}</span></li>
          <li><b>Penyebab</b><span>${esc(x.masalah)}${x.jabatan ? ` ${O.taut(x.objek, `orang|${x.objek}|${x.id}`)}` : x.objek ? ` (${x.objek})` : ''}</span></li>
          <li><b>Tindakan</b><span>${esc(x.saran)}</span></li>
          <li><b>Hasil</b><span>${x.status === 'selesai' ? 'Dinilai pada periode berikutnya' : 'Menunggu tindakan selesai'}</span></li></ol>
          ${fakta([['Langkah', esc(O.langkah(O.langkahDari[x.indikator]).nama)], ['PIC', esc(x.pic)], ['Departemen', x.dept], ['Batas waktu', O.lencanaBatas(x)]])}
          <div class="d-flex flex-wrap align-items-center gap-2 mt-24"><span class="fw-medium me-8">Status</span>${pilihan}</div>`,
      };
    },

    /** kunci: status dipisah koma, atau "semua". */
    daftarOrang(kunci, site) {
      const status = kunci === 'semua' ? O.orang.SEMUA : kunci.split(',');
      const daftar = O.orang.daftar(state.shift, status, O.unit({ site: site || state.site, mitra: state.mitra }));
      return {
        judul: kunci === 'semua' ? 'Semua orang' : status.map((s) => data.statusOrang[s].nama).join(', '), sub: `${angka(daftar.length)} orang, shift ${state.shift}${site ? `, ${site}` : ''}`,
        isi: tabelOrang(daftar, true),
      };
    },

    orang(sid, idTugas) {
      const t = data.tindakan.find((x) => x.id === Number(idTugas));
      const o = O.orang.ambil(sid) ?? O.orang.simpan({ ...O.orang.buat(sid, t.unit, t.jenis === 'tap' ? 'belum_tap' : 'hadir', t.shift, t.jabatan), ...(t.jenis === 'banned' && { banned: true }) });
      const pekan = O.orang.pekan(o).map((h) => `<td><span class="d-block text-sm">${h.h}</span><span class="d-block fw-semibold text-primary-light">${h.roster}</span>${h.roster === 'OFF' && !h.tap ? '<span class="text-sm">Libur</span>' : O.lencana(h.tap ? 'Tap' : 'Tidak', h.tap ? 'baik' : 'perhatian')}</td>`).join('');
      return {
        judul: `SID ${esc(o.sid)}`, sub: `${o.jabatan}, ${namaUnit(o.unit)}`,
        isi: `<ol class="o-alur mb-0">${[
          ['masuk', `${O.lencana(data.statusOrang[o.status].nama, o.status === 'hadir' ? 'baik' : 'perhatian')} Roster ${o.roster}, ${o.tap ? `tap ${o.tap}` : 'belum ada tap'}`],
          ['siap', O.lencana(o.layak ? 'Layak kerja' : 'Perlu tindak lanjut OH', o.layak ? 'baik' : 'perhatian')],
          ['diawasi', `${o.sap} laporan SAP minggu ini`],
          ['temuan', o.banned ? O.lencana('Banned', 'kritis') : 'Tidak banned'],
        ].map(([k, v]) => `<li><b>${O.nomorLangkah(k)}. ${esc(O.langkah(k).nama)}</b><span>${v}</span></li>`).join('')}</ol>
          ${bagian('Roster dan tap 7 hari', `<table class="table bordered-table o-tabel o-pekan mb-0"><tbody><tr>${pekan}</tr></tbody></table>`)}
          ${bagian('Tindakan', tabelTindakan(data.tindakan.filter((x) => x.objek === o.sid && x.status !== 'selesai')))}`,
      };
    },
  };

  const tombolKe = (teks, ke) => `<button type="button" class="btn btn-primary-600" data-ke='${esc(JSON.stringify(ke))}'>${teks}</button>`;

  function gambar() {
    const [jenis, ...arg] = tumpukan.at(-1).split('|');
    const r = JENIS[jenis](...arg);
    const lalu = tumpukan.length > 1 ? JENIS[tumpukan.at(-2).split('|')[0]](...tumpukan.at(-2).split('|').slice(1)).judul : '';
    el.querySelector('.modal-content').innerHTML = `<div class="modal-header py-16 px-24">
        <div>${lalu ? `<button type="button" class="o-taut text-sm" data-kembali><i class="ri-arrow-left-line"></i> ${lalu}</button>` : ''}
          <h2 class="o-judul mb-0" id="rincian-judul" tabindex="-1">${r.judul}</h2>${r.sub ? `<p class="text-sm mb-0">${r.sub}</p>` : ''}</div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
      <div class="modal-body p-24">${r.isi}</div>${r.kaki ? `<div class="modal-footer py-16 px-24">${r.kaki}</div>` : ''}`;
    if (el.classList.contains('show')) O.pasangGrafik();
  }
  el.addEventListener('shown.bs.modal', O.pasangGrafik);
  el.addEventListener('hidden.bs.modal', () => { tumpukan = []; });

  O.rincian = {
    buka(kunci) { tumpukan = [...tumpukan, kunci]; gambar(); if (tumpukan.length === 1) modal.show(); else el.querySelector('#rincian-judul').focus(); },
    kembali() { tumpukan = tumpukan.slice(0, -1); gambar(); el.querySelector('#rincian-judul').focus(); },
    tutup() { tumpukan = []; modal.hide(); },
    segarkan() { if (tumpukan.length) gambar(); },
  };
  Object.assign(O, { tabelIndikator, tabelOrang });
})();
