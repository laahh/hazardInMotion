/* Intervensi: siapa atau apa yang tertahan di setiap langkah pada shift berjalan. */
(() => {
  const { data, state, esc, angka } = O;
  const SHIFT = { siang: '06.00–18.00', malam: '18.00–06.00' };
  const ADA = ['hadir', 'sap_tanpa_rfid'];
  let pilihan = 'belum_tap';

  const tugas = (kode, syarat = state) => O.tindakan({ site: syarat.site, mitra: syarat.mitra, dept: state.dept })
    .filter((x) => O.langkahDari[x.indikator] === kode && (!x.shift || x.shift === state.shift));
  /** Yang tidak pernah terekam RFID tidak dihitung, karena tidak bisa dibedakan antara tidak masuk dan tidak terekam. */
  function hadir(u) {
    const ada = O.orang.hitung(state.shift, ADA, u); const belum = O.orang.hitung(state.shift, ['belum_tap'], u);
    return { ada, belum, persen: ada + belum ? (ada / (ada + belum)) * 100 : 0 };
  }
  const mendesak = (x) => (x.sisaJam < 0 ? 'kritis' : x.sisaJam <= 24 ? 'perhatian' : 'tanpa');
  const lewat = (daftar) => daftar.filter((x) => x.sisaJam < 0).length;
  const artiTugas = (daftar) => (lewat(daftar) ? `${lewat(daftar)} lewat batas` : daftar.length ? 'Masih dalam batas' : 'Tidak ada');

  const KET = { siap: 'belum siap kerja', alat: 'unit atau area tertahan', diawasi: 'perlu ditindak pengawas', temuan: 'temuan terbuka', insiden: 'tindak lanjut terbuka' };
  function baca(kode) {
    if (kode === 'masuk') {
      const h = hadir(O.unit());
      return { angka: angka(h.belum), ket: 'orang belum ada tap', visual: O.batang(h.persen, 'utama'), catatan: `${angka(h.persen)}% sudah masuk`, status: 'netral' };
    }
    const daftar = tugas(kode);
    return { angka: angka(daftar.length), ket: KET[kode], visual: O.sisir(daftar.map(mendesak)), catatan: artiTugas(daftar), status: lewat(daftar) ? 'kritis' : 'netral' };
  }

  const tugasUnit = (u, kode) => tugas(kode, { site: data.unit[u[0]].site, mitra: u.length === 1 ? data.unit[u[0]].mitra : state.mitra });
  function petak(u, kode) {
    if (kode === 'masuk') { const h = hadir(u); return { angka: angka(h.belum), visual: O.batang(h.persen, 'utama'), arti: `belum ada tap, ${angka(h.persen)}% sudah masuk` }; }
    const daftar = tugasUnit(u, kode);
    return daftar.length ? { angka: angka(daftar.length), visual: O.sisir(daftar.map(mendesak)), arti: artiTugas(daftar) } : { angka: '<span class="o-kosong">0</span>', arti: 'Tidak ada' };
  }
  const urut = (u) => O.jumlah(O.dipegang().filter((k) => k !== 'masuk').map((k) => { const d = tugasUnit(u, k); return lewat(d) * 100 + d.length; }));
  const LEGENDA = `<span>Satu balok untuk satu tugas:</span> ${[['kritis', 'Lewat batas'], ['perhatian', 'Batas 24 jam'], ['tanpa', 'Masih lama']].map(([s, t]) => `<span class="o-kunci">${O.sisir([s])}${t}</span>`).join('')}`;

  /** Langkah 1: susunan orang pada shift ini; pilih satu bagian, langsung keluar daftarnya. */
  function orangMasuk(u) {
    const jumlah = O.orang.SEMUA.map((s) => [s, O.orang.hitung(state.shift, [s], u)]);
    const susun = jumlah.map(([s, n]) => (n ? `<span class="o-orang-${s} ${pilihan === s ? 'aktif' : ''}" style="flex-grow:${n}"></span>` : '')).join('');
    const pil = jumlah.map(([s, n]) => `<button type="button" class="o-pil ${pilihan === s ? 'aktif' : ''}" data-status-orang="${s}" aria-pressed="${pilihan === s}"><span class="o-pil-nama"><i class="o-orang-${s}"></i>${data.statusOrang[s].nama}</span> <b>${angka(n)}</b></button>`).join('');
    return `<div class="o-susun" aria-hidden="true">${susun}</div><div class="o-pils">${pil}</div>
      <div class="o-apa"><h3 class="o-judul-kecil mb-4">${data.statusOrang[pilihan].nama}</h3><p>${esc(data.statusOrang[pilihan].arti)}.</p>${O.tabelOrang(O.orang.daftar(state.shift, [pilihan], u).sort((a, b) => O.acak(a.sid) - O.acak(b.sid)))}</div>`;
  }

  function daftarTugas(kode) {
    return `<div class="o-apa">${O.tabel({
      baris: tugas(kode), cari: true, nama: `intervensi-${kode}`, batasBaris: 12, kosong: 'Tidak ada yang tertahan di langkah ini.', kolom: [
        { judul: 'Batas', kelas: 'o-kolom-batas', isi: O.lencanaBatas, nilai: (x) => x.sisaJam },
        { judul: 'Siapa atau di mana', isi: (x) => `<span class="fw-semibold text-primary-light">${x.objek ?? O.namaUnit(x.unit)}</span><span class="o-sub">${x.objek ? `${x.jabatan ? `${x.jabatan}, ` : ''}${O.namaUnit(x.unit)}` : data.indikator[x.indikator].dept}</span>`, nilai: (x) => x.objek ?? O.namaUnit(x.unit) },
        { judul: 'Masalah dan tindakan', isi: (x) => `${O.taut(esc(x.masalah), `tindakan|${x.id}`)}<span class="o-sub">${esc(x.saran)}</span>`, nilai: (x) => x.masalah },
        { judul: 'PIC', isi: (x) => `${esc(x.pic)}${x.status === 'diproses' ? '<span class="o-sub">Sedang diproses</span>' : ''}` },
      ],
    })}</div>`;
  }

  function simpulan(u) {
    const semua = O.dipegang().filter((k) => k !== 'masuk').flatMap((k) => tugas(k)); const n = lewat(semua);
    const orang = O.dipegang().includes('masuk') ? `<b>${angka(hadir(u).belum)} orang</b> terjadwal belum ada tap. ` : '';
    return `${orang}<b>${angka(semua.length)} tugas</b> terbuka${n ? `, ${n} sudah lewat batas` : ', semuanya masih dalam batas'}.`;
  }

  O.halaman.intervensi = () => {
    const kode = O.langkahAktif(); const u = O.unit(); const { shift } = state;
    const saklar = Object.keys(SHIFT).map((s) => `<button type="button" data-shift="${s}" aria-pressed="${shift === s}">Shift ${s}</button>`).join('');
    return {
      judul: 'Intervensi hari ini', sub: `Minggu, 27 Desember 2026, shift ${shift} ${SHIFT[shift]}`, simpulan: simpulan(u), kanan: `<div class="o-saklar" role="group" aria-label="Shift">${saklar}</div>`,
      isi: O.papan({ ...O.lingkup(), baca, baris: O.barisLokasi(petak, urut), legenda: LEGENDA }) + O.isiLangkah(kode === 'masuk' ? orangMasuk(u) : daftarTugas(kode)),
    };
  };
  O.pilihStatusOrang = (s) => { pilihan = s; };
})();
