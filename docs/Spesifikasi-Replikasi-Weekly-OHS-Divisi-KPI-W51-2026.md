# Spesifikasi Replikasi · Weekly OHS Divisi KPI · W51 2026

Dokumen ini adalah cetak biru untuk membangun ulang dashboard **Weekly OHS Divisi KPI · W51 2026** sehingga hasilnya identik dengan versi yang sedang live: angka, layout, interaksi, modal, dan teks insight.

| Item | Nilai |
|---|---|
| Artifact | `37ee9aa4-2800-431b-983e-5e6e53bb56e9` · https://claude.ai/artifact/7ubEScowGD2yQbbAg1ZyiY (akses **public**) |
| File dalam artifact | `index.html` (W51, halaman utama) · `w50.html` (arsip W50) |
| Periode | **W51 = Minggu 13 Des – Sabtu 19 Des 2026 (WITA)** · pembanding W50 = 6–12 Des 2026 |
| Cutoff data mingguan | 19 Des 2026 23:59 WITA. SAP dihitung dari laporan dengan `date submit` ≤ 20 Des 2026 |
| Refresh terakhir | OBDS 20 Des 2026 · GSheet manual 20–21 Des 2026 · OASE 21 Des 2026 08:31 WITA · koreksi GR 21 Des 11:10 WITA |
| Bentuk output | 1 file HTML mandiri (vanilla JS + CSS, data JSON tertanam), ±2,1 MB |
| Basis kode | HTML referensi **v8.3** + 7 lapisan override JS (`ovr.js` … `ovr7.js`) + `ovr.css` + 7 blok data JSON |
| Bahasa UI | Bahasa Indonesia |

> **Prinsip replikasi "sama persis".** Sumber live (SAP, validasi TBC/GR, BeMCU, GSheet ER, OASE) terus berubah: ada laporan susulan, validasi ulang, dan edit sheet. Query yang dijalankan ulang hari ini **tidak akan** menghasilkan angka yang sama persis dengan snapshot. Karena itu replikasi identik dilakukan dengan **mengambil blok data tertanam dari `index.html` versi live** (§9.1), lalu merakit ulang dengan kode override yang sama. Query di Lampiran A dipakai untuk minggu berikutnya atau untuk menelusuri asal angka.

---

## Daftar isi
1. Konsep & framework
2. Arsitektur halaman & komponen UI
3. Sumber data
4. Relasi antar database (join key)
5. Struktur data tertanam
6. Aturan & rumus KPI per domain
7. Insight, strategi, agenda & Site Spotlight
8. Mini CA (OASE)
9. Pipeline build
10. Privasi & keamanan
11. Angka acuan validasi W51
12. Perubahan W51 vs spesifikasi W50
- Lampiran A – Query inti
- Lampiran B – Indeks kolom GSheet
- Lampiran C – Regex & kamus klasifikasi
- Lampiran D – Batas & catatan metodologi

---

## 1. Konsep & framework

### 1.1 Tujuan
Satu halaman eksekutif mingguan Divisi OHS Berau Coal yang:
1. Menyajikan **4 pilar** (OHIH, Operation Compliance, Emergency Response, Safety Performance) dengan angka besar dan sederhana.
2. Menyajikan **Safety Operations** dan **Leading Performance per Site**: RFID, Accountability, Coverage, Fatigue, Incident.
3. Menghasilkan **insight dan agenda penguatan lintas domain** yang spesifik: issue, angka, site, PIC, tindakan. Insight berbasis insiden minggu berjalan, temuan pendahulu, blindspot, DMS, PVT, MCU, Mini CA, IKK, PNC, dan ER.
4. Menyediakan **drill-down di modal** untuk setiap angka (evidence, daftar, tren) tanpa memenuhi halaman utama.

### 1.2 Framework analisis (alur berpikir)
```
Gap minggu ini (angka KPI vs target / vs minggu lalu)
      │
      ▼
Sinyal risiko lintas domain  ──  Insiden · SAP pendahulu · Blindspot · DMS · PVT
                                 MCU/FTW · Mini CA · IKK/OAK · PNC · ER
      │
      ▼
Penguatan & tindakan (Segera ≤72 jam · minggu depan · Sistemik ≤30 hari) + PIC + ukuran efektivitas
```
- **Leading → Lagging.** Indikator leading (SAP, TBC, coverage, OKK, OAK, PNC, fatigue) dibaca sebagai pencegah insiden lagging.
- **Temuan pendahulu.** Untuk setiap insiden investigasi, laporan Inspeksi/Hazard 4 minggu sebelumnya pada mitra/site yang sama dicari berdasarkan mekanisme insiden. Dari situ terlihat apakah sinyal sudah ada dan berapa yang diverifikasi PT Berau Coal (BC).
- **Status site 3 tingkat** (Kritis / Perlu perhatian / Relatif terkendali) dengan pemicu eksplisit (§7.4).

### 1.3 Prinsip desain (wajib dipertahankan)
- **Sederhana di halaman utama, detail di modal.** Tabel panjang hanya ada di modal. Pengecualiannya matriks Leading Performance dan tabel Agenda.
- **Tidak ada catatan data-quality atau keterbatasan evaluasi** di halaman utama maupun di insight.
- **Insight otomatis dan spesifik**, membaca data tertanam saat render, tanpa tombol regenerate.
- **Data kesehatan hanya SID**: tanpa nama dan tanpa diagnosis per orang di halaman utama. Nama boleh muncul di drill-down non-kesehatan (pelapor SAP, pengawas, PIC, driver fatigue).
- **Minggu = Minggu–Sabtu**, waktu WITA (UTC+8).
- **Input Tableau manual dihapus** (SPI, seatbelt, pengawas teknis). Rate lagging IFR/AFR/LTIFR/Avg LR masih nilai referensi **W45** dengan label "menunggu update Tableau".

### 1.4 Site
- Standar: `BMO 1, BMO 2, BMO 3, GMO, LMO, SMO, EKSPLORASI, HO, MARINE`. `HOTE` hanya muncul di Fatigue.
- `Poltek SMBC` dihapus dari data MCU. `Unknown` = SID yang belum terpetakan ke site.
- **Mapping site ERG/GSheet** (`er51.py`): `GMO UTARA/GMO SELATAN→GMO`, `PMO/SUARAN/BMO1→BMO 1`, `BLOK 8→BMO 2`, `BMO3→BMO 3`, `SAMBURAKAT→HO`, `JALAN NEGARA→HO`, `TRANSHIPMENT/TSP→MARINE`, `EXPLORASI/EKSPLORASI PUNAN/EKSPLORASI BLOK 8→EKSPLORASI`.
- **Mapping Data Incident**: `PMO/SUARAN→BMO 1`, `BLOK 8→BMO 2`, `TRANSHIPMENT→MARINE`.
- **Mapping Roster SF**: `PMO→BMO 1`.

---

## 2. Arsitektur halaman & komponen UI

### 2.1 Header
- Bar gelap teal: **"OHS · BERAU COAL"** dengan sub-judul **"Weekly performance intelligence · W51"**.
- Nav pill: **Executive Summary | Integrated Trend Analysis | Action Plan**.
- Judul halaman **"Week 51 · 13–19 Desember 2026"**. Di bawahnya: "Cutoff 19 Des 23:59 WITA · Update terakhir **21 Des 2026 08:45 WITA**".
- Kontrol kanan:
  1. **Dropdown minggu** `#wk9`: "W51 · 13–19 Des" (selected) dan "W50 · 6–12 Des". Memilih W50 mengarahkan ke `w50.html`. Di `w50.html` ada dropdown balik ke `index.html`.
  2. **Select site** (`All site` + 9 site).
  3. Tombol **"Sumber & aturan"**.

### 2.2 Urutan section · Executive Summary

| # | Section | Isi |
|---|---|---|
| 1 | Hero strip (6 tile) | Investigasi W51 · True alert fatigue · Total SAP · Blindspot valid · Coverage weekly (+ daily) · Equipment readiness (jumlah alat). Masing-masing dengan Δ vs W50 |
| 2 | Executive Summary | 4 kartu pilar: ♥ OHIH · ✓ Operation Compliance (+ kotak Mini CA) · ✚ Emergency Response · ▲ Safety Performance |
| 3 | Safety Operations | 4 kartu: Roster SF · BeARC daily SF · Post Event DMS · Rekomendasi insiden |
| 4 | Leading Performance per Site | Matriks KPI × site (W51 vs W50), kolom TOTAL + 9 site + HOTE |
| 5 | Executive Insight & Agenda Penguatan | Tabel 11 baris: Fokus · Gap W51 · Sinyal risiko lintas domain · Penguatan & tindakan |
| 6 | Site Spotlight | 10 kartu (9 site + HOTE) dengan status 3 tingkat |
| 7 | Footer | "Snapshot W51 · 13–19 Des 2026 · cutoff 19 Des 23:59 WITA · refresh 21 Des 2026 08:45 WITA. Data kesehatan ditampilkan agregat/SID." |

- Filter site mengubah pilar, kolom matriks, spotlight, dan isi modal.
- Kotak Mini CA hanya tampil pada "All site".

### 2.3 Isi kartu pilar

| Pilar | Baris metrik |
|---|---|
| **OHIH** | MCU Awal · MCU Berkala · Rasio Kelayakan Kerja ("74/92 hasil · detail target FU ↗") · Lead FTW terkonfirmasi · berkala ("62/62 MCU berkala · 100%") · Lead FU pertama · berkala ("15/45 wajib FU · 33,33%") · BeWELL utilization |
| **Operation Compliance** | IKK aktivitas aktual ("270 IPK completed") · OKK L1 · OKK L2+ · OAK BC full match ("39/131 IKK aktif") · Verifikasi PNC ("174 siklus") · Blindspot Full / Partial ("28 siklus linked") · Unit temuan kritikal · kotak **MINI CA · W51** |
| **Emergency Response** | Laporan CCR · W51 (+ mini chart W46–W51) · Reporting ≤10 menit · Travel <10 menit · IKK ERG realisasi · Manpower readiness · Equipment readiness |
| **Safety Performance** | "Nilai W45 · 2026 vs 2025 · menunggu update Tableau": IFR · AFR · LTIFR · Avg LR · chart Incident Investigasi W48–W51 (stack Nearmiss / First Aid / Fire Case / Property Damage) · List Investigasi W51 |

### 2.4 Matriks Leading Performance
- **Baris**: RFID (Non Pengawas, Pengawas) · ACCOUNTABILITY (Total SAP, TBC, Ratio SAP, Ratio TBC, Golden Rules, PSPP, Blindspot, Blindspot GR) · COVERAGE AREA (% Coverage Weekly, Avg % Coverage Daily) · FATIGUE (True Alert Fatigue DMS) · SAFETY PERFORMANCE (Incident Investigasi).
- **Format sel**: `nilai ▲/▼ x%` terhadap W50, `=` bila sama, `↑ baru` bila W50 = 0 dan W51 > 0.
- **Warna panah**: KPI naik=baik (RFID, SAP, TBC, rasio, coverage) diberi hijau saat naik. KPI naik=buruk (GR, PSPP, BS, BG, fatigue, incident) diberi merah saat naik.
- **Sel merah**: GR, PSPP, blindspot, incident, atau fatigue > 0, serta weekly coverage < 100%.
- **Catatan di bawah matriks** (persis): "Sel merah: GR, PSPP, blindspot, incident, fatigue > 0 atau weekly coverage < 100%. Delta W50 memakai paired query sebanding; coverage W50 belum direkonstruksi dengan master yang sama. RFID total adalah penjumlahan distinct SID-site."
- Klik angka membuka modal evidence (daftar task, lokasi, pelapor, deskripsi).

### 2.5 Modal & navigasi
- Satu overlay modal (`#overlay`) dengan breadcrumb "W51 / ALL", judul, tombol **← Kembali** (bila ada `stack`) dan **✕ Tutup**.
- Tabel modal memakai komponen `table()` v8.3: cari, jumlah record, CSV, paging ‹ ›, sort per kolom.
- **Perbaikan W51 (raw cell)**:
  - Sel yang berisi HTML dibungkus `H9()` (objek `String` dengan flag `.raw=1`) lewat `tableH()`.
  - `drawTable` merender sel ber-flag tanpa escape. Fungsi ini dipatch saat assemble.
  - CSV membuang tag HTML: `replace(/<[^>]*>/g,' ')`.
  - Ini dipakai di tabel Mini CA (plan & temuan) agar pill Risk/Status tampil benar, bukan kode `<span…>`.

