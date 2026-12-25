{{-- Gaya halaman Overview Roster. --}}
<style>
  /* ── Daftar perusahaan ── */
  .rov-legenda { display: flex; flex-wrap: wrap; gap: 14px; font-size: 12px; color: #475569; }
  .rov-legenda span { display: inline-flex; align-items: center; gap: 6px; }
  .rov-legenda i { width: 14px; height: 8px; border-radius: 4px; display: inline-block; }
  .rov-legenda i.is-garis { width: 2px; height: 12px; border-radius: 1px; background: #0F172A; }

  .ro-pt-tabel { margin: 0; }
  .ro-pt-tabel th { font-size: 11px; color: #64748B; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; white-space: nowrap; background: #F8FAFC; border-bottom: 1px solid #EEF2F7; padding-top: 10px; padding-bottom: 10px; }
  .ro-pt-tabel td { font-size: 13px; vertical-align: middle; border-bottom: 1px solid #F1F5F9; padding-top: 14px; padding-bottom: 14px; }
  .ro-pt-tabel tbody tr[data-ro-baris]:hover > td { background: #FAFBFF; }
  .ro-pt-tabel tr.is-buka > td { background: #F8FAFF; }
  .ro-pt-tabel tr.is-buka > td:first-child { box-shadow: inset 3px 0 0 #4F46E5; }
  .ro-pt-nama { font-weight: 600; color: #0F172A; }
  .ro-pt-site { font-size: 12px; color: #64748B; margin-top: 2px; }
  .ro-pt-detail > td { padding: 0 !important; border-bottom: 0; }
  /* Isi panel tidak boleh ikut menentukan lebar tabel perusahaan (tabel jadwal
     bisa sangat lebar): lebar 0 + min-width 100% = selebar sel, sisanya digulir di dalam. */
  .ro-pt-detail .collapse, .ro-pt-detail .collapsing { width: 0; min-width: 100%; }

  .rov-angka { font-weight: 600; color: #0F172A; font-variant-numeric: tabular-nums; }
  .rov-minibar { height: 6px; border-radius: 3px; background: #F1F5F9; margin-top: 6px; width: 96px; }
  .rov-minibar > span { display: block; height: 100%; border-radius: 3px; background: #6366F1; }

  /* Garis waktu periode: semua baris memakai sumbu tanggal yang sama. */
  .rov-waktu { position: relative; height: 10px; border-radius: 5px; background: #F1F5F9; min-width: 180px; }
  .rov-waktu__bar { position: absolute; top: 0; bottom: 0; border-radius: 5px; background: #A5B4FC; }
  .rov-waktu__bar.is-berlaku { background: #6366F1; }
  .rov-waktu__bar.is-segera { background: #6366F1; }
  .rov-waktu__bar.is-berakhir { background: #CBD5E1; }
  .rov-waktu__kini { position: absolute; top: -3px; bottom: -3px; width: 2px; border-radius: 1px; background: #0F172A; }
  .rov-waktu__tgl { display: flex; justify-content: space-between; font-size: 11px; color: #64748B; margin-top: 6px; font-variant-numeric: tabular-nums; }
  .rov-sumbu { display: flex; justify-content: space-between; font-size: 10px; font-weight: 500; color: #94A3B8; text-transform: none; letter-spacing: 0; margin-top: 2px; }

  .rov-status { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 600; white-space: nowrap; }
  .rov-status iconify-icon { font-size: 15px; }
  .rov-status.is-berlaku { color: #047857; }
  .rov-status.is-segera { color: #B45309; }
  .rov-status.is-berakhir { color: #64748B; }
  .rov-status.is-belum { color: #4338CA; }
  .rov-upload { font-size: 11px; color: #94A3B8; margin-top: 3px; white-space: nowrap; }
  .rov-badge { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; white-space: nowrap; }
  .rov-badge.is-ok { background: #ECFDF5; color: #047857; }
  .rov-badge.is-tunggu { background: #FFF7ED; color: #C2410C; }

  .ro-filter .form-control, .ro-filter .form-select { min-width: 0; }
  .ro-filter label { font-size: 12px; font-weight: 600; color: #475569; margin-bottom: 4px; }
  .ro-memuat { padding: 28px; text-align: center; color: #64748B; font-size: 13px; }

  /* ── Cakupan upload (perusahaan & site: sudah / menunggu / belum) ── */
  /* Batang comply rate: hijau = karyawan aktif yang sudah ada di roster. */
  .rov-cak-rate { display: flex; gap: 2px; height: 6px; border-radius: 3px; background: #F1F5F9; margin-top: 8px; overflow: hidden; }
  .rov-cak-rate > span { display: block; height: 100%; border-radius: 3px; }
  .rov-cak-rate .is-sudah { background: #10B981; }
  .rov-cak-rate .is-menunggu { background: #F59E0B; }
  .rov-cak-saring i { width: 10px; height: 10px; border-radius: 3px; display: inline-block; flex: none; }
  .rov-cak-saring .is-sudah { background: #10B981; }
  .rov-cak-saring .is-menunggu { background: #F59E0B; }
  .rov-cak-saring .is-belum { background: #CBD5E1; }
  .rov-cak-saring .is-sebagian { background: #3B82F6; }
  .rov-cak-status.is-sebagian { background: #EFF6FF; color: #1D4ED8; }

  .rov-cak-alat { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 24px 16px; }
  .rov-cak-saring { display: inline-flex; flex-wrap: wrap; gap: 6px; }
  .rov-cak-saring button { display: inline-flex; align-items: center; gap: 6px; border: 1px solid #E2E8F0; background: #fff; color: #475569; border-radius: 999px; padding: 5px 12px; font-size: 12px; font-weight: 600; }
  .rov-cak-saring button b { color: #0F172A; font-variant-numeric: tabular-nums; }
  .rov-cak-saring button.is-aktif { border-color: #6366F1; background: #EEF2FF; color: #4338CA; }
  .rov-cak-saring button:focus-visible { outline: 2px solid #6366F1; outline-offset: 2px; }
  .rov-cak-filter { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
  .rov-cak-filter .form-select { width: 220px; }
  .rov-cak-cari { width: 220px; }
  .rov-cak-konteks { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 999px; background: #EEF2FF; color: #4338CA; font-size: 12px; font-weight: 600; }
  /* Chip site tidak boleh menumpuk satu-satu ke bawah di layar sempit. */
  .rov-cak-gulir td:nth-child(5) { min-width: 280px; }

  .rov-cak-status { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; white-space: nowrap; }
  .rov-cak-status iconify-icon { font-size: 14px; }
  .rov-cak-status.is-sudah, .rov-cak-chip.is-sudah { background: #ECFDF5; color: #047857; }
  .rov-cak-status.is-menunggu, .rov-cak-chip.is-menunggu { background: #FFF7ED; color: #C2410C; }
  .rov-cak-status.is-belum, .rov-cak-chip.is-belum { background: #F1F5F9; color: #64748B; }
  .rov-cak-jumlah { font-size: 12px; font-weight: 600; color: #0F172A; font-variant-numeric: tabular-nums; }
  .rov-cak-situs { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 4px; }
  .rov-cak-chip { display: inline-flex; align-items: center; gap: 3px; padding: 1px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; white-space: nowrap; }
  .rov-cak-chip iconify-icon { font-size: 12px; }
  .rov-cak-kurang-angka { font-weight: 700; color: #DC2626; font-variant-numeric: tabular-nums; }
  .rov-cak-lengkap { display: inline-flex; align-items: center; gap: 4px; font-weight: 700; color: #047857; }
  .rov-cak-tab { display: inline-flex; align-items: center; gap: 6px; border: 1px solid #E2E8F0; background: #fff; color: #475569; border-radius: 999px; padding: 5px 12px; font-size: 12px; font-weight: 600; }
  .rov-cak-tab b { color: #0F172A; }
  .rov-cak-tab.is-aktif { border-color: #6366F1; background: #EEF2FF; color: #4338CA; }
  /* Kartu KPI yang membuka modal per site. */
  .rov-cak-buka { width: 100%; text-align: left; color: inherit; cursor: pointer; transition: border-color .15s ease, box-shadow .15s ease; }
  .rov-cak-buka:hover { border-color: #C7D2FE; box-shadow: 0 4px 14px rgba(79, 70, 229, .08) !important; }
  .rov-cak-buka:focus-visible { outline: 2px solid #6366F1; outline-offset: 2px; }
  .rov-cak-buka__ajak { display: inline-flex; align-items: center; gap: 2px; margin-top: 6px; font-size: 12px; font-weight: 600; color: #4F46E5; }

  /* Modal per site: ringkasan, bar chart sudah/kurang, daftar perusahaan. */
  .rov-st-ringkas { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 20px; }
  .rov-st-ringkas > div { border: 1px solid #EEF2F7; border-radius: 10px; padding: 12px 14px; }
  .rov-st-ringkas span { display: block; font-size: 12px; color: #64748B; }
  .rov-st-ringkas b { font-size: 20px; color: #0F172A; font-variant-numeric: tabular-nums; }
  .rov-st-legenda { display: flex; flex-wrap: wrap; gap: 14px; font-size: 12px; color: #475569; margin-bottom: 8px; }
  .rov-st-legenda i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 6px; vertical-align: -1px; }
  .rov-st-sudah { background: #10B981; }
  .rov-st-kurang { background: #EF4444; }
  .rov-st-grafik { display: flex; flex-direction: column; gap: 2px; margin-bottom: 20px; }
  .rov-st-bar { display: grid; grid-template-columns: 110px minmax(0, 1fr) 270px; align-items: center; gap: 12px; width: 100%; border: 0; background: transparent; padding: 6px 8px; border-radius: 8px; text-align: left; color: inherit; }
  .rov-st-bar:hover { background: #F8FAFC; }
  .rov-st-bar.is-aktif { background: #EEF2FF; }
  .rov-st-bar:focus-visible { outline: 2px solid #6366F1; outline-offset: 1px; }
  .rov-st-bar__nama { font-size: 13px; font-weight: 600; color: #0F172A; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .rov-st-bar__trek { display: flex; gap: 2px; height: 14px; }
  .rov-st-bar__trek > span { display: block; height: 100%; }
  .rov-st-bar__trek > span:first-child { border-radius: 4px 0 0 4px; }
  .rov-st-bar__trek > span:last-child { border-radius: 0 4px 4px 0; }
  .rov-st-bar__trek > span:only-child { border-radius: 4px; }
  .rov-st-bar__angka { font-size: 12px; color: #475569; font-variant-numeric: tabular-nums; text-align: right; white-space: nowrap; }
  .rov-st-bar__angka b { color: #DC2626; }
  .rov-st-detail { border-top: 1px solid #EEF2F7; padding-top: 16px; }
  .rov-st-detail__kepala { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 10px; }
  .rov-st-detail__judul { font-weight: 600; color: #0F172A; }
  .rov-st-mini { display: flex; gap: 2px; height: 6px; width: 120px; background: #F1F5F9; border-radius: 3px; overflow: hidden; }
  .rov-st-mini > span { display: block; height: 100%; }
  .rov-st-tabel td, .rov-st-tabel th { font-size: 13px; vertical-align: middle; }

  .rov-cak-tidakcocok { display: flex; gap: 8px; padding: 12px 24px 16px; border-top: 1px solid #EEF2F7; font-size: 12px; color: #64748B; }
  .rov-cak-tidakcocok > iconify-icon { font-size: 16px; flex: none; margin-top: 1px; }

  @media (max-width: 767.98px) {
    .rov-cak-alat { padding-left: 16px; padding-right: 16px; }
    .rov-cak-filter, .rov-cak-filter .form-select, .rov-cak-cari { width: 100%; }
    .rov-st-ringkas { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .rov-st-bar { grid-template-columns: 84px minmax(0, 1fr); }
    .rov-st-bar__angka { grid-column: 1 / -1; text-align: left; }
  }
  /* ── Sub-menu Overview (People / Org chart / Time off) ── */
  .ovt-tabs { display: flex; flex-wrap: wrap; gap: 4px; border-bottom: 1px solid #E2E8F0; }
  .ovt-tab { display: inline-flex; align-items: center; gap: 8px; padding: 10px 16px; border: 0; background: none; color: #64748B; font-weight: 600; font-size: 14px; border-bottom: 2px solid transparent; margin-bottom: -1px; cursor: pointer; transition: color .15s, border-color .2s; }
  .ovt-tab:hover { color: #0F172A; }
  .ovt-tab.is-aktif { color: var(--primary-600, #487FFF); border-bottom-color: var(--primary-600, #487FFF); }
  .ovt-filter > div { min-width: 160px; }
  .ovt-tabel th { font-size: 12px; font-weight: 600; color: #64748B; background: #F8FAFC; white-space: nowrap; }
  .ovt-tabel td { vertical-align: middle; }
  .ovt-kaki { border-top: 1px solid #EEF2F7; }
  .ovt-pil { display: inline-block; padding: 2px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; white-space: nowrap; background: #F1F5F9; color: #475569; }
  .ovt-pil.is-sudah { background: #E2F3E5; color: #16712C; }
  .ovt-pil.is-menunggu { background: #FFF2D6; color: #B26A00; }
  .ovt-pil.is-belum { background: #FDE7EA; color: #C8102E; }
  .ovt-pil.is-oto { background: #EEF4FF; color: #2F5BD3; }
  .ovt-node { margin: 2px 0; }
  .ovt-node > summary { list-style: none; display: flex; align-items: center; gap: 8px; padding: 8px 12px; border-radius: 8px; cursor: pointer; }
  .ovt-node > summary::-webkit-details-marker { display: none; }
  .ovt-node > summary:hover { background: #F8FAFC; }
  .ovt-node--pt > summary { font-weight: 700; font-size: 15px; background: #F8FAFC; }
  .ovt-node--site > summary { font-weight: 600; }
  .ovt-node__ikon { color: #94A3B8; font-size: 18px; }
  .ovt-node__nama { flex: 1; min-width: 0; }
  .ovt-node__jml { font-size: 12px; font-weight: 600; color: #475569; background: #EEF2F7; padding: 1px 8px; border-radius: 999px; }
  .ovt-node__anak { margin-left: 18px; padding-left: 14px; border-left: 1px dashed #CBD5E1; }
  .ovt-jab { padding: 6px 12px; }
  .ovt-jab__kepala { display: flex; justify-content: space-between; gap: 8px; font-size: 13px; font-weight: 600; color: #334155; }
  .ovt-jab__orang { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 6px; }
  .ovt-orang { font-size: 12px; padding: 2px 8px; border-radius: 6px; background: #F1F5F9; color: #334155; }
  .ovt-orang.is-lain { background: none; color: #64748B; }
  .ovt-ringkas { display: flex; flex-wrap: wrap; gap: 12px; }
  .ovt-ringkas__kartu { display: flex; align-items: center; gap: 10px; padding: 10px 16px; border: 1px solid #EEF2F7; border-radius: 10px; }
  .ovt-ringkas__angka { font-size: 22px; font-weight: 700; color: #0F172A; }
  .ovt-ringkas__label { font-size: 12px; color: #64748B; line-height: 1.3; }
  .ovt-ringkas__kartu.is-ct .ovt-ringkas__angka { color: #2F5BD3; }
  .ovt-ringkas__kartu.is-s .ovt-ringkas__angka { color: #C8102E; }
  .ovt-ringkas__kartu.is-i .ovt-ringkas__angka { color: #B26A00; }
  .ovt-kal { border-collapse: separate; border-spacing: 2px; font-size: 11px; }
  .ovt-kal th { font-weight: 600; color: #64748B; text-align: center; min-width: 24px; }
  .ovt-kal td { text-align: center; height: 28px; min-width: 24px; border-radius: 4px; background: #F8FAFC; font-weight: 700; }
  .ovt-kal .is-libur { background: #F1F5F9; color: #94A3B8; }
  .ovt-kal th.is-kini { color: var(--primary-600, #487FFF); }
  .ovt-kal td.is-ct { background: #DCE7FF; color: #2F5BD3; }
  .ovt-kal td.is-s { background: #FDE7EA; color: #C8102E; }
  .ovt-kal td.is-i { background: #FFF2D6; color: #B26A00; }
  .ovt-kal__nama { text-align: left !important; min-width: 220px; padding-right: 12px; position: sticky; left: 0; background-color: #fff !important; z-index: 1; }
  .ovt-kal__jml { background: none !important; font-weight: 700; padding-left: 8px; }

  /* ── Org chart bagan (kartu bertingkat dengan garis penghubung) ── */
  .oc-alat { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; }
  .oc-mode, .oc-zoom { display: inline-flex; align-items: center; gap: 2px; background: #F1F5F9; border-radius: 10px; padding: 3px; }
  .oc-mode button, .oc-zoom button { border: 0; background: none; padding: 6px 12px; border-radius: 8px; font-size: 13px; font-weight: 600; color: #475569; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
  .oc-mode button.is-aktif { background: #fff; color: #0F172A; box-shadow: 0 1px 2px rgba(15, 23, 42, .08); }
  .oc-zoom button:hover { background: #fff; }
  .oc-zoom span { font-size: 12px; font-weight: 600; color: #64748B; min-width: 44px; text-align: center; }
  .oc-kanvas { overflow: auto; cursor: grab; margin: 12px 24px 24px; border: 1px solid #EEF2F7; border-radius: 12px; height: 70vh; min-height: 420px;
    background: #F8FAFC radial-gradient(circle, #E2E8F0 1px, transparent 1px) 0 0 / 18px 18px; }
  .oc-kanvas.is-geser { cursor: grabbing; user-select: none; }
  .oc-pohon { display: inline-block; padding: 28px; transform-origin: 0 0; min-width: 100%; }
  .oc-pohon ul { display: flex; justify-content: center; padding: 22px 0 0; margin: 0; position: relative; }
  .oc-pohon > ul { padding-top: 0; }
  .oc-pohon li { list-style: none; position: relative; padding: 22px 8px 0; display: flex; flex-direction: column; align-items: center; }
  .oc-pohon > ul > li { padding-top: 0; }
  .oc-pohon li::before, .oc-pohon li::after { content: ''; position: absolute; top: 0; right: 50%; width: 50%; height: 22px; border-top: 2px solid #CBD5E1; }
  .oc-pohon li::after { right: auto; left: 50%; border-left: 2px solid #CBD5E1; }
  .oc-pohon li:only-child::before, .oc-pohon li:only-child::after { display: none; }
  .oc-pohon li:only-child { padding-top: 22px; }
  .oc-pohon > ul > li:only-child { padding-top: 0; }
  .oc-pohon li:first-child::before, .oc-pohon li:last-child::after { border: 0 none; }
  .oc-pohon li:last-child::before { border-right: 2px solid #CBD5E1; border-radius: 0 8px 0 0; }
  .oc-pohon li:first-child::after { border-radius: 8px 0 0 0; }
  .oc-pohon ul ul::before { content: ''; position: absolute; top: 0; left: 50%; height: 22px; border-left: 2px solid #CBD5E1; }
  .oc-pohon li:only-child > .oc-simpul, .oc-pohon li:only-child > .oc-dept { position: relative; }
  .oc-pohon ul ul > li:only-child::before { display: block; content: ''; position: absolute; top: 0; left: 50%; height: 22px; width: 0; border-left: 2px solid #CBD5E1; border-top: 0; }
  .oc-simpul { display: flex; align-items: center; gap: 10px; background: #fff; border: 1px solid #E2E8F0; border-radius: 12px; padding: 10px 16px; box-shadow: 0 2px 6px rgba(15, 23, 42, .06); white-space: nowrap; }
  .oc-simpul iconify-icon { font-size: 22px; color: var(--primary-600, #487FFF); }
  .oc-simpul.is-pt { background: #1E293B; border-color: #1E293B; color: #fff; }
  .oc-simpul.is-pt iconify-icon { color: #93C5FD; }
  .oc-simpul__nama { font-weight: 700; font-size: 14px; }
  .oc-simpul__jml { font-size: 11px; opacity: .7; }
  .oc-dept { width: 220px; display: flex; flex-direction: column; align-items: stretch; gap: 8px; }
  .oc-dept__judul { text-align: center; font-size: 12px; font-weight: 700; color: #334155; text-transform: uppercase; letter-spacing: .02em; background: #E2E8F0; border-radius: 8px; padding: 6px 8px; }
  .oc-dept__judul span { font-weight: 600; color: #64748B; margin-left: 4px; }
  .oc-anggota { position: relative; display: flex; flex-direction: column; gap: 8px; padding-left: 16px; }
  .oc-anggota::before { content: ''; position: absolute; left: 6px; top: -8px; bottom: 18px; border-left: 2px solid #CBD5E1; }
  .oc-anggota > .oc-kartu::before { content: ''; position: absolute; left: -10px; top: 18px; width: 10px; border-top: 2px solid #CBD5E1; }
  .oc-kartu { position: relative; background: #fff; border: 1px solid #E2E8F0; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 6px rgba(15, 23, 42, .06); text-align: left; }
  .oc-kartu__kepala { background: #4B5563; color: #fff; padding: 6px 10px; }
  .oc-kartu__nama { font-size: 12px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .oc-kartu__jabatan { font-size: 10px; opacity: .8; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .oc-kartu__isi { display: flex; align-items: center; gap: 8px; padding: 8px 10px; }
  .oc-avatar { flex: none; width: 34px; height: 34px; border-radius: 50%; color: #fff; font-size: 12px; font-weight: 700; display: grid; place-items: center; }
  .oc-kartu__detail { font-size: 11px; color: #475569; line-height: 1.35; min-width: 0; }
  .oc-kartu__sub { color: #94A3B8; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 140px; }
  .oc-kartu.is-kecil .oc-kartu__kepala { background: #64748B; }
  .oc-kartu.is-kecil .oc-avatar { width: 28px; height: 28px; font-size: 11px; }
  .oc-lain { font-size: 12px; font-weight: 600; color: #64748B; text-align: center; border: 1px dashed #CBD5E1; border-radius: 8px; padding: 6px; background: #fff; }

  @media (max-width: 575.98px) {
    .ro-filter > div { flex: 1 1 100%; }
    .ovt-filter > div { flex: 1 1 100%; }
    .ro-sc-detail { padding: 12px; }
    .ro-sc-detail__panel { padding: 12px; }
  }

  /* ── Ringkasan: KPI & chart ── */
  .rov-kpi { margin-bottom: 16px; }
  .rov-kpi__kartu { flex-direction: column; gap: 0; text-align: left; }
  button.rov-kpi__kartu { justify-content: flex-start; }
  .rov-kpi__kepala { display: flex; align-items: center; justify-content: space-between; gap: 8px; width: 100%; margin-bottom: 8px; }
  .rov-kpi__kepala .rov-kpi__label { margin: 0; font-size: 13px; }
  .rov-kpi__kepala .rov-kpi__ikon { width: 32px; height: 32px; font-size: 17px; border-radius: 8px; }
  .rov-kpi__nilai { font-size: 30px; }
  .rov-kpi__kartu .rov-cak-rate { width: 100%; }
  .rov-kartu__sub { max-width: 70ch; }

  .rov-grafik { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr) minmax(0, 1fr); gap: 16px; margin-bottom: 16px; }
  .rov-grafik > .rov-kartu { padding: 16px 18px; min-width: 0; }
  .rov-grafik > .rov-kartu:only-child { grid-column: 1 / -1; }
  .rov-grafik__judul { font-size: 14px !important; line-height: 1.4; font-weight: 600; color: #0F172A; margin: 0; }
  .rov-grafik__sub { font-size: 12px; color: #64748B; margin: 2px 0 8px; }
  .rov-grafik__gulir { max-height: 270px; overflow-y: auto; }
  .rov-masa { display: flex; gap: 2px; height: 14px; border-radius: 7px; overflow: hidden; background: #F1F5F9; margin: 16px 0 12px; }
  .rov-masa > span { display: block; height: 100%; }
  .rov-masa__baris { display: flex; align-items: center; gap: 8px; width: 100%; border: 0; background: none; padding: 8px 6px; border-radius: 8px; font-size: 13px; color: #334155; text-align: left; }
  .rov-masa__baris:hover { background: #F8FAFC; }
  .rov-masa__baris:focus-visible { outline: 2px solid #6366F1; outline-offset: 1px; }
  .rov-masa__baris i { width: 10px; height: 10px; border-radius: 3px; flex: none; }
  .rov-masa__baris b { margin-left: auto; color: #0F172A; font-variant-numeric: tabular-nums; }

  /* ── Tab daftar perusahaan ── */
  .rov-daftar-tabs { display: flex; flex-wrap: wrap; gap: 4px; padding: 0 16px; border-bottom: 1px solid #EEF2F7; }
  .rov-daftar-tabs .ovt-tab { padding: 14px 12px; }
  .rov-daftar-isi[hidden] { display: none; }
  .rov-cak-alat { padding-top: 16px; }
  .rov-halaman { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; padding: 12px 24px; border-top: 1px solid #EEF2F7; font-size: 12px; color: #64748B; }
  .rov-halaman button { border: 1px solid #E2E8F0; background: #fff; border-radius: 8px; padding: 5px 12px; font-size: 12px; font-weight: 600; color: #475569; margin-left: 6px; }
  .rov-halaman button:disabled { opacity: .45; }
  .rov-gab-bar { display: flex; align-items: center; gap: 8px; }
  .rov-gab-bar .rov-cak-rate { width: 120px; margin: 0; }
  .rov-cak-tidakcocok { display: block; }
  .rov-cak-tidakcocok summary { cursor: pointer; font-weight: 600; }

  @media (max-width: 1199.98px) { .rov-grafik { grid-template-columns: repeat(2, minmax(0, 1fr)); } .rov-grafik > :nth-child(2) { grid-column: 1 / -1; order: 3; } }
  @media (max-width: 767.98px) { .rov-grafik { grid-template-columns: 1fr; } .rov-halaman, .rov-daftar-tabs { padding-left: 16px; padding-right: 16px; } }

  /* ── Tab People ── */
  .ovp-kepala { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 24px 14px; }
  .ovp-unduh { display: flex; align-items: center; gap: 8px; }
  .ovp-unduh label { font-size: 12px; font-weight: 600; color: #64748B; white-space: nowrap; margin: 0; }
  .ovp-unduh .form-control { width: 170px; }
  .ovp-filter { display: grid; grid-template-columns: minmax(0, 1.3fr) minmax(0, .8fr) minmax(0, 1.5fr) minmax(0, 1.4fr); gap: 12px; padding: 0 24px 18px; }
  .ovp-filter > div { min-width: 0; }
  .ovp-tabel th { font-size: 11px; text-transform: uppercase; letter-spacing: .04em; padding-top: 10px; padding-bottom: 10px; border-top: 1px solid #EEF2F7; }
  .ovp-tabel td { font-size: 13px; color: #334155; line-height: 1.4; padding-top: 12px; padding-bottom: 12px; border-bottom: 1px solid #F1F5F9; }
  .ovp-tabel tbody tr:hover > td { background: #FAFBFF; }
  .ovp-orang { display: flex; align-items: center; gap: 12px; min-width: 220px; }
  .ovp-avatar { flex: none; width: 34px; height: 34px; border-radius: 50%; display: grid; place-items: center; background: #EEF2FF; color: #4338CA; font-size: 12px; font-weight: 700; }
  .ovp-utama { font-weight: 600; color: #0F172A; }
  .ovp-kedua { font-size: 11.5px; color: #94A3B8; }
  .ovp-permit { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; font-weight: 600; white-space: nowrap; }
  .ovp-permit.is-lolos { color: #047857; }
  .ovp-permit.is-gagal { color: #C8102E; }
  @media (max-width: 1199.98px) { .ovp-filter { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (max-width: 575.98px) { .ovp-filter { grid-template-columns: 1fr; } .ovp-kepala, .ovp-filter { padding-left: 16px; padding-right: 16px; } .ovp-unduh { flex-wrap: wrap; } }

  /* ── Tab Time off ── */
  .tof-filter { grid-template-columns: minmax(0, 1.3fr) minmax(0, .8fr) minmax(0, 1.6fr); }
  .tof-ringkas { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); border-top: 1px solid #EEF2F7; border-bottom: 1px solid #EEF2F7; }
  .tof-angka { padding: 14px 24px; border-left: 1px solid #EEF2F7; }
  .tof-angka:first-child { border-left: 0; }
  .tof-angka span { display: flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; color: #64748B; }
  .tof-angka b { display: block; font-size: 26px; line-height: 1.3; color: #0F172A; font-variant-numeric: tabular-nums; }
  .tof-angka small { font-size: 11.5px; color: #94A3B8; }
  .tof-titik { width: 10px; height: 10px; border-radius: 3px; background: #CBD5E1; }
  .tof-titik.is-ct { background: #6366F1; } .tof-titik.is-s { background: #EF4444; } .tof-titik.is-i { background: #F59E0B; }
  .tof-gulir { padding: 12px 24px 4px; }
  .tof-kal { width: 100%; border-spacing: 2px 3px; }
  .tof-kal th, .tof-kal td { vertical-align: middle; padding: 0; border: 0; line-height: 1.2; }
  .tof-kal td { height: 34px; font-size: 10.5px; }
  .tof-kal thead tr:not(.tof-grafik) th { padding: 6px 0; border-bottom: 1px solid #EEF2F7; }
  .tof-kal .ovt-kal__nama { width: 260px; min-width: 260px; max-width: 260px; padding: 0 12px 0 0; }
  .tof-kal thead .ovt-kal__nama { font-size: 11px; text-transform: uppercase; letter-spacing: .04em; vertical-align: bottom; }
  .tof-kal tbody tr:hover .ovt-kal__nama { background-color: #F8FAFF !important; }
  .tof-kal .ovp-utama { font-size: 12.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .tof-asal { font-weight: 400; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-size: 11px; }
  .tof-kal .ovt-kal__jml { padding-left: 8px; text-align: right; font-size: 12px; color: #0F172A; }
  .tof-batang { display: flex; flex-direction: column; justify-content: flex-end; align-items: center; gap: 2px; height: 58px; }
  .tof-batang em { font-style: normal; font-size: 10px; color: #64748B; }
  .tof-batang span { display: block; width: 100%; max-width: 18px; border-radius: 3px 3px 0 0; background: #A5B4FC; }
  .tof-dept { border-top: 1px solid #EEF2F7; }
  @media (max-width: 1199.98px) { .tof-filter { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (max-width: 767.98px) { .tof-ringkas { grid-template-columns: repeat(2, minmax(0, 1fr)); } .tof-kal .ovt-kal__nama { width: 170px; min-width: 170px; max-width: 170px; } }
  @media (max-width: 575.98px) { .tof-filter { grid-template-columns: 1fr; } }
</style>
