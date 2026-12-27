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

  const KET = { siap: 'belum siap kerja', alat: 'unit atau area tertahan', diawasi: 'perlu ditindak pengawas', temuan: 'temuan terbuka', insiden: 'tindak lanjut terbuka' };
  function baca(kode) {
    if (kode === 'masuk') {
      const h = hadir(O.unit());
      return { angka: angka(h.belum), ket: 'orang belum ada tap', lencana: `${angka(h.persen)}% sudah masuk`, status: 'netral' };
    }
    const daftar = tugas(kode); const lewat = daftar.filter((x) => x.sisaJam < 0).length;
    return { angka: angka(daftar.length), ket: KET[kode], lencana: lewat ? `${lewat} lewat batas` : daftar.length ? 'Masih dalam batas' : 'Tidak ada', status: lewat ? 'kritis' : 'netral' };
  }

  function bacaLokasi(u) {
    const kode = O.langkahAktif();
    if (kode === 'masuk') {
      const h = hadir(u);
      return { nilai: `${angka(h.persen)}% masuk`, lencana: `${angka(h.belum)} belum`, status: 'netral', urut: h.belum };
    }
    const daftar = tugas(kode, { site: data.unit[u[0]].site, mitra: u.length === 1 ? data.unit[u[0]].mitra : state.mitra });
    const lewat = daftar.filter((x) => x.sisaJam < 0).length;
    return { nilai: lewat ? `${lewat} lewat batas` : '', lencana: `${daftar.length} terbuka`, status: lewat ? 'kritis' : 'netral', urut: lewat * 100 + daftar.length };
  }

  /** Langkah 1: pilih status kehadiran, langsung keluar daftar orangnya. */
  function orangMasuk(u) {
    const pil = O.orang.SEMUA.map((s) => `<button type="button" class="o-pil ${pilihan === s ? 'aktif' : ''}" data-status-orang="${s}" aria-pressed="${pilihan === s}">${data.statusOrang[s].nama} <b>${angka(O.orang.hitung(state.shift, [s], u))}</b></button>`).join('');
    return `<h3 class="o-judul-kecil">Siapa</h3><div class="o-pils">${pil}</div><p class="text-sm">${esc(data.statusOrang[pilihan].arti)}.</p>${O.tabelOrang(O.orang.daftar(state.shift, [pilihan], u).sort((a, b) => O.acak(a.sid) - O.acak(b.sid)))}`;
  }

  function daftarTugas(kode) {
    return O.tabel({
      baris: tugas(kode), cari: true, nama: `intervensi-${kode}`, batasBaris: 12, kosong: 'Tidak ada yang tertahan di langkah ini.', kolom: [
        { judul: 'Batas', isi: O.lencanaBatas, nilai: (x) => x.sisaJam },
        { judul: 'Siapa atau di mana', isi: (x) => `<span class="fw-semibold text-primary-light">${x.objek ?? O.namaUnit(x.unit)}</span><span class="o-sub">${x.objek ? `${x.jabatan ? `${x.jabatan}, ` : ''}${O.namaUnit(x.unit)}` : data.indikator[x.indikator].dept}</span>`, nilai: (x) => x.objek ?? O.namaUnit(x.unit) },
        { judul: 'Masalah dan tindakan', isi: (x) => `${O.taut(esc(x.masalah), `tindakan|${x.id}`)}<span class="o-sub">${esc(x.saran)}</span>`, nilai: (x) => x.masalah },
        { judul: 'PIC', isi: (x) => `${esc(x.pic)}${x.status === 'diproses' ? `<span class="o-sub">Sedang diproses</span>` : ''}` },
      ],
    });
  }

  O.halaman.intervensi = () => {
    const kode = O.langkahAktif(); const u = O.unit(); const { shift } = state;
    const saklar = Object.keys(SHIFT).map((s) => `<button type="button" class="btn btn-sm ${shift === s ? 'btn-primary-600' : 'btn-outline-primary-600'}" data-shift="${s}" aria-pressed="${shift === s}">Shift ${s}</button>`).join('');
    return {
      judul: 'Intervensi hari ini', sub: `Minggu, 27 Desember 2026, shift ${shift} ${SHIFT[shift]}`, kanan: `<div class="d-flex gap-2">${saklar}</div>`,
      isi: O.rantai(baca) + O.isiLangkah(O.duaKolom(O.diMana(bacaLokasi, 'o-dimana-sempit'), kode === 'masuk' ? orangMasuk(u) : daftarTugas(kode))),
    };
  };
  O.pilihStatusOrang = (s) => { pilihan = s; };
})();