### 2.6 Palet & CSS
- Warna: teal `#1f7a74`/`#2b8475`, navy `#14303f`, merah `#c64e57`/`#b73742`, kuning `#d5a343`/`#925e10`, biru `#5587c1`, hijau `#4f9a59`, latar `#f1f5f6`, border `#dfe7ea`.
- Radius kartu 12–14 px, shadow `0 2px 10px #12374408`. Breakpoint 1200 px dan 760 px. Di HP 390 px tidak boleh ada scroll horizontal.
- **Prefix kelas**: `hero9`, `ph9/pi9`, `pb9`, `ex9/ex11` (agenda), `sp9` (spotlight), `sm9*` (modal site), `mca9*` (Mini CA), `pc9` (kartu pendahulu), `st9/xd9/hz9` (strategi), `mt9/fn9/lv9` (grafik SLA/FU/BeWELL), `rb9` (bar alasan FU), `eqc9` (kategori alat).
- **CSS tambahan W51** (disisipkan oleh `assemble51.py`): `.wk9` (dropdown minggu), `.upd9` (info update), `.btn.run9` (tombol update, disiapkan untuk otomasi), `.incident8 p{white-space:pre-line}` (bullet root cause), dan `.eqc9` (grid 200px · bar · 70px · 90px).

---

## 3. Sumber data

### 3.1 Katalog sumber per domain

| Domain | Sumber | Database / tabel / sheet |
|---|---|---|
| RFID | OBDS ClickHouse | `obds.vw_rfid_sap_cuti_all_site` (`jenis_data='RFID'`) |
| SAP / TBC / GR / PSPP / Blindspot | OBDS | `obds.vw_rfid_sap_cuti_all_site` |
| BeARC (eligible, ratio SAP/TBC, banned) | OBDS | `obds.ch_banned_layer_weekly`, `obds.ch_banned_layer_daily` |
| Coverage area | OBDS | master `obds.bep_vw_site_lokasi_detil_lokasi` + SAP per detail lokasi `obds.vw_rsc_sap` |
| Fatigue DMS | OBDS | `dms_consolidation.dms_alert` + `dms_alert_aggregate` + `dms_alert_mapping` + `dms_mine_operation` + `dms_contractor` |
| Post event DMS / SOD | OBDS | `dms_consolidation.dms_alert` (update L2, verifikasi SOD) |
| PVT / BeWELL | OBDS | `bewell.cognitive_test_sessions` (FINAL), login/utilisasi BeWELL, SID → `bcsid.m_karyawan` |
| MCU / FTW / FU | OBDS | `bemcu.integration_logs`, `bemcu.hasil_mcu`, `bemcu.jadwal_pemanggilan_pelaksanaan`, `bemcu.jadwal_pemanggilan_fu_cu`, `bemcu.hasil_pelaksanaan_fu_cu`, `bemcu.m_jenis_paket_mcu`, `bcsid.m_karyawan` |
| IKK / IPK / OKK | OBDS | `beIKK.ikk_work_permit`, `beIKK.ipk_assessment`, `beIKK.okk_assessment` |
| OAK | OBDS | header `vw_rfid_sap_cuti_all_site` (`jenis_data='OBSERVASI AREA KRITIS'`). Checklist `bcbeats.oak_register`, `bcbeats.oak_detail_object`, master `obds.m_oak_detail_objek`, `obds.m_oak_objek_pengamatan`, lookup `bcbeats.m_lookup` |
| Commissioning / PNC | OBDS | `bcsid.commissioning_register*` (event log + CAR) |
| Verlap commissioning | OBDS | `vw_rfid_sap_cuti_all_site`, ketidaksesuaian `Internal Commisioning` (ejaan sistem) |
| Insiden investigasi | GSheet + dokumen user | **Data Incident** `1923a1VDN5YPZBk0tY5Lql1v6K66aKvm5RH0smB78gNs`, tab `2025` (baris tahun 2026). Root cause W51 dari PDF/gambar IPLS (BAR BMO 3, PAMA BMO 2) |
| Rekomendasi insiden | OBDS | `obds.bep_vw_beinvestigasi_tindakan_perbaikan` (filter PIC Safety Operations) |
| CCR & response time | GSheet | **Database Response Time ER** `16PYxCkn8ev8xRpP5QnQUiI-cWiVEZpSpwopNqZrWXvM`, tab `Response Time Emergency` |
| IKK ERG realisasi | GSheet | **IKK ERG / Report Kegiatan Harian** `19ma9CpTTv06in9Iyw-gqh32wMn7VNoFM3B0F542L_VY` |
| Manpower ERG | GSheet | **Man Power** `1NFe0EcGScv0WYtxLXCZI4NkfC8w3BFTyEMtctz91onA`, tab `Man Power` dan `Standar Man Power` |
| Equipment ER | GSheet | **Inventory & Daily Inspection Peralatan Emergency** `1vqzK289rbfRy5DyS0f_TQxRkT54rav5i4eJB70SDLy4` |
| Roster Safety Foreman | Roster SF + RFID | roster harian SF (kode roster, status hari kerja, kehadiran, dedicated) + jam check-in RFID + status banned harian |
| Mini CA | OBDS (OASE) | `app_mixer_besentry.oase_events`, `app_mixer_besentry.oase_findings` (MergeTree biasa, tanpa FINAL) |
| Mini CA arsip/konteks | File user | `minica_data.json` (dari HTML Mini CA W50/W51), dipakai blok `mcadata` |
| SOP kesehatan | File user | P-HRO-01 Prosedur Pemeriksaan & Penilaian Kelayakan Kesehatan Kerja Rev.4 (Tabel 4) |
| Rate lagging | Tableau (manual) | IFR/AFR/LTIFR/Avg LR W45 2026 vs 2025 |

**Akun konektor GSheet.**
- Sheet ER, IKK ERG, Inventory, dan Man Power dibaca dengan konektor akun `mohamad.maulana` (`Google_Sheets_9514331b`).
- Data Incident dibaca dengan konektor Google Sheets lainnya.

### 3.2 Gotcha sumber
- Tabel Airbyte ReplacingMergeTree (`bewell.*`, `bemcu.*`, `aaj_vw_checkinout_rfid`) **wajib `FINAL`**. `oase_*` adalah MergeTree biasa, tanpa FINAL.
- `obds.oak_register` / `obds.oak_detail_object` beku sejak 28 Okt 2026. Gunakan `bcbeats.oak_*`.
- `event_time` DMS dan `tested_at` BeWELL tersimpan dalam UTC. Tampilkan dengan +8 jam.
- Kolom `val gr` kotor: ada `"Valid"`, `"Valid "`, `"Valid GR"`. Gunakan `startswith('Valid')` / `trim(...) LIKE 'Valid%'`.
- `oase_findings` bisa berisi **input ganda** dalam satu event. Contoh: EV-0017 punya 20 baris, F-0015..F-0022 duplikat F-0005..F-0012. Dedup berdasarkan deskripsi per event.
- BeMCU di ClickHouse tidak punya timestamp hadir maupun verifikasi FTW: absensi `jadwal` tidak tersinkron, `mv_bemcu_detail` beku 26 Okt, dan `t_risk_profile.FTW_Verifikasi` tidak tersinkron. Lead FTW didekati dengan `hasil_mcu.created_at − tgl MCU` (§6.6).
- Kolom terlarang (**tidak pernah di-select**): `dms_user.password`, `Password`/`User_Name` CCTV, `password`/`username` di `oase_beats_reports`.
- Akses ClickHouse **read-only**.

---

## 4. Relasi antar database (join key)

```
bcsid.m_karyawan.id ──= bemcu.jadwal_pemanggilan_pelaksanaan.employee_id
                    ──= bewell.cognitive_test_sessions.user_id
bcsid.m_karyawan.kode_sid ──= vw_rfid_sap_cuti_all_site.kode_sid_pelapor
                          ──= dms_alert.driver_sid  (sid driver fatigue)
                          ──= roster SF.sid  ──= RFID check-in sid
bcsid.m_karyawan.id_perusahaan ──= bcsid.m_perusahaan.id

bemcu.jadwal_pemanggilan_pelaksanaan.id ──= bemcu.hasil_mcu.jadwal_id
bemcu.hasil_mcu.id ──= bemcu.jadwal_pemanggilan_fu_cu.hasil_mcu_id
bemcu.jadwal_pemanggilan_fu_cu.id ──= bemcu.hasil_pelaksanaan_fu_cu.jadwal_pemanggilan_fu_cu_id
bemcu.integration_logs.response  → regex 'ID (\d+)' = bemcu.hasil_mcu.id
bemcu.integration_logs.id_jenis_paket ──= bemcu.m_jenis_paket_mcu.id
        (tipe_mcu: 'annual' = Berkala, 'pre-employee' = Awal; nama paket dipakai untuk exclude Food Handler)

vw_rfid_sap_cuti_all_site.task (OAK) ──= bcbeats.oak_register.id ──= bcbeats.oak_detail_object.id_oak_register
oak_detail_object.id_detail_object ──= obds.m_oak_detail_objek.id
oak_detail_object.id_object_of_observation ──= obds.m_oak_objek_pengamatan.id
oak_detail_object.id_suitability / oak_register.id_conclusion ──= bcbeats.m_lookup.id
        (10186 Sesuai · 10187 Tidak Sesuai · 10188 Tidak Relevan · conclusion "Pekerjaan Dilanjutkan"/"Stop Pekerjaan")

IKK ↔ OAK (rule, bukan FK): site sama + lokasi sama (normalisasi a-z0-9) + detail lokasi sama (bila IKK punya)
        + tanggal OAK di [start_date, end_date] IKK + kata kunci jenis pekerjaan cocok (§6.7)

dms_alert.contractor_id ──= dms_contractor.id
dms_alert.mine_operation_id ──= dms_mine_operation.id   (site, termasuk HOTE)
dms_alert.alert_name_aggregate_id ──= dms_alert_aggregate.id → mapping_id ──= dms_alert_mapping.id ('Menutup Mata','Menguap')

commissioning event log.cyc (cycle id) ──= CAR.cyc ──= unit register (b.id) → site_id
        site_id: 111 HO · 112 BMO 1 · 113 BMO 2 · 114 LMO · 115 SMO · 116 MARINE · 117 EKSPLORASI · 1172172161 GMO

oase_findings.event_id ──= oase_events.id   (kode event 'EV-00xx', kode temuan 'F-00xx')

Data Incident (site, tanggal, kategori='Investigasi') ↔ CCR EMERGENCY (site, tanggal)  → status INVESTIGASI
vw_rsc_sap.`id detail lokasi` ──= bep_vw_site_lokasi_detil_lokasi.id  (fallback teks site|lokasi|detail lokasi)
```

---

## 5. Struktur data tertanam

### 5.1 Blok `<script id="data" type="application/json">` (59 key)
Dibangun oleh `build_data.py` → `build_data2.py` di atas `ref/v83_data.json`. Skema kolom memakai indeks 0-based.

