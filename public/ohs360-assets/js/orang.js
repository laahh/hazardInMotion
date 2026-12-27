/* OHS 360: orang contoh. SID-nya karangan; angka per unit mengikuti rekap kehadiran. */
(() => {
  const { data, acak } = O;
  const JABATAN = ['Operator hauler', 'Operator alat berat', 'Mekanik', 'Pengawas produksi', 'Pengawas safety', 'Driver LV', 'Helper'];
  const ADA_TAP = ['hadir', 'beda_shift', 'masuk_libur', 'tanpa_roster'];
  const TERJADWAL = ['hadir', 'sap_tanpa_rfid', 'belum_tap', 'tak_terekam'];
  const dua = (n) => String(n).padStart(2, '0');

  function buat(sid, unit, status, shift, jabatan) {
    const r = (k) => acak(`${sid}|${k}`);
    const tap = (shift === 'siang' ? 5 : 17) + Math.floor(r('jam') * 1.6);
    const kode = { masuk_libur: r('libur') > 0.5 ? 'OFF' : 'CT', tanpa_roster: '–', beda_shift: shift === 'siang' ? 'N' : 'D' }[status] ?? (shift === 'siang' ? 'D' : 'N');
    return {
      sid, unit, status, shift, jabatan: jabatan ?? JABATAN[Math.floor(r('jab') * JABATAN.length)],
      roster: ['D', 'N'].includes(kode) ? `${kode}${1 + Math.floor(r('hari') * 7)}` : kode,
      tap: ADA_TAP.includes(status) ? `${dua(tap)}.${dua(Math.floor(r('menit') * 60))}` : null,
      // Data kesehatan sengaja tidak dirinci per orang; cukup layak atau perlu tindak lanjut OH.
      layak: r('layak') > 0.06, banned: r('ban') > 0.985,
      sap: Math.floor(r('sap') * 9),
    };
  }

  /** Daftar orang pada status dan unit tertentu. Jumlahnya sama dengan angka rekap. */
  const daftar = (shift, daftarStatus, daftarUnit) => daftarUnit.flatMap((u) => daftarStatus.flatMap((s) =>
    Array.from({ length: data.orang[shift][u][s] }, (_, n) => buat(`${shift === 'siang' ? 'S' : 'M'}${dua(u)}${s.slice(0, 2).toUpperCase()}${String(n + 1).padStart(3, '0')}`, u, s, shift))));
  const hitung = (shift, daftarStatus, daftarUnit) => O.jumlah(daftarUnit.flatMap((u) => daftarStatus.map((s) => data.orang[shift][u][s])));

  /** Tujuh hari terakhir: roster dibanding tap. */
  function pekan(o) {
    const hari = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    return hari.map((h, i) => {
      if (i === 6) return { h, roster: o.roster, tap: o.tap !== null };
      const libur = i === Math.floor(acak(`${o.sid}|libur`) * 6);
      return { h, roster: libur ? 'OFF' : `${o.shift === 'siang' ? 'D' : 'N'}${i + 1}`, tap: !libur && o.status !== 'tak_terekam' && acak(`${o.sid}|t${i}`) > 0.08 };
    });
  }

  const terbuka = new Map();
  const simpan = (o) => { terbuka.set(o.sid, o); return o; };
  O.orang = { buat, daftar, hitung, pekan, simpan, ambil: (sid) => terbuka.get(sid), ADA_TAP, TERJADWAL, SEMUA: Object.keys(data.statusOrang) };
})();