| Key | Baris W51 | Kolom |
|---|---|---|
| `sap` | 9 | site, total SAP unik, observasi, OAK, inspeksi, hazard, coaching |
| `sap8` | 9 | site, total SAP |
| `tbc` | 9 | site, TBC, GR, blindspot |
| `bearc` | 9 | site, eligible, SAP, TBC, comply SAP, eligible TBC, comply TBC, potential banned |
| `rfid` | 9 | site, non pengawas, pengawas |
| `matrixHist8` | dict | saat assemble di-rekey: `'49'` = W50, `'50'` = W51. Baris: site, SAP, TBC, GR, PSPP, BS, BG, P, NP |
| `prev8` | 9 | nilai W50: site, RFID P, RFID NP, SAP, TBC, GR, PSPP, BS, BG, cov weekly %, cov daily % |
| `grpspp8` | 3 | site, GR/PSPP, task, tanggal, pelapor, perusahaan pelapor, lokasi, detail, kategori, deskripsi, tindakan |
| `bsdetail` | 41 | site, task, tanggal, pelapor, lokasi, detail, kategori TBC, deskripsi, tindakan |
| `coverage` | 9 | site, aktif, weekly covered, Σ hari covered, kritis, kritis weekly, kritis Σ hari |
| `gaps` | 205 | site, lokasi, detail lokasi, string hari tanpa SAP (`'7123456'`, 7 = Minggu) |
| `covExcluded` | 8 | site, lokasi, detail, tanggal update (alasan) |
| `fatigue` | 58 | site, perusahaan, driver, SID, unit, `MM-DD HH:MM:SS`, jenis, shift, L4W, YTD, intervensi, '-', '-', '-', '-', null |
| `history` | dict | fatigue/bearc/mcu/dmsL2 per site W39–W51 (`source` = "OBDS read-only 20 Des 2026; W39–W51 raw event_time (WITA).") |
| `incident` | 220 | site, tanggal, perusahaan, kategori investigasi, kategori incident, kronologi, root cause (bullet), tindakan (bullet) |
| `ccr83` | 9 | site, ID, waktu lapor, waktu kejadian, kategori, status INVESTIGASI/TIDAK, lokasi, detail, perusahaan, kronologi, ID |
| `ccrTrend83` | – | [site, week, n] W45–W51 |
| `response` | 14 | site, station, ID, tanggal, kategori, perusahaan, lokasi, lapor, berangkat, tiba, selesai, reporting min, travel min, kat. reporting, kronologi, action, flag EMERGENCY, kat. travel, status investigasi, kode |
| `erg` | 126 | site, tanggal, report ID, no IKK, pekerjaan, lokasi, PIC, status, … |
| `man` / `manpeople` | 77 / 1.104 | [site, station, tanggal, standar, aktual, status] / per orang |
| `equipment` | 4.362 | site, station, register, detail alat, kepemilikan, kondisi, readiness, klasifikasi, ket.1, ket. alat, kerusakan, posisi, **kategori** |
| `mcu8` | – | site, week, berkala, awal, layak, hasil terisi, FTW fit, FTW terisi, 0, 0, N konf, Σ lead konf, N FU, Σ lead FU (W46–W51) |
| `mcuDetail8` | 92 | site, perusahaan, SID, **nama (dikosongkan)**, klinik, id hasil, jenis, –, tgl MCU, tgl hasil/konfirmasi, tgl FU, hasil awal, status FTW/FU, umur, **lead FTW (pecahan hari)**, **lead FU** |
| `well8` / `wellCo8` / `wellHistory8` | 9 / 18 / – | [site, RFID, user BeWELL] / [site, perusahaan, user, login] / [week, PVT, memory, food, workout] |
| `pvtDaily` / `pvtSite8` / `pvtCo8` / `pvt` | 7 / 10 / 21 / 9 | [hari, sesi, layak, tidak layak+waspada] / per site / per kontraktor (≥150 sesi) |
| `ikk8` / `ikkdetail` | 131 | site, no IKK, perusahaan, pekerjaan, lokasi, detail, tgl IPK pertama, n IPK, OKK L1, OKK L2+, n OAK match |
| `okkGap82` | 9 | IKK dengan IPK tanpa OKK L1/L2+ lengkap |
| `oakevidence` | 135 | site, no IKK, task OAK, pelapor, waktu |
| `commission` | 174 | site, unit, cyc, SID internal, pelaksana internal, perusahaan, tipe, n PNC, approved, revise, waktu internal, hasil internal, n CAR, flag kritikal, kelas gap |
| `commissionDetails` | dict | per cyc: events, reports (CAR) |
| `commGap8` | 46 | item CAR pada siklus gap (Full/Partial) + flag "Critical rule" |
| `sf8` / `sfSapGap8` / `sfGap8` | 34 / 10 / 11 | [site, SID, nama, hari eligible, hari sesuai, banned p-d] / hari tanpa SAP sesuai shift / hari banned |
| `dmsL2` / `dmsSOD` | 7 / 12 | [site, alert update L2, verifikasi SOD] / [site, SID, nama, n SOD] |
| `rekom8` | 1 | rekomendasi insiden PIC Safety Operations |
| `release` | dict | `version W51`, `period 2026-12-13/2026-12-19`, `monitorThrough 2026-12-20`, `sources`, provenance |

Key legacy yang **tidak dipakai**: `plans, planrows, due, masterAccess, recovery, ftw, mcu, roster, sf, ikk, pja82, riskContext82, sites`.

**Patch saat assemble (wajib identik)**:
1. `mcuDetail8[*][3] = ''`. `mcDisplay81` membuang indeks 3, 7, 13. Header `'SID','Nama','Klinik'` diganti `'SID','Klinik'`.
2. `matrixHist8` di-rekey menjadi `{'49': W50, '50': W51}`.
3. `history.bearc[site]` digeser satu minggu, lalu ditambah nilai W51 dari BeARC.

### 5.2 Blok tambahan

| id script | File | Isi |
|---|---|---|
| `mcadata` | `ref/minica_data.json` | data Mini CA lama (plan, db, check, action) untuk komponen `MCA` v1 |
| `x6data` | `x6_51.json` | `ikkoak` (OAK pada IKK × kesimpulan/aktivitas/sesuai/tidak/NA), `oak` (OAK pelapor BC W51 + item tidak sesuai), `bw` (skrining BeWELL W46–W51 total & 12 kontraktor), `mcub` (lead FTW/FU per pekerja berkala) |
| `erdata` | `er_bad51.json` | 120 alat ER belum Ready: [site, kelompok, nama alat, readiness, kepemilikan, keterangan] |
| `riskdata` | `risk51.json` | `trend` blindspot per minggu, `bs` 41 item + tema, `themes` 8 tema, `pre` 2 kartu temuan pendahulu (BAR, PAMA) |
| `fudata` | `fu51.json` | 62 MCU berkala: site, perusahaan, SID, jenis, hasil awal, tgl MCU, status FU, tgl FU, kategori, sumber, id hasil, alasan FU[], rekomendasi dokter[] |
| `cadata` | `ca51.json` | Mini CA W51: `plans` (6), `summary`, `next`, `asof` (§8) |

---

## 6. Aturan & rumus KPI per domain

Notasi Δ: `(W51 − W50) / W50 × 100%`, dibulatkan 2 desimal di sel. Bila W50 = 0 dan W51 > 0 ditampilkan "↑ baru".

### 6.1 RFID
- `uniqExact(kode_sid_pelapor)` per `site dedicated pelapor all karyawan`, `jenis_data='RFID'`, tanggal `toDate(date time)` dalam W51, dipisah level `PENGAWAS` / `NON PENGAWAS`.
- Hanya 9 site standar.
- **TOTAL = jumlah per site** (SID-site), bukan distinct ulang.
- W51: NP **10.704** (▼0,17%), P **3.488** (▼1,5%).

### 6.2 Accountability
- **Total SAP** = `uniqExact(task)` untuk jenis OBSERVASI, OBSERVASI AREA KRITIS, INSPEKSI, HAZARD, COACHING.
  - Tanggal = `bedraft_date` bila tahunnya 2020–2100, selain itu `date submit`.
  - Site = `site sap` bila termasuk site standar, selain itu site dedicated pelapor.
  - **Snapshot: `date submit` ≤ 2026-12-20.**
  - W51 **109.908**. Query ini tervalidasi ulang dan sama persis per site.
- **TBC** = Inspeksi/Hazard, `tbc` terisi, `status ≠ 'BUKAN TEMUAN'`. W51 **26.170** (snapshot 20 Des).
  - TBC bergantung validasi, sehingga hasil query ulang akan bergeser.
- **Ratio SAP** = Σ SAP ÷ Σ eligible (BeARC weekly) = **35,69**.
- **Ratio TBC** = Σ TBC ÷ Σ eligible TBC = **8,73**.
- **Golden Rules** = Inspeksi/Hazard temuan dengan `val gr` diawali `'Valid'`. W51 **1**: HO, task 10155356, PT Majau Inti Jaya.
  - Task 10159836 GMO berubah dari "Valid GR" menjadi "Potentially" di SAP, sehingga dikeluarkan. Ini koreksi 21 Des.
- **PSPP** = `val gr = 'PSPP'`, atau `No Item PSPP` terisi dan bukan GR. W51 **2**: GMO 10186517 (DT-4120 tidak fokus) dan BMO 2.
- **Blindspot** = `lower(blindspot tbc) = 'valid blindspot'`. W51 **41**: Marine 21, GMO 5, HO 5, LMO 5, SMO 3, BMO 2 2.
- **Blindspot GR** = blindspot ∩ GR = **0**.
- Baris detail GR/PSPP (`grpspp8`): bila tindakan kosong ditulis "Belum tercatat".

### 6.3 Coverage area (`cov2.py`)
- **Penyebut** = detail lokasi aktif penuh di master (`status_site = status_lokasi = status_detil_lokasi = 1`), dengan aturan:
  - LMO "risk intervention center cpp" dikeluarkan.
  - Detail lokasi dengan tanggal update **setelah 19 Des** dan tanpa SAP W51 dikeluarkan, karena baru aktif setelah minggu berjalan. Ada 7 baris BMO 2 (update 20 Des).
  - **GMO "Rest Area KM 11" dikeluarkan atas arahan user.**
  - Total dikeluarkan **8** (`covExcluded`).
- **Pembilang** = hari bertanggal W51 dengan ≥1 SAP pada detail lokasi tersebut (sumber `vw_rsc_sap`). Hari didapat dari gabungan dua jalur:
  1. match `id detail lokasi` (abaikan `0`/`None`);
  2. match teks ternormalisasi `(site, lokasi, detail lokasi)` (lowercase, hanya a-z0-9).
- Hari aktif detail lokasi = 7 hari, atau mulai hari update bila update terjadi di dalam W51 dan tidak ada SAP.
- **Weekly** = detail lokasi covered ≥1 hari ÷ aktif.
- **Daily** = Σ hari covered ÷ (aktif × 7).
- **TOTAL** dihitung dari penjumlahan pembilang dan penyebut per site.
- W51: weekly **99,76%**, daily **95,12%**. Hanya EKSPLORASI < 100% (93,75%, sisa 3 gap). Area kritis dihitung terpisah (kolom 4–6).
- `gaps` = detail lokasi yang punya hari aktif tanpa SAP, berikut string harinya.

### 6.4 Fatigue DMS
- True alert = `l1_context_status = 1` dan nama mapping `'Menutup Mata'` / `'Menguap'`.
- `event_time` dikonversi ke WITA. Site dari `dms_mine_operation.name` (HOTE terpisah).
- W51 (13–19 Des, waktu WITA) = **58**: GMO 29, SMO 8, BMO 2 6, LMO 6, BMO 1 5, BMO 3 2, HOTE 2.
- Per baris dihitung L4W (jumlah alert SID yang sama dalam 28 hari ≤ event) dan YTD (jumlah alert SID ≤ event), memakai seluruh tarikan `fatall` sejak 9 Nov.
- Teks agenda baris 03 menghitung GMO secara dinamis dari `D.fatigue`.

### 6.5 Incident
- Sumber GSheet Data Incident, tab `2025`.
  - Baris dengan kolom T (`r[19]`) = `'2026'` dan tanggal (`r[3]`, `dd/mm/yyyy`) ≥ 1 Sep 2026.
  - Investigasi bila `r[11] = 'Investigasi'`.
- Perusahaan diberi prefix "PT " bila belum diawali PT/CV.
- Root cause/tindakan W50 ke bawah yang kosong di sheet diisi dari v8.3.
- **W51 = 2 investigasi**, keduanya 14 Des:
  - **BAR · BMO 3 · Nearmiss**: DT BAR-464 menabrak mundur DT BAR-458 di parkiran utara Pit S2.
  - **PAMA · BMO 2 · Property Damage**: DT5348 menyenggol compact MIJ-515 di area perbaikan Jl. Sekumpul LW Atas Pit J, korban nihil.
- **Root cause & tindakan W51** ditimpa dengan teks bullet ringkas dari dokumen IPLS user (`RC`/`TA` di `build_data.py`, dipisah `\n`, ditampilkan dengan `white-space:pre-line`):
  - BAR root cause: driver fatigue tidur di kabin tanpa wheel chock; unit dimundurkan di parkiran wajib-maju tanpa instruksi/klakson/komunikasi; izin istirahat fatigue tanpa fatigue test; pengawas man power pertama kali bertugas tanpa job desc; kamera mundur rusak tidak tercatat di P2H; CCTV parkiran tidak terkoneksi ke RIC.
  - PAMA root cause: operator kurang tidur (±2,5 jam) dan manipulasi jam OPA, malam ke-4 shift 2; area perbaikan jalan tanpa barrier, rambu maintenance terlalu jauh (114–220 m), tanpa CCTV; DMS MH02 malfungsi tanpa alert real-time.
  - Tindakan: refresh SOP parkir; revisi izin fatigue (wajib test, batas waktu, driver pengganti); pengawas cadangan; standar perbaikan jalan (CCTV, barrier, penerangan, tanggul segregasi); OJI layer 2→1; validasi data tidur OPA; alert DMS real-time.
- Chart Incident Investigasi W48–W51: **5 · 0 · 4 · 2**.

### 6.6 OHIH (MCU, FTW, FU, BeWELL)
- **Cohort MCU W51**: hasil MCU dengan tanggal MCU dalam W51 yang punya hasil di BeMCU (via `integration_logs` → `hasil_mcu`), dengan aturan:
  - Site ≠ Poltek SMBC; dedup per `hasil_mcu.id`.
  - Exclude paket **"MCU Awal - Food Handler"** dan **"MCU Berkala - Paket B Food Handler"**. Hid yang dibuang: 59424, 59556, 59616, 59431, 59554, 59376.
  - Koreksi site/perusahaan SID tertentu (`PM`/`CO`) dan drop SID uji (`8ENNN, Q5ZPP, Z5GR8`).
  - Total **92** (Awal **30**, Berkala **62**).
- **Rasio kelayakan kerja** = hasil awal ∈ {fit to work, fit with note, fit with note with follow up} ÷ hasil awal terisi = **80,43% (74/92)**.
- **Lead FTW terkonfirmasi · berkala** mengikuti rumus Tableau `[Verifikasi FTW] − [Hadir Karyawan]`. Didekati dengan `hasil_mcu.created_at − tanggal MCU` dalam hari pecahan (kolom 14), dirata-rata atas MCU berkala.
  - W51 **1,00 hari · 62/62 (100%)**. Tampil "1 hari".
  - Pembanding Tableau 1,04 pada 203 baris. Angka 109 orang dari user belum terekonsiliasi (§Lampiran D).
- **Lead FU pertama · berkala** = tanggal FU pertama − tanggal konfirmasi (kolom 15), hanya untuk MCU berkala wajib FU yang sudah FU.
  - Tanggal FU = `min(hasil_pelaksanaan_fu_cu.tanggal_pelaksanaan)` per hasil. Nilai negatif dijadikan 0.
  - W51 **1,4 hari · 15/45 (33,33%)**.
- **Kotak "Cara menghitung"** di modal SLA ditulis dengan rumus Tableau di atas (patch `ovr6.js`).
- **BeWELL utilization** = Σ user BeWELL aktif per site (tabel login) ÷ Σ RFID (NP + P) per site = **26,85%**.
- **Skrining BeWELL W51**: 12.360 sesi; waspada + tidak layak **10,67%** (1.221 + 98). Tren W46–W51 ada di `x6.bw.tot`.

### 6.7 Target FU MCU berkala (P-HRO-01 Rev.4) · `fu51.py`
- **Wajib FU**: hasil awal `fit with note with follow up`, `unfit temporary`, atau `unfit`.
- **Kategori status**:
  - *FU selesai · layak*: FU terakhir `fit to work`, atau `fit with note` dengan `wajib_cu ≠ 1`.
  - *FU berjalan · wajib kontrol ulang*: FU terakhir `unfit temporary`, atau `fit with note` dengan `wajib_cu = 1`.
  - *Unfit*.
  - *Belum FU*: tidak ada tanggal FU di BeMCU.
- W51: berkala **62** · wajib FU **45** (FWN w/FU 37, UT 8) · FU selesai 10 · kontrol ulang 5 · **belum FU 30** (UT belum FU **5**) · tidak wajib 17.
- **Alasan FU** diklasifikasi dengan regex Tabel 4 SOP (Lampiran C.1) dari `hasil_mcu.summary || catatan_dokter`.
  - **Kategori yang disembunyikan dari grafik (arahan user 21 Des)**: Obesitas / IMT, Dislipidemia, Visus / mata, Ginjal / asam urat, Fungsi hati (SGOT/SGPT/GGT).
  - Konstanta `FUX9` di `fuReasons9` berlaku di W51 dan arsip W50. Jumlah orang di judul kartu tidak berubah.
- **"Yang perlu di-FU"** = kalimat catatan dokter yang mengandung `konsul|cek|follow|kontrol|wajib|rujuk|treadmill|evaluasi|periksa|turunkan` (maks 4 × 160 karakter).

### 6.8 Operation Compliance
- **IKK aktivitas aktual** = IKK final approval yang periodenya overlap W51 dan punya IPK COMPLETED mulai W51 → **131** (270 IPK).
- **OKK L1 / L2+** per distinct IPK SUBMITTED → **99,26% (268/270)** / **96,67% (261/270)**. `okkGap82` = 9 IKK.
- **OAK BC full match** = IKK yang punya ≥1 OAK dengan syarat:
  - pelapor OAK berasal dari tarikan OAK W51;
  - site sama, lokasi sama (normalisasi), dan detail lokasi sama bila IKK punya;
  - tanggal OAK di `[sd, ed]` IKK;
  - jenis pekerjaan cocok (Lampiran C.4).
  - Hasil **29,77% (39/131)**. Agenda: "92/131 IKK tanpa OAK BC".
- **OAK BC W51** (pelapor PT Berau Coal): **1.029** observasi, **13 Stop Pekerjaan**; item "Tidak Sesuai" per OAK dari checklist `id_suitability = 10187`.
- **Verifikasi PNC** (`build_data2.py`):
  - Siklus dihitung bila ada event `Verifikasi PNC` dalam W51.
  - Internal = event `Pelaksanaan Commissioning` terakhir sebelum PNC pertama.
  - **Full gap** = internal `approved` lalu PNC pertama `revise`. **Partial** = internal `revise` dan PNC `revise`.
  - Item CAR dihitung sejak waktu internal. Item kritis bila catatan cocok regex kritikal (Lampiran C.3).
  - W51: **277 verifikasi · 174 siklus** (168 approved, 109 revise) · gap **Full 47 / Partial 10** · **46 item CAR** pada siklus gap · **16 item kritis** · unit temuan kritikal **17**.
- **Verlap commissioning W51** (`verlap.json`, 24 laporan): radio LDP-114 mati, channel emergency EMM 201 tidak connect, lampu rem MTN-392 mati, APAR NT-212 belum diinspeksi.

### 6.9 Emergency Response (`er51.py`, `erbad.py`)
- **CCR · W51** = baris sheet Response Time dengan kolom AI (`r[34]`) = `EMERGENCY` dan tanggal (`r[2]`, format "13 Desember 2026") dalam W51.
  - Baris tanpa site (`r[11]`) dan tanpa jam lapor (`r[13]`) dilewati. Contoh baris tidak lengkap: A_764.
  - Hasil **9** laporan.
  - Status INVESTIGASI bila ada investigasi Data Incident pada site dan tanggal yang sama → **2** (BMO 3 dan BMO 2, 14 Des).
  - Tren W46–W51: 5 · 12 · 9 · 9 · 9 · 9.
  - **Aturan permanen**: setiap minggu CCR = baris EMERGENCY sheet ini.
- **Reporting ≤10 menit** = baris EMERGENCY dengan kategori reporting (`r[23]`) ≠ `> 10 MENIT` → **77,78% (7/9)**. Yang >10 menit: BMO 3 14 Des dan Jalan Negara 19 Des.
- **Travel <10 menit** = kategori travel (`r[27]`) ≠ `> 10 MENIT` → **88,89% (8/9)**. Yang >10 menit: PST illness.
- **IKK ERG realisasi** = status Terlaksana ÷ IKK ERG W51 = **100% (126/126)**.
- **Manpower readiness** = station-hari dengan aktual ≥ standar ÷ station-hari = **100%** (77 baris).
- **Equipment readiness** = Good ÷ item dengan kondisi terisi = **97,25% (4.242/4.362)**. Item dengan kondisi kosong tidak dihitung.
  - Readiness: Good = Ready, Not Good = Needs Attention (112), Breakdown = Not Ready (8), lainnya = Undefined.
  - Angka ini sama persis dengan Tableau, termasuk per kategori.
  - Modal equipment menampilkan kartu **readiness per kategori** (`eqCat51`, kolom kategori = `r[1]`) di atas konten bawaan.
- **Alat belum Ready (120, exclude Not Available)** per kelompok regex (Lampiran C.2):
  - APD pemadam & SCBA 56 · Rescue ketinggian & tali 18 · Deteksi/komunikasi/penerangan 12 · Peralatan pemadam 11 · Satwa/tumpahan/pemotong 8 · Medis & evakuasi 6 · Rescue air & lumpur 5 · Administrasi 4.
  - **Pemadam = 67 (55,83%)**. Per site: BMO 1 41, SMO 25, BMO 2 23, GMO 12.
- Override `values()` (`values51`): reporting/travel dihitung dari baris EMERGENCY berdasarkan kategori, dengan penyebut 9.

### 6.10 Safety Operations
- **Roster SF** (`sf.py`):
  - Hari eligible = status roster `HARI KERJA`, kehadiran `MASUK`, flag dedicated SF = 1.
  - **Shift ditentukan dari jam check-in RFID**: jam 04:00–14:59 = Day, selain itu Night. Tanpa RFID, shift diambil dari kode roster (`N*` = Night).
  - Jendela shift: Day = tanggal 06:00 s/d 18:00; Night = tanggal 18:00 s/d +1 hari 06:00.
  - Hari dinyatakan sesuai bila ada ≥1 SAP (jenis apa pun) oleh SID tersebut di dalam jendela.
  - SID JJWMB dikeluarkan.
  - W51 **92,25% (119/129)**. Gap 10 hari: BMO 1 7, SMO 2, HO 1. Persentase dihitung per site.
- **BeARC daily SF**: **9** personel banned (**11** person-day) dari status banned harian.
- **Post Event DMS**: verifikasi SOD **165** dari **30.754** alert update L2.
- **Rekomendasi insiden** = rekomendasi dengan **PIC Safety Operations** saja → overdue/open **0/0**. Label kartu "PIC Safety Operations".

### 6.11 Safety Performance (referensi)
Nilai W45 2026 vs 2025 (manual Tableau, label "menunggu update Tableau"):

| Rate | 2026 | 2025 | Δ |
|---|---|---|---|
| IFR | 2,57 | 2,45 | ▲5,06% |
| AFR | 1,03 | 0,75 | ▲37,86% |
| LTIFR | 0,07 | 0 | ▲ dari 0 |
| Avg LR | 267,2 | 130,34 | ▲105,01% |

---

## 7. Insight, strategi, agenda & Site Spotlight

Semua override digabung berurutan `ovr.js → ovr7.js` dan dieksekusi setelah script v8.3, diakhiri `render();`. Polanya:
- **reassign** fungsi global (`main=`, `detail=`, `insights=`, `exec9=`, `values=`, `MCA.open=`, `MCA.summary=`);
- **show-wrapper**: `show` diganti sementara untuk menyisipkan konten di atas body modal bawaan;
- **back navigation**: `detail(k, arg)` diputar ulang dari `stack`.

### 7.1 Peran tiap file override

| File | Isi |
|---|---|
| `ovr.js` | Komponen `MCA` v1, Executive Insight v1, Spotlight v1 |
| `ovr2.js` | `main()` layout (hero, pilar, Safety Ops, matriks, insight, spotlight), grafik garis SVG, modal site `siteBody9`, Target FU (`fu9`, `fuBody9`, `fuReasons9` + `FUX9`) |
| `ovr3.js` | `RISKT` (modal tema risiko) dan wrapper `insights(s)` untuk item insiden & blindspot per tema |
| `ovr4.js` + `ovr5.js` | `STRAT` (strategi lintas domain) dan tabel Agenda dasar, modal equipment |
| `ovr6.js` | Modal SLA MCU (Cara menghitung = rumus Tableau), BeWELL/PVT, OAK pada IKK |
| `ovr7.js` | **Semua konten W51**: `WK={cur:'W51',prev:'W50',label:'13–19 Des 2026'}`, `STRAT` W51 (fat, unit, sup, water), `RISKT` W51, `insights` data-driven, Mini CA OASE (`caSection51`, `caBody51`, `MCA.open`, `MCA.summary`), `exec9` (11 baris), `values51`, `eqCat51`, `tableH`/`H9` |

### 7.2 Strategi lintas domain (`STRAT`, dibuka dari baris agenda)
Masing-masing berisi risiko, bukti per domain (chip; `r` = merah/kritis, `w` = kuning), dan rencana 3 horizon (**Segera ≤72 jam · W52 · Sistemik ≤30 hari**) lengkap dengan PIC dan ukuran efektivitas.

| id | Judul | Site | Bukti kunci |
|---|---|---|---|
| `fat` | Fatigue control & istirahat di unit | BMO 3 · BMO 2 · GMO | Insiden BAR & PAMA; SAP pendahulu PAMA 1.917 (870 fatigue, 94 jarak tidak aman, 115 simpang tanpa median) dan BAR 297; DMS 58 (GMO 29, SMO 8, BMO 2 6, LMO 6); PVT waspada/tidak layak 10,67% (12.360 sesi); aggregator FTW & OPA |
| `unit` | Integritas unit & kualitas commissioning | Semua site | PNC 277/174 (168 approved, 109 revise), 47 siklus lolos internal tetapi direvisi PNC; 46 item CAR, 16 kritis; verlap radio/channel emergency/lampu rem; kamera mundur BAR |
| `sup` | Kualitas & fokus pengawasan BC | Semua site | BC memverifikasi 47/297 (BAR) dan 107/1.917 (PAMA); 41 blindspot (Marine 21, GMO 5, HO 5, LMO 5); Roster SF 92,25% (BMO 1 78,1%, SMO 89,5%); IKK 131, OKK L2+ 96,67%, OAK BC 29,8% |
| `water` | Marine, dekat air & pekerjaan di bawah tebing | MARINE · BMO 2 · SMO | 18 blindspot marine; Mini CA PAMA BMO 2 (F-SGI-08, JSA dekat tebing, radio HT); ER 120 belum Ready, 67 pemadam, 97,25% |

### 7.3 Tabel Agenda (`exec9`, 11 baris)
Kolom: **Fokus (+site) · Gap W51 · Sinyal risiko lintas domain (chip + teks) · Penguatan & tindakan (2–3 bullet kalimat perintah)**. Angka dibaca dinamis dari data, kecuali teks kualitatif.

| # | Fokus | Site | Gap W51 (inti) | Klik |
|---|---|---|---|---|
| 01 | Fatigue & parkir unit | BMO 3 · BAR | DT BAR-464 menabrak mundur DT BAR-458 (14 Des), driver fatigue tidur di kabin tanpa wheel chock | `openRiskT('bar')` |
| 02 | Area perbaikan jalan & fatigue | BMO 2 · PAMA | DT PAMA-5348 menyenggol compact MIJ-515 di Jl. Sekumpul LW Atas Pit J, operator kurang tidur & manipulasi OPA | `openRiskT('pama')` |
| 03 | Fatigue control lintas site | GMO · SMO · BMO 2 · LMO | 58 true alert DMS (GMO 29) · BeWELL waspada/tidak layak 10,67% | `openStrat9('fat')` |
| 04 | Integritas unit & commissioning | Semua site | 277 PNC (174 siklus) · 47 siklus lolos internal · 16 item kritis | `openStrat9('unit')` |
| 05 | Kualitas & fokus pengawasan BC | Semua site | 41 blindspot · GR 1 · PSPP 2 | `openStrat9('sup')` |
| 06 | Marine & dekat air | MARINE · BMO 2 · SMO | 18 blindspot marine · Mini CA survey PAMA di bawah tebing | `openStrat9('water')` |
| 07 | Critical work assurance | Semua site | 92/131 IKK tanpa OAK BC · 9 IPK tanpa OKK L2+ · OAK BC 1.029, 13 stop | IKK |
| 08 | Roster & enforcement | BMO 1 · SMO · HO | 10/129 hari SF tanpa SAP sesuai shift (RFID) · 9 personel banned | roster |
| 09 | Occupational health | Semua site | Wajib FU 45/62 · belum FU 30 · 5 UT belum FU | MCU |
| 10 | Emergency readiness | BMO 1 · SMO · BMO 2 | 120 alat belum Ready, 67 (55,83%) pemadam · lapor ≤10 mnt 77,78% · insiden BAR dilaporkan 15 menit setelah kejadian | equipment |
| 11 | Mini CA follow-up | SMO · BMO 1 · BMO 2 · GMO · LMO · EKSPLORASI | 4/6 plan · 35 temuan OASE (13 kritikal, 13 Red) · LMO dijadwalkan ulang; EKSPLORASI sudah dijadwalkan ulang W52 (23 Des) | `MCA.open('overview')` |

Kalimat tetap baris 10: "Lakukan pengecekan seluruh tools emergency kritikal, termasuk radio RIG emergency, dan lakukan penggantian/perbaikan pada tools yang rusak."

### 7.4 Site Spotlight · `tier9(s)`

| Status | Aturan |
|---|---|
| **Kritis** (merah) | incident investigasi > 0, **atau** GR > 0, **atau** PSPP > 0, **atau** fatigue ≥ 20, **atau** fatigue ≥ 10 dan naik vs W50 |
| **Perlu perhatian** (kuning) | blindspot > 2, **atau** fatigue > 0, **atau** coverage weekly < 100% |
| **Relatif terkendali** (hijau) | tidak ada pemicu |

- Kartu berisi: nama, pill status, chip pemicu, tile 2×2 (Incident, SAP, GR·PSPP·BS, Fatigue), bar coverage weekly, dan "Gap utama" = `insights(s)[0].title`.
- **Hasil W51**:
  - Kritis: BMO 2, GMO, BMO 3, HO (4).
  - Perlu perhatian: BMO 1, LMO, SMO, EKSPLORASI, MARINE, HOTE (6).
  - Relatif terkendali: 0.
- Gap utama per site:

| Site | Gap utama |
|---|---|
| BMO 1 | PNC: 7 item kritis lolos commissioning internal |
| BMO 2 | PSPP · PT Unggul Jaya Berkah |
| GMO | PSPP · PT Berau Coal |
| LMO | Blindspot Pengawasan & kedisiplinan area kerja (3) |
| SMO | PNC: 1 item kritis |
| BMO 3 | True alert fatigue 2 di BMO 3 |
| EKSPLORASI | Coverage weekly 93,8% |
| HO | Golden Rules valid · PT Majau Inti Jaya |
| MARINE | Blindspot Marine, barging & jetty (18) |
| HOTE | True alert fatigue 2 di HOTE |

### 7.5 `insights(s)` data-driven (urutan prioritas)
1. Insiden investigasi site, ditambah kartu temuan pendahulu (⚑) bila ada (`pre` BAR/PAMA).
2. GR / PSPP (judul "Golden Rules valid · <perusahaan pelapor>" / "PSPP · <perusahaan>").
3. PNC item kritis lolos commissioning internal per site.
4. Fatigue ≥ 20 / naik.
5. Blindspot per tema di site (prioritas 86+n), judul "Blindspot <tema> (n)".
6. Coverage < 100%.
7. Fatigue > 0 ("True alert fatigue n di <site>").

### 7.6 Temuan pendahulu & tema blindspot (`risk51.json`)

**Temuan pendahulu** = Inspeksi/Hazard berstatus temuan dari mitra insiden, pada jendela **16 Nov–14 Des**, difilter dengan kata kunci mekanisme insiden.
- BC = jumlah dengan perusahaan pelapor PT Berau Coal.
- Open = jumlah dengan status ∈ {OPEN, PROGRESS, RESUBMITTED, SUBMITTED}.

| Kartu | Mitra/site | Kata kunci mekanisme | n | BC | Open |
|---|---|---|---|---|---|
| `bar` | PT Bumi Artlantis Raya · BMO 3 | parkir, klakson mundur, rambu, jarak parkir, fatigue shift malam, pencahayaan parkir | **297** | **47** | **23** |
| `pama` | PT Pamapersada Nusantara · BMO 2 | fatigue (mayoritas post-event DMS), jarak tidak aman, simpang tanpa median, komunikasi 2 arah | **1.917** | **107** | **93** |

**Tema blindspot W51** (41). Regex mengikuti `w50v3/risk.py`, dengan tambahan kata `draught|draft mark|barge|side board|sideboard|walkway|jangkar|deck` pada tema Marine dan 3 tema baru.

| Tema | n |
|---|---|
| Marine, barging & jetty | 18 |
| Pengawasan & kedisiplinan area kerja | 10 |
| Lifting, ketinggian & tools | 4 |
| Tanggap darurat & lingkungan | 3 |
| Komunikasi & pengawasan jarak jauh | 2 |
| Road & geometri jalan | 2 |
| Dumping, crest & dekat air | 1 |
| APD & lainnya | 1 |

Tren blindspot per minggu: 22 Nov **40** → 29 Nov **67** → 6 Des **25** → 13 Des **41**.

---

## 8. Mini CA (OASE)

### 8.1 Sumber & aturan
- `app_mixer_besentry.oase_events` (plan/event) dan `oase_findings` (temuan). Event **test (EV-0019) dikeluarkan**.
- Plan W51 = event dengan `plan_week = 51` → **6 plan**.
- Terlaksana = event dengan status selesai dan punya temuan → **4**. Compliance **67%**.
- Temuan didedup per event berdasarkan deskripsi. EV-0017 punya 20 baris, unik 12.
- **Kriteria temuan** = `'KRITIKAL · '` bila `critical_flag` + (`criteria` atau `category`). Bila keduanya kosong, dipakai **`'PEEPO · ' + peepo`** (People/Equipment/Environment/Procedure/Organization). Ini berlaku pada 12 temuan BMO 2 PAMA yang kriterianya kosong di OASE.

### 8.2 Plan W51

| # | Event | Site | Tema | Mitra | Pelaksanaan | Assessor | Status | Temuan |
|---|---|---|---|---|---|---|---|---|
| 1 | EV-0016 | SMO | Keselamatan pertambangan pada kegiatan maintenance unit LV | PT Transkon Jaya | 18 Des 2026 | Budi Santoso | Terlaksana · Stop operation: Ya | 15 (4 Red, 6 Yellow, 4 Blue, 1 Green · 11 kritikal) |
| 2 | EV-0020 | BMO 1 | Pemasangan tiang listrik menggunakan truck crane | PT Lintech Duta Pratama | 16 Des 2026 | Ari Nuryadin | Terlaksana · Stop operation: Ya | 5 (1 Red, 4 Yellow · 1 kritikal) |
| 3 | EV-0017 | BMO 2 | Aktivitas pengukuran survey PT PAMA | PT Pamapersada Nusantara | 17 Des 2026 | Juny | Terlaksana | 12 (7 Red, 1 Yellow, 3 Blue, 1 Green · 0 kritikal) |
| 4 | EV-0011 | GMO | Persiapan dan pengisian bahan peledak di lapangan | PT DNX Indonesia | 17 Des 2026 | Senda Banne Ringgi | Terlaksana · Stop operation: Ya | 3 (1 Red, 1 Yellow, 1 Blue · 1 kritikal) |
| 5 | EV-0018 | LMO | Pengelolaan fatigue | PT Orecon Putra Perkasa | 15 Des 2026 (plan) | Catur Bhayangkara Yeheskel | Belum terlaksana (planned) | – |
| 6 | EV-0021 | EKSPLORASI | Pengeboran DBM | PT Duta Borneo Mining | 18 Des 2026 (plan) | Muhammad Firmansyah | Belum terlaksana (planned; dibuat di OASE 21 Des 08:31) | – |

**Ringkasan** (`summary`): plan **6** · actual **4** · temuan **35** (semua open) · **13 kritikal** · **13 Red**. `asof` = "refresh OASE 21 Des 2026 08:31 WITA".

### 8.3 Tampilan (meniru Mini CA W50)
- **Kotak di pilar OpComp**: "4/6 plan terlaksana · LMO & EKSPLORASI belum terlaksana" dengan chip "35 temuan CA · 35 open/progress · 13 kritikal".
- **`MCA.open('overview')`**:
  - 4 KPI: Plan W51 6 · Actual W51 4 ("LMO & EKSPLORASI belum terlaksana") · Plan compliance 67% · Temuan CA W51 35 ("di OASE · 35 open · 13 kritikal").
  - **01 Plan & actual**: daftar 6 plan, badge jumlah temuan, "—" bila belum terlaksana.
  - **02 Profil temuan per mitra**: kartu per plan, stacked bar Red/Yellow/Blue/Green, kritikal, open, Stop operation.
  - **03 Rencana berikutnya (OASE)**:
    - **P1** "Jadwal ulang · Pengelolaan fatigue — LMO · PT Orecon Putra Perkasa · plan 15 Des belum terlaksana" → `p5`.
    - Plan berikutnya dari `next`: **W52** EKSPLORASI Pengeboran eksplorasi DBM 23 Des, **W53** GMO Pengoperasian LV & bus shift malam (Puncak Makmur Jaya, 30 Des), **W4** GMO Akses kerja & barging jetty (Asian Berdikari Cemerlang, 28 Jan 2027), **W5** GMO Pemantauan sampel air WMP (Sucofindo, 4 Feb 2027), **W6** GMO Dumping aman (Kaltim Diamond Coal, 11 Feb 2027).
    - **Tidak ada entri prioritas ganda**: plan yang sudah punya jadwal ulang di `next` (EKSPLORASI → W52) tidak diberi baris P2 "Jadwal ulang".
- **`plan`**: tabel plan (#, Site, Tema, Mitra, Pelaksanaan, Assessor, Status, Temuan, Red, Kritikal) dan "Seluruh temuan".
- **`p1…p6`**: header (mitra · tanggal · assessor · catatan), kartu total + bar level, tabel temuan dengan kolom **Kode · Risk · Temuan · Kriteria · PIC · Status · Due** (diurutkan Red→Yellow→Blue→Green, sel HTML lewat `tableH`).
- Navigasi bertingkat memakai `stack` key `'mca51'` dan tombol Kembali.

---

## 9. Pipeline build

### 9.1 Replikasi identik dari artifact live (disarankan)
1. Baca `index.html` artifact (`read_artifact` slug `37ee9aa4-…`, atau unduh dari halaman).
2. Ekstrak 7 blok JSON:
```python
import re, json
h = open('index.html', encoding='utf-8').read()
for sid in ['data','mcadata','x6data','erdata','riskdata','fudata','cadata']:
    m = re.search(r'<script id="%s" type="application/json">(.*?)</script>' % sid, h, re.S)
    json.dump(json.loads(m.group(1).replace('<\\/','</')), open(sid+'.json','w'), ensure_ascii=False)
```
3. Script override gabungan adalah blok `<script>` terakhir sebelum `</body>`, diakhiri `render();`. CSS override ada di akhir `<style>`.
4. Untuk membangun ulang dari nol dengan data yang sama: pakai v8.3 + blok di atas + `ovr*.js` + `ovr.css`, lalu jalankan `assemble51.py` (§9.3).

### 9.2 Struktur folder kerja
```
/home/claude/ref/        v83.html, v83_data.json, minica_data.json
/home/claude/w51/
  q.py                   simpan hasil query OBDS besar → q/<nama>.json (kolom pad dibuang)
  q/                     hasil query: sap, find, covmaster, covsap, fatall, mcu, mcutxt, mcunow, lead,
                         bw, login, ikk, oak, pnc, pncunit, car, verlap, pre, sfd, sfsap, oase
                         + raw manual: bearc_raw.py, rfid_raw.py, ccr_raw.py, dms_raw.py, fu_raw.py,
                           konf.txt, inc_gs.json
  er/                    rt.json (Response Time), ikk.json (IKK ERG), smp.json (Standar MP),
                         mp.json (Man Power), inv.json (Inventory) + er51.py, erbad.py
  cov_base.py, cov2.py   → q/cov_out.json
  sf.py                  → out/sf51.json
  build_mcu.py           → out/mcu51.json   (JANGAN dijalankan ulang; mcu51.json sudah dipatch, §6.6)
  fu51.py                → out/fu51.json
  build_data.py          → out/data51_partial.json
  build_data2.py         → out/data51.json, out/x6oak51.json
  build_x6.py            → out/x6_51.json
  build_extra.py         → out/risk51.json, out/ca51.json (ca51 lalu diedit manual: plan 6, next, asof, PEEPO)
/home/claude/w51b/
  ovr.css, ovr.js … ovr7.js
  data51.json, x6_51.json, er_bad51.json, ca51.json, risk51.json, fu51.json
  assemble51.py          → build/index.html ; /tmp/v51.js (untuk node --check)
  build/w50.html         arsip W50 (+ dropdown balik, FUX9)
  test.py, shot.py       uji Playwright & screenshot
```

### 9.3 Urutan build
1. **Tarik data OBDS** (Lampiran A). Untuk hasil besar, tambahkan kolom `repeat('x',3000) pad` agar output tersimpan ke file, lalu `python3 q.py <nama>`.
2. **Tarik GSheet** (Lampiran B) ke `w51/er/*.json` dan `q/inc_gs.json`. BeARC, RFID, CCR trend, DMS L2/SOD, dan FU BeMCU disalin ke `q/*_raw.py`.
3. `python3 cov2.py` → `python3 er/er51.py` (dari folder `er/`) → `python3 er/erbad.py` → `python3 sf.py` → `python3 fu51.py` → `python3 build_data.py` → `python3 build_data2.py` → `python3 build_x6.py` → `python3 build_extra.py`.
4. Salin ke `w51b/`: `cp out/{data51,x6_51,er_bad51,risk51,fu51}.json ../w51b/`. **Jangan menimpa `w51b/ca51.json`**, karena berisi plan 6, `next`, `asof`, dan kriteria PEEPO.
5. **Koreksi manual yang sudah diterapkan** (wajib diulang bila data ditarik ulang):
   - `q/find.json` task 10159836 `vg = 'Potentially'`.
   - `out/mcu51.json`: hapus 6 hid Food Handler; x[9] = tanggal `hasil.created_at`; x[14] = lead FTW pecahan; x[15] = FU − konfirmasi.
   - Coverage: exclude GMO Rest Area KM 11.
   - `ca51.json`: tambah EV-0021, `next` W52, kriteria PEEPO BMO 2.
6. `python3 assemble51.py` melakukan:
   - patch data (§5.1);
   - konversi teks W50→W51 dan tanggal (peta `DM`/`LM`);
   - penggantian string spesifik (`m8 w=51`, `x[1]===51`, label Mini CA, "menunggu update Tableau", "PIC Safety Operations", footer refresh);
   - dropdown minggu dan info update;
   - CSS tambahan, 6 blok data + `mcadata`, JS gabungan + `render();`;
   - `<title>Weekly OHS Divisi KPI · W51 2026</title>`;
   - patch raw-cell `drawTable` dan CSV.
7. `node --check /tmp/v51.js` harus tanpa error.
8. **Uji Playwright**: 0 page error; klik semua baris agenda, strategi, spotlight; buka modal OHIH/FU/SLA/IKK/BeWELL/ER/equipment/Mini CA (`overview`, `plan`, `p1`…`p6`); cek filter site, view Trend & Action, viewport 390 px (`scrollWidth = 390`), dan pastikan tidak ada teks `<span` di tabel modal.
9. **Publish** dengan `publish_files` (`as: index.html`, plus `w50.html` bila berubah). Sertakan `base_version` = versi live, `shared_live: "public"`, dan `artifact_title: "Weekly OHS Divisi KPI · W51 2026"`.

### 9.4 Otomasi (belum dibangun)
Rencana: pipeline diparameterkan per minggu (`A`, `B`, label, peta konversi), lalu dibuat tombol **↻ Update data** (`runUpdate9` → `fire_trigger` lewat capability MCP; placeholder `window.TRIGGER9='__TRIGGER__'`) dan scheduled task setiap 3 jam pada jam kerja, plus penutupan minggu Minggu 20:00 WITA, tanpa notifikasi.

---

## 10. Privasi & keamanan
- Data kesehatan (MCU/FTW/FU, alasan FU, catatan dokter) hanya ditampilkan per **SID**, tanpa nama. Halaman utama hanya agregat. Data kesehatan tidak disimpan ke memori.
- Tidak menampilkan password atau kredensial apa pun (kolom terlarang di §3.2).
- Query ClickHouse read-only.
- **Artifact berstatus public**: detail fatigue (nama driver), Roster SF, dan SOD memuat nama karyawan. Pertimbangkan akses org-only bila link dibagikan di luar.
- Folder kerja berisi data mentah, hanya untuk staf berwenang.

---

## 11. Angka acuan validasi W51 (harus sama persis)

| Area | KPI | Nilai |
|---|---|---|
| Hero | Investigasi · Fatigue · Total SAP · Blindspot · Coverage weekly (daily) · Equipment | 2 (▼50%) · 58 (▼27,5%) · 109.908 (▼7,49%) · 41 (▲64%) · 99,76% (95,12%) · 97,25% (4.362 alat) |
| RFID | NP · P | 10.704 · 3.488 |
| Accountability | TBC · Ratio SAP · Ratio TBC · GR · PSPP · BS · BG | 26.170 · 35,69 · 8,73 · 1 · 2 · 41 · 0 |
| SAP per site | BMO 1 · BMO 2 · GMO · LMO · SMO · BMO 3 · EKS · HO · MARINE | 18.078 · 22.602 · 20.573 · 18.354 · 13.321 · 2.174 · 2.312 · 3.257 · 9.237 |
| Coverage daily per site | BMO 1 · BMO 2 · GMO · LMO · SMO · BMO 3 · EKS · HO · MARINE | 91,41 · 94,91 · 96,85 · 97,09 · 98,17 · 93,6 · 77,08 · 91,67 · 97,99 (%) |
| Fatigue per site | GMO · SMO · BMO 2 · LMO · BMO 1 · BMO 3 · HOTE | 29 · 8 · 6 · 6 · 5 · 2 · 2 |
| OHIH | MCU awal/berkala · kelayakan · lead FTW · lead FU · BeWELL | 30/62 · 80,43% (74/92) · 1 hari (62/62) · 1,4 hari (15/45) · 26,85% |
| Target FU | wajib · FU selesai · kontrol ulang · belum FU · UT belum | 45 · 10 · 5 · 30 · 5 |
| OpComp | IKK (IPK) · OKK L1 · L2+ · OAK BC · PNC (siklus) · Full/Partial · kritikal | 131 (270) · 99,26% · 96,67% · 29,77% (39/131) · 277 (174) · 47/10 · 17 |
| PNC detail | approved · revise · item CAR gap · item kritis | 168 · 109 · 46 · 16 |
| OAK BC | total · stop | 1.029 · 13 |
| ER | CCR (investigasi) · reporting · travel · IKK ERG · manpower · equipment · belum Ready (pemadam) | 9 (2) · 77,78% · 88,89% · 100% (126/126) · 100% · 97,25% (4.242/4.362) · 120 (67) |
| CCR tren | W46–W51 | 5 · 12 · 9 · 9 · 9 · 9 |
| Safety Ops | roster SF · banned · SOD · rekom | 92,25% (119/129) · 9 (11 p-d) · 165/30.754 · 0/0 |
| Incident | W48–W51 | 5 · 0 · 4 · 2 |
| Mini CA | plan · actual · compliance · temuan · kritikal · Red | 6 · 4 · 67% · 35 · 13 · 13 |
| Risiko | pendahulu BAR / PAMA (BC, open) · blindspot tren | 297 (47, 23) / 1.917 (107, 93) · 40-67-25-41 |
| Spotlight | Kritis · Perlu perhatian · Terkendali | 4 · 6 · 0 |
| BeWELL | sesi W51 · waspada+tidak layak | 12.360 · 10,67% |

---

## 12. Perubahan W51 vs spesifikasi W50

| Area | W50 | W51 |
|---|---|---|
| Golden Rules | strict (field GR ≠ "Tidak Melanggar") | `val gr` diawali `Valid` (dengan koreksi validasi SAP terbaru) |
| Coverage | master aktif per tanggal | hanya detail lokasi aktif dalam minggu; update > akhir minggu tanpa SAP dikeluarkan; GMO KM 11 dikeluarkan |
| CCR | CCR distinct OBDS | baris EMERGENCY sheet Response Time; investigasi dicocokkan ke Data Incident |
| Reporting/Travel | interval menit valid | kategori sheet (`r[23]`, `r[27]`) atas 9 baris EMERGENCY |
| Equipment | Ready ÷ seluruh register | Good ÷ item dengan kondisi terisi (live sheet) + kartu per kategori |
| Roster SF | shift dari roster | shift dari jam check-in RFID; JJWMB dikeluarkan; % per site |
| Rekomendasi insiden | due ≥ 2026 | PIC Safety Operations |
| PNC | jumlah verifikasi | verifikasi vs internal commissioning, kelas Full/Partial, item kritis |
| Lead FTW | konfirmasi HSE − tgl MCU | rumus Tableau (`hasil.created_at − tgl MCU`), exclude Food Handler |
| Mini CA | file user + CA SAP | OASE (`oase_events/findings`), tanpa event test, tampilan W50, kriteria fallback PEEPO, tanpa prioritas ganda |
| Root cause insiden | paragraf | bullet ringkas |
| Alasan FU | 19 kategori | 5 kategori disembunyikan (FUX9) |
| Tabel modal | escape semua sel | raw HTML untuk sel bertanda (`tableH`) |
| Navigasi minggu | – | dropdown W51/W50 (`w50.html`) |

---

## Lampiran A – Query inti

Semua query dijalankan read-only di OBDS ClickHouse. Ganti tanggal untuk minggu lain: `A` = Minggu awal, `B` = Sabtu akhir, `CUT` = tanggal cutoff (Minggu setelahnya).

**A1. SAP & TBC per site (W50 + W51) → `sap.json`**
```sql
WITH s AS (
 SELECT task, jenis_data j, status, `tbc` tb,
  if(`site sap` IN ('BMO 1','BMO 2','GMO','LMO','SMO','BMO 3','EKSPLORASI','HO','MARINE'),
     `site sap`, `site dedicated pelapor all karyawan`) site,
  if(toYear(bedraft_date) BETWEEN 2020 AND 2100, toDate(bedraft_date), toDate(`date submit`)) d
 FROM obds.vw_rfid_sap_cuti_all_site
 WHERE jenis_data IN ('OBSERVASI','OBSERVASI AREA KRITIS','INSPEKSI','HAZARD','COACHING')
   AND toDate(`date submit`) BETWEEN '2026-11-29' AND '2026-12-20')          -- CUT
SELECT if(d >= '2026-12-13','W51','W50') w, site,
 uniqExact(task) sap,
 uniqExactIf(task, j='OBSERVASI') obs, uniqExactIf(task, j='OBSERVASI AREA KRITIS') oak,
 uniqExactIf(task, j='INSPEKSI') ins, uniqExactIf(task, j='HAZARD') hzr, uniqExactIf(task, j='COACHING') coach,
 uniqExactIf(task, j IN ('INSPEKSI','HAZARD') AND tb!='' AND tb IS NOT NULL AND status!='BUKAN TEMUAN') tbc
FROM s
WHERE d BETWEEN '2026-12-06' AND '2026-12-19'
  AND site IN ('BMO 1','BMO 2','GMO','LMO','SMO','BMO 3','EKSPLORASI','HO','MARINE')
GROUP BY w, site ORDER BY w, site;
```

**A2. Temuan GR/PSPP/Blindspot (W47–W51) → `find.json`**
```sql
SELECT toString(task) task,
 toString(if(toYear(any(bedraft_date)) BETWEEN 2020 AND 2100, toDate(any(bedraft_date)), toDate(any(`date submit`)))) d,
 any(if(`site sap` IN ('BMO 1','BMO 2','GMO','LMO','SMO','BMO 3','EKSPLORASI','HO','MARINE'),`site sap`,`site dedicated pelapor all karyawan`)) site,
 any(jenis_data) j, any(status) st, any(`val gr`) vg, any(`No Item PSPP`) ps, lower(any(`blindspot tbc`)) bs,
 any(pelapor) pel, any(`perusahaan pelapor`) pp, any(`perusahaan pic`) ppic, any(lokasi) lok, any(`detail lokasi`) dl,
 any(`tbc`) tb, any(ketidaksesuaian) kt, any(subketidaksesuaian) sk, any(deskripsi) des, any(tindakan) tin,
 any(`golden rules`) g
FROM obds.vw_rfid_sap_cuti_all_site
WHERE jenis_data IN ('INSPEKSI','HAZARD') AND status!='BUKAN TEMUAN'
  AND toDate(`date submit`) BETWEEN '2026-11-15' AND '2026-12-20'
  AND (trim(`val gr`) LIKE 'Valid%' OR `val gr`='PSPP' OR `No Item PSPP`!='' OR lower(`blindspot tbc`)='valid blindspot')
GROUP BY task;
```

**A3. RFID per site (W50 + W51)**
```sql
SELECT if(toDate(`date time`) >= '2026-12-13','W51','W50') w,
       `site dedicated pelapor all karyawan` site, `level jabatan pelapor all karyawan` lvl,
       uniqExact(kode_sid_pelapor) n
FROM obds.vw_rfid_sap_cuti_all_site
WHERE jenis_data='RFID' AND toDate(`date time`) BETWEEN '2026-12-06' AND '2026-12-19'
  AND `site dedicated pelapor all karyawan` IN ('BMO 1','BMO 2','GMO','LMO','SMO','BMO 3','EKSPLORASI','HO','MARINE')
GROUP BY w, site, lvl;
```

**A4. BeARC weekly (eligible, SAP, TBC, comply, banned)**
```sql
SELECT * FROM obds.ch_banned_layer_weekly
WHERE week_start IN ('2026-12-06','2026-12-13');   -- agregasi per site → [eligible, SAP, TBC, comply SAP, eligible TBC, comply TBC, potential banned]
```

**A5. Coverage – master & SAP per detail lokasi → `covmaster.json`, `covsap.json`**
```sql
-- master aktif
SELECT site, lokasi, detil_lokasi dl, toString(id) idl, toString(toDate(updated_at)) up
FROM obds.bep_vw_site_lokasi_detil_lokasi
WHERE status_site=1 AND status_lokasi=1 AND status_detil_lokasi=1
  AND id NOT IN (1172179133, 1172179094);
-- SAP per detail lokasi per hari
SELECT `site sap` site, lokasi l, `detail lokasi` d, toString(`id detail lokasi`) idl,
       toString(toDate(bedraft_date)) dt, uniqExact(task) n
FROM obds.vw_rsc_sap
WHERE toDate(bedraft_date) BETWEEN '2026-12-13' AND '2026-12-19'
GROUP BY site, l, d, idl, dt;
```

**A6. Fatigue DMS (9 Nov – akhir minggu, untuk L4W/YTD) → `fatall.json`**
```sql
SELECT mo.name site, c.name co, a.driver_name dn, a.driver_sid sid, a.vehicle_no v,
       toString(addHours(a.event_time,8)) et, m.name jn, toString(a.shift) sh, a.intervention_type it
FROM dms_consolidation.dms_alert a
LEFT JOIN dms_consolidation.dms_alert_aggregate agg ON agg.id=a.alert_name_aggregate_id
LEFT JOIN dms_consolidation.dms_alert_mapping m ON m.id=agg.mapping_id
LEFT JOIN dms_consolidation.dms_mine_operation mo ON mo.id=a.mine_operation_id
LEFT JOIN dms_consolidation.dms_contractor c ON c.id=a.contractor_id
WHERE addHours(a.event_time,8) >= '2026-11-09' AND addHours(a.event_time,8) < '2026-12-20'
  AND a.l1_context_status=1 AND m.name IN ('Menutup Mata','Menguap');
```
Nama kolom driver/intervensi menyesuaikan skema `dms_alert`. Jangan pernah men-select kolom kredensial dari `dms_user`.

**A7. MCU cohort W51 → `mcu.json`**
```sql
SELECT k.site site, p.nama co, k.kode_sid `l.sid`, h.klinik kl, h.id hid, 1 x, jp.tipe_mcu tipe,
       toString(toDate(h.tanggal_mcu)) tm, h.hasil_awal ha, h.status_fit_to_work ftw,
       toString(h.updated_at) upd, toString(h.created_at) cr, 0 wf, jp.nama paket
FROM bemcu.integration_logs l FINAL
JOIN bemcu.hasil_mcu h FINAL ON h.id = toInt64OrZero(extract(l.response,'ID (\\d+)'))
JOIN bemcu.m_jenis_paket_mcu jp FINAL ON jp.id = l.id_jenis_paket
JOIN bemcu.jadwal_pemanggilan_pelaksanaan j FINAL ON j.id = h.jadwal_id
LEFT JOIN bcsid.m_karyawan k ON k.id = j.employee_id
LEFT JOIN bcsid.m_perusahaan p ON p.id = k.id_perusahaan
WHERE toDate(h.tanggal_mcu) BETWEEN '2026-12-13' AND '2026-12-19'
  AND jp.nama NOT IN ('MCU Awal - Food Handler','MCU Berkala - Paket B Food Handler');
```
Nama kolom `hasil_mcu` menyesuaikan skema aktual. Field site/perusahaan diambil dari master karyawan.

**A8. FU pertama per hasil MCU → `fu_raw.py`**
```sql
SELECT j.hasil_mcu_id hid, toString(min(p.tanggal_pelaksanaan)) first_fu,
       argMax(p.status_fit_to_work_fu_cu, p.tanggal_pelaksanaan) last_st,
       argMax(p.wajib_cu, p.tanggal_pelaksanaan) wajib_cu
FROM bemcu.jadwal_pemanggilan_fu_cu j FINAL
JOIN bemcu.hasil_pelaksanaan_fu_cu p FINAL ON p.jadwal_pemanggilan_fu_cu_id = j.id
WHERE j.deleted_at IS NULL AND p.deleted_at IS NULL AND j.hasil_mcu_id IN (/* hid berkala */)
GROUP BY hid;
```

**A9. Teks hasil MCU → `mcutxt.json`**
```sql
SELECT id, concat(ifNull(summary,''),' || ',ifNull(catatan_dokter,'')) t
FROM bemcu.hasil_mcu FINAL WHERE id IN (/* hid wajib FU */);
```

**A10. BeWELL skrining harian per site/kontraktor → `bw.json`**
```sql
SELECT toString(toDate(addHours(s.tested_at,8))) d, k.site site, p.nama co, s.overall_level lv,
       count() n, uniqExact(s.user_id) u
FROM bewell.cognitive_test_sessions s FINAL
LEFT JOIN bcsid.m_karyawan k ON k.id = s.user_id
LEFT JOIN bcsid.m_perusahaan p ON p.id = k.id_perusahaan
WHERE addHours(s.tested_at,8) >= '2026-11-15' AND addHours(s.tested_at,8) < '2026-12-20'
GROUP BY d, site, co, lv;
```

**A11. IKK aktif W51 + IPK/OKK → `ikk.json`**
```sql
WITH ipk AS (
  SELECT work_permit_id wp, uniqExact(id) nipk, toString(min(start_time)) first_ipk
  FROM beIKK.ipk_assessment
  WHERE status='COMPLETED' AND toDate(start_time) BETWEEN '2026-12-13' AND '2026-12-19'
  GROUP BY wp),
okk AS (
  SELECT ipk_id, max(layer) mx FROM beIKK.okk_assessment WHERE status='SUBMITTED' GROUP BY ipk_id)
SELECT w.site, w.code, w.company co, w.name nm, w.lokasi lok, w.detail_lokasi dl,
       toString(toDate(w.start_date)) sd, toString(toDate(w.end_date)) ed, w.job_type job,
       i.nipk, /* nl1 = IPK punya OKK layer≥1, nl2 = IPK punya OKK layer≥2 */ 0 nl1, 0 nl2,
       i.first_ipk, w.pja
FROM beIKK.ikk_work_permit w
JOIN ipk i ON i.wp = w.id
WHERE w.status_approval='FINAL_APPROVED'
  AND toDate(w.start_date) <= '2026-12-19' AND toDate(w.end_date) >= '2026-12-13';
```
Nama kolom `beIKK` mengikuti skema aktual. Hitung `nl1`/`nl2` per distinct IPK dari `okk_assessment` SUBMITTED.

**A12. OAK W51 + checklist → `oak.json`**
```sql
WITH o AS (
  SELECT toString(task) task, any(`site sap`) site, any(`hasil OAK`) h, any(`aktivitas pekerjaan OAK`) act,
         any(`sub aktivitas OAK`) sub, any(pelapor) pel, any(`perusahaan pelapor`) pp, any(lokasi) lok,
         any(`detail lokasi`) dl, toString(min(`date time`)) dt
  FROM obds.vw_rfid_sap_cuti_all_site
  WHERE jenis_data='OBSERVASI AREA KRITIS' AND toDate(`date time`) BETWEEN '2026-12-13' AND '2026-12-19'
  GROUP BY task),
n AS (
  SELECT x.id_oak_register oak,
         any(lc.name) concl,
         uniqExactIf(x.id_detail_object, x.id_suitability=10186) ok,
         uniqExactIf(x.id_detail_object, x.id_suitability=10187) ng,
         uniqExactIf(x.id_detail_object, x.id_suitability=10188) na,
         groupUniqArrayIf(concat(ob.name,' › ',m.name), x.id_suitability=10187) items
  FROM bcbeats.oak_detail_object x
  LEFT JOIN bcbeats.oak_register r ON r.id = x.id_oak_register
  LEFT JOIN bcbeats.m_lookup lc ON lc.id = r.id_conclusion
  LEFT JOIN obds.m_oak_detail_objek m ON m.id = x.id_detail_object
  LEFT JOIN obds.m_oak_objek_pengamatan ob ON ob.id = x.id_object_of_observation
  WHERE x.id_oak_register IN (SELECT toInt64OrZero(task) FROM o)
  GROUP BY oak)
SELECT o.*, n.concl, n.ok, n.ng, n.na, n.items FROM o LEFT JOIN n ON n.oak = toInt64OrZero(o.task);
```

**A13. Commissioning event log, unit & CAR → `pnc.json`, `pncunit.json`, `car.json`**
```sql
-- event log per siklus (action: 'Pelaksanaan Commissioning', 'Verifikasi PNC', 'Submit Verifikasi Administrasi', …; output approved/revise)
SELECT cycle_id cyc, toString(created_at) dt, action, output, nama, sid_code, company co, jenis_permohonan jp, status, group_id
FROM bcsid.commissioning_register_log
WHERE created_at >= '2026-11-01' AND created_at < '2026-12-20';
-- unit
SELECT b.id, b.sid_code, b.unit_type typ, b.site_id, b.hull_number hn
FROM bcsid.commissioning_register b WHERE b.id IN (/* cyc */);
-- CAR (catatan item revisi)
SELECT cycle_id cyc, toString(created_at) cd, note, decision, status_id, created_by
FROM bcsid.commissioning_register_car WHERE cycle_id IN (/* cyc */);
```
Nama tabel turunan `commissioning_register*` mengikuti sinkron aktual.

**A14. Temuan pendahulu → `pre.json`** (kunci `k` = BAR/PAMA)
```sql
SELECT 'PAMA' k, toString(task) task, any(`site sap`) site, toString(toDate(min(`date time`))) dt,
       any(`perusahaan pelapor`) pp, any(status) st, any(subketidaksesuaian) sk, any(deskripsi) des
FROM obds.vw_rfid_sap_cuti_all_site
WHERE jenis_data IN ('INSPEKSI','HAZARD') AND status!='BUKAN TEMUAN'
  AND `perusahaan pic`='PT Pamapersada Nusantara' AND `site sap`='BMO 2'
  AND toDate(`date time`) BETWEEN '2026-11-16' AND '2026-12-14'
GROUP BY task
HAVING match(lower(concat(ifNull(sk,''),' ',ifNull(des,''))), 'fatigue|ngantuk|post event|jarak|simpang|median|komunikasi');
-- BAR: `perusahaan pic`='PT Bumi Artlantis Raya', `site sap`='BMO 3',
--      regex 'parkir|klakson|mundur|rambu|fatigue|ngantuk|lampu|penerangan'
```

**A15. Roster SF + RFID → `sfd.json`; SAP SF → `sfsap.json`**
```sql
-- roster SF harian dengan RFID check-in pertama & status banned
SELECT sid, nama nm, site, toString(tanggal) d, kode_roster kr, status_roster sr, status_kehadiran sk,
       dedicated_sf dp, toString(min_checkin) ci, shift sh, banned b, banned_reason br, rfid_status rf
FROM /* roster SF (vw_roster_harian_eval / sheet roster SF) ⨝ obds.aaj_vw_checkinout_rfid FINAL ⨝ obds.ch_banned_layer_daily */
WHERE tanggal BETWEEN '2026-12-13' AND '2026-12-19';
-- SAP oleh SF
SELECT kode_sid_pelapor sid, toString(task) task, jenis_data j, toString(`date time`) dt
FROM obds.vw_rfid_sap_cuti_all_site
WHERE jenis_data IN ('OBSERVASI','OBSERVASI AREA KRITIS','INSPEKSI','HAZARD','COACHING')
  AND toDate(`date time`) BETWEEN '2026-12-13' AND '2026-12-20' AND kode_sid_pelapor IN (/* SID SF */);
```

**A16. Mini CA OASE → `oase.json`**
```sql
SELECT f.finding_code code, f.site, f.company co, f.theme, f.risk, f.status, f.critical_flag cf,
       f.category cat, f.criteria crit, f.description des, f.followup fu, f.owner, toString(f.due_date) due,
       e.event_code ev, f.peepo
FROM app_mixer_besentry.oase_findings f
JOIN app_mixer_besentry.oase_events e ON e.id = f.event_id
WHERE e.plan_week = 51 AND e.event_code != 'EV-0019';
-- plan: SELECT event_code, site, company, theme, status, planned_date, plan_week, assessor_name
--       FROM app_mixer_besentry.oase_events WHERE plan_week >= 51;
```

**A17. Verlap commissioning → `verlap.json`**
```sql
SELECT toString(task) task, any(`site sap`) site, toString(min(`date time`)) dt, any(pelapor) pel,
       any(`perusahaan pic`) ppic, any(ketidaksesuaian) kt, any(deskripsi) des, any(status) st
FROM obds.vw_rfid_sap_cuti_all_site
WHERE toDate(`date time`) BETWEEN '2026-12-13' AND '2026-12-19' AND ketidaksesuaian='Internal Commisioning'
GROUP BY task;
```

---

## Lampiran B – Indeks kolom GSheet (0-based, dipakai `er51.py` / `build_data.py`)

**B1. Response Time Emergency** (`rt.json`)

| idx | isi |
|---|---|
| 1 | ID laporan |
| 2 | tanggal ("13 Desember 2026") |
| 5 | kategori |
| 6 | perusahaan |
| 7 | lokasi |
| 8 | detail |
| 11 | station/site |
| 12 | jam kejadian |
| 13 | jam lapor |
| 14 | jam berangkat |
| 16 | jam tiba |
| 23 | kategori reporting (`> 10 MENIT` / lainnya) |
| 27 | kategori travel |
| 30 | kronologi |
| 34 | flag `EMERGENCY` |
| 38 | status investigasi |
| 45 | action |

Selisih menit: `b − a`, ditambah 1.440 bila negatif.

**B2. IKK ERG** (`ikk.json`): 0 report ID · 1 tanggal `dd/mm/yyyy` · 7 no IKK · 8 pekerjaan · 9 lokasi · 10 station · 13 · 14 PIC · 17 uraian · 20 catatan · 22 status (`Terlaksana`) · 23 · 24.

**B3. Standar Man Power** (`smp.json`): 1 station · 3 standar · 5 tanggal · 6 aktual · 15 status.

**B4. Man Power** (`mp.json`): 1–4 identitas · 5 station · 6 · 8 tanggal · 9 status.

**B5. Inventory** (`inv.json`): 1 kategori · 2 nama alat · 3 register · 4 detail · 5 kepemilikan · 7 klasifikasi · 8 **kondisi** (Good/Not Good/Breakdown) · 9 ket.1 · 10 ket. alat · 11 kerusakan · 12 posisi · 13 station.

**B6. Data Incident** (tab `2025`): 3 tanggal `dd/mm/yyyy` · 4 kronologi · 9 site · 10 perusahaan · 11 kategori investigasi · 12 kategori incident · 17 root cause · 18 tindakan · 19 tahun.

---

## Lampiran C – Regex & kamus klasifikasi

**C1. Alasan FU (Tabel 4 P-HRO-01)**, diterapkan pada teks lowercase:

| Kategori | Regex |
|---|---|
| Framingham High Risk | `framingham` diikuti `high` dalam ≤110 karakter |
| Sindrom metabolik | `terdapat sindrom metabolik\|dr\. umum: sindrom metabolik\|\(sm : [3-5]\)\|memenuhi kriteria sindrom\|ditemukan sindrom metabolik`, kecuali `tidak memenuhi kriteria sindrom` |
| Jantung (kardiomegali/kelainan) | `cardiomegal\|kardiomegal\|riwayat jantung\|penyakit jantung bawaan\|lvh\|av block\|delta wave` |
| EKG abnormal | klausa `(ekg\|elektrokardiografi):` berisi `lad\|bifasik\|takikardi\|bradikardi\|av block\|delta\|early repol\|st elevasi\|st depresi\|lvh\|rbbb\|lbbb\|inverted\|iskemi\|abnormal\|axis\|q patolog\|ves\|pvc\|\brad\b\|aritmia` |
| Treadmill abnormal | `(positive\|suggestive\|inconclusive) ischaemic` |
| Treadmill wajib (belum dilakukan) | `wajib melakukan treadmill\|yang belum dilakukan \(treadmill` |
| Gula darah tinggi / suspek DM | `diabetes\|peningkatan glukosa\|hiperglikemi\|glukosa puasa : (1[3-9]\d\|[2-9]\d\d)\|gdp` |
| Hipertensi | `(?<!pre )hipertensi (stage\|grade\|derajat)\|hypertension stage` |
| Dislipidemia * | `dislipidemia\|hiperlipidemia\|hipertrigliserid\|hiperkolesterol\|peningkatan kadar (ldl\|kolesterol\|lemak)` |
| Hepatitis B (HBsAg reaktif) | `hbsag\s*:?\s*(reaktif\|positive\|positif\|reactive)` |
| Fungsi hati * | `peningkatan (sgpt\|sgot\|ggt)\|ggt meningkat\|fatty liver\|perlemakan hati` |
| Ginjal / asam urat * | `hiperurisemia\|penurunan egfr\|peningkatan (kadar )?(kreatinin\|ureum\|asam urat)` |
| Paru / spirometri | `spirometri\s*:\s*(restriksi\|obstruksi)\|ppok` |
| Rontgen paru abnormal | `rontgen\s*:\s*(lung\|tb\|fibrosis\|efusi\|pneumon\|bronk\|infiltrat)\|tb paru\|efusi pleura` |
| Lumbosacral abnormal | `spondylosis\|lumbalisasi\|sacralisasi\|unstabil pelvis\|hnp\|skoliosis` |
| Gangguan pendengaran | `gangguan pendengaran\|audiometri\s*:\s*a[ds]` |
| Visus / mata * | `penurunan ketajaman\|myopia\|hipermetrop\|astigmat\|pterygium\|buta warna\|visus o[ds] 6/(9\|1\d\|[2-9]\d)` |
| Obesitas / IMT * | `obesitas\|overweight\|berat badan lebih` |
| Kelainan darah | `anemia\|eritrositosis\|polisitemia\|leukositosis\|trombositosis` |

\* = dihitung tetapi **disembunyikan dari grafik** (FUX9).

**C2. Kelompok alat ER belum Ready**. Urutan pencocokan menentukan kelompok; yang tidak cocok mana pun masuk "Administrasi & lainnya".

| Kelompok | Regex |
|---|---|
| APD pemadam & SCBA | `scba\|face ?piece\|fire ?(boot\|suit\|helmet\|glove\|jacket\|coat)\|bunker\|apd\|baju tahan api\|cylinder\|tabung udara\|breathing\|masker\|fire gear\|\bpass\b\|compressor\|regula\|air gun\|glasses\|shoes` |
| Peralatan pemadam | `pompa\|pump\|hose\|nozzle\|apar\|hydrant\|foam\|extinguisher\|selang\|branch\|coupling\|monitor` |
| Rescue ketinggian & tali | `rope\|tali\|harness\|carabiner\|descender\|pulley\|tripod\|strap\|ascender\|anchor\|sling` |
| Medis & evakuasi | `stretcher\|tandu\|aed\|oxygen\|oksigen\|medis\|p3k\|first aid\|splint\|collar\|ambulan\|spine\|scoop\|bvm\|tensi` |
| Rescue air & lumpur | `life ?(jacket\|vest\|buoy)\|pelampung\|ring ?buoy\|perahu\|boat\|lumpur\|throw ?bag\|dayung\|wyss` |
| Deteksi/komunikasi/penerangan | `radio\|\bht\b\|gas detector\|detector\|senter\|lampu\|light\|megaphone\|toa\|sirine\|kamera\|flash\|head ?lamp\|battery\|powerbank` |
| Satwa/tumpahan/pemotong | `snake\|ular\|spill\|chainsaw\|pemotong\|gergaji\|cutter\|spreader\|kapak\|gunting\|absorb\|hook\|tongkat\|combi\|\bsaw\b` |

Pemadam = kelompok "APD pemadam & SCBA" + "Peralatan pemadam".

**C3. Item CAR kritis (PNC)**
```
radio|emergency|seat ?belt|interlock|rem\b|brake|kemudi|steer|apar|fire suppress|rotary|buggy|
alarm mundur|back ?alarm|wheel ?nut|\bwni\b|baut roda|ban\b|tyre|bocor|leak|fuel
```

**C4. Kecocokan jenis pekerjaan IKK ↔ aktivitas OAK**

| Kata di jenis IKK | Regex aktivitas/sub-aktivitas OAK |
|---|---|
| panas | `panas` |
| ketinggian | `ketinggian` |
| dekat air | `dekat air` |
| angkat | `angkat` |
| ruang terbatas | `ruang terbatas` |
| listrik | `listrik` |
| workshop | `perbaikan\|workshop` |
| lainnya | selalu cocok |

**C5. Tema blindspot**: daftar regex `TH` dari `w50v3/risk.py` dengan tiga tambahan W51:
- **Lifting, ketinggian & tools**: `lifting|lever block|chain|pengangkatan|lanyard|ketinggian|crane|tools`
- **Pengawasan & kedisiplinan area kerja**: `pengawas|kedisiplinan|parkir|mprp|rokok|tidak dikenali`
- **Tanggap darurat & lingkungan**: `tanggap darurat|p3k|fireplan|limbah|tumpahan fuel|b3`

Tema Marine ditambah `draught|draft mark|barge|side board|sideboard|walkway|jangkar|deck`. Teks yang dicocokkan = `ketidaksesuaian + sub + deskripsi + detail lokasi`; tema pertama yang cocok dipakai.

---

## Lampiran D – Batas & catatan metodologi
- **Snapshot vs live**: TBC, GR/PSPP, blindspot, MCU/FU, sheet ER, dan OASE berubah setelah cutoff. Replikasi identik memakai blok data tertanam (§9.1).
- **Lead FTW**: didekati dengan `hasil_mcu.created_at − tgl MCU`, karena timestamp hadir dan verifikasi FTW tidak tersedia di ClickHouse.
  - Tableau menampilkan 1,04 hari pada 203 baris.
  - Angka **109 orang** dari user belum bisa direproduksi. Cohort yang ditemukan: 92, 96, 180, dan 250. Perlu menu/filter BeMCU sumber angka 109 atau export SID.
- Temuan pendahulu, tema blindspot, dan kelompok alat ER dipilih dengan kata kunci. Item di perbatasan bisa bergeser kelompok, tetapi besaran utamanya stabil.
- "Diverifikasi BC" = pelapor karyawan PT Berau Coal. Verifikasi tanpa laporan SAP tidak terhitung.
- Level skrining BeWELL (sesi) berbeda dengan hitungan PVT pass/fail.
- Ambang tier Spotlight (fatigue 20/10) dan tindakan dalam agenda adalah usulan, bukan standar resmi.
- Rate lagging (IFR/AFR/LTIFR/Avg LR) masih W45 dan menunggu input Tableau terbaru.
- Mini CA BMO 2 PAMA: kriteria dan flag kritikal di OASE belum diisi assessor (ditampilkan elemen PEEPO). Ada 8 baris duplikat di OASE yang perlu dihapus di sumber.
