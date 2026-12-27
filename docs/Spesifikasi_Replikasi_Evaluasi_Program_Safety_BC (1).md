# Spesifikasi Replikasi — Dashboard "Evaluasi Program Safety BC"

**Versi artifact yang direplikasi:** v6.1 (publish 13 Des 2026 23:05 WITA, artifact version `1797174357-95a2`)  
**Snapshot data:** SAP/RFID, BeARC, BeWELL per 13 Des 2026 23:04 WITA · BeInvestigasi tersinkron 13 Des 22:12 · Sheet Data Incident s.d. 11 Des · Coverage Area 13 Des 04:42 · Roster SOD = file unggahan 7 Des  
**Minggu evaluasi default:** W50 (6–12 Des 2026), minggu lengkap terakhir  
**Sidik jari HTML:** `dist/Evaluasi_Program_Safety_BC.html` 2.434.291 byte, MD5 `c82598f7671e5283c751e6fe9517d3b8`
**Tujuan dokumen:** semua yang dibutuhkan untuk membangun ulang artifact ini sampai hasilnya **sama persis** dengan yang sekarang: konsep, framework evaluasi, sumber data, relasi antar database, aturan, rumus, query, logika tampilan, dan langkah build.

---

## Daftar isi

0. Cara memakai dokumen ini (dua jalur replikasi)
1. Konsep dan tujuan
2. Framework evaluasi (4 tab, parameter, arah baik/buruk)
3. Aturan umum (minggu, SAP, kelompok, grup perusahaan, site, tanggal)
4. Sumber data
5. Koneksi antar database (peta join)
6. Dataset (29 query → 30 dataset): grain, kolom, logika, status validasi
7. Kalkulasi di dashboard per bagian
8. Panel "Perlu perhatian minggu ini"
9. Spesifikasi UI/UX
10. Struktur file dan pipeline build
11. Verifikasi hasil
12. Gotcha data dan keputusan desain
13. Batas reproduksi dan hal yang di-hardcode
14. Tab 4 — Evaluasi investigasi (konsep, sumber, pencocokan, rumus, UI)
15. Riwayat perubahan v5.1 → v6.1
- Lampiran A — Konstanta dan pemetaan
- Lampiran B — Kamus kolom per dataset
- Lampiran C — Seluruh query SQL

---

## 0. Cara memakai dokumen ini

Ada dua jalur replikasi. Pilih sesuai kebutuhan.

| Jalur | Hasil | Cara |
|---|---|---|
| **A. Replika persis** | HTML **identik byte-per-byte** dengan artifact sekarang | Pakai snapshot data di `data/*.json` dari paket, lalu `python3 scripts/prep.py && python3 scripts/build.py`. Diuji 17 Des 2026: `cmp` tanpa selisih, MD5 `c82598f7671e5283c751e6fe9517d3b8`. |
| **B. Bangun ulang dari ClickHouse** | Struktur, rumus, dan tampilan sama; angka mengikuti data terbaru | Jalankan 29 query di Lampiran C + tarik Google Sheet Data Incident, simpan ke `data/`, jalankan `postprocess.py`, `kritis_split.py`, `prep_inv.py`, `prep.py`, `build.py`. |

**Kenapa jalur B tidak bisa menghasilkan angka yang sama persis dengan snapshot 13 Des 2026:**
- `obds.ch_banned_layer_weekly` hanya menyimpan ±4–5 minggu terakhir dan dihitung ulang setiap hari (per 13 Des isinya W47–W51). Setelah beberapa minggu, W47 di snapshot tidak bisa diambil ulang. `ch_banned_layer_daily` mulai 14 Nov 2026.
- Validasi TBC/GR berjalan beberapa hari setelah laporan masuk: angka TBC, ratio TBC, dan banned karena TBC minggu terakhir berubah bila ditarik ulang di hari lain.
- Status LPI, tanggal persetujuan, dan status tindakan perbaikan di BeInvestigasi terus berubah; Google Sheet Data Incident juga bisa diedit.
- Laporan SAP masih bisa masuk terlambat (selisih ±1%), dan status penyelesaian temuan berubah (memengaruhi MTTR/open).
- `obds.ALL_SITE` (Coverage Area) dan master lokasi BEATS bisa bertambah baris.

Jadi **sumber kebenaran untuk "sama persis" adalah snapshot data yang tertanam di HTML** (konstanta `const D={...}`), dan paket ini menyimpannya juga sebagai `data/*.json`.

Cara mengambil ulang snapshot langsung dari HTML artifact (bila paket hilang):
```python
import re, json
h = open('Evaluasi_Program_Safety_BC.html', encoding='utf-8').read()
D = json.loads(re.search(r'const D=(\{.*?\});</script>', h, re.S).group(1))
# D['kual3'] = {'c': kolom, 'd': kamus kolom teks, 'r': baris}; decode: nilai = d[kolom][indeks] bila kolom ada di d
# Pengecualian: D['kritis'] = {columns, rows, meta}; D['kritdet']['items']; D['inv_info'] = dict; D['status']; D['snap']
# Simpan ulang: for n in D: json.dump({'columns': D[n]['c'], 'rows': [[D[n]['d'][c][v] if c in D[n]['d'] else v for c, v in zip(D[n]['c'], r)] for r in D[n]['r']]}, ...)
```

---

## 1. Konsep dan tujuan

**Dashboard satu halaman (single-file HTML)** untuk mengevaluasi program safety Berau Coal per minggu, untuk dibaca HSE dan manajemen site.

Prinsip yang dipegang sejak awal dan diminta berulang oleh pengguna:
- **Ringkas dulu, detail di bawah.** Kartu KPI → tren mingguan → perbandingan → tabel detail → kotak "Evaluasi gap" yang bisa dibuka.
- **Selalu ada tren mingguan (garis)** untuk parameter utama, dan pembanding minggu lalu (▲▼ berwarna).
- **Minecont selalu dibaca per site–perusahaan** (contoh `GMO – PAMA`), bukan per perusahaan saja.
- **Tidak ramai.** Tidak ada highlight berlebihan, tidak ada garis baseline putus-putus di grafik (sudah dihapus atas permintaan), tabel tidak perlu di-scroll ke samping atau ke bawah.
- **Data kesehatan tanpa nama.** Detail pekerja penyakit kritis hanya menampilkan SID.
- Artifact **privat**; dibagikan atas keputusan pengguna (memuat kronologi insiden dan PIC).
- **Investigasi: satu menu ringkas**, detail dibuka lewat bagian lipat dan pop-up (klik angka).

Evaluasi dibagi empat tab:
1. **Pengawasan safety**: kualitas laporan SOD BC dan Safety Mitra vs non-safety, roster SOD vs SAP, RIC HO (Control Room).
2. **Performance BeARC**: banned, banned berulang, ratio vs baseline target, variasi temuan & lokasi, coverage lokasi, pohon vendor, OAK CCV, rapor site–Minecont.
3. **BeWELL**: utilisasi, fitur, pekerja penyakit kritis, partisipasi PVT, kelulusan & pengulangan PVT, jam tidur vs gagal PVT.
4. **Evaluasi investigasi**: insiden diinvestigasi (anchor Google Sheet) dicocokkan ke BeInvestigasi; registrasi, lead time LPI, hirarki tindakan, kedalaman root cause, pola eksposur, temuan sistemik, kalibrasi vs laporan PDF (Bagian 14).

---

## 2. Framework evaluasi

### 2.1 Header (berlaku untuk semua tab)
- Judul, kalimat ringkas (`#lede`): `W50 (6 Des–12 Des 2026) · semua site · semua perusahaan · data ClickHouse OBDS 13 Des 2026`.
- Filter global: **Minggu** (`#fw`, opsi W46–W50 terbaru di atas, label `W50 · 6 Des–12 Des (roster sebagian)`; default minggu lengkap terakhir), **Site** (`#fs`, Semua + 9 site), **Perusahaan** (`#fc`, Semua, Grup Berau Coal, 7 Minecont, Subkon).
- Status data per sumber (`#status`, 9 pill): `SAP & RFID 2026-12-13 23:04 · Rekap BeARC 2026-12-13 23:04 · Jadwal RIC HO 2026-12-13 · BeWELL 2026-12-13 23:04 · Coverage Area 2026-12-13 04:42 · BeInvestigasi 2026-12-13 22:12 · Sheet Data Incident s.d. 11 Des 2026 · Relasi perusahaan 2026-10-21 (basi) · Roster SOD file unggahan`.
- Tab: `1 · Pengawasan safety`, `2 · Performance BeARC`, `3 · BeWELL`, `4 · Evaluasi investigasi` (hash URL `#pengawasan`, `#bearc`, `#bewell`, `#invest`).
- **Panel "Perlu perhatian minggu ini"** (`#focus`) di atas semua tab (Bagian 8).

### 2.2 Tab 1 — Pengawasan safety

| Bagian (anchor) | Isi |
|---|---|
| Kartu `#c1` | SAP/pengawas SOD BC; SAP/pengawas Safety Mitra; % TBC valid SOD BC; % TBC valid Safety Mitra; Roster SOD BC % titik plan ter-SAP; Roster SOD mitra % titik plan ter-SAP; RIC HO % shift capai 1/1/1 |
| `#q-bc` | 8 mini-chart tren W41–W50: SOD BC vs BC non-safety |
| `#q-mt` | 8 mini-chart tren: Safety Mitra vs mitra non-safety |
| `#q-site` | Tabel per site, 8 parameter, sel "safety \| non-safety", warna hijau/merah, **sel bisa diklik** |
| `#q-drop` | Detail perubahan per site–perusahaan minggu ini vs minggu lalu (drill-down) |
| `#roster` | Pemenuhan SAP terhadap roster SOD (toggle SOD BC / SOD mitra): kartu, tren, per site, per personil |
| `#ric` | RIC HO: kartu, papan jadwal mingguan (hari × shift), kualitas laporan, per petugas, blindspot & cakupan lokasi, detail laporan + foto |

**8 parameter kualitas (`QM`)**, semuanya dibandingkan safety vs non-safety:

| Kode | Parameter | Rumus (dari `kual3`) | Format | Arah | Syarat tampil |
|---|---|---|---|---|---|
| `spp` | SAP per pengawas | `n_p / pel_p` | 1 desimal | naik = baik | – |
| `tbc` | % hazard TBC valid | `tv / hz` | % 0 des | naik = baik | – |
| `gr` | % hazard Potentially GR | `gr / hz` | % 1 des | naik = baik | – |
| `bs` | % hazard blindspot valid | `bsp / hz` | % 1 des | naik = baik | – |
| `cv` | Coverage detail lokasi aktif | `det_act / TOT[site]` | % 0 des | naik = baik | – |
| `ixt` | Indeks variasi temuan (ket–sub) | `ixt` | 0 des | naik = baik | `nhi ≥ 30` |
| `ixl` | Indeks variasi lokasi–detail | `ixl` | 0 des | naik = baik | `nhi ≥ 30` |
| `mttd` | MTTD (hari) | `mttd` | 1 des | **turun = baik** | `nrep ≥ 20` |

### 2.3 Tab 2 — Performance BeARC

| Bagian | Isi |
|---|---|
| Kartu `#c2` | Pengawas banned MC+Subkon; Banned berulang; Ratio SAP aktual (+baseline); % penuhi target SAP (penyebut = pengawas bertarget SAP); Ratio TBC aktual (+baseline); Real time + post event (+baseline) |
| `#b-ban` | Tren banned per keluarga layer (Layer 1–4, Layer safety) dengan toggle MC+Subkon / Minecont / Subkon / BC; tabel per layer untuk Minecont, Subkon, BC (dinilai, banned, Δ, tipe terbanyak) |
| `#b-rep` | Banned berulang: kalimat ringkas, kartu per grup, top 10 perusahaan (stacked bar sekali/2 minggu/≥3 minggu), pengulangan per layer, daftar pengawas dengan 5 filter + cari |
| `#b-ratio` | Ratio SAP, TBC, RT+PE vs baseline per layer (bar + penanda baseline) untuk Minecont, Subkon, BC; tren % pengawas memenuhi target per layer |
| `#b-var` | Variasi temuan & lokasi per site → baris BC dan Minecont di bawahnya (baris site bisa ditutup/buka) |
| `#b-cov` | Coverage lokasi: per site (kontribusi safety vs non-safety), per site–Minecont (lokasi milik), "Kenapa belum 100%?" |
| `#b-vd` | Pohon vendor: Minecont per site (collapsible, urut gap), BC per site & departemen DIC, subkon onsite tanpa laporan, subkon paling jarang dilaporkan |
| `#b-oak` | OAK CCV: kartu, alasan stop, BC vs mitra (2 tren + bar per site), sub-aktivitas CCV (stacked bar BC/Minecont/Subkon) + tabel per site, detail stop & ketidaksesuaian |
| `#b-rap` | Rapor site–Minecont: 9 parameter + subkon dilaporkan, panah vs minggu lalu, sparkline W47–W50, klik baris = filter seluruh dashboard |

### 2.4 Tab 3 — BeWELL

| Bagian | Isi |
|---|---|
| Kartu `#c3` | Utilisasi semua pekerja onsite; utilisasi pekerja penyakit kritis; Operator & Mekanik ikut PVT; lulus PVT percobaan pertama; skrining "tidak layak" |
| `#w-ut` | Tren utilisasi (semua vs kritis) + tabel per site atau per site–perusahaan (toggle), heat cell |
| `#w-ft` | Ranking 5 fitur (semua vs kritis + konsistensi) + heatmap fitur × site (toggle semua/kritis) |
| `#w-kr` | Item kritis abnormal (MCU terakhir), "Kenapa jumlahnya sebanyak itu?", daftar pekerja kritis yang belum konsisten pakai BeWELL (SID saja) |
| `#w-pvt` | Tren % Operator & Mekanik onsite ikut PVT (semua vs kritis) + tabel per site–perusahaan |
| `#w-lulus` | Tren lulus percobaan pertama, pengulangan tes, parameter penyebab gagal, daftar per orang (gagal / berulang) |
| `#w-tidur` | % gagal PVT per kelompok jam tidur FTW + bacaan |

### 2.5 Tab 4 — Evaluasi investigasi

| Bagian | Isi |
|---|---|
| `#iv-ctl` | Rentang `YTD 2026` / `13 minggu` / `4 minggu` (berakhir di minggu terpilih) + input target lead time LPI (hari, default 14, 1–120) |
| `#iv-period` | Teks periode + tanggal Sheet terakhir + waktu sinkron BeInvestigasi |
| `#iv-lede` | Kalimat ringkas: cakupan registrasi, % HIPO, site HIPO tertinggi, tiga mekanisme teratas, % tindakan administratif, % RC Layer 3 (angka bisa diklik) |
| Kartu `#c4` | Insiden diinvestigasi (+% HIPO, per minggu); Teregistrasi BeInvestigasi (%); Tindakan administratif (%); Root cause di Layer 3 (%); LPI belum disetujui; Median lead time LPI (+target, completion tindakan) |
| `#iv-wk` | Bar bertumpuk HIPO (merah) / Non-HIPO (biru) per minggu + garis rata-rata bergulir 4 minggu (oranye); klik bar = pop-up minggu |
| `#iv-brief` | Brief analysis 4–6 butir dihitung dari data |
| `#iv-sec` | 5 bagian `<details class="pn ivd">`: (1) Profil site, (2) Pola eksposur, (3) Analisa & pengendalian, (4) Temuan sistemik, (5) Kalibrasi (Bagian 14.6) |
| Pop-up `#ivm` | Ringkasan gap 10 indikator → sebaran → daftar insiden → detail per insiden (Bagian 14.7) |

---

## 3. Aturan umum

### 3.1 Minggu
- Minggu = **Minggu–Sabtu**. **W01 dimulai 28 Des 2025.**
- ClickHouse: `intDiv(dateDiff('day', toDate('2025-12-28'), tanggal), 7) + 1`
- JavaScript: `wkOf = ds => Math.floor((Date.parse(ds+'T00:00:00Z') - Date.UTC(2025,11,28)) / 864e5 / 7) + 1`
- Rentang tanggal minggu w: mulai `28 Des 2025 + (w−1)×7 hari`, selesai +6 hari.
- **Hanya minggu lengkap**: query memakai `tanggal < toStartOfWeek(today())` (ClickHouse `toStartOfWeek` mode default = Minggu).
- Contoh: W46 = 8–14 Nov 2026, W49 = 29 Nov–5 Des, **W50 = 6–12 Des**.
- Rentang di snapshot:
  - `WK = [41..50]` untuk tren kualitas & roster (W41–W44 = sebelum BeARC, diberi arsir abu-abu `band:['W41','W44']`).
  - `WN = [46..50]` untuk OAK, RIC, BeWELL, coverage, vendor.
  - `WB = [47..50]` untuk BeARC (rekap weekly yang masih tersimpan mulai W47).
  - `WLAST = 50` (minggu acuan `TOT`), `WPROV = 50` (minggu yang roster SOD-nya baru sebagian; hanya parameter roster yang ditandai "sementara").
  - Investigasi memakai rentang tanggal sendiri (YTD dari 1 Jan 2026, atau 13/4 minggu terakhir s.d. akhir minggu terpilih).

### 3.2 Laporan SAP
- SAP = `jenis_data IN ('COACHING','HAZARD','INSPEKSI','OBSERVASI','OBSERVASI AREA KRITIS')`. OAK = `OBSERVASI AREA KRITIS`.
- **Satu laporan = satu `task`** (tabel bisa punya beberapa baris per task; ambil `any()` / `min()` per task).
- **Status `BUKAN TEMUAN` dikeluarkan**, dengan `ifNull(status,'') != 'BUKAN TEMUAN'`. Penting: OBS/OAK/Coaching berstatus NULL; memakai `status != 'BUKAN TEMUAN'` tanpa `ifNull` akan membuang semuanya.
- RFID bukan SAP; RFID (`jenis_data='RFID'`) penanda onsite. Baris `jenis_data='OFFSITE'` = hari off/cuti roster.
- `val tbc` dan `val gr` wajib `trim()`. TBC valid = `trim(val tbc) = 'Valid'`. Potentially GR = `trim(val gr) IN ('Potentially','Valid')`. Blindspot = `blindspot tbc = 'Valid Blindspot'`.
- Real time / post event = `tools pengawasan ILIKE 'Real Time%'` / `ILIKE 'Post Event%'`.

### 3.3 Tanggal yang dipakai
| Keperluan | Kolom |
|---|---|
| Kualitas laporan, coverage, roster, RIC, vendor, variasi, MTTD (minggu laporan) | `date time` (tanggal foto) |
| Urutan riwayat MTTD | `date submit` |
| OAK CCV | `date submit` |
| RFID onsite | `date time` baris RFID |
| BeARC | `minggu ke` (weekly) dan `tanggal kerja` (daily) |
| BeWELL | `tested_at`, `created_at`, `score_date` |
| FTW jam tidur | `tanggal_pemeriksaan` (String) |
| BeARC aturan v6 (hari kerja valid, SAP harian, TBC harian) | `tanggal kerja` daily; TBC = `date time` laporan |
| Investigasi (anchor) | kolom `Date` Sheet (format d/m/yy), fallback `Tahun Insiden` + `Bulan` hari 1 |
| BeInvestigasi | `Tanggal_Kejadian`; persetujuan LPI = `tanggal_pengesahan` |

### 3.4 Kelompok pelapor (kualitas laporan)
Layer pengawasan setiap SID = **layer terakhir** di rekap BeARC: `argMax(layer pengawasan, minggu ke)` dari `obds.ch_banned_layer_weekly`.

```
SOD BC           = layer ILIKE 'Safety%BC'
Safety Mitra     = layer ILIKE 'Safety%' (selain di atas: Safety Minecont / Safety Subkon)
BC Non-safety    = bukan layer safety, perusahaan pelapor ∈ Grup BC
Mitra Non-safety = sisanya
```
- "Pengawas" = SID yang punya layer di rekap BeARC. SAP per pengawas memakai `n_p / pel_p` (laporan & pelapor yang pengawas). Untuk kelompok safety `n_p = n`.
- "Safety" di bagian lain (coverage, vendor, OAK, sapp) = `layer ILIKE 'Safety%'`.

### 3.5 Grup perusahaan
- **Grup BC** = PT Berau Coal, PT Berau Coal Energy, PT Primac Perkasa Indonesia, PT Unggul Jaya Berkah.
- **7 Minecont**: BUMA, FAD, MTN, KDC, MTL, PAMA, BAR (nama lengkap di Lampiran A).
- **Subkon** = perusahaan lain.
- Grup layer di BeARC (`grpL`): akhiran ` BC` → BC; mengandung `Minecont` → Minecont; selain itu Subkon.
- **Safety Superintendent diganti nama menjadi Layer 4** di semua data BeARC (`replaceOne(layer,'Safety Superintendent','Layer 4')`), sehingga bergabung dengan Layer 4 di grupnya.

### 3.6 Site
- 9 site: `BMO 1, BMO 2, BMO 3, GMO, LMO, SMO, MARINE, EKSPLORASI, HO`. Lainnya → `Lainnya` (kual3) atau `-` (sebaran/mttdg).
- Sumber site: kualitas/coverage/variasi/vendor/OAK = `site sap`; BeARC/banned = `site dedicated pelapor all karyawan`; BeWELL/PVT = `site RFID`; roster = kolom Site sheet roster; relasi = `bcsid.m_sites.nama`.
- MARINE dan EKSPLORASI tidak punya gate RFID, sehingga tidak muncul di BeWELL.

### 3.7 Pengecualian khusus (atas permintaan pengguna)
- **Aturan BeARC v6 (permintaan pengguna 13 Des 2026)** — lihat 6.2/6.3:
  1. Banned **Real Time** dan **Post Event** untuk **Layer 1** dihapus (komponen dibuang; bila tidak ada komponen lain, pengawas tidak banned).
  2. Banned mingguan dibuang bila **RFID < 3 hari** (`n hari onsite < 3`).
  3. Banned & ratio hanya untuk pengawas yang **punya roster** (`status roster = 'ADA ROSTER'`) dan dihitung dari **hari kerja valid**: harian `status roster = 'HARI KERJA'` dan `status kehadiran ≠ 'OFF - TIDAK ADA RFID'`. Status `HADIR – SAP TANPA RFID`, `BELUM CHECK OUT`, `HARI KERJA – TIDAK CHECK IN` **tetap dihitung bekerja**. Off/cuti/dinas/kegiatan lain sesuai roster tidak masuk.
  4. Ratio SAP & TBC: hanya pengawas skema BeARC; realisasi dan target harian dijumlah pada hari kerja valid; target mingguan (coach, TBC, RT, PE) berlaku penuh bila RFID ≥ 3 hari.
- Banned berulang: departemen **HSPA** (`HEALTH & SAFETY PERFORMANCE ASSSURANCE`, ejaan tiga S sesuai data) dan **SDCER** dikeluarkan; SID **CADRF** (Taufik Riswandar) dikeluarkan.
- Pohon vendor: pasangan **BMO 1 – FAD** dikeluarkan.
- Coverage: hanya detail lokasi yang aktif di Coverage Area **dan** aktif (lokasi + detail lokasi) di master lokasi BEATS (125 detail lokasi nonaktif di master dikeluarkan dari penyebut).

---

## 4. Sumber data

Semua dari **ClickHouse OBDS** (connector MCP `OBDS`, hanya baca), ditambah 2 file Excel roster dan 1 Google Sheet (Data Incident, connector Google Sheets).

| Domain | Tabel | Kunci | Catatan |
|---|---|---|---|
| SAP + RFID + offsite | `obds.ch_rfid_sap_cuti_all_site` | `task`, `kode_sid_pelapor`, `date time`, `date submit` | Live. Satu tabel untuk semua jenis SAP, RFID, OFFSITE, INCIDENT |
| Rekap BeARC mingguan | `obds.ch_banned_layer_weekly` | `sid pelapor all karyawan` + `minggu ke` | Live, **retensi ±4 minggu**, dihitung ulang harian; pakai `dihitung performa = 1` |
| Rekap BeARC harian | `obds.ch_banned_layer_daily` | SID + `tanggal kerja` | Target & realisasi harian OBS/OAK, INS, HZR, coach, RT, PE; `status roster`, `status kehadiran`; data mulai 14 Nov 2026 |
| Control Room | `app_mixer_besentry.control_room_schedule_plans`, `control_room_attendances` | `plans.id = attendances.schedule_plan_id`; `personnel_source_key` = SID | `site_code = 'HO'`; pakai `FINAL` |
| OAK checklist | `bcbeats.oak_detail_object` | `id_oak_register` = `task` | `id_suitability = 10187` = Tidak Sesuai |
| Master OAK | `obds.m_oak_objek_pengamatan`, `obds.m_oak_detail_objek` | `id` | Objek CCV = nama mengandung `CCV` |
| Coverage Area | `obds.ALL_SITE` | `Site`, `Id_Detil_Lokasi` | `Status_Detail_Lokasi IN ('Aktif','New')`, `PIC_Detail_Lokasi` (daftar kode dipisah koma), `Area_Kritis` |
| Master lokasi BEATS | `obds.bep_vw_site_lokasi_detil_lokasi` | `id_detil_lokasi` | aktif bila `status_lokasi='1'` dan `status_detil_lokasi='1'` |
| Relasi perusahaan | `obds.bcsid_company_relations` + `bcsid.m_perusahaan`, `bcsid.m_sites`, `bcsid.m_departemen` | parent/child company, site, DIC | **Basi** (sinkron terakhir 21 Okt 2026), tetap dipakai |
| Karyawan | `bcsid.m_karyawan` | `id` (= `user_id` BeWELL), `kode_sid` | |
| BeWELL | `bewell.cognitive_test_sessions`, `cognitive_pvt_results`, `food_analyses`, `workout_analyses`, `daily_health_scores`, `login_audit` | `user_id` → `m_karyawan.id`; `login_audit.kode_sid` | **Wajib `FINAL`** |
| MCU | `bemcu.hasil_mcu`, `jadwal_pemanggilan_pelaksanaan`, `employee`, `detail_hasil_mcu`, `ftw_crit_item` | lihat 5 | `ftw_crit_item.sub_parameter_id` bertipe String |
| Fit to Work | `behealth.clean_data_fatigue_check` | `sid` + `tanggal_pemeriksaan` (String) | `jumlah_jam_tidur` String → `toFloat64OrNull` |
| Roster SOD BC | File `SOD_BC.xlsx` | SID + Date | sheet `* Roster` + `Sublokasi` |
| Roster SOD Minecont | File `SOD_Minecont.xlsx` | SID + Date | idem |
| BeInvestigasi header | `obds.bep_vw_beinvestigasi_detail_incident` | `No_Kecelakaan` | `Tanggal_Kejadian`, `site` (sering NULL), `perusahaan`, `Kategori_Kecelakaan`, `Status_LPI` (≠ `DELETED`), kronologi/fakta/potensi, lokasi, PJA |
| Riwayat persetujuan LPI | `obds.bep_vw_investigasi_history_` | `id_investigasi` = `No_Kecelakaan` | disetujui = `output_pengesahan='Approved'` & `tahap_pengesahan ILIKE 'Disetujui%'`; ambil tanggal maksimum |
| Root cause | `obds.bep_vw_beinvestigasi_rootcause` | `No_Kecelakaan` | `Layer` (teks "Layer n"), `Status_Layer` (`ROOT CAUSE`/`NON CONFORMANCE`/…), `Klasifikasi_Layer` |
| Pelaku | `obds.bep_vw_beinvestigasi_pekerja_terlibat` | `No_Kecelakaan` | `Kategori_Pekerja_Terlibat='Korban/Pelaku'`, `Jabatan_Fungsional`, `Hari_Kerja` (teks), `joindate_kar` |
| Tindakan perbaikan | `obds.bep_vw_beinvestigasi_tindakan_perbaikan` | `No_Kecelakaan` | `Tindakan_Perbaikan___Pencegahan`, `Layer_Tindakan_Perbaikan`, `Status_Perbaikan`, `Target_Waktu`, `Waktu_Aktual_Perbaikan`, PIC, `document_evidence` |
| Data Incident (anchor) | Google Sheet `1923a1VDN5YPZBk0tY5Lql1v6K66aKvm5RH0smB78gNs`, tab `2025`, range `A1:T` | baris | 1.716 baris berisi; filter `Kategori Investigasi = 'Investigasi'`; kolom `Date, Bulan, Tahun Insiden, Week New, Site, perusahaan, Kategori Incident, HIPO/NonHipo, Activity, Kronologi` |

Status data yang ditampilkan di header snapshot v6.1:
`SAP & RFID 2026-12-13 23:04 · Rekap BeARC 2026-12-13 23:04 · Jadwal RIC HO 2026-12-13 · BeWELL 2026-12-13 23:04 · Coverage Area 2026-12-13 04:42 · BeInvestigasi 2026-12-13 22:12 · Sheet Data Incident s.d. 11 Des 2026 · Relasi perusahaan 2026-10-21 (basi)` + pill `Roster SOD · file unggahan`. Nilai ini ditulis manual di `scripts/prep.py` (`D['status']`).

Cek kesegaran sebelum refresh (satu query):
```sql
SELECT (SELECT toString(max(`tanggal kerja`)) FROM obds.ch_banned_layer_daily) bd_max,
 (SELECT round(countIf(trim(ifNull(`val tbc`,''))='')/count(),3) FROM obds.ch_rfid_sap_cuti_all_site
   WHERE jenis_data='HAZARD' AND `date time`>=toStartOfWeek(today())-7 AND `date time`<toStartOfWeek(today())) tbc_blank_minggu_lalu,
 (SELECT toString(max(tested_at)) FROM bewell.cognitive_test_sessions FINAL) bewell_max,
 (SELECT toString(toTimeZone(max(_airbyte_extracted_at),'Asia/Makassar')) FROM obds.bep_vw_beinvestigasi_detail_incident) bi_sync
```
Patokan: `tbc_blank` ±24–26% = validasi normal (36% pada 13 Des pagi = belum selesai); `bewell_max` harus ≥ hari terakhir minggu evaluasi.

---

## 5. Koneksi antar database (peta join)

```
                            obds.ch_banned_layer_weekly ──(argMax layer per SID)──► kelompok pelapor (SOD BC / Safety Mitra / non-safety)
                                       │ sid pelapor all karyawan                          ▲
                                       ▼                                                   │ kode_sid_pelapor
obds.ch_banned_layer_daily ──(SID+minggu)──► tsap (target harian)       obds.ch_rfid_sap_cuti_all_site  (SAP per task, RFID, OFFSITE)
                                                                          │   │   │   │
            ┌─────────────────────────────────────────────────────────────┘   │   │   └──(id detail lokasi)──► obds.ALL_SITE ◄──(Id_Detil_Lokasi)── obds.bep_vw_site_lokasi_detil_lokasi
            │ task = id_oak_register                                          │   │                              (status aktif)
            ▼                                                                 │   │
 bcbeats.oak_detail_object ──► obds.m_oak_objek_pengamatan / m_oak_detail_objek  │
                                                                              │   └──(perusahaan pic / pelapor)──► relasi vendor
 app_mixer_besentry.control_room_schedule_plans ──id=schedule_plan_id──► control_room_attendances
            │ personnel_source_key (SID aktual) + tanggal jadwal                │
            └──────────────────────────────────────────────────────────────────┘ (kode_sid_pelapor + toDate(date time))

 obds.bcsid_company_relations ──► bcsid.m_perusahaan (parent & child), bcsid.m_sites (site), bcsid.m_departemen (DIC)
            child.nama + site ──► RFID onsite (perusahaan pelapor + site RFID)

 bewell.* (user_id) ──► bcsid.m_karyawan.id ──► kode_sid ──► RFID onsite (SID + tanggal)
 bewell.login_audit.kode_sid ──► langsung SID

 bemcu.hasil_mcu.jadwal_id ──► jadwal_pemanggilan_pelaksanaan.id ; .employee_id ──► bemcu.employee.id ──► kode_sid
 MCU terakhir per SID = argMax(hasil_mcu.id, created_at) ──► detail_hasil_mcu.hasil_mcu_id
 detail_hasil_mcu.sub_parameter_pemeriksaan_id (toString) = ftw_crit_item.sub_parameter_id ; penilaian = 'abnormal'

 behealth.clean_data_fatigue_check.sid + toDate(tanggal_pemeriksaan) ──► SID + tanggal tes PVT

 File roster (SID × tanggal × kode lokasi) ──Sublokasi(Bulan Update Roster + Kode + Site)──► lokasi | detail
            ──(SID + tanggal + lower(trim(lokasi, detail)))──► SAP per SID × tanggal × lokasi × detail
```

Tambahan v6:
```
 obds.ch_banned_layer_daily (SID, tanggal kerja, status roster, status kehadiran)
        └─ hari kerja valid ──(SID + tanggal)──► realisasi & target harian ; ──(SID + tanggal)──► TBC valid per SID×hari dari ch_rfid_sap_cuti_all_site (task, val tbc='Valid')
        └─ (SID + minggu) ──► ch_banned_layer_weekly (status roster='ADA ROSTER', n hari onsite, status banned, target weekly)

 Google Sheet Data Incident (baris Investigasi) ──6 tahap pencocokan (tanggal ± hari, singkatan perusahaan, site, kategori)──► bep_vw_beinvestigasi_detail_incident.No_Kecelakaan
        No_Kecelakaan ──► bep_vw_investigasi_history_.id_investigasi (tanggal disetujui → lead time)
                     ──► bep_vw_beinvestigasi_rootcause / pekerja_terlibat / tindakan_perbaikan
```

Kunci yang sering salah:
- Kolom ClickHouse mengandung spasi → wajib backtick (`` `date time` ``).
- `ch_rfid_sap_cuti_all_site.id detail lokasi` Int64 vs `ALL_SITE.Id_Detil_Lokasi` String → `toString()` + `trim()`.
- `LEFT JOIN` ClickHouse mengisi kolom non-Nullable dengan nilai default (`''`/0), bukan NULL → bandingkan dengan `ifNull(...,'')`.
- Jabatan untuk RFID: `jabatan fungsional pelapor all karyawan` (kolom `jabatan fungsional pelapor` kosong di baris RFID). Perusahaan RFID: `perusahaan pelapor all karyawan`.

---

## 6. Dataset

29 query SQL (Lampiran C) + 1 Google Sheet + 2 file Excel → dataset di `data/`. Kolom lengkap di Lampiran B. Jumlah baris = snapshot v6.1.

| # | Dataset (file) | Grain | Rentang | Baris | Dipakai di |
|---|---|---|---|---|---|
| 1 | `kual3` | minggu × site (ALL+9+Lainnya) × kelompok | W41–W50 | 404 | Tab 1 kualitas, panel fokus |
| 2 | `bearc` | minggu × site dedicated × grup perusahaan × layer | W47–W50 | 943 | Tab 2 kartu, banned, ratio, rapor, OAK per pengawas |
| 3 | `banned3` | SID pernah banned (aturan v6) | W47–W50 | 771 | Banned berulang, panel fokus |
| 4 | `ric2` | jadwal shift RIC HO | 8 Nov–12 Des | 75 | RIC kartu, papan, per petugas |
| 5 | `ricdet` | laporan SAP petugas RIC | 8 Nov–12 Des | 761 | RIC detail & blindspot |
| 6 | `sapp` | SID pengawas safety × minggu | W45–W50 | 2.589 | Detail penurunan |
| 7 | `top3` | minggu × site × kelompok × (temuan/lokasi) × top 3 | W46–W50 | 1.198 | Detail penurunan (variasi) |
| 8 | `sebaran` | minggu × site × perusahaan | W41–W50 | 433 | Variasi, rapor |
| 9 | `mttdg` | minggu × site × perusahaan | W41–W50 | 433 | Variasi, rapor |
| 10 | `cov2` | minggu × level (SITE/MC) × site × MC | W46–W50 | 160 | Coverage, rapor, konstanta `TOT` |
| 11 | `covgap` | detail lokasi tak dilaporkan ≥1 minggu | W46–W50 | 26 | "Kenapa belum 100%" |
| 12 | `vendor2` | minggu × site × pelapor × dept × safety × PIC | W46–W50 | 7.785 | Pohon vendor |
| 13 | `relasi2` | site × induk × DIC × subkon | onsite W46–W50 | 634 | Pohon vendor |
| 14 | `oak` | minggu × site × pelapor × PIC MC × aktivitas × sub | W46–W50 | 3.128 | OAK, rapor |
| 15 | `oaksub` | minggu × site × grup × safety × sub-aktivitas | W46–W50 | 2.553 | OAK sub-aktivitas |
| 16 | `oakstop` | task OAK CCV stop / tidak sesuai | W46–W50 | 121 | OAK alasan, detail |
| 17 | `util` | minggu × site × perusahaan | W46–W50 | 240 | BeWELL utilisasi |
| 18 | `fitur` | minggu × site × perusahaan × fitur | W46–W50 | 738 | BeWELL fitur |
| 19 | `pvt` | minggu × site × perusahaan | W46–W50 | 170 | BeWELL PVT, rapor |
| 20 | `pvtq` | minggu | W46–W50 | 5 | BeWELL kelulusan |
| 21 | `pvtp2` | SID (gagal/berulang) | W46–W50 | 2.599 | PVT per orang |
| 22 | `tidur` | kelompok jam tidur | W46–W50 | 5 | Jam tidur vs PVT |
| 23 | `kritis` | item kritis + meta | MCU terakhir; onsite W50 | 17 item | Item kritis |
| 24 | `kritdet2` | SID kritis onsite W50 | W50 | 5.831 | Detail kritis (SID saja) |
| 25 | `roster` (+`roster_raw`, `roster_sap`, `roster_sids`) | SID × minggu | W41–W50 (W50 sebagian) | 1.041 | Roster SOD |
| 26 | `inv` → `inv_ins`, `inv_det` | insiden BeInvestigasi sejak 2025 → insiden Sheet ber-anchor | 2025–2026 | 506 → 263 / 246 | Tab 4 |
| 27 | `rc` → `inv_rc` | insiden × layer × status × klasifikasi | 2025–2026 | 3.565 → 2.190 | Tab 4 root cause |
| 28 | `pk` → `inv_pk` | pelaku | 2025–2026 | 577 → 274 | Tab 4 pelaku |
| 29 | `tpd` → `inv_tp` | tindakan perbaikan | 2025–2026 | 4.906 → 3.048 | Tab 4 tindakan |
| – | `_sheet` | Google Sheet Data Incident tab 2025 | semua | 1.717 (termasuk header) | Anchor insiden |
| – | `inv_info` | meta investigasi | – | dict | Header & periode tab 4 |

### 6.1 `kual3` — kualitas laporan
- Basis: SAP per task sejak 4 Okt 2026 (W41), minggu lengkap.
- Kelompok dan pengawas: 3.4.
- Site `ALL` dibuat dengan `UNION ALL` baris yang sama dengan `site='ALL'`.
- `hz` = hazard; `tv` = hazard TBC valid; `gr` = hazard Potentially GR; `bsp` = blindspot valid; `nhi` = hazard + inspeksi.
- **Indeks variasi (Shannon ternormalisasi 0–100)**, hanya hazard + inspeksi:
  - `ixt`: kategori = `ketidaksesuaian | subketidaksesuaian`
  - `ixl`: kategori = `lokasi | detail lokasi`
  - `indeks = 100 × (−Σ pᵢ ln pᵢ) / ln(S)`, `pᵢ = cᵢ / Σc`, `S` = jumlah kategori; `S = 1` → 0.
- **MTTD**: riwayat hazard + inspeksi semua pelapor sejak 28 Des 2025. Kunci temuan sama = `lokasi|detail|ketidaksesuaian|sub`. Urut `date submit`. `prev = lagInFrame(ds) OVER (PARTITION BY k ORDER BY ds ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW)`. Selisih = `(ds − prev)` detik / 86400. Temuan tanpa riwayat (prev = epoch) tidak dihitung. `mttd` = rata-rata 1 desimal; `nrep` = jumlah temuan yang punya riwayat.
- **Coverage `det_act`** = jumlah unik `(site sap, id detail lokasi)` yang aktif (`loc`, lihat 6.10). Untuk `ALL`, unik per pasangan site–detail.

### 6.2 `bearc` — rekap BeARC (aturan v6)
- Baris weekly hanya yang `status roster = 'ADA ROSTER'`, minggu lengkap. (Filter v5.1 `dihitung performa = 1` diganti aturan roster ini.)
- **Hari kerja valid (daily)** = `status roster = 'HARI KERJA'` dan `ifNull(status kehadiran,'') != 'OFF - TIDAK ADA RFID'`. Pengawas tanpa hari valid di minggu itu tidak masuk (INNER JOIN).
- `g`: nama perusahaan (`perusahaan pelapor all karyawan`) → Grup BC = `BC`, 7 Minecont = kode, lainnya `Subkon`. Orang MTL berlayer `Layer 1 BC` tetap `g='MTL'`.
- `on3` = `n hari onsite ≥ 3` (RFID ≥ 3 hari). `l1` = `layer pengawasan ILIKE 'Layer 1%'`.
- **Komponen banned** = `splitByString(' & ', replaceOne(status banned,'BANNED ',''))` (bila `is_banned=1`), dikurangi `REAL TIME` & `POST EVENT` untuk L1. **`ban`** = Σ (on3 dan komponen tersisa tidak kosong).
- `n` = pengawas dinilai; `hari` = Σ hari kerja valid.
- **SAP**: `sap` = Σ harian (`n obs oak + n ins + n hzr + n coach`) di hari valid; **`tsap`** = Σ target harian (`target obs oak + target ins + target hzr`) di hari valid **+ `target coach` weekly bila on3**. `nsap` = pengawas dengan `tsap > 0`; `oksap` = di antara mereka yang `sap ≥ tsap`.
- **TBC**: `tbc` = jumlah task SAP (semua jenis, `status ≠ BUKAN TEMUAN`) ber-`val tbc='Valid'` milik SID di hari valid (tanggal = `date time`); `ttbc` = `target tbc` weekly bila on3; `ntbc`, `oktbc` analog.
- **RT/PE**: `rt`, `pe` = Σ harian `n real time`, `n post event` di hari valid; `trt`, `tpe` = target weekly bila on3, **0 untuk L1**; `nrp` = pengawas dengan `trt+tpe > 0`; `okrp` = `rt ≥ trt` **dan** `pe ≥ tpe`.
- Hasil v6.1 (semua grup, banned): W47 253 · W48 244 · W49 278 · **W50 215**; W50 pengawas dinilai 3.341.

### 6.3 `banned` (`banned3.json`) — pengawas pernah banned (aturan v6)
- Baris weekly `status roster='ADA ROSTER'` dan `n hari onsite ≥ 3`, SID yang punya minimal satu hari kerja valid di daily. Komponen banned sama dengan 6.2 (RT/PE dibuang untuk L1).
- 1 baris per SID dengan ≥1 minggu berkomponen. `wb` = minggu banned terurut; `tipe` = komponen digabung ` & ` per minggu (urutan sama dengan `wb`).
- Pengecualian 3.7 (HSPA, SDCER, CADRF). `bm` = `bc mk` (`MK` / `BC`); panel fokus memakai `bm='MK'`, bagian banned berulang memakai semua grup.

### 6.4 `ric2` dan `ricdet` — RIC HO
- Jadwal `site_code='HO'` sejak 8 Nov 2026. Status kehadiran = status **terakhir** per `schedule_plan_id` (`argMax(status, updated_at)`).
- Status: `hadir_sesuai_jadwal`, `hadir_menggantikan`, kosong = tanpa absen.
- SID aktual = `personnel_source_key` attendance (bila hadir). SAP dihubungkan pada **SID aktual + tanggal jadwal = toDate(date time)**.
- `obs` = OBSERVASI + OAK. `det` = jumlah unik detail lokasi. `sites` = daftar `site sap`.
- `ricdet`: satu baris per laporan, `ld = lokasi | detail`, `ket = ketidaksesuaian · sub`, `url = url foto`, `des` = deskripsi (dipotong).

### 6.5 `sapp` — per pengawas safety per minggu
- Pengawas safety = layer terakhir `ILIKE 'Safety%'`. Rentang W45 ke atas (W45 pembanding W46).
- `s` = site laporan terbanyak (`topK(1)`); `p` = perusahaan; `l` = layer; `nm` = nama.
- `n` SAP, `hz`, `tv` (`val tbc ILIKE 'valid%'`), `gr` (`val gr ILIKE 'valid%'`), `bsp`.
- `hs` = hari ada laporan; `hr` = hari tap RFID; `ho` = hari baris OFFSITE (off/cuti roster); `sr` = site RFID terbanyak.

### 6.6 `top3`
- Per minggu × site (ALL + 9 site) × kelompok: 3 `ketidaksesuaian` teratas (`ty='t'`, hazard + inspeksi) dan 3 `lokasi | detail lokasi` teratas (`ty='l'`, semua SAP), dengan `n`, `tot` (total kelompok), `uq` (jumlah kategori unik).

### 6.7 `sebaran` — variasi per site–perusahaan
- Hazard + inspeksi. `g` per perusahaan pelapor (BC/MC/Subkon). Site kosong → `-`.
- `ntbc` = TBC valid; `mttr` = rata-rata hari `date submit → tanggal_aktual_penyelesaian` (yang ≥ submit); `open` = belum ada tanggal penyelesaian.
- `ksub` = jumlah subketidaksesuaian unik; `ixsub` = Shannon atas subketidaksesuaian; `top3` = porsi 3 sub terbanyak; `klok`, `ixlok` = untuk lokasi | detail.

### 6.8 `mttdg`
- Sama dengan MTTD di 6.1, dikelompokkan per site (`-` bila kosong) × perusahaan; `n` = hazard + inspeksi minggu itu.

### 6.9 `cov2` — coverage
- **Lokasi aktif (`loc`)** = baris `ALL_SITE` berstatus `Aktif`/`New` yang `Id_Detil_Lokasi`-nya aktif di master BEATS (`status_lokasi='1'` dan `status_detil_lokasi='1'`). Snapshot W50: ALL 1.274; BMO 1 196; BMO 2 218; BMO 3 28; EKSPLORASI 30; GMO 158; HO 24; LMO 295; MARINE 143; SMO 182. Di v6 `TOT` **dihitung otomatis** di app.js dari `cov2` baris `lv='SITE'` minggu `WLAST`.
- **Level SITE**: `tot` lokasi aktif; `tak` yang area kritis; `s` dilaporkan oleh minimal satu pelapor safety; `ns` oleh non-safety; `any_` oleh siapa pun; `ak_lap` area kritis dilaporkan; `sap`, `sap_s` jumlah SAP dan SAP safety di site.
- **Level MC**: lokasi **milik** = `PIC_Detail_Lokasi` (tanpa spasi, dipisah koma) memuat kode MC; satu lokasi bisa milik beberapa MC. Hanya laporan dari pelapor perusahaan MC itu sendiri yang dihitung.

### 6.10 `covgap`
- Lokasi aktif (definisi 6.9) yang tidak dilaporkan di minimal satu minggu W46–W50 (`length(wks) < 5`); `wks` = minggu yang dilaporkan; `last` = tanggal terakhir dilaporkan sejak 4 Okt.
- Snapshot v6.1: 26 baris (semua dari query, tidak ada isian manual).

### 6.11 `vendor2` dan `relasi2` — pohon vendor
- `vendor2`: semua SAP dari pelapor Grup BC atau Minecont (Subkon sebagai pelapor tidak dihitung). `pic` = `perusahaan pic`; `_SENDIRI` bila sama dengan perusahaan pelapor (Grup BC dianggap satu); `_KOSONG` bila tidak ada PIC.
- `relasi2`: relasi aktif dari `bcsid_company_relations`; induk = BC atau Minecont; `dept` = DIC (departemen pemegang kontrak, penting untuk BC); child Grup BC dibuang. `onsite` = jumlah SID unik RFID child di site itu selama W46–W50.

### 6.12 `oak`, `oaksub`, `oakstop` — OAK CCV
- Task OAK (`jenis_data='OBSERVASI AREA KRITIS'`), tanggal `date submit` sejak 8 Nov 2026 (W46).
- **OAK CCV** = task yang punya minimal satu objek pengamatan bernama `%CCV%` di `bcbeats.oak_detail_object`.
- Stop = `hasil OAK = 'Stop Pekerjaan'`. Item tidak sesuai = `objek — detail objek` dengan `id_suitability = 10187`.
- PIC area = `pic detail lokasi`, fallback `pic lokasi` (kolom `perusahaan pic` OAK selalu kosong). `picmc` = kode Minecont pertama di daftar PIC.
- `oak`: per aktivitas & sub, `nccv`, `stop`, `adats` (ada tidak sesuai).
- `oaksub`: `grp` BC/Minecont/Subkon, `saf` pelapor safety, `subakt`.
- `oakstop`: task stop atau punya item tidak sesuai; item didedup di `prep.py`.

### 6.13 BeWELL (`util`, `fitur`, `pvt`, `pvtq`, `pvtp2`, `tidur`, `kritis`, `kritdet2`)
- **Onsite** = pasangan (SID, tanggal) dengan baris RFID; site = `site RFID`; perusahaan = `perusahaan pelapor all karyawan`.
- **Operator & Mekanik** = `jabatan fungsional pelapor all karyawan ILIKE '%operator%' OR ILIKE '%mekanik%'`.
- **Pekerja penyakit kritis** = SID dengan minimal satu item `ftw_crit_item` berpenilaian `abnormal` di **MCU terakhir** (`argMax(hasil_mcu.id, created_at)`, `deleted_at IS NULL`).
- **Aktivitas BeWELL (5 fitur)**: PVT (`cognitive_test_sessions.tested_at`), Log makanan (`food_analyses.created_at`), Workout (`workout_analyses.created_at`), Skor kesehatan (`daily_health_scores.score_date`), Buka aplikasi (`login_audit.created_at`, sudah ber-`kode_sid`).
- `util`: `orang` onsite minggu itu; `users` = onsite yang punya aktivitas apa pun **di minggu itu**; `k_*` = sama untuk kritis.
- `fitur`: per fitur `users`, `k_users`; `hari_pakai` = jumlah hari pemakaian fitur oleh para pemakai di minggu itu; `hon_users` = total hari onsite para pemakai (konsistensi = `hari_pakai / hon_users`).
- `pvt`: Op/Mek onsite; `hari` = hari onsite; `hari_tes` = hari onsite dengan tes PVT di tanggal sama; `orang_ikut` = orang dengan ≥1 hari tes.
- `pvtq` (semua pengguna, dari `cognitive_pvt_results`): user-hari, lulus tes pertama (urut `tested_at`), mengulang (≥2/≥3 tes sehari), gagal lalu lulus, tetap gagal, `ulang_lulus` = **tes pertama sudah lulus tetapi tetap mengulang**, total tes, tes gagal, penyebab gagal (ambang 7.4), skrining `overall_level` (layak/waspada/tidak_layak), `mem_gagal` = `memory_json.evaluation.pass = false`.
- `pvtp2`: per SID W46–W50 (lihat Lampiran B). Jam tidur FTW pada tanggal yang sama; `jam_gagal` = rata-rata jam tidur di hari tes pertama gagal, `jam_lulus` = di hari tes pertama lulus. `gw`, `uw` = per minggu W46..W50. Disimpan hanya yang `gagal1 > 0` atau `ulang ≥ 2`.
- `tidur`: kelompok `< 5 jam`, `5–<6 jam`, `6–<7 jam`, `≥ 7 jam`, `Tidak ada data FTW`; `hari` = user-hari, `gagal` = tes pertama gagal.
- `kritis`: per item `semua` (karyawan ber-MCU) dan `ons` (Op/Mek onsite minggu terakhir); `meta`: `n_mcu, n_ons, n_kritis, n_kritis_ons, inti, inti_ons`. v6.1: satu query gabungan (`t` = item/meta/meta2) lalu `scripts/kritis_split.py`. Snapshot: 28.800 / 6.564 / 17.636 / 3.791 / 12.345 / 2.718. **Inti** = punya item kritis selain GDP tinggi dan miopia.
- `kritdet2`: pekerja kritis (semua jabatan) onsite ≥3 hari minggu terakhir dengan `hari pakai BeWELL < hari onsite / 2`; `it` = indeks item (daftar `items` urut alfabet). Tanpa nama.

### 6.14 Roster (`roster`)
1. `scripts/roster.py SOD_BC.xlsx SOD_Minecont.xlsx data/roster_raw.json`
   - Sheet yang namanya memuat `Roster`; header `Tgl` → `Tanggal`; kolom pertama → `No`.
   - Rentang 4 Okt–12 Des 2026 (`D1 = 2026-12-13` eksklusif di `roster.py`); SID kosong / diawali `#` dibuang.
   - File unggahan 7 Des: W50 hanya berisi SOD BC BMO 2, BMO 1 (s.d. 10 Des), SMO (s.d. 11 Des) dan sedikit baris Minecont → parameter roster W50 diberi tanda "sementara".
   - **Hari kerja** = kode roster bukan `OFF, CUTI, CT, TRAINING, SAKIT, IZIN, DINAS, RISK, O, C, LN, OFF/CUTI, OFFSITE, S, I, T, CB`, bukan kosong, dan `Verifikasi ≠ OFF/CUTI`.
   - Kode lokasi → lokasi/detail via sheet `Sublokasi`, kunci `Bulan Update Roster + Kode Lokasi + Site` (huruf besar). BC: `Sublokasi` = lokasi, `Lokasi` = detail; Minecont: `Lokasi` = lokasi, `Sublokasi` = detail.
   - `g` = BC untuk file BC; untuk Minecont = kode MC dari kolom Perusahaan, selain itu Subkon. `sheet` = nama sheet tanpa " Roster".
2. `sql/25_roster_sap.sql` dengan `{sids}` dari `data/roster_sids.json` → `data/roster_sap.json`.
3. `scripts/roster_eval.py` → `data/roster.json` per SID × minggu:
   - `hk` hari kerja; `hs` hari kerja ada SAP; `tp` titik plan (pasangan unik lokasi–detail per hari kerja); `tt` titik ter-SAP (SAP **orang yang sama**, **tanggal foto sama**, lokasi–detail sama; urutan lokasi/detail boleh tertukar); `td` titik cocok detail saja; `hp` hari dengan ≥1 titik ter-SAP; `sap` jumlah SAP di hari kerja.
   - Pencocokan teks: huruf kecil, spasi berlebih dirapikan.

### 6.15 Investigasi (`inv`, `rc`, `pk`, `tpd`, `_sheet` → `inv_*`)
Ringkas di sini; aturan lengkap di Bagian 14.
- `inv` (26): header BeInvestigasi sejak 1 Jan 2025, `Status_LPI ≠ 'DELETED'`, + `tgl_disetujui`, `lead_time_hari` = hari `Tanggal_Kejadian → tanggal disetujui`, `diambil_pada`, `sinkron_bi`, teks detail (kronologi ≤1.500, fakta ≤1.200, potensi ≤400 karakter).
- `rc` (27): jumlah baris root cause per insiden × layer (angka) × `Status_Layer` × `Klasifikasi_Layer`.
- `pk` (28): pelaku (`Korban/Pelaku`): jabatan, `hari_kerja` (hari ke-n dalam siklus), `masa_kerja_hari` = hari sejak `joindate_kar`.
- `tpd` (29): semua tindakan perbaikan dengan `hirarki` (klasifikasi regex, 14.4), `status`, `target`, `aktual`, PIC, `evidence` (URL bila memuat `/file/<angka>`), `aging`.
- `scripts/prep_inv.py` menggabungkan Sheet + `inv` → `inv_ins` (263 insiden Investigasi, 2025–2026), `inv_det` (246 detail insiden yang tercocokkan), dan memfilter `rc/pk/tpd` ke insiden tercocokkan → `inv_rc`, `inv_pk`, `inv_tp`; `inv_info` = `{diambil_pada:'2026-12-13 23:04', sinkron_bi:'2026-12-13 22:12', sheet_terakhir:'2026-12-11', baris_sheet:1716, inv_total:506}`.

---

## 7. Kalkulasi di dashboard

Semua perhitungan akhir terjadi di browser (app.js untuk tab 1–3 dan panel fokus, inv.js untuk tab 4) dari dataset di atas, mengikuti filter `S = {wk, site, co, tab, ivR, ivT, ...}`.

Helper:
```
div(a,b)   = b ? a/b : null
okS(site)  = S.site==='ALL' || site===S.site
okC(g)     = S.co==='ALL' || g===S.co
delta(cur,prev,dir,pp) : ▲/▼/■ ; |Δ|/|prev| < 3% = ■ abu; warna hijau bila arah sesuai dir (dir −1 = turun baik; dir 0 = netral)
                         pp=true → selisih ditulis dalam "poin" (persen)
tone(v,good,mid)       : 'ok' (hijau) bila v ≥ good, 'mid' (kuning) bila ≥ mid, selain itu 'no' (merah)
```
Format angka `id-ID` (koma desimal, titik ribuan). `–` untuk null/tak hingga.

### 7.1 Tab 1
- **Kartu `#c1`**
  - SAP/pengawas = `QM.spp`.
  - Baseline per orang (`baseOf`) = `Σ tsap / Σ n` dari `bearc` minggu itu untuk layer: SOD BC = `^Safety` & akhiran ` BC`; Safety Mitra = `^Safety` & bukan BC; non-safety BC = `^Layer` & BC; non-safety mitra = `^Layer` & bukan BC.
  - Roster % titik = `Σ tt / Σ tp` (BC tidak difilter perusahaan).
  - RIC 1/1/1 = shift hadir dengan `hz>0 && ins>0 && obs>0` ÷ shift hadir.
- **Mini chart** (`minis`): 2 seri (k1 biru = safety, k2 oranye = non-safety), x = W41–W50, arsir W41–W44; sumbu ixt/ixl mulai 50; TBC maksimum 1.
- **Tabel per site**: sel `safety | non-safety`; kelas `ok` bila safety lebih baik ≥5% relatif, `no` bila lebih buruk ≥5%, kosong bila selisih <5%. Klik sel → `S.qd = site`, `S.qm` = parameter (`ixt/ixl` → `var`; spp/tbc/bs/gr langsung; lainnya → spp), lalu scroll ke `#q-drop`.
- **Detail penurunan (`qdrop`)**, mengikuti toggle BC/Mitra (`S.qs`):
  - Sumber `sapp` minggu ini (`w`) dan minggu lalu (`pw`). Peta global per SID untuk kedua minggu (`Gp`, `Gc`) tanpa filter site.
  - Unit = `site` (site terbanyak) + perusahaan pendek (SOD BC: `BC`; mitra: kode MC atau nama tanpa "PT").
  - Per unit: nilai metrik minggu ini vs lalu; **baru melapor** (n>0 sekarang, tidak melapor minggu lalu di mana pun); **berhenti melapor**; **pindah site** masuk/keluar; **pengawas tetap** (Δ SAP dan Δ hari off). "Baru kembali dari off" = hari off minggu lalu ≥4; "berhenti karena off/cuti" = hari off minggu ini ≥4.
  - Metrik: spp = Σn/pelapor; tbc = tv/hz; bs = bsp/hz; gr = gr/hz. Untuk metrik % unit dengan hazard <10 (kedua minggu) dibuang.
  - Urutan = **dampak** `(v − vp) × pelapor` (spp) atau `× hazard` (lainnya), dari yang paling negatif. "Turun" = relatif ≤ −3%. Default 10 teratas + tombol tampilkan semua.
  - Klik baris → tabel per pengawas: SAP lalu → kini, Δ, hari lapor, hari off/cuti (kuning bila ≥4), hari RFID, TBC valid.
  - Mode `var`: dua kolom (safety vs non-safety) dari `top3` site terpilih (atau ALL): indeks (dari kual3) + Δ, jumlah jenis, porsi top 3 (+Δ poin, turun = baik), 3 item dengan bar porsi, label "baru di top 3" bila tidak ada di top 3 minggu lalu.
- **Roster**: kartu % titik ter-SAP, % hari kerja sesuai plan (`hp/hk`), SAP per hari kerja, % detail saja (`td/tp`), % hari ada SAP (`hs/hk`), personil; tren SOD BC vs mitra; per site (BC) atau per sheet site–perusahaan (mitra), urut % titik terendah; per personil dengan filter unit + cari (warna `tone(.8,.5)`).
- **RIC**: kartu jadwal, hadir sesuai jadwal, digantikan, tanpa absen, shift capai 1/1/1 (+sparkline W46–W50). Papan 7 hari × S1/S2: sel hijau bila 1/1/1 tercapai, merah bila tanpa absen; tooltip rincian. Kualitas: % TBC valid, % Potentially GR, % area kritis (`akr / (hz+ins+obs)`), % real time (`rt/(rt+pe)`). Per petugas: shift, HZR/INS/OBS hijau bila ≥ jumlah shift, % 1/1/1, TBC valid. Blindspot & cakupan: % blindspot = bsp/hz, lokasi unik, lokasi unik/laporan (tone .6/.3). Detail laporan: filter petugas & jenis, cari, link foto.

### 7.2 Tab 2
- Data `bearc` difilter site & perusahaan; "MK" = grup layer bukan BC.
- **Kartu**: banned MK; berulang = SID `bm='MK'` yang banned minggu ini dan pernah banned di minggu sebelumnya; ratio SAP aktual `Σsap/Σn` (+baseline `Σtsap/Σn`); % penuhi SAP **`Σoksap/Σnsap`** (penyebut = pengawas yang punya target SAP > 0, teks "dari N pengawas bertarget"); ratio TBC `Σtbc/Σn` (+baseline `Σttbc/Σn`); RT+PE `Σ(rt+pe)/Σn`. Penyebut % penuhi TBC = `ntbc`, RT+PE = `nrp` (toggle `S.rtm`: sap/tbc/rp).
- Bila `S.wk < 47`, kartu diberi catatan bahwa rekap BeARC tersimpan mulai W47.
- **Banned per layer**: 5 keluarga (Layer 1, 2, 3, 4, Layer safety) × WB; tabel per grup dengan Δ vs minggu lalu dan tipe terbanyak (dari `banned.tipe` pada minggu terpilih).
- **Banned berulang** (semua grup, ≤ minggu terpilih): `ever` = pernah banned; `rep` = banned ≥2 minggu; `sameCat` = tipe yang sama muncul ≥2 kali. Stack: sekali (abu), 2 minggu (#e8945f), ≥3 minggu (merah). Daftar urut jumlah minggu terbanyak.
- **Ratio vs baseline**: per layer bar realisasi/orang (hijau bila ≥ baseline, merah bila kurang) dengan garis baseline; % pengawas memenuhi = `ok*/n*` (nsap/ntbc/nrp) (hijau ≥90%, merah <70%). Tren % memenuhi per layer untuk grup & parameter terpilih (palet 9 warna tetap).
- **Variasi**: baris site (`sbh`, bisa ditutup), anak BC dan Minecont dengan `n ≥ 20`; indeks tone(85,75); MTTD hijau ≤10 hari, kuning ≤20, merah >20 (hanya bila `nrep ≥ 20`).
- **Coverage**: per site `any_/tot` tone(.95,.85), tooltip keduanya/hanya safety/hanya non-safety/belum; per site–MC (bukan HO) tone(.9,.75), urut kontribusi safety terendah; "Kenapa belum 100%" dari `covgap` yang `wks` tidak memuat minggu terpilih, collapsible per site.
- **Pohon vendor** (`unit(site,pg)`):
  - `kids` = subkon induk di site (relasi2); `hit` = subkon yang menerima ≥1 laporan minggu ini; `cons` = subkon dilaporkan ≥4 dari 5 minggu W46–W50; `nko` = subkon dengan onsite >0; `self` = laporan `_SENDIRI`.
  - Minecont: urut `hit/nk` terendah; pill hijau ≥70%, kuning ≥40%, merah <40%; stacked safety/non-safety; buka → tabel subkon (urut minggu dilaporkan, laporan, onsite).
  - BC: per site → per departemen DIC: dilaporkan dept sendiri (pelapor non-safety dept itu), dilaporkan siapa pun, komposisi dept sendiri / safety BC / dept lain, daftar subkon belum dilaporkan (5 pertama). Alias nama departemen di app.js (`ALIAS`).
  - Subkon onsite ≥10 tanpa laporan; subkon ≥20 onsite paling jarang dilaporkan = laporan per 10 pekerja (tone 2/1), 20 terbawah.
- **OAK CCV**:
  - Kartu: OAK CCV; OAK CCV per pengawas Minecont (`Σnccv pelapor MC / Σn layer Minecont`); stop (+berapa punya alasan checklist); tidak sesuai tanpa stop; blindspot = stop oleh Grup BC di area PIC Minecont.
  - Alasan stop = objek (bagian sebelum ` — `) dari item tidak sesuai, top 10, biru = objek CCV.
  - BC vs mitra: tren OAK CCV per pengawas dinilai (`Σnccv BC / Σn layer BC` vs mitra) W47–W50 dan stop per 1.000 OAK CCV W46–W50; bar berpasangan per site.
  - Sub-aktivitas: top 14 (stacked BC/Minecont/Subkon, % oleh safety, jumlah stop); tabel per site; detail stop & ketidaksesuaian.
- **Rapor site–Minecont** (pasangan site–MC di `bearc` minggu terpilih, bukan HO, `n ≥ 10`):
  - Parameter: Banned (`ban/n`, turun baik), SAP ÷ baseline (`sap/tsap`), % penuhi SAP, Variasi temuan & lokasi (`sebaran`, syarat n ≥30), Lokasi milik dilaporkan (`cov2` MC `any_/tot`), MTTD (`nrep ≥ 20`), OAK CCV/pengawas (`Σnccv pg=MC / n`), Op/Mek ikut PVT (`pvt`), plus Subkon dilaporkan (`hit/nk`).
  - Warna: dibanding **median** semua baris; ≥10% lebih baik = hijau, ≥10% lebih buruk = merah. Pencapaian = jumlah hijau ("baik") & merah ("gap").
  - Panah vs minggu lalu (■ bila |Δ|<3%), sparkline W47–W50. Klik baris → set filter site & perusahaan.

### 7.3 Tab 3
- Utilisasi = `Σusers/Σorang` (baris tanpa site dibuang); kritis = `Σk_users/Σk_orang`; tabel per site atau site–perusahaan (`orang ≥ 20`), heat cell `color-mix(--br, 6–80%)`.
- Fitur: ranking per fitur `users / total onsite` dan `k_users / total kritis onsite` (total onsite dari kombinasi site+perusahaan unik), konsistensi = `hari_pakai / hon_users`. Heatmap site × fitur, intensitas `sqrt(v / max)`.
- Item kritis: item dengan ≥30 orang, dua bar (semua vs Op/Mek onsite W50).
- PVT: `Σorang_ikut/Σorang` (semua & kritis); tabel site–perusahaan (`orang ≥ 10`) tone(.6,.3), hari tes per peserta.
- Lulus percobaan pertama = `lulus1/userhari` (sumbu 80–100%); pengulangan; penyebab gagal = `g_* / gagal`.
- PVT per orang: mode Gagal (urut gagal1) / Berulang (ulang ≥2); gagal tes pertama merah bila ≥30% hari tes, kuning ≥10%; penyebab dominan = maksimum dari fl/fr/ff; bar mini per minggu.
- Kritis tidak konsisten: hbar 10 site–perusahaan terbanyak + tabel SID dengan filter site–perusahaan & item.
- Jam tidur: `gagal / hari` per kelompok.

### 7.3b Tab 4
Lihat Bagian 14 (rumus `ivSum`, kartu, bagian lipat, pop-up).

### 7.4 Ambang PVT gagal
Disimpulkan dari data (semua tes lulus punya nilai di bawah ambang), **bukan dokumen resmi BeWELL**:
- lapses > 6
- median waktu reaksi > 500 ms
- false start > 5

### 7.5 Kotak "Evaluasi gap" (`evBox`)
Setiap bagian punya `<details>` bertajuk "Evaluasi gap · ..." berisi 2–4 butir yang dihitung dari data (mis. 3 terendah, jumlah di bawah ambang) dan satu butir usulan. Teks butir ada di app.js (cari `evBox(`).

---

## 8. Panel "Perlu perhatian minggu ini"

22 parameter (`focus()`), masing-masing: label, tab, anchor, fungsi nilai per minggu, arah (`1` naik baik, `−1` turun baik, `0` netral), format, target opsional.

| Parameter | Tab/anchor | Arah | Target |
|---|---|---|---|
| SAP per pengawas · SOD BC / · Safety Mitra | pengawasan `q-bc`/`q-mt` | 1 | – |
| % TBC valid · SOD BC / · Safety Mitra | pengawasan | 1 | – |
| % blindspot · SOD BC | pengawasan `q-bc` | 1 | – |
| Roster SOD BC · titik plan ter-SAP | pengawasan `roster` | 1 | 50% |
| Roster SOD mitra · titik plan ter-SAP | pengawasan `roster` | 1 | 80% |
| RIC HO · shift capai 1/1/1 | pengawasan `ric` | 1 | 90% |
| Pengawas banned (MC + Subkon) | bearc `b-ban` | −1 | – |
| Banned berulang (MK) | bearc `b-rep` | −1 | – |
| % pengawas penuhi target SAP / TBC / RT + PE (MK; penyebut nsap/ntbc/nrp) | bearc `b-ratio` | 1 | 90% |
| Stop pekerjaan OAK CCV | bearc `b-oak` | 0 | – |
| Utilisasi BeWELL / · pekerja kritis | bewell `w-ut` | 1 | 50% |
| Operator & Mekanik ikut PVT | bewell `w-pvt` | 1 | 50% |
| Lulus PVT percobaan pertama | bewell `w-lulus` | 1 | 95% |
| Skrining "tidak layak" | bewell `w-lulus` | −1 | – |
| Investigasi · LPI belum disetujui (`ivSum(...).open_lpi`) | invest `iv-top` | −1 | – |
| Investigasi · % tindakan administratif (`pct_adm`) | invest `iv-top` | −1 | – |
| Investigasi · % root cause Layer 3 (`pct_l3`) | invest `iv-top` | −1 | – |

Nilai investigasi per minggu dihitung dengan rentang yang sedang dipilih di tab 4 (`S.ivR`, default YTD) berakhir di minggu itu.

Logika:
- `rel = (nilai minggu ini − minggu lalu) / |minggu lalu|`; `bad = −rel × arah`.
- Membaik = |rel| ≥3% dan bad <0; memburuk = |rel| ≥3% dan bad >0; stabil = |rel| <3%.
- **Minggu sementara**: bila `S.wk === WPROV` dan label cocok `/Roster/i`, baris diberi pill "sementara", `bad = 0`, tidak dihitung di membaik/memburuk/issue, dan kalimat ringkas menyebut "N parameter roster W50 bertanda sementara (file roster SOD baru sebagian site)".
- **Memburuk paling tajam** = 5 dengan `bad` terbesar.
- **Issue utama** = parameter di bawah target, 5 terjauh (`nilai/target` terkecil).
- Klik → pindah tab dan scroll ke anchor.
- Target 50/80/90/95% adalah asumsi, belum ada angka resmi dari HSE.
- Hasil snapshot W50: 21 parameter dipantau, 4 membaik, 3 memburuk (% blindspot SOD BC, RIC HO 1/1/1, % TBC valid SOD BC), 12 stabil, 2 roster sementara.

---

## 9. Spesifikasi UI/UX

### 9.1 Teknologi
- **Satu file HTML**, tanpa framework, tanpa library chart. Vanilla JS + SVG buatan sendiri.
- Font **Libre Franklin** (400/500/600/800) dari Google Fonts (bila diblokir, fallback sistem; tidak memengaruhi data).
- Data tertanam sebagai `const D = {...}`; kolom teks berulang dikodekan kamus (`{c, d, r}`), di-decode oleh `dec(n)` menjadi `T[n]`.

### 9.2 Warna (CSS `light-dark()`, mendukung mode gelap)
| Token | Terang | Gelap | Fungsi |
|---|---|---|---|
| `--bg` | #f4f6f2 | #0f1410 | latar |
| `--pn` | #ffffff | #171e18 | panel |
| `--ink` | #16201a | #e6ece6 | teks |
| `--mu` | #5b675e | #98a59a | teks sekunder |
| `--ln` | #dde4dc | #2a332b | garis |
| `--br` | #1d6b35 | #56b46f | hijau BC (brand, BC di grafik) |
| `--brs` | #e4f1dc | #1c2e20 | hijau muda |
| `--good` | #0b7d27 | #46c662 | membaik |
| `--bad` | #b8322b | #f07067 | memburuk |
| `--gs` / `--ws` / `--bs` | #dcefd6 / #fff1d6 / #f8dcd8 | gelap | latar sel ok / mid / no |
| `--k1` | #257de0 | #338ced | seri 1 (safety, mitra, semua pekerja) |
| `--k2` | #f47230 | #e76624 | seri 2 (non-safety, kritis) |
| `--k3` | #00a383 | #00a888 | seri 3 |
| `--k4` | #d99500 | #d28e05 | seri 4 (non-safety di coverage/vendor, Subkon) |

### 9.3 Komponen
- **Kartu** (`card`): label, nilai besar, delta, sub-teks, sparkline.
- **Grafik garis/batang** (`chart(id, {x, series, hi, band, fmt, min, max})`): digambar ulang via `ResizeObserver`; minggu terpilih disorot; tooltip crosshair; seri boleh membawa `cnt` (jumlah) untuk tooltip.
- **Sparkline** dan **mini sparkline** (rapor, 44×16 px).
- **hbar**: bar horizontal dengan label, nilai, tooltip.
- **Stacked bar** (`.stk`) untuk komposisi.
- **Tabel** (`table(cols, rows, {lim})`): bisa diurutkan (klik header), **tanpa scroll internal**; 25 baris pertama tampil, sisanya disembunyikan (`tr.more`) dengan tombol "Tampilkan semua N baris"; kotak cari menampilkan semua baris yang cocok. Kelas `table.fx` = `table-layout: fixed` dengan header membungkus.
- **Collapsible** `<details class="dp">` (vendor, coverage gap) dan `<details class="qd">` (detail penurunan, grid 4 kolom).
- **Evaluasi gap** `<details class="pn ev">`.
- **Tooltip** global `#tip` dari atribut `data-tip`.
- **Segmented control** (`.seg`) untuk toggle.
- **Tab 4**: kartu `.ivk` (bisa diklik), strip mingguan `.ivstrip` (kotak per minggu: abu = 0, oranye muda = 1, oranye = 2, oranye tua = ≥3, merah = ada HIPO), `<details class="pn ivd">` untuk 5 bagian, `.ivbrief` (Brief analysis), modal `#ivm.ivm` (latar gelap, panel tengah, tutup dengan Escape/klik latar/tombol ×), sel `[data-iv]` kursor pointer.

### 9.4 Aturan tata letak
- Lebar konten maksimum ±1.200 px; grid `g2` dua kolom yang turun jadi satu kolom di layar sempit.
- **Tidak ada scroll horizontal/vertikal di dalam panel.** Rapor memakai `table.fx.rap` (font 12,5 px, sparkline di bawah nilai). Tabel kualitas per site: satu sel per parameter.
- **Layar ≤640 px**: tabel `table-layout:fixed`, font 11 px, `overflow-wrap:anywhere`; baris detail penurunan jadi 2 kolom (bar disembunyikan).
- Panel fokus: kartu putih dengan garis kiri merah 4 px, dua kolom auto-fit (min 420 px).
- Tidak ada garis baseline putus-putus di tren.

---

## 10. Struktur file dan pipeline build

```
replika/
├── Spesifikasi_Replikasi_Evaluasi_Program_Safety_BC.md   ← dokumen ini
├── sql/01_kual3.sql … 29_tpd.sql                        ← 29 query (juga di Lampiran C)
├── data/*.json                                          ← snapshot 13 Des 2026 23:04 (format {columns, rows})
├── src/template.html                                    ← markup + CSS (4 tab, modal #ivm), placeholder /*DATA*/ dan /*APP*/
├── src/app.js                                           ← logika tab 1–3, filter, panel fokus (±490 baris)
├── src/inv.js                                           ← logika tab 4 Evaluasi investigasi (±200 baris)
├── sv.py                   ← simpan hasil MCP: python3 sv.py <nama> <file_hasil> → data/<nama>.json (buang kolom pad)
├── scripts/save.py         ← versi lama sv.py (argumen: <file> <nama>)
├── scripts/postprocess.py  ← mttdg (grp→g), kritdet2 (items→indeks)
├── scripts/kritis_split.py ← data/_kr.json → data/kritis.json (+meta)
├── scripts/prep_inv.py     ← _sheet + inv + rc + pk + tpd → inv_ins, inv_det, inv_rc, inv_pk, inv_tp, inv_info
├── scripts/prep.py         ← data/*.json → build/data.js (D.status & D.snap ditulis di sini)
├── scripts/build.py        ← template + data.js + app.js + inv.js → dist/Evaluasi_Program_Safety_BC.html
├── scripts/roster.py, roster_eval.py                    ← olah file roster Excel
├── scripts/check.py        ← Playwright: 4 tab × 1280/390 px, buka semua bagian lipat, overflow, error konsol, screenshot + modal
├── scripts/shot.py, mob.py ← cek lama (tab 1–3)
├── scripts/patch7.py       ← catatan patch app.js v5.1→v6 (sudah diterapkan; jangan dijalankan ulang)
└── dist/Evaluasi_Program_Safety_BC.html                 ← hasil (identik dengan artifact v6.1)
```

`build.py` menyisipkan `src/inv.js` **sebelum** baris `fw.value=S.wk;showTab();render();` di app.js (bila disisipkan di akhir, render pertama berjalan sebelum fungsi tab 4 ada).

### 10.1 Jalur A (replika persis)
```bash
python3 scripts/prep.py      # SNAP default '13 Des 2026'
python3 scripts/build.py
cmp dist/Evaluasi_Program_Safety_BC.html <html_artifact_asli>   # tidak ada output = identik
```

### 10.2 Jalur B (refresh dari ClickHouse)
1. Cek kesegaran (query di Bagian 4). Bila validasi TBC belum selesai atau BeWELL belum sinkron, tandai minggu itu sementara (`WPROV`, teks catatan) atau tunda.
2. Geser tanggal awal di semua SQL satu minggu per minggu baru (`2026-11-08` → `2026-11-15`, dst.; `2026-10-04` tetap = W41 bila tren 10 minggu dipertahankan, atau geser juga), daftar minggu `gw/uw` di `21_pvtp2.sql`, `length(wks) < 5` di `11_covgap.sql`.
3. Jalankan tiap query lewat connector OBDS dengan pembungkus hemat:
   ```sql
   SELECT *, if(rowNumberInAllBlocks()=0, repeat('x',150000), '') pad FROM ( <query> )
   ```
   Kolom `pad` hanya di baris pertama → hasil selalu > batas tampilan sehingga MCP menyimpannya ke file (tidak masuk percakapan), tanpa membengkakkan ukuran. **Jangan** `repeat('x',N)` di setiap baris (hasil puluhan MB memutus koneksi MCP), dan pad 30.000 terlalu kecil (hasil kecil tetap tampil inline). Lalu `python3 sv.py <nama> <path_file_hasil>`; selalu beri path eksplisit bila menjalankan beberapa query paralel.
   - Nama: `kual3, bearc, banned3, ric2, ricdet, sapp, top3, sebaran, mttdg, cov2, covgap, vendor2, relasi2, oak, oaksub, oakstop, util, fitur, pvt, pvtq, pvtp2, tidur, _kr (23_kritis), kritdet2, inv, rc, pk, tpd`.
4. Google Sheet: `get_values(spreadsheetId='1923a1VDN5YPZBk0tY5Lql1v6K66aKvm5RH0smB78gNs', range="'2025'!A1:T")` → simpan `values` sebagai `data/_sheet.json` (array baris, termasuk header).
5. Roster (bila ada file baru): `roster.py` → `roster_sids.json` → `25_roster_sap.sql` → `roster_eval.py`.
6. `python3 scripts/postprocess.py && python3 scripts/kritis_split.py && python3 scripts/prep_inv.py`
7. Sesuaikan konstanta & teks hardcoded (Bagian 13.2) dan `D['status']` di `prep.py`.
8. `SNAP='<tanggal>' python3 scripts/prep.py && python3 scripts/build.py && python3 scripts/check.py`
9. Verifikasi (Bagian 11), lalu publish.

Tarikan v6.1 (13 Des 23:04) memakai 23 query + Sheet; `ric2, ricdet, cov2, covgap, vendor2, relasi2, oak, oaksub, oakstop, roster_sap` dipakai dari tarikan 13 Des pagi (sumbernya tidak berubah signifikan).

### 10.3 Publish artifact
- Artifact: slug `5365dce8-e59d-4991-bfa3-0468d16867b8`, judul "Evaluasi Program Safety BC", ikon chart, privat.
- Publish ulang dengan `publish_files` (file `dist/Evaluasi_Program_Safety_BC.html` sebagai `index.html`) dan `base_version` = versi live terakhir (`1797174357-95a2` per 13 Des 2026 23:05 WITA; ambil ulang dengan `get_artifact` sebelum publish).
- Riwayat versi: `1796610203-728f` (v5.1, W49) → `1797145789-7afa` (v6, W50 sementara + tab 4) → `1797174357-95a2` (v6.1, W50 penuh).

---

## 11. Verifikasi hasil

1. **Sintaks**: `node -e "new Function(require('fs').readFileSync('src/app.js','utf8'))"`.
2. **Konsol & tata letak**: `python3 scripts/check.py` merender 4 tab di 1280 dan 390 px, membuka semua bagian lipat tab 4, mengeklik kartu pertama `#c4` (modal) dan baris insiden pertama; harus `errors []` dan tanpa overflow di 1280 px (di 390 px beberapa tabel lebar tab 1–3 terpotong di dalam panel — sudah ada sejak v5.1, halaman tetap 390 px). Abaikan kegagalan memuat Google Fonts bila offline.
3. **Tidak ada overflow**: di 1280/1600 px, `scrollHeight ≤ clientHeight+4` dan `scrollWidth ≤ clientWidth+4` untuk semua `.pn` dan `.tw`; di 390 px `document.documentElement.scrollWidth ≈ 390` (`scripts/mob.py`).
4. **Angka kunci snapshot v6.1 (W50, semua site, semua perusahaan)** untuk cek cepat jalur A:

| Angka | Nilai |
|---|---|
| SAP/pengawas SOD BC | 32,6 (3.418 SAP / 105 pengawas); W49 30,8 |
| SAP/pengawas Safety Mitra | 31,7 (7.842 / 247); W49 32,3 |
| % TBC valid SOD BC / Safety Mitra | 79% / 80% |
| Indeks variasi temuan SOD BC | 85 (85,3) |
| Lokasi aktif ALL (`TOT`) | 1.274 detail lokasi |
| Kartu BeARC | banned MC+Subkon 172 (▼50) dari 2.867 dinilai · berulang 57 · ratio SAP 33,6 (baseline 18,1) · % penuhi SAP 91% dari 2.419 bertarget · ratio TBC 9,6 (baseline 3,9) · RT+PE 22,7 (baseline 2,2) |
| Banned semua grup (bearc) | W47 253 · W48 244 · W49 278 · W50 215; dinilai W50 3.341 |
| Kartu BeWELL | utilisasi 28,1% (4.437/15.800) · kritis 29,1% (2.534/8.704) · Op/Mek ikut PVT 34,8% (2.394/6.876) · lulus pertama 93,5% · tidak layak 100 |
| PVT W50: user-hari / pengguna / lulus pertama | 10.799 / 2.995 / 10.100 |
| MCU: ber-MCU / Op-Mek onsite / kritis / kritis onsite / inti / inti onsite | 28.800 / 6.564 / 17.636 / 3.791 / 12.345 / 2.718 |
| Kartu investigasi (YTD s.d. W50, target 14 hari) | 125 insiden (43% HIPO, 2,5/minggu) · teregistrasi 96% (120/125) · administratif 77% (1.191/1.547) · RC Layer 3 68% (214/316) · LPI belum disetujui 6 · median lead time 25 hari · completion 95% |
| Kalibrasi vs PDF YTD W49 | 11 dari 19 metrik selisih ≤3% |
| Panel fokus W50 | 4 membaik, 3 memburuk, 12 stabil, 2 roster sementara |

---

## 12. Gotcha data dan keputusan desain

1. `ifNull(status,'') != 'BUKAN TEMUAN'`: tanpa `ifNull`, OBS/OAK/Coaching (status NULL) ikut terbuang. Kesalahan ini pernah membuat OBS RIC = 0 dan coverage rendah.
2. Alias agregat tidak boleh sama dengan nama kolom yang diagregasi (`sum(sap) AS sap` di atas kolom `sap` → error 184). Beri prefiks (`x_sap`).
3. Correlated subquery dan lambda di atas agregat tidak didukung → pecah jadi CTE.
4. `ftw_crit_item.sub_parameter_id` String vs Int64 → `toString()`.
5. `behealth.clean_data_fatigue_check.tanggal_pemeriksaan` String → bandingkan sebagai teks / `toDate()`.
6. Tabel BeWELL, `bemcu`, Control Room = ReplacingMergeTree → **`FINAL`**.
7. User ClickHouse read-only → jangan pakai `SETTINGS`.
8. Coverage "Aktif" di `ALL_SITE` memuat 125 detail lokasi yang nonaktif di master BEATS; setelah difilter, coverage hampir 100% (contoh v5.1 W49: HO 23/24, LMO 309/310).
9. Roster SOD BC GMO tidak ada setelah 13 Sep 2026 → SOD BC GMO tidak masuk evaluasi roster.
10. Roster BC menulis kode lokasi; terjemahkan pakai **Bulan Update Roster**, bukan bulan tanggal. Lokasi SAP sering beda dari plan untuk detail yang sama → disediakan pembanding "detail saja".
11. ±60% Operator onsite punya item kritis abnormal; GDP tinggi dan miopia mendominasi → ditampilkan metrik "tanpa GDP & miopia" (inti).
12. Jam tidur FTW diisi sendiri dan seragam; korelasi dengan gagal PVT lemah (6,8–8,5% di semua kelompok). Orang yang sama: rata-rata jam tidur saat gagal 6,6 vs saat lulus 6,6 jam.
13. Data kesehatan: detail kritis hanya SID, tanpa nama.
14. Fraud kembar, area kritis per pelapor, % ditolak, laporan >24 jam, laporan malam, Risk Matrix, highlight, compliance personil dari target BeARC: **dihapus** atas permintaan pengguna.
15. **Pad hasil MCP**: pakai `if(rowNumberInAllBlocks()=0, repeat('x',150000), '')`. Pad per baris → koneksi MCP putus ("message too large"); pad 30.000 → hasil kecil tetap tampil inline dan memboroskan konteks.
16. `CROSS JOIN` ke subquery tanpa alias ditolak (error 206 `ALIAS_REQUIRED`) → beri alias atau gabungkan dengan `UNION ALL` (cara yang dipakai di `23_kritis.sql`).
17. `obds.ch_banned_layer_daily` tidak punya `_airbyte_extracted_at`; cek kesegaran pakai `max(tanggal kerja)`.
18. `bep_vw_beinvestigasi_detail_incident.site` sering NULL → site insiden diambil dari Sheet (anchor), bukan dari BeInvestigasi.
19. Sinkron BeWELL bisa berhenti sementara (11 Des 09:42 → pulih 13 Des); jangan menyimpulkan utilisasi turun sebelum cek `max(tested_at)`.
20. Kolom tanggal Sheet campuran format `d/m/yy` dan kosong → fallback `Tahun Insiden` + `Bulan` (hari 1).

---

## 13. Batas reproduksi dan hal yang di-hardcode

### 13.1 Perbedaan query vs snapshot yang diketahui
- **`bearc` / `banned3`**: rekap dihitung ulang harian dan retensi ±4–5 minggu; validasi TBC terlambat mengubah banned & ratio TBC minggu terakhir (W50 = 563 banned pada 13 Des pagi → 215 pada 23:04).
- **`cov2` level SITE**: `ALL_SITE` bisa bertambah baris.
- **Investigasi**: status LPI/tindakan dan Sheet berubah; pencocokan 6 tahap bisa memasangkan nomor berbeda bila ada insiden baru di tanggal yang sama.
- **`sebaran`**: di v6 grup BC/MTL sudah konsisten dengan query (perbedaan v5.1 tidak ada lagi karena snapshot ditarik ulang dengan query di paket).
- Lainnya cocok atau selisih ≤1–5% karena data masuk terlambat.

### 13.2 Konstanta/teks yang harus diubah saat refresh
| Lokasi (app.js / template) | Isi sekarang | Ubah ke |
|---|---|---|
| `WK, WB, WN, WLAST, WPROV` | `[41..50]`, `[47..50]`, `[46..50]`, `50`, `50` | rentang minggu baru; `WPROV` = minggu yang masih sementara (atau `0`) |
| `S.wk` (default) | 50 | minggu lengkap terakhir |
| `TOT` | otomatis dari `cov2` minggu `WLAST` | – |
| `D.snap` / env `SNAP` | `13 Des 2026` | tanggal snapshot |
| `D.status` (prep.py) | waktu tarik per sumber | `max(tanggal)` / `_airbyte_extracted_at` tiap sumber |
| Teks "W46–W50", "W47–W50", "W50 (6–12 Des)" di catatan, kritis, PVT per orang, catatan kaki | | rentang baru |
| Teks catatan roster W50 sebagian (template `#roster`, catatan kaki, label `(roster sebagian)` di `#fw`) | | hapus bila file roster lengkap |
| Regex `prov` di `focus()` (`/Roster/i`) | | perluas bila sumber lain sementara (v6 awal: `/TBC|banned|Roster|BeWELL|PVT|Skrining|penuhi/i`) |
| `covgap.sql` `length(wks) < 5`, `pvtp2.sql` daftar minggu `gw/uw`, tanggal awal semua SQL | W46–W50 (`2026-11-08`) | rentang baru |
| `kritis.sql`, `kritdet2.sql` | minggu terakhir (`toStartOfWeek(today()) − 7`) | otomatis |
| `IVACUAN` (inv.js) | angka PDF YTD W49 | angka PDF terbaru bila ada |
| `inv_info.diambil_pada/sinkron_bi` | dari query `inv` | otomatis |
| Opsi minggu di `#fw` | W50…W46 (dari `WN`, terbaru di atas) | otomatis dari `WN` |
| Teks "SOD BC GMO tidak ada setelah 13 Sep 2026" | | hapus bila roster GMO sudah ada |

### 13.3 Hal yang masih terbuka
- Target resmi tiap parameter (panel fokus memakai 50/80/90/95%).
- Definisi pekerja penyakit kritis (sekarang semua item abnormal).
- Roster belum di ClickHouse (masih file Excel); file 7 Des baru sebagian untuk W50.
- Klasifikasi hirarki tindakan & mekanisme insiden memakai kata kunci (regex), bukan field resmi.
- Ambang "inti" pekerja kritis dan target lead time LPI 14 hari masih asumsi.
- `bcsid_company_relations` basi sejak 21 Okt 2026.
- Retensi `ch_banned_layer_weekly` hanya ±4 minggu, sehingga tren banned tidak bisa diperpanjang ke belakang.

---

## 14. Tab 4 — Evaluasi investigasi

Mengikuti spesifikasi pengguna `Spesifikasi_Duplikasi_Dashboard_Evaluasi_Investigasi_Berau_Coal.md`, dipadatkan menjadi **satu menu ringkas** yang detailnya dibuka lewat bagian lipat dan pop-up, dengan gaya visual dashboard ini.

### 14.1 Konsep
- **Anchor jumlah insiden = Google Sheet Data Incident** (tab `2025`, baris `Kategori Investigasi = 'Investigasi'`), karena BeInvestigasi tidak memuat semua insiden dan kolom `site`-nya sering kosong.
- Setiap insiden Sheet **dicocokkan** ke satu nomor BeInvestigasi (`No_Kecelakaan`) untuk mengambil LPI, root cause, pelaku, dan tindakan perbaikan.
- Insiden yang tidak tercocokkan tetap dihitung di jumlah insiden, HIPO, mekanisme, aktivitas, waktu; ia hanya tidak punya data analisa (dihitung sebagai "belum teregistrasi").
- Filter global **site** dan **perusahaan** berlaku (perusahaan: `BC`, kode Minecont, atau `Subkon` = selain BC & 7 MC). Filter minggu menentukan **akhir** rentang.

### 14.2 Persiapan data Sheet (`prep_inv.py`)
- Baris kosong dibuang; `Kategori Investigasi` harus persis `Investigasi`.
- **Tanggal**: `Date` format `d/m/yy` atau `d/m/yyyy` (tahun 2 digit + 2000); bila gagal → `Tahun Insiden`-`Bulan`-01.
- **Site** dinormalisasi: `PMO → BMO 1`, `Marine/MRN → MARINE`, `BLOK 8 → BMO 2`, lainnya huruf besar.
- **Perusahaan** Sheet sudah berupa singkatan (PAMA, BC, MTL, …). Nama BeInvestigasi diubah ke singkatan dengan kamus `AB` (33 nama, mis. `PT Pamapersada Nusantara → PAMA`, `PT Majau Inti Jaya → MIJ`); di luar kamus = huruf depan tiap kata tanpa `PT/CV`.
- **HIPO** = `HIPO/NonHipo` diawali `HIPO`; selain itu `Non-HIPO`; nilai asli disimpan di `jenis_hipo`.
- **Mekanisme** dari teks `Kronologi` (huruf kecil), regex pertama yang cocok sesuai urutan:

| Urutan | Mekanisme | Regex (Python) |
|---|---|---|
| 1 | Kebakaran / Asap | `\bapi\b|asap|terbakar|kebakaran|percikan|meleleh|korsleting|konslet|hangus|ledakan|fire case` |
| 2 | Lentingan / Kaca | `lentingan|melanting|terpental|memantul|kaca[^_]{0,40}(pecah|retak)|(pecah|retak)[^_]{0,30}kaca` |
| 3 | Kontak Kabel | `kabel (listrik|optik|charger|fo)|tersangkut[^_]{0,20}kabel|menarik kabel|kabel tersangkut|kabel[^_]{0,10}tertarik` |
| 4 | Cedera Pekerja | `pekerja|karyawan|terjepit|terpeleset|\bjari\b` |
| 5 | Kegagalan Komponen | `terlepas|patah|bocor|kebocoran|\blepas\b|broken|vessel[^_]{0,40}(jatuh|terbuka)|abnormal` |
| 6 | Amblas / Rebah | `amblas|rebah|terguling|terbalik|terperosok|tergelincir|selip|tenggelam|terjatuh|jatuh ke|kandas|longsor|terjerumus` |
| 7 | Tabrakan | `nabrak|tabrak|nyenggol|senggol|kontak antara|menyisir|swing|tersangkut|menghantam|kabel` |
| – | Lainnya | tidak ada yang cocok |

### 14.3 Pencocokan Sheet → BeInvestigasi (6 tahap)
Tiap tahap dijalankan untuk semua insiden Sheet yang belum punya nomor, berurutan; satu nomor BeInvestigasi hanya boleh dipakai sekali. `d` = selisih hari absolut.

| Tahap | Syarat |
|---|---|
| 1 | `d = 0`, perusahaan sama, site sama |
| 2 | `d ≤ 1`, perusahaan sama |
| 3 | `d ≤ 3`, perusahaan sama |
| 4 | `d = 0`, site sama |
| 5 | `d ≤ 1`, site sama, kategori sama (6 huruf pertama tanpa spasi, huruf kecil) |
| 6 | `d ≤ 31`, **tanggal (hari) sama** beda bulan, perusahaan & site sama (salah ketik bulan) |

Bila beberapa kandidat lolos: pilih `d` terkecil, lalu yang **bukan** `Pelanggaran Golden Rules`, lalu nomor terkecil. Tahap yang dipakai disimpan di `cara`. Hasil snapshot: 125 insiden 2026, 120 tercocokkan; 263 insiden 2025–2026, 246 tercocokkan.

### 14.4 Aturan BeInvestigasi (SQL 26–29)
- Header: `Tanggal_Kejadian ≥ 2025-01-01`, `Status_LPI ≠ 'DELETED'`.
- **Tanggal disetujui** = `maxIf(tanggal_pengesahan, output_pengesahan='Approved' AND tahap_pengesahan ILIKE 'Disetujui%')`; **lead time LPI** = hari dari tanggal kejadian ke tanggal disetujui (NULL bila belum).
- **LPI open** = insiden tercocokkan dengan `status_lpi ≠ 'CLOSED'` **dan** belum ada tanggal disetujui.
- **Root cause**: baris `Status_Layer = 'ROOT CAUSE'`, layer dari teks `Layer n`; dihitung per `jml` (jumlah baris). Baris lain (`NON CONFORMANCE` dst.) dipakai sebagai "temuan layer" via `Klasifikasi_Layer`.
- **Hirarki tindakan** (regex pada teks tindakan huruf kecil, urutan): `APD` → `Eliminasi` → `Substitusi` → `Rekayasa` → selain itu `Administrasi` (pola lengkap di `29_tpd.sql`).
- **Aging tindakan**: `Selesai` (status `CLOSED`, `CLOSED OVERDUE`, `REJECT`), `Tanpa target`, `Lewat target` (target < hari ini), `0-14 hari`, `15-30 hari`, `> 30 hari` (sisa hari ke target).
- **Evidence** = `document_evidence` bila memuat `/file/<angka>`.

### 14.5 Statistik per insiden dan ringkasan (`IV.ST`, `ivSum`)
Per insiden tercocokkan (`IV.ST`): `t` tindakan; `adm` administratif; `ers` eliminasi+substitusi+rekayasa; `closed` = status `CLOSED`/`CLOSED OVERDUE`; `lewat` = `CLOSED OVERDUE` atau aging `Lewat target`; `rc` root cause; `rc3` root cause Layer 3; `l12` = ada root cause di Layer 1 atau 2; `minL` layer terdalam; hitungan per hirarki, status, aging, klasifikasi, layer.

Rentang (`ivPilih(w)`): `YTD` = 1 Jan 2026 s.d. Sabtu minggu `w`; `13`/`4` minggu = mulai Minggu `w−12`/`w−3`. Filter site & perusahaan diterapkan.

| Metrik `ivSum` | Rumus |
|---|---|
| `insiden`, `hipo`, `pct_hipo` | jumlah insiden Sheet; HIPO; HIPO/insiden |
| `per_minggu` | insiden / jumlah minggu dari awal rentang s.d. min(akhir minggu, tanggal Sheet terakhir) |
| `teregistrasi`, `pct_registrasi`, `gap_registrasi` | insiden tercocokkan; %; selisih |
| `tindakan`, `pct_adm`, `pct_rekayasa`, `pct_ers` | Σt; Σadm/Σt; rekayasa/Σt; Σers/Σt |
| `completion` | Σclosed/Σt |
| `lewat_target`, `pct_lewat` | Σlewat; /Σt |
| `rc_total`, `rc_l3`, `pct_l3` | Σrc; Σrc3; Σrc3/Σrc |
| `pct_l12`, `pct_l12_hipo` | insiden (ber-root cause) yang menyentuh L1–2 / insiden ber-root cause; sama untuk HIPO |
| `open_lpi` | jumlah LPI open |
| `lead_median` | median lead time insiden tercocokkan yang sudah disetujui |
| `pelaku`, `pct_operator` | jumlah korban/pelaku; jabatan memuat "operator" |
| `pct_h1` | pelaku dengan `hari_kerja = 1` / pelaku dengan hari kerja 1–31 |
| `pct_masa2` | pelaku dengan masa kerja ≤ 730 hari / pelaku dengan masa kerja ≥ 0 |
| `pct_top3_mek` | insiden bermekanisme Amblas/Rebah, Tabrakan, atau Kebakaran/Asap |

### 14.6 Tampilan tab 4
- **Kartu `#c4`** (6), delta vs rentang yang berakhir di minggu sebelumnya; sparkline rata-rata bergulir 4 minggu:
  Insiden diinvestigasi (netral) · Teregistrasi BeInvestigasi (naik baik) · Tindakan administratif (turun baik) · Root cause di Layer 3 (turun baik) · LPI belum disetujui (turun baik) · Median lead time LPI (turun baik; sub-teks target & completion).
- **Grafik `#iv-wk`**: per minggu dalam rentang, batang HIPO (merah, bawah) + Non-HIPO (biru, atas), garis rata-rata bergulir 4 minggu (oranye `--k4`); label minggu dijarangkan dan minggu terakhir selalu diberi label tebal; klik batang → pop-up minggu.
- **Brief analysis**: 4–6 butir otomatis (site terbanyak, HIPO tertinggi di site ≥3 insiden, tiga mekanisme teratas, arah tren 4 minggu, rentang % administratif antar site, lead time vs target).
- **Bagian lipat** (judul + chip ringkas):
  1. **Profil site** — tabel per site (urut `IVSITE`, lalu site lain): insiden (bar), % HIPO, strip tren mingguan, lead time LPI vs target (hijau ≤1,5×target, oranye, merah ≥2×target), LPI open (badge merah), % administratif (site dengan ≥5 tindakan).
  2. **Pola eksposur** — heatmap jam × hari (Senin–Minggu, dari BeInvestigasi), aktivitas saat insiden (hbar), mekanisme × site (titik berukuran), profil pelaku (operator, masa kerja ≤2 th, hari kerja pertama, sebaran hari kerja).
  3. **Analisa & pengendalian** — hirarki pengendalian (corong APD→Eliminasi→Substitusi→Rekayasa→Administrasi), layer root cause per mekanisme (tabel heat), status tindakan (stacked), aging tindakan open, kedalaman analisa (% menyentuh L1–2, semua & HIPO).
  4. **Temuan sistemik** — matriks mekanisme × layer/klasifikasi + **peta sistemik 3 mekanisme berulang** dengan rekomendasi teks `IVREK` (Amblas/Rebah: standar & inspeksi disposal/jalan; Tabrakan: rekayasa simpang, portal, verifikasi DMS/CCTV; Kebakaran/Asap: PM check berbasis risiko kebakaran & audit PM mitra).
  5. **Kalibrasi** — 19 metrik `ivSum` vs angka acuan PDF YTD W49 (`IVACUAN`): insiden 121, HIPO 43%, 2,5/minggu, teregistrasi 119, registrasi 98%, tindakan 1.504, administratif 74,1%, rekayasa 20,1%, root cause 302, RC L3 67%, L1–2 43%, L1–2 HIPO 41%, completion 90,8%, lewat target 295, LPI open 11, operator 75%, masa kerja ≤2 th 52%, hari kerja pertama 27%, 3 mekanisme teratas 71%. Selisih ≤3% ditandai cocok.

### 14.7 Interaksi dan pop-up (`#ivm`)
- Elemen ber-atribut `data-iv="dim¦nilai¦dim2¦nilai2"` membuka pop-up. Dimensi: `semua, kategori, mekanisme, site, aktivitas, perusahaan, hipo, minggu, heat (jam×hari), mek_site, hirarki, status, aging, hari_kerja, klasifikasi, layer, lpi_open, rc_l3, rc_l12, masa2, operator, lewat_target, hari_ke`.
- Isi pop-up berurutan:
  1. **Gap terhadap target & rata-rata** — 10 indikator (`ivGap`): registrasi (target 100%), median lead time (target `S.ivT`), LPI open (target 0), tindakan selesai (100%), tindakan lewat target (0%), lalu pembanding rata-rata rentang: % HIPO, % administratif, % E+S+R, % RC berhenti di L3, % menyentuh L1–2. Status: Belum capai target / Sesuai / Melampaui, atau Lebih buruk / Sama / Lebih baik dari rata-rata (toleransi 0,05 untuk target, 1 poin untuk rata-rata). Klik baris → daftar insiden penyumbang.
  2. **Tren mingguan** subset (satuan insiden/tindakan/root cause/pelaku sesuai dimensi).
  3. **Sebaran** subset per dimensi lain — klik untuk mempersempit (`data-n2`).
  4. **Daftar insiden** (tanggal, site, perusahaan, HIPO, mekanisme, nomor, status LPI, lead time) — klik baris →
  5. **Detail insiden**: identitas & cara pencocokan, flash report Sheet, profil pelaku, gap insiden ini (8 indikator), kronologi & fakta BeInvestigasi, temuan layer & root cause (ROOT CAUSE di atas), tindakan perbaikan + hirarki + status + target/aktual + PIC + tautan evidence.
- Tutup: tombol ×, klik latar, tombol Escape. Scroll halaman dikunci saat terbuka.

### 14.8 Privasi
- Detail insiden menampilkan kronologi, fakta, jabatan & perusahaan PIC tindakan. **Nama pelaku tidak ditarik.** Artifact tetap privat.

---

## 15. Riwayat perubahan v5.1 → v6.1

| Versi | Tanggal | Perubahan |
|---|---|---|
| v5.1 | 7 Des 2026 | W49; 3 tab; aturan BeARC lama (`dihitung performa = 1`, target weekly + harian penuh) |
| v6 | 13 Des 2026 15:09 | Refresh W50 (sementara: validasi TBC 36% kosong, BeWELL s.d. 10 Des, roster sebagian); aturan BeARC v6 (L1 RT/PE dibuang, RFID < 3 hari dibuang, roster & hari kerja valid, penyebut nsap/ntbc/nrp); **tab 4 Evaluasi investigasi**; 3 parameter investigasi di panel fokus; `TOT` otomatis; `WPROV` |
| v6.1 | 13 Des 2026 23:05 | Tarik ulang W50 penuh (TBC kosong 24%, BeWELL s.d. 13 Des, BeInvestigasi 22:12): banned W50 563 → 215, PVT W50 lengkap; tanda "sementara" hanya untuk roster; label minggu `(roster sebagian)`; SQL jendela W46–W50, `23_kritis.sql` jadi satu query + `kritis_split.py` |

---

## Lampiran A — Konstanta dan pemetaan

```js
const MC  = ['BUMA','FAD','MTN','KDC','MTL','PAMA','BAR'];
const PT  = {'PT Bukit Makmur Mandiri Utama':'BUMA','PT Fajar Anugerah Dinamika':'FAD','PT Madhani Talatah Nusantara':'MTN',
             'PT Kaltim Diamond Coal':'KDC','PT Mutiara Tanjung Lestari':'MTL','PT Pamapersada Nusantara':'PAMA',
             'PT Bumi Artlantis Raya':'BAR','PT Berau Coal':'BC','PT Berau Coal Energy':'BC',
             'PT Primac Perkasa Indonesia':'BC','PT Unggul Jaya Berkah':'BC'};
const SITES = ['BMO 1','BMO 2','BMO 3','GMO','LMO','SMO','MARINE','EKSPLORASI','HO'];
const WK = [41,42,43,44,45,46,47,48,49,50], WB = [47,48,49,50], WN = [46,47,48,49,50], WLAST = 50, WPROV = 50;
const TOT = (()=>{const o={ALL:0};T.cov2.filter(r=>r.wk===WLAST&&r.lv==='SITE').forEach(r=>{o[r.site]=r.tot;o.ALL+=r.tot});return o})();
// = {ALL:1274,'BMO 1':196,'BMO 2':218,'BMO 3':28,EKSPLORASI:30,GMO:158,HO:24,LMO:295,MARINE:143,SMO:182}
// Tab 4 (inv.js)
const IVM = ['Amblas / Rebah','Tabrakan','Kebakaran / Asap','Kegagalan Komponen','Lentingan / Kaca','Cedera Pekerja','Kontak Kabel'];
const IVSITE = ['GMO','BMO 2','BMO 1','LMO','SMO','BMO 3','MARINE','HO'];
S.ivR = 'ytd'; S.ivT = 14;
const LORD = ['Layer 1','Layer 2','Layer 3','Layer 4','Safety Foreman','Safety Supervisor','Safety Superintendent','Safety Layer 3','Safety Evaluator OHIH'];  // urutan tampilan layer
const grpL   = l => / BC$/.test(l) ? 'BC' : /Minecont/.test(l) ? 'Minecont' : 'Subkon';
const shortL = l => l.replace(/ (BC|Minecont|Subkon)$/,'');
const FN = {'PVT':'PVT (tes kewaspadaan)','Log makanan':'Nutrisi (log makanan)','Workout':'Olahraga (workout)',
            'Skor kesehatan':'Skor kesehatan harian','Buka aplikasi':'Login aplikasi'};
// Alias departemen (pohon vendor BC)
const ALIAS = {'GURIMBANG MINE OPERATION':'GURIMBANG MINE OPERATION DEPARTEMENT',
  'PROD QUALITY & DELIVERY CONTROL DEPARTMENT':'PRODUCT QUALITY & DELIVERY CONTROL DEPARTMENT',
  'SURVEY & GEOSPATIAL INFO. DEPARTMENT':'SURVEY & GEOSPATIAL INFORMATION DEPARTMENT',
  'SHIPPING DEPT':'SHIPPING DEPARTMENT','BMO1 DEPARTMENT':'BINUNGAN MINE OPERATION AREA 1 DEPARTEMENT'};
```

Layer yang ada di data: `Layer 1–4` × `BC / Minecont / Subkon`, `Safety Foreman` / `Safety Supervisor` × `BC / Minecont / Subkon`, `Safety Layer 3 Subkon`, `Safety Evaluator OHIH BC`.

Status BeARC daily yang dihitung bekerja: semua `status roster = 'HARI KERJA'` kecuali `status kehadiran = 'OFF - TIDAK ADA RFID'` (termasuk `HADIR – SAP TANPA RFID`, `BELUM CHECK OUT`, `HARI KERJA – TIDAK CHECK IN`).

Kode roster OFF: `OFF, CUTI, CT, TRAINING, SAKIT, IZIN, DINAS, RISK, O, C, LN, OFF/CUTI, OFFSITE, S, I, T, CB`.

---

## Lampiran B — Kamus kolom per dataset

| Dataset | Kolom |
|---|---|
| `kual3` | wk, site, kel, n (SAP), pel (pelapor), n_p (SAP oleh pengawas), pel_p (pengawas), hz, tv, gr, nhi, ixt, ixl, mttd, nrep, bsp, det_act |
| `bearc` | wk, site, g, layer, n, ban, hari (hari kerja valid), sap, tsap, nsap, oksap, tbc, ttbc, ntbc, oktbc, rt, trt, pe, tpe, nrp, okrp |
| `banned3` | sid, nama, pt, site, layer, bm, dept, wb [minggu], tipe [tipe per minggu] |
| `ric2` | tgl, sh, nm (terjadwal), st, aktual, hz, ins, obs, coach, tv, gr, bsp, akr, det, rt, pe, sites [] |
| `ricdet` | tgl, sh, nm, jenis, waktu, site, ld, ket, tl, vt, vg, bs, url, des |
| `sapp` | wk, sid, l, nm, s, p, dp, n, hz, tv, gr, bsp, hs, hr, ho, sr |
| `top3` | wk, site, kel, ty (t/l), nm, n, tot, uq |
| `sebaran` | wk, site, g, n, ntbc, mttr, open, ksub, ixsub, top3, klok, ixlok |
| `mttdg` | wk, site, g, mttd, nrep, n |
| `cov2` | wk, lv, site, mc, tot, tak, s, ns, any_, ak_lap, sap, sap_s |
| `covgap` | site, idd, lok, det, pic, ak, stt, wks [], last |
| `vendor2` | wk, site, pg, dept, saf, pic, n |
| `relasi2` | site, pg, dept, child, onsite |
| `oak` | wk, site, pg, picmc, akt, sub, nccv, stop, adats |
| `oaksub` | wk, site, grp, saf, subakt, n, stop |
| `oakstop` | tgl, wk, site, ld, akt, sub, stp, pel, pt, pic, items [] |
| `util` | wk, site, g, orang, k_orang, users, k_users |
| `fitur` | wk, site, g, f, orang, k_orang, users, k_users, hari_pakai, hon_users |
| `pvt` | wk, site, g, orang, hari, hari_tes, orang_ikut, k_orang, k_hari, k_hari_tes, k_ikut |
| `pvtq` | wk, userhari, users, lulus1, ulang, n2, n3, lulus_ulang, tetap_gagal, ulang_lulus, tes, gagal, g_lapses, g_rt, g_fs, g_multi, layak, waspada, tidak_layak, mem_gagal |
| `pvtp2` | sid, nama, pt, hari, gagal1, tetap, ulang, ul_lulus, tes, fl, fr, ff, nf, jam_gagal, jam_lulus, gw [5 = W46..W50], uw [5] |
| `tidur` | b, hari, gagal |
| `kritis` | columns [item, semua, ons], rows, meta {n_mcu, n_ons, n_kritis, n_kritis_ons, inti, inti_ons} |
| `kritdet2` | sid, pt, site, jab, hon, hp, hpvt, it [indeks]; + items [daftar nama item] |
| `roster` | wk, kind (BC/MC), sheet, site, g, sid, nama, hk, hs, hp, tp, tt, td, sap |
| `roster_raw` | kind, sheet, sid, nama, site, g, tgl, kr, work, lok, det, idd, ver |
| `roster_sap` | sid, tgl, lk, dl, c |
| `inv` | n, tgl, jam, hari_ke (1=Senin), site, perusahaan, kategori, status_lpi, tgl_disetujui, lead_time_hari, diambil_pada, sinkron_bi, lokasi, detil_lokasi, pja_bc, kronologi, fakta, potensi |
| `rc` | n, layer (0–5), status_layer, klasifikasi, jml |
| `pk` | n, jabatan, hari_kerja, masa_kerja_hari |
| `tpd` | n, layer, tindakan (≤300), hirarki, status, target, aktual, perusahaan_pic, jabatan_pic, evidence, aging |
| `_sheet` | array baris Sheet (baris 0 = header) |
| `inv_ins` | id, tgl, tahun, minggu (Week New Sheet), site, perusahaan (singkatan), kategori, hipo (HIPO/Non-HIPO), jenis_hipo, aktivitas, mekanisme, kronologi (≤700), no (No_Kecelakaan atau null), cara (tahap pencocokan), status_lpi, lead, jam, hari_ke |
| `inv_det` | n, lokasi (`lokasi · detil`), pja_bc, kronologi, fakta, potensi |
| `inv_rc`, `inv_pk`, `inv_tp` | = `rc`, `pk`, `tpd` difilter ke insiden tercocokkan |
| `inv_info` | {diambil_pada, sinkron_bi, sheet_terakhir, baris_sheet, inv_total} |

Format semua file: `{"columns": [...], "rows": [[...], ...]}` (kecuali `kritis` dengan `meta`, `kritdet2` dengan `items`, `roster_sids` = array SID, `_sheet` = array baris, `inv_info` = objek).

---

## Lampiran C — Seluruh query SQL

Semua query memakai minggu lengkap (`< toStartOfWeek(today())`). Tanggal awal di snapshot v6.1: `2025-12-28` = W01 (riwayat MTTD), `2026-10-04` = W41 (tren 10 minggu), `2026-11-01` = W45 (`sapp`, pembanding), `2026-11-08` = W46 (jendela 5 minggu), `2026-11-15` (TBC harian BeARC). Saat menjalankan lewat MCP, bungkus dengan `SELECT *, if(rowNumberInAllBlocks()=0, repeat('x',150000), '') pad FROM ( ... )` (Bagian 10.2).


### 01_kual3.sql

```sql
-- Dataset kual3 : kualitas laporan per minggu × site (ALL + 9 site + Lainnya) × kelompok (SOD BC / Safety Mitra / BC Non-safety / Mitra Non-safety)
WITH
lay AS (SELECT `sid pelapor all karyawan` lsid, argMax(`layer pengawasan`, `minggu ke`) l FROM obds.ch_banned_layer_weekly GROUP BY lsid),
act AS (SELECT toString(id_detil_lokasi) idd FROM obds.bep_vw_site_lokasi_detil_lokasi GROUP BY idd HAVING any(status_lokasi)='1' AND any(status_detil_lokasi)='1'),
loc AS (SELECT DISTINCT Site site, trim(Id_Detil_Lokasi) idd FROM obds.ALL_SITE WHERE Status_Detail_Lokasi IN ('Aktif','New') AND trim(Id_Detil_Lokasi) IN (SELECT idd FROM act)),
hist AS (SELECT task, min(`date submit`) ds, any(concat(ifNull(lokasi,''),'|',ifNull(`detail lokasi`,''),'|',ifNull(ketidaksesuaian,''),'|',ifNull(subketidaksesuaian,''))) k, any(ifNull(status,'')) st
  FROM obds.ch_rfid_sap_cuti_all_site WHERE jenis_data IN ('HAZARD','INSPEKSI') AND `date time` >= toDateTime('2025-12-28') AND `date time` < toStartOfWeek(today()) GROUP BY task HAVING st!='BUKAN TEMUAN'),
gap AS (SELECT task, if(prev > toDateTime64('1971-01-01',3), dateDiff('second', prev, ds)/86400, NULL) g
  FROM (SELECT task, ds, lagInFrame(ds) OVER (PARTITION BY k ORDER BY ds ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW) prev FROM hist)),
t AS (SELECT task, any(jenis_data) j, any(kode_sid_pelapor) sid, any(`perusahaan pelapor`) pt, any(ifNull(`site sap`,'')) site0, min(`date time`) dt,
   any(ifNull(status,'')) st, any(trim(ifNull(`val tbc`,''))) vt, any(trim(ifNull(`val gr`,''))) vg, any(ifNull(`blindspot tbc`,'')) bs,
   toString(any(`id detail lokasi`)) idd, any(concat(ifNull(ketidaksesuaian,''),'|',ifNull(subketidaksesuaian,''))) kt, any(concat(ifNull(lokasi,''),'|',ifNull(`detail lokasi`,''))) kl
  FROM obds.ch_rfid_sap_cuti_all_site
  WHERE jenis_data IN ('COACHING','HAZARD','INSPEKSI','OBSERVASI','OBSERVASI AREA KRITIS') AND `date time` >= toDateTime('2026-10-04') AND `date time` < toStartOfWeek(today())
  GROUP BY task HAVING st!='BUKAN TEMUAN'),
b AS (SELECT intDiv(dateDiff('day', toDate('2025-12-28'), toDate(t.dt)),7)+1 wk,
   if(t.site0 IN ('BMO 1','BMO 2','BMO 3','GMO','LMO','SMO','MARINE','EKSPLORASI','HO'), t.site0, 'Lainnya') site,
   multiIf(ifNull(lay.l,'') ILIKE 'Safety%BC','SOD BC', ifNull(lay.l,'') ILIKE 'Safety%','Safety Mitra',
           t.pt IN ('PT Berau Coal','PT Berau Coal Energy','PT Primac Perkasa Indonesia','PT Unggul Jaya Berkah'),'BC Non-safety','Mitra Non-safety') kel,
   t.task task, t.sid sid, ifNull(lay.l,'')!='' isp, t.j j, t.j IN ('HAZARD','INSPEKSI') hi, t.vt vt, t.vg vg, t.bs bs, t.idd idd, t.kt kt, t.kl kl,
   (t.site0, t.idd) IN (SELECT site, idd FROM loc) act, t.site0 s0, gap.g g
  FROM t LEFT JOIN lay ON lay.lsid=t.sid LEFT JOIN gap ON gap.task=t.task),
u AS (SELECT * FROM b UNION ALL SELECT * REPLACE ('ALL' AS site) FROM b),
ent AS (SELECT wk, site, kel, ty, if(count()>1, -100*sum(c/tot*log(c/tot))/log(count()), 0) ix FROM
  (SELECT wk, site, kel, 't' ty, kt k, count() c, sum(count()) OVER (PARTITION BY wk, site, kel) tot FROM u WHERE hi GROUP BY wk, site, kel, k
   UNION ALL SELECT wk, site, kel, 'l', kl, count(), sum(count()) OVER (PARTITION BY wk, site, kel) FROM u WHERE hi GROUP BY wk, site, kel, kl)
  GROUP BY wk, site, kel, ty),
agg AS (SELECT wk, site, kel, count() n, uniqExact(sid) pel, countIf(isp) n_p, uniqExactIf(sid, isp) pel_p,
   countIf(j='HAZARD') hz, countIf(j='HAZARD' AND vt='Valid') tv, countIf(j='HAZARD' AND vg IN ('Potentially','Valid')) gr, countIf(hi) nhi,
   round(avgIf(g, hi AND g IS NOT NULL),1) mttd, countIf(hi AND g IS NOT NULL) nrep, countIf(bs='Valid Blindspot') bsp, uniqExactIf((s0, idd), act) det_act
  FROM u GROUP BY wk, site, kel)
SELECT a.wk wk, a.site site, a.kel kel, n, pel, n_p, pel_p, hz, tv, gr, nhi, round(et.ix,1) ixt, round(el.ix,1) ixl, mttd, nrep, bsp, det_act
FROM agg a
LEFT JOIN ent et ON et.wk=a.wk AND et.site=a.site AND et.kel=a.kel AND et.ty='t'
LEFT JOIN ent el ON el.wk=a.wk AND el.site=a.site AND el.kel=a.kel AND el.ty='l'
ORDER BY wk, site, kel
```

### 02_bearc.sql

```sql
-- Dataset bearc (v6) : rekap BeARC per minggu × site dedicated × grup perusahaan × layer — ATURAN BARU
--  * hanya pengawas dengan status roster mingguan 'ADA ROSTER'
--  * hari kerja valid (harian) = status roster 'HARI KERJA' & status kehadiran != 'OFF - TIDAK ADA RFID'
--    (SAP tanpa RFID, belum check out, tidak check in TETAP dihitung)
--  * realisasi SAP (OBS/OAK+INS+HZR+coach) & RT/PE dari tabel harian pada hari valid; TBC = laporan val tbc Valid (semua jenis SAP) pada hari valid
--  * target harian dijumlah pada hari valid; target weekly (coach, TBC, RT, PE) berlaku penuh bila RFID >= 3 hari
--  * banned = komponen status banned weekly, RT & PE dibuang untuk Layer 1, dan hanya bila RFID >= 3 hari
WITH dv AS (SELECT `sid pelapor all karyawan` dsid, toDate(`tanggal kerja`) d, intDiv(dateDiff('day', toDate('2025-12-28'), d),7)+1 dwk,
   `target obs oak`+`target ins`+`target hzr` td, `n obs oak`+`n ins`+`n hzr`+`n coach` nd, `n real time` nrt, `n post event` npe
  FROM obds.ch_banned_layer_daily WHERE `status roster`='HARI KERJA' AND ifNull(`status kehadiran`,'')!='OFF - TIDAK ADA RFID' AND `tanggal kerja` < toStartOfWeek(today())),
tb AS (SELECT sid, d, count() c FROM (SELECT task, any(kode_sid_pelapor) sid, toDate(min(`date time`)) d, any(trim(ifNull(`val tbc`,''))) vt, any(ifNull(status,'')) st
   FROM obds.ch_rfid_sap_cuti_all_site WHERE jenis_data IN ('HAZARD','INSPEKSI','OBSERVASI','OBSERVASI AREA KRITIS','COACHING') AND `date time`>=toDateTime('2026-11-15') AND `date time`<toStartOfWeek(today()) GROUP BY task HAVING st!='BUKAN TEMUAN' AND vt='Valid') GROUP BY sid, d),
dd AS (SELECT dsid, dwk, count() hv, sum(td) tdv, sum(nd) ndv, sum(nrt) rtv, sum(npe) pev, sum(ifNull(tb.c,0)) tbcv FROM dv LEFT JOIN tb ON tb.sid=dv.dsid AND tb.d=dv.d GROUP BY dsid, dwk),
w AS (SELECT `minggu ke` x_wk, `sid pelapor all karyawan` x_sid, ifNull(`site dedicated pelapor all karyawan`,'') x_site,
   multiIf(`perusahaan pelapor all karyawan` IN ('PT Berau Coal','PT Berau Coal Energy','PT Primac Perkasa Indonesia','PT Unggul Jaya Berkah'),'BC',
     transform(`perusahaan pelapor all karyawan`,['PT Bukit Makmur Mandiri Utama','PT Fajar Anugerah Dinamika','PT Madhani Talatah Nusantara','PT Kaltim Diamond Coal','PT Mutiara Tanjung Lestari','PT Pamapersada Nusantara','PT Bumi Artlantis Raya'],['BUMA','FAD','MTN','KDC','MTL','PAMA','BAR'],'Subkon')) x_g,
   replaceOne(`layer pengawasan`,'Safety Superintendent','Layer 4') x_layer, `layer pengawasan` ILIKE 'Layer 1%' l1, `n hari onsite`>=3 on3,
   arrayFilter(x -> x!='' AND NOT (l1 AND x IN ('REAL TIME','POST EVENT')), splitByString(' & ', replaceOne(if(is_banned=1, `status banned`, ''),'BANNED ',''))) comp,
   `target coach` tco, `target tbc` ttb, if(l1,0,`target real time`) trt0, if(l1,0,`target post event`) tpe0
  FROM obds.ch_banned_layer_weekly WHERE `status roster`='ADA ROSTER' AND `minggu ke` < intDiv(dateDiff('day', toDate('2025-12-28'), toStartOfWeek(today())),7)+1),
j AS (SELECT w.*, dd.hv hv, dd.tdv + if(on3, tco, 0) x_tsap, dd.ndv x_sap, dd.tbcv x_tbc, if(on3, ttb, 0) x_ttbc, dd.rtv x_rt, if(on3, trt0, 0) x_trt, dd.pev x_pe, if(on3, tpe0, 0) x_tpe,
   on3 AND length(comp)>0 x_ban FROM w JOIN dd ON dd.dsid=w.x_sid AND dd.dwk=w.x_wk)
SELECT x_wk wk, x_site site, x_g g, x_layer layer, count() n, sum(x_ban) ban, sum(hv) hari, sum(x_sap) sap, sum(x_tsap) tsap, countIf(x_tsap>0) nsap, countIf(x_tsap>0 AND x_sap>=x_tsap) oksap,
 sum(x_tbc) tbc, sum(x_ttbc) ttbc, countIf(x_ttbc>0) ntbc, countIf(x_ttbc>0 AND x_tbc>=x_ttbc) oktbc, sum(x_rt) rt, sum(x_trt) trt, sum(x_pe) pe, sum(x_tpe) tpe,
 countIf(x_trt+x_tpe>0) nrp, countIf(x_trt+x_tpe>0 AND x_rt>=x_trt AND x_pe>=x_tpe) okrp
FROM j GROUP BY wk, site, g, layer ORDER BY wk, site, g, layer
```

### 03_banned.sql

```sql
-- Dataset banned (banned3.json, v6) : SID yang pernah banned dengan aturan baru (roster, RFID>=3, RT/PE dibuang untuk L1)
WITH w AS (SELECT `minggu ke` wk, `sid pelapor all karyawan` sid, `pelapor all karyawan` nm, `perusahaan pelapor all karyawan` pt, ifNull(`site dedicated pelapor all karyawan`,'') st,
   replaceOne(`layer pengawasan`,'Safety Superintendent','Layer 4') ly, `bc mk` bm, `departement pelapor all karyawan` dp, `layer pengawasan` ILIKE 'Layer 1%' l1,
   arrayFilter(x -> x!='' AND NOT (l1 AND x IN ('REAL TIME','POST EVENT')), splitByString(' & ', replaceOne(if(is_banned=1, `status banned`, ''),'BANNED ',''))) comp
  FROM obds.ch_banned_layer_weekly
  WHERE `status roster`='ADA ROSTER' AND `n hari onsite`>=3 AND `minggu ke` < intDiv(dateDiff('day', toDate('2025-12-28'), toStartOfWeek(today())),7)+1
    AND ifNull(`departement pelapor all karyawan`,'') NOT IN ('HEALTH & SAFETY PERFORMANCE ASSSURANCE','SDCER') AND `sid pelapor all karyawan` != 'CADRF'
    AND `sid pelapor all karyawan` IN (SELECT DISTINCT `sid pelapor all karyawan` FROM obds.ch_banned_layer_daily WHERE `status roster`='HARI KERJA' AND ifNull(`status kehadiran`,'')!='OFF - TIDAK ADA RFID'))
SELECT sid, any(nm) nama, any(pt) pt, any(st) site, argMax(ly, wk) layer, any(bm) bm, any(dp) dept,
  arraySort(groupArrayIf(wk, length(comp)>0)) wb, arrayMap(x -> x.2, arraySort(x -> x.1, groupArrayIf((wk, arrayStringConcat(comp,' & ')), length(comp)>0))) tipe
FROM w GROUP BY sid HAVING length(wb)>0
```

### 04_ric2.sql

```sql
-- Dataset ric2 : 1 baris per jadwal shift RIC HO (Control Room) + rekap SAP petugas aktual di tanggal itu
WITH p AS (SELECT id, toDate(date) tgl, shift_code sh, personnel_source_key psid, personnel_name_snapshot nm
   FROM app_mixer_besentry.control_room_schedule_plans FINAL
   WHERE site_code='HO' AND toDate(date) >= toDate('2026-11-08') AND toDate(date) < toStartOfWeek(today())),
a AS (SELECT schedule_plan_id pid, argMax(status, updated_at) st, argMax(personnel_source_key, updated_at) asid, argMax(personnel_name_snapshot, updated_at) anm
   FROM app_mixer_besentry.control_room_attendances FINAL WHERE site_code='HO' GROUP BY pid),
s AS (SELECT task, any(kode_sid_pelapor) ssid, toDate(min(`date time`)) d, any(jenis_data) j, any(ifNull(status,'')) st2,
     any(trim(ifNull(`val tbc`,''))) vt, any(trim(ifNull(`val gr`,''))) vg, any(ifNull(`blindspot tbc`,'')) bs, any(ifNull(`area kritis`,'')) ak,
     any(`id detail lokasi`) idd, any(ifNull(`tools pengawasan`,'')) tl, any(ifNull(`site sap`,'')) site
   FROM obds.ch_rfid_sap_cuti_all_site
   WHERE jenis_data IN ('COACHING','HAZARD','INSPEKSI','OBSERVASI','OBSERVASI AREA KRITIS') AND `date time` >= toDateTime('2026-11-08')
   GROUP BY task HAVING st2 != 'BUKAN TEMUAN'),
x AS (SELECT p.id id, p.tgl tgl, p.sh sh, p.nm nm, ifNull(a.st,'') st,
     if(ifNull(a.st,'') LIKE 'hadir%', ifNull(a.anm,''), '') aktual, if(ifNull(a.st,'') LIKE 'hadir%', ifNull(a.asid,''), '') xs
   FROM p LEFT JOIN a ON a.pid=p.id)
SELECT x.tgl tgl, x.sh sh, x.nm nm, x.st st, x.aktual aktual,
  countIf(s.j='HAZARD') hz, countIf(s.j='INSPEKSI') ins, countIf(s.j IN ('OBSERVASI','OBSERVASI AREA KRITIS')) obs, countIf(s.j='COACHING') coach,
  countIf(s.j='HAZARD' AND s.vt='Valid') tv, countIf(s.j='HAZARD' AND s.vg IN ('Potentially','Valid')) gr, countIf(s.bs='Valid Blindspot') bsp,
  countIf(s.ak!='') akr, uniqExactIf(s.idd, s.task!='') det, countIf(s.tl ILIKE 'Real Time%') rt, countIf(s.tl ILIKE 'Post Event%') pe,
  groupUniqArrayIf(s.site, s.site!='') sites
FROM x LEFT JOIN s ON s.ssid=x.xs AND s.d=x.tgl AND x.xs!=''
GROUP BY x.id, tgl, sh, nm, st, aktual ORDER BY tgl, sh
```

### 05_ricdet.sql

```sql
-- Dataset ricdet : detail setiap laporan SAP petugas RIC HO pada tanggal & shift jaganya
WITH p AS (SELECT id, toDate(date) tgl, shift_code sh FROM app_mixer_besentry.control_room_schedule_plans FINAL
   WHERE site_code='HO' AND toDate(date) >= toDate('2026-11-08') AND toDate(date) < toStartOfWeek(today())),
a AS (SELECT schedule_plan_id pid, argMax(status, updated_at) st, argMax(personnel_source_key, updated_at) asid, argMax(personnel_name_snapshot, updated_at) anm
   FROM app_mixer_besentry.control_room_attendances FINAL WHERE site_code='HO' GROUP BY pid),
x AS (SELECT p.tgl tgl, p.sh sh, a.asid xs, a.anm nm FROM p JOIN a ON a.pid=p.id WHERE a.st LIKE 'hadir%'),
s AS (SELECT task, any(kode_sid_pelapor) ssid, min(`date time`) waktu, any(jenis_data) jenis, any(ifNull(status,'')) st2, any(ifNull(`site sap`,'')) site,
     any(concat(ifNull(lokasi,''),' | ',ifNull(`detail lokasi`,''))) ld, any(concat(ifNull(ketidaksesuaian,''),' · ',ifNull(subketidaksesuaian,''))) ket,
     any(ifNull(`tools pengawasan`,'')) tl, any(trim(ifNull(`val tbc`,''))) vt, any(trim(ifNull(`val gr`,''))) vg, any(ifNull(`blindspot tbc`,'')) bs,
     any(ifNull(`url foto`,'')) url, any(ifNull(deskripsi,'')) des
   FROM obds.ch_rfid_sap_cuti_all_site
   WHERE jenis_data IN ('COACHING','HAZARD','INSPEKSI','OBSERVASI','OBSERVASI AREA KRITIS') AND `date time` >= toDateTime('2026-11-08')
   GROUP BY task HAVING st2 != 'BUKAN TEMUAN')
SELECT x.tgl tgl, x.sh sh, x.nm nm, s.jenis jenis, toString(s.waktu) waktu, s.site site, s.ld ld, s.ket ket, s.tl tl, s.vt vt, s.vg vg, s.bs bs, s.url url, left(s.des, 300) des
FROM x JOIN s ON s.ssid=x.xs AND toDate(s.waktu)=x.tgl
ORDER BY tgl, sh, waktu
```

### 06_sapp.sql

```sql
-- Dataset sapp : per pengawas safety (layer ILIKE 'Safety%') × minggu — SAP, kualitas, hari lapor, hari RFID, hari off/cuti
-- Rentang: W44 s.d. minggu lengkap terakhir (W44 dipakai sebagai pembanding W45)
WITH lay AS (SELECT `sid pelapor all karyawan` lsid, argMax(`layer pengawasan`, `minggu ke`) l FROM obds.ch_banned_layer_weekly GROUP BY lsid HAVING l ILIKE 'Safety%'),
r AS (SELECT kode_sid_pelapor sid, jenis_data j, task, toDate(`date time`) d, ifNull(status,'') st, `site sap` site, `site RFID` srf, `perusahaan pelapor` pt,
     `departemen pelapor` dep, pelapor nm, ifNull(`val tbc`,'') vt, ifNull(`val gr`,'') vg, ifNull(`blindspot tbc`,'') bs
   FROM obds.ch_rfid_sap_cuti_all_site
   WHERE kode_sid_pelapor IN (SELECT lsid FROM lay) AND `date time` >= toDateTime('2026-11-01') AND `date time` < toStartOfWeek(today()))
SELECT intDiv(dateDiff('day', toDate('2025-12-28'), d),7)+1 wk, sid, any(lay.l) l,
  anyIf(nm, j NOT IN ('RFID','OFFSITE')) nm, topKIf(1)(site, j NOT IN ('RFID','OFFSITE'))[1] s,
  anyIf(pt, j NOT IN ('RFID','OFFSITE')) p, anyIf(dep, j NOT IN ('RFID','OFFSITE')) dp,
  uniqExactIf(task, j IN ('COACHING','HAZARD','INSPEKSI','OBSERVASI','OBSERVASI AREA KRITIS') AND st!='BUKAN TEMUAN') n,
  uniqExactIf(task, j='HAZARD' AND st!='BUKAN TEMUAN') hz,
  uniqExactIf(task, j='HAZARD' AND vt ILIKE 'valid%') tv,
  uniqExactIf(task, j='HAZARD' AND vg ILIKE 'valid%') gr,
  uniqExactIf(task, bs='Valid Blindspot') bsp,
  uniqExactIf(d, j IN ('COACHING','HAZARD','INSPEKSI','OBSERVASI','OBSERVASI AREA KRITIS')) hs,   -- hari ada laporan
  uniqExactIf(d, j='RFID') hr,                                                                     -- hari tap RFID
  uniqExactIf(d, j='OFFSITE') ho,                                                                  -- hari off/cuti (baris OFFSITE roster)
  topKIf(1)(srf, j='RFID')[1] sr
FROM r LEFT JOIN lay ON lay.lsid=r.sid
GROUP BY wk, sid ORDER BY wk, sid
```

### 07_top3.sql

```sql
-- Dataset top3 : 3 jenis temuan (ketidaksesuaian) & 3 lokasi–detail lokasi teratas per minggu × site × kelompok
WITH lay AS (SELECT `sid pelapor all karyawan` lsid, argMax(`layer pengawasan`, `minggu ke`) l FROM obds.ch_banned_layer_weekly GROUP BY lsid),
t AS (SELECT task, any(jenis_data) j, any(kode_sid_pelapor) sid, any(`perusahaan pelapor`) pt, any(ifNull(`site sap`,'')) site, min(`date time`) dt,
     any(ifNull(status,'')) st, any(ifNull(ketidaksesuaian,'')) ket, any(concat(ifNull(lokasi,''),' | ',ifNull(`detail lokasi`,''))) lk
   FROM obds.ch_rfid_sap_cuti_all_site
   WHERE jenis_data IN ('COACHING','HAZARD','INSPEKSI','OBSERVASI','OBSERVASI AREA KRITIS') AND `date time` >= toDateTime('2026-11-08') AND `date time` < toStartOfWeek(today())
   GROUP BY task HAVING st != 'BUKAN TEMUAN'),
b AS (SELECT intDiv(dateDiff('day', toDate('2025-12-28'), toDate(t.dt)),7)+1 wk, t.site site,
     multiIf(ifNull(lay.l,'') ILIKE 'Safety%BC','SOD BC', ifNull(lay.l,'') ILIKE 'Safety%','Safety Mitra',
             t.pt IN ('PT Berau Coal','PT Berau Coal Energy','PT Primac Perkasa Indonesia','PT Unggul Jaya Berkah'),'BC Non-safety','Mitra Non-safety') kel,
     t.j j, t.ket ket, t.lk lk
   FROM t LEFT JOIN lay ON lay.lsid=t.sid),
u AS (SELECT * FROM b UNION ALL SELECT wk, 'ALL', kel, j, ket, lk FROM b),
x AS (SELECT wk, site, kel, 't' ty, ket nm, count() n FROM u WHERE j IN ('HAZARD','INSPEKSI') AND ket!='' GROUP BY wk, site, kel, ket
      UNION ALL SELECT wk, site, kel, 'l', lk, count() FROM u WHERE lk != ' | ' GROUP BY wk, site, kel, lk),
y AS (SELECT *, row_number() OVER (PARTITION BY wk, site, kel, ty ORDER BY n DESC) rk,
            sum(n) OVER (PARTITION BY wk, site, kel, ty) tot, count() OVER (PARTITION BY wk, site, kel, ty) uq FROM x)
SELECT wk, site, kel, ty, nm, n, tot, uq FROM y
WHERE rk <= 3 AND site IN ('ALL','BMO 1','BMO 2','BMO 3','GMO','LMO','SMO','MARINE','EKSPLORASI','HO')
ORDER BY wk, site, kel, ty, rk
```

### 08_sebaran.sql

```sql
-- Dataset sebaran : variasi temuan & lokasi per minggu × site × perusahaan (BC / 7 Minecont / Subkon); hazard + inspeksi
WITH t AS (SELECT task, any(jenis_data) j, any(`perusahaan pelapor`) pt, if(ifNull(any(`site sap`),'')='','-',any(`site sap`)) site,
     min(`date time`) dt, min(`date submit`) ds, any(tanggal_aktual_penyelesaian) tap, any(ifNull(status,'')) st, any(trim(ifNull(`val tbc`,''))) vt,
     any(ifNull(subketidaksesuaian,'')) sub, any(concat(ifNull(lokasi,''),' | ',ifNull(`detail lokasi`,''))) kl
   FROM obds.ch_rfid_sap_cuti_all_site
   WHERE jenis_data IN ('HAZARD','INSPEKSI') AND `date time` >= toDateTime('2026-10-04') AND `date time` < toStartOfWeek(today())
   GROUP BY task HAVING st != 'BUKAN TEMUAN'),
b AS (SELECT intDiv(dateDiff('day', toDate('2025-12-28'), toDate(dt)),7)+1 wk, site,
     multiIf(pt IN ('PT Berau Coal','PT Berau Coal Energy','PT Primac Perkasa Indonesia','PT Unggul Jaya Berkah'),'BC',
       transform(pt,['PT Bukit Makmur Mandiri Utama','PT Fajar Anugerah Dinamika','PT Madhani Talatah Nusantara','PT Kaltim Diamond Coal','PT Mutiara Tanjung Lestari','PT Pamapersada Nusantara','PT Bumi Artlantis Raya'],
                    ['BUMA','FAD','MTN','KDC','MTL','PAMA','BAR'],'Subkon')) g,
     vt, sub, kl, if(tap IS NOT NULL AND toDate(tap) >= toDate(ds), dateDiff('day', toDate(ds), toDate(tap)), NULL) ttr, tap IS NULL op
   FROM t),
cs AS (SELECT wk, site, g, sub, count() c FROM b GROUP BY wk, site, g, sub),
es AS (SELECT wk, site, g, count() ksub, if(count()>1, -100*sum(c/tt*log(c/tt))/log(count()), 0) ixsub,
          arraySum(arraySlice(arrayReverseSort(groupArray(c)),1,3))/any(tt) top3
       FROM (SELECT *, sum(c) OVER (PARTITION BY wk, site, g) tt FROM cs) GROUP BY wk, site, g),
cl AS (SELECT wk, site, g, kl, count() c FROM b GROUP BY wk, site, g, kl),
el AS (SELECT wk, site, g, count() klok, if(count()>1, -100*sum(c/tt*log(c/tt))/log(count()), 0) ixlok
       FROM (SELECT *, sum(c) OVER (PARTITION BY wk, site, g) tt FROM cl) GROUP BY wk, site, g),
a AS (SELECT wk, site, g, count() n, countIf(vt='Valid') ntbc, round(avgIf(ttr, ttr IS NOT NULL),2) mttr, countIf(op) open FROM b GROUP BY wk, site, g)
SELECT a.wk wk, a.site site, a.g g, n, ntbc, mttr, open, ksub, round(ixsub,1) ixsub, round(top3,3) top3, klok, round(ixlok,1) ixlok
FROM a JOIN es USING (wk, site, g) JOIN el USING (wk, site, g)
ORDER BY wk, site, g
```

### 09_mttdg.sql

```sql
-- Dataset mttdg : MTTD per minggu × site × perusahaan (BC / Minecont / Subkon)
WITH hist AS (SELECT task, min(`date submit`) ds, min(`date time`) dt, any(`perusahaan pelapor`) pt, if(ifNull(any(`site sap`),'')='','-',any(`site sap`)) site,
     any(concat(ifNull(lokasi,''),'|',ifNull(`detail lokasi`,''),'|',ifNull(ketidaksesuaian,''),'|',ifNull(subketidaksesuaian,''))) k, any(ifNull(status,'')) st
   FROM obds.ch_rfid_sap_cuti_all_site
   WHERE jenis_data IN ('HAZARD','INSPEKSI') AND `date time` >= toDateTime('2025-12-28') AND `date time` < toStartOfWeek(today())
   GROUP BY task HAVING st != 'BUKAN TEMUAN'),
g AS (SELECT *, lagInFrame(ds) OVER (PARTITION BY k ORDER BY ds ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW) prev FROM hist)
SELECT intDiv(dateDiff('day', toDate('2025-12-28'), toDate(dt)),7)+1 wk, site,
  multiIf(pt IN ('PT Berau Coal','PT Berau Coal Energy','PT Primac Perkasa Indonesia','PT Unggul Jaya Berkah'),'BC',
    transform(pt,['PT Bukit Makmur Mandiri Utama','PT Fajar Anugerah Dinamika','PT Madhani Talatah Nusantara','PT Kaltim Diamond Coal','PT Mutiara Tanjung Lestari','PT Pamapersada Nusantara','PT Bumi Artlantis Raya'],
                 ['BUMA','FAD','MTN','KDC','MTL','PAMA','BAR'],'Subkon')) grp,
  round(avgIf(dateDiff('second', prev, ds)/86400, prev > toDateTime64('1971-01-01',3)),1) mttd,
  countIf(prev > toDateTime64('1971-01-01',3)) nrep, count() n
FROM g WHERE dt >= toDateTime('2026-10-04')
GROUP BY wk, site, grp ORDER BY wk, site, grp
-- kolom grp disimpan dengan nama "g" di JSON
```

### 10_cov2.sql

```sql
-- Dataset cov2 : coverage detail lokasi aktif per minggu
--   lv='SITE' : semua detail lokasi aktif di site, dilaporkan oleh siapa pun (dipisah safety / non-safety)
--   lv='MC'   : detail lokasi MILIK Minecont (PIC_Detail_Lokasi memuat kode MC), hanya dilaporkan oleh pelapor MC itu sendiri
WITH lay AS (SELECT `sid pelapor all karyawan` lsid, argMax(`layer pengawasan`, `minggu ke`) l FROM obds.ch_banned_layer_weekly GROUP BY lsid),
act AS (SELECT toString(id_detil_lokasi) idd FROM obds.bep_vw_site_lokasi_detil_lokasi GROUP BY idd HAVING any(status_lokasi)='1' AND any(status_detil_lokasi)='1'),
loc AS (SELECT Site site, trim(Id_Detil_Lokasi) idd, max(ifNull(Area_Kritis,'')!='') ak, any(replaceAll(ifNull(PIC_Detail_Lokasi,''),' ','')) pic
   FROM obds.ALL_SITE WHERE Status_Detail_Lokasi IN ('Aktif','New') AND trim(Id_Detil_Lokasi) IN (SELECT idd FROM act) GROUP BY site, idd),
t AS (SELECT task, any(kode_sid_pelapor) sid, any(`perusahaan pelapor`) pt, any(ifNull(`site sap`,'')) site, min(`date time`) dt, any(ifNull(status,'')) st,
     toString(any(`id detail lokasi`)) idd
   FROM obds.ch_rfid_sap_cuti_all_site
   WHERE jenis_data IN ('COACHING','HAZARD','INSPEKSI','OBSERVASI','OBSERVASI AREA KRITIS') AND `date time` >= toDateTime('2026-11-08') AND `date time` < toStartOfWeek(today())
   GROUP BY task HAVING st != 'BUKAN TEMUAN'),
r AS (SELECT intDiv(dateDiff('day', toDate('2025-12-28'), toDate(t.dt)),7)+1 wk, t.site site, t.idd idd, ifNull(lay.l,'') ILIKE 'Safety%' saf,
     multiIf(t.pt IN ('PT Berau Coal','PT Berau Coal Energy','PT Primac Perkasa Indonesia','PT Unggul Jaya Berkah'),'BC',
       transform(t.pt,['PT Bukit Makmur Mandiri Utama','PT Fajar Anugerah Dinamika','PT Madhani Talatah Nusantara','PT Kaltim Diamond Coal','PT Mutiara Tanjung Lestari','PT Pamapersada Nusantara','PT Bumi Artlantis Raya'],
                    ['BUMA','FAD','MTN','KDC','MTL','PAMA','BAR'],'Subkon')) g
   FROM t LEFT JOIN lay ON lay.lsid=t.sid),
wks AS (SELECT DISTINCT wk FROM r),
ls AS (SELECT site, idd, wk, max(saf) s, max(NOT saf) ns, count() n FROM r GROUP BY site, idd, wk),
site_lv AS (SELECT w.wk wk, 'SITE' lv, l.site site, '' mc, count() tot, countIf(l.ak) tak, countIf(x.s=1) s, countIf(x.ns=1) ns, countIf(x.n>0) any_, countIf(l.ak AND x.n>0) ak_lap
   FROM loc l CROSS JOIN wks w LEFT JOIN ls x ON x.site=l.site AND x.idd=l.idd AND x.wk=w.wk GROUP BY wk, site),
sap_site AS (SELECT wk, site, count() sap, countIf(saf) sap_s FROM r GROUP BY wk, site),
own AS (SELECT site, idd, ak, arrayJoin(arrayFilter(x -> has(['BUMA','FAD','MTN','KDC','MTL','PAMA','BAR'], x), splitByChar(',', pic))) mc FROM loc),
lm AS (SELECT site, idd, wk, g, max(saf) s, max(NOT saf) ns, count() n FROM r WHERE g IN ('BUMA','FAD','MTN','KDC','MTL','PAMA','BAR') GROUP BY site, idd, wk, g),
mc_lv AS (SELECT w.wk wk, 'MC' lv, o.site site, o.mc mc, count() tot, countIf(o.ak) tak, countIf(x.s=1) s, countIf(x.ns=1) ns, countIf(x.n>0) any_, countIf(o.ak AND x.n>0) ak_lap
   FROM own o CROSS JOIN wks w LEFT JOIN lm x ON x.site=o.site AND x.idd=o.idd AND x.wk=w.wk AND x.g=o.mc GROUP BY wk, site, mc)
SELECT s.wk wk, s.lv lv, s.site site, s.mc mc, s.tot tot, s.tak tak, s.s s, s.ns ns, s.any_ any_, s.ak_lap ak_lap, ifNull(p.sap,0) sap, ifNull(p.sap_s,0) sap_s
FROM site_lv s LEFT JOIN sap_site p ON p.wk=s.wk AND p.site=s.site
UNION ALL
SELECT wk, lv, site, mc, tot, tak, s, ns, any_, ak_lap, 0, 0 FROM mc_lv
```

### 11_covgap.sql

```sql
-- Dataset covgap : detail lokasi aktif (Coverage Area + master BEATS) yang TIDAK dilaporkan di minimal satu minggu W46–W50
WITH act AS (SELECT toString(id_detil_lokasi) idd FROM obds.bep_vw_site_lokasi_detil_lokasi GROUP BY idd HAVING any(status_lokasi)='1' AND any(status_detil_lokasi)='1'),
loc AS (SELECT Site site, trim(Id_Detil_Lokasi) idd, any(Lokasi) lok, any(Detail_Lokasi) det, any(ifNull(PIC_Detail_Lokasi,'')) pic, any(ifNull(Area_Kritis,'')) ak, any(Status_Detail_Lokasi) stt
   FROM obds.ALL_SITE WHERE Status_Detail_Lokasi IN ('Aktif','New') AND trim(Id_Detil_Lokasi) IN (SELECT idd FROM act) GROUP BY site, idd),
t AS (SELECT task, any(ifNull(`site sap`,'')) site, toDate(min(`date time`)) d, any(ifNull(status,'')) st, toString(any(`id detail lokasi`)) idd
   FROM obds.ch_rfid_sap_cuti_all_site
   WHERE jenis_data IN ('COACHING','HAZARD','INSPEKSI','OBSERVASI','OBSERVASI AREA KRITIS') AND `date time` >= toDateTime('2026-10-04') AND `date time` < toStartOfWeek(today())
   GROUP BY task HAVING st != 'BUKAN TEMUAN'),
r AS (SELECT site, idd, groupUniqArrayIf(intDiv(dateDiff('day', toDate('2025-12-28'), d),7)+1, d >= toDate('2026-11-08')) wks, toString(max(d)) last FROM t GROUP BY site, idd)
SELECT l.site site, l.idd idd, l.lok lok, l.det det, l.pic pic, l.ak ak, l.stt stt, ifNull(r.wks, []) wks, ifNull(r.last, '') last
FROM loc l LEFT JOIN r ON r.site=l.site AND r.idd=l.idd
WHERE length(ifNull(r.wks, [])) < 5          -- 5 = jumlah minggu W46–W50; sesuaikan bila rentang minggu berubah
ORDER BY site, last
```

### 12_vendor2.sql

```sql
-- Dataset vendor2 : laporan SAP per minggu × site × perusahaan pelapor (BC / Minecont) × departemen pelapor × safety? × perusahaan PIC
-- pic = '_SENDIRI' bila PIC adalah perusahaan pelapor sendiri (Grup BC dianggap satu), '_KOSONG' bila tidak ada PIC
WITH lay AS (SELECT `sid pelapor all karyawan` lsid, argMax(`layer pengawasan`, `minggu ke`) l FROM obds.ch_banned_layer_weekly GROUP BY lsid),
t AS (SELECT task, any(kode_sid_pelapor) sid, any(`perusahaan pelapor`) pt, any(ifNull(`departemen pelapor`,'')) dept, any(ifNull(`site sap`,'')) site, min(`date time`) dt,
     any(ifNull(status,'')) st, any(ifNull(`perusahaan pic`,'')) ppic
   FROM obds.ch_rfid_sap_cuti_all_site
   WHERE jenis_data IN ('COACHING','HAZARD','INSPEKSI','OBSERVASI','OBSERVASI AREA KRITIS') AND `date time` >= toDateTime('2026-11-08') AND `date time` < toStartOfWeek(today())
   GROUP BY task HAVING st != 'BUKAN TEMUAN'),
b AS (SELECT intDiv(dateDiff('day', toDate('2025-12-28'), toDate(t.dt)),7)+1 wk, t.site site,
     multiIf(t.pt IN ('PT Berau Coal','PT Berau Coal Energy','PT Primac Perkasa Indonesia','PT Unggul Jaya Berkah'),'BC',
       transform(t.pt,['PT Bukit Makmur Mandiri Utama','PT Fajar Anugerah Dinamika','PT Madhani Talatah Nusantara','PT Kaltim Diamond Coal','PT Mutiara Tanjung Lestari','PT Pamapersada Nusantara','PT Bumi Artlantis Raya'],
                    ['BUMA','FAD','MTN','KDC','MTL','PAMA','BAR'],'')) pg,
     t.dept dept, toUInt8(ifNull(lay.l,'') ILIKE 'Safety%') saf,
     multiIf(t.ppic='', '_KOSONG',
             t.ppic=t.pt OR (t.ppic IN ('PT Berau Coal','PT Berau Coal Energy','PT Primac Perkasa Indonesia','PT Unggul Jaya Berkah')
                             AND t.pt IN ('PT Berau Coal','PT Berau Coal Energy','PT Primac Perkasa Indonesia','PT Unggul Jaya Berkah')), '_SENDIRI', t.ppic) pic
   FROM t LEFT JOIN lay ON lay.lsid=t.sid)
SELECT wk, site, pg, dept, saf, pic, count() n FROM b WHERE pg != ''
GROUP BY wk, site, pg, dept, saf, pic ORDER BY wk, site, pg, dept
```

### 13_relasi2.sql

```sql
-- Dataset relasi2 : pohon vendor — subkon (child) di bawah induk BC / Minecont per site & departemen DIC, + jumlah pekerja onsite (RFID W46–W50)
-- Catatan: obds.bcsid_company_relations terakhir sinkron 21 Okt 2026 (basi) — tetap dipakai karena satu-satunya sumber relasi di ClickHouse.
WITH r AS (SELECT DISTINCT s.nama site,
     multiIf(pp.nama IN ('PT Berau Coal','PT Berau Coal Energy','PT Primac Perkasa Indonesia','PT Unggul Jaya Berkah'),'BC',
       transform(pp.nama,['PT Bukit Makmur Mandiri Utama','PT Fajar Anugerah Dinamika','PT Madhani Talatah Nusantara','PT Kaltim Diamond Coal','PT Mutiara Tanjung Lestari','PT Pamapersada Nusantara','PT Bumi Artlantis Raya'],
                    ['BUMA','FAD','MTN','KDC','MTL','PAMA','BAR'],'')) pg,
     ifNull(d.nama,'') dept, c.nama child
   FROM obds.bcsid_company_relations cr
   JOIN bcsid.m_perusahaan pp ON pp.id = cr.bcsid_parent_company_id
   JOIN bcsid.m_perusahaan c  ON c.id  = cr.bcsid_company_id
   LEFT JOIN bcsid.m_sites s      ON s.id = cr.bcsid_site_id
   LEFT JOIN bcsid.m_departemen d ON d.id = cr.bcsid_dic_id          -- DIC = departemen pemegang kontrak (untuk induk BC)
   WHERE cr.is_active = 1 AND c.nama NOT IN ('PT Berau Coal','PT Berau Coal Energy','PT Primac Perkasa Indonesia','PT Unggul Jaya Berkah')),
o AS (SELECT `site RFID` osite, `perusahaan pelapor` opt, uniqExact(kode_sid_pelapor) onsite FROM obds.ch_rfid_sap_cuti_all_site
   WHERE jenis_data='RFID' AND `date time` >= toDateTime('2026-11-08') AND `date time` < toStartOfWeek(today()) GROUP BY osite, opt)
SELECT r.site site, r.pg pg, r.dept dept, r.child child, ifNull(o.onsite,0) onsite
FROM r LEFT JOIN o ON o.osite=r.site AND o.opt=r.child
WHERE r.pg != '' ORDER BY site, pg, dept, child
```

### 14_oak.sql

```sql
-- Dataset oak : OAK CCV per minggu × site × perusahaan pelapor × PIC Minecont × aktivitas × sub-aktivitas (tanggal = date submit)
WITH lay AS (SELECT `sid pelapor all karyawan` lsid, argMax(`layer pengawasan`, `minggu ke`) l FROM obds.ch_banned_layer_weekly GROUP BY lsid),
t AS (SELECT task, toDate(min(`date submit`)) tgl, any(ifNull(`site sap`,'')) site, any(concat(ifNull(lokasi,''),' | ',ifNull(`detail lokasi`,''))) ld,
     any(ifNull(`aktivitas pekerjaan OAK`,'')) akt, any(ifNull(`sub aktivitas pekerjaan OAK`,'')) sub, any(ifNull(`hasil OAK`,''))='Stop Pekerjaan' stp,
     any(pelapor) pel, any(`perusahaan pelapor`) pt, any(kode_sid_pelapor) sid,
     any(coalesce(nullIf(`pic detail lokasi`,''), `pic lokasi`, '')) pic                     -- perusahaan PIC area (kolom 'perusahaan pic' OAK selalu kosong)
   FROM obds.ch_rfid_sap_cuti_all_site
   WHERE jenis_data='OBSERVASI AREA KRITIS' AND `date submit` >= toDateTime('2026-11-08') AND `date submit` < toStartOfWeek(today())
   GROUP BY task),
c AS (SELECT toString(d.id_oak_register) task, max(o.name ILIKE '%CCV%') ccv,                     -- OAK CCV = punya objek pengamatan bernama CCV
     groupArrayIf(concat(o.name,' — ',ifNull(dd.name,'')), d.id_suitability=10187) items        -- 10187 = Tidak Sesuai
   FROM bcbeats.oak_detail_object d
   JOIN obds.m_oak_objek_pengamatan o ON o.id=d.id_object_of_observation
   LEFT JOIN obds.m_oak_detail_objek dd ON dd.id=d.id_detail_object
   WHERE toString(d.id_oak_register) IN (SELECT task FROM t) GROUP BY task),
b AS (SELECT t.*, c.items items, intDiv(dateDiff('day', toDate('2025-12-28'), t.tgl),7)+1 wk,
     multiIf(t.pt IN ('PT Berau Coal','PT Berau Coal Energy','PT Primac Perkasa Indonesia','PT Unggul Jaya Berkah'),'BC',
       transform(t.pt,['PT Bukit Makmur Mandiri Utama','PT Fajar Anugerah Dinamika','PT Madhani Talatah Nusantara','PT Kaltim Diamond Coal','PT Mutiara Tanjung Lestari','PT Pamapersada Nusantara','PT Bumi Artlantis Raya'],
                    ['BUMA','FAD','MTN','KDC','MTL','PAMA','BAR'],'Subkon')) pg,
     arrayFirst(x -> has(['BUMA','FAD','MTN','KDC','MTL','PAMA','BAR'], x), splitByChar(',', replaceAll(t.pic,' ',''))) picmc,
     ifNull(lay.l,'') ILIKE 'Safety%' saf
   FROM t JOIN c ON c.task=t.task LEFT JOIN lay ON lay.lsid=t.sid WHERE c.ccv=1)
SELECT wk, site, pg, picmc, akt, sub, count() nccv, countIf(stp) stop, countIf(length(items)>0) adats FROM b GROUP BY wk, site, pg, picmc, akt, sub ORDER BY wk, site, pg
```

### 15_oaksub.sql

```sql
-- Dataset oaksub : OAK CCV per minggu × site × grup pelapor (BC/Minecont/Subkon) × safety? × sub-aktivitas
WITH lay AS (SELECT `sid pelapor all karyawan` lsid, argMax(`layer pengawasan`, `minggu ke`) l FROM obds.ch_banned_layer_weekly GROUP BY lsid),
t AS (SELECT task, toDate(min(`date submit`)) tgl, any(ifNull(`site sap`,'')) site, any(concat(ifNull(lokasi,''),' | ',ifNull(`detail lokasi`,''))) ld,
     any(ifNull(`aktivitas pekerjaan OAK`,'')) akt, any(ifNull(`sub aktivitas pekerjaan OAK`,'')) sub, any(ifNull(`hasil OAK`,''))='Stop Pekerjaan' stp,
     any(pelapor) pel, any(`perusahaan pelapor`) pt, any(kode_sid_pelapor) sid,
     any(coalesce(nullIf(`pic detail lokasi`,''), `pic lokasi`, '')) pic                     -- perusahaan PIC area (kolom 'perusahaan pic' OAK selalu kosong)
   FROM obds.ch_rfid_sap_cuti_all_site
   WHERE jenis_data='OBSERVASI AREA KRITIS' AND `date submit` >= toDateTime('2026-11-08') AND `date submit` < toStartOfWeek(today())
   GROUP BY task),
c AS (SELECT toString(d.id_oak_register) task, max(o.name ILIKE '%CCV%') ccv,                     -- OAK CCV = punya objek pengamatan bernama CCV
     groupArrayIf(concat(o.name,' — ',ifNull(dd.name,'')), d.id_suitability=10187) items        -- 10187 = Tidak Sesuai
   FROM bcbeats.oak_detail_object d
   JOIN obds.m_oak_objek_pengamatan o ON o.id=d.id_object_of_observation
   LEFT JOIN obds.m_oak_detail_objek dd ON dd.id=d.id_detail_object
   WHERE toString(d.id_oak_register) IN (SELECT task FROM t) GROUP BY task),
b AS (SELECT t.*, c.items items, intDiv(dateDiff('day', toDate('2025-12-28'), t.tgl),7)+1 wk,
     multiIf(t.pt IN ('PT Berau Coal','PT Berau Coal Energy','PT Primac Perkasa Indonesia','PT Unggul Jaya Berkah'),'BC',
       transform(t.pt,['PT Bukit Makmur Mandiri Utama','PT Fajar Anugerah Dinamika','PT Madhani Talatah Nusantara','PT Kaltim Diamond Coal','PT Mutiara Tanjung Lestari','PT Pamapersada Nusantara','PT Bumi Artlantis Raya'],
                    ['BUMA','FAD','MTN','KDC','MTL','PAMA','BAR'],'Subkon')) pg,
     arrayFirst(x -> has(['BUMA','FAD','MTN','KDC','MTL','PAMA','BAR'], x), splitByChar(',', replaceAll(t.pic,' ',''))) picmc,
     ifNull(lay.l,'') ILIKE 'Safety%' saf
   FROM t JOIN c ON c.task=t.task LEFT JOIN lay ON lay.lsid=t.sid WHERE c.ccv=1)
SELECT wk, site, multiIf(pg='BC','BC', pg='Subkon','Subkon','Minecont') grp, toUInt8(saf) saf, sub subakt, count() n, countIf(stp) stop FROM b GROUP BY wk, site, grp, saf, subakt ORDER BY wk, site, grp
```

### 16_oakstop.sql

```sql
-- Dataset oakstop : 1 baris per task OAK CCV yang di-STOP atau punya item checklist Tidak Sesuai (items didedup di prep.py)
WITH lay AS (SELECT `sid pelapor all karyawan` lsid, argMax(`layer pengawasan`, `minggu ke`) l FROM obds.ch_banned_layer_weekly GROUP BY lsid),
t AS (SELECT task, toDate(min(`date submit`)) tgl, any(ifNull(`site sap`,'')) site, any(concat(ifNull(lokasi,''),' | ',ifNull(`detail lokasi`,''))) ld,
     any(ifNull(`aktivitas pekerjaan OAK`,'')) akt, any(ifNull(`sub aktivitas pekerjaan OAK`,'')) sub, any(ifNull(`hasil OAK`,''))='Stop Pekerjaan' stp,
     any(pelapor) pel, any(`perusahaan pelapor`) pt, any(kode_sid_pelapor) sid,
     any(coalesce(nullIf(`pic detail lokasi`,''), `pic lokasi`, '')) pic                     -- perusahaan PIC area (kolom 'perusahaan pic' OAK selalu kosong)
   FROM obds.ch_rfid_sap_cuti_all_site
   WHERE jenis_data='OBSERVASI AREA KRITIS' AND `date submit` >= toDateTime('2026-11-08') AND `date submit` < toStartOfWeek(today())
   GROUP BY task),
c AS (SELECT toString(d.id_oak_register) task, max(o.name ILIKE '%CCV%') ccv,                     -- OAK CCV = punya objek pengamatan bernama CCV
     groupArrayIf(concat(o.name,' — ',ifNull(dd.name,'')), d.id_suitability=10187) items        -- 10187 = Tidak Sesuai
   FROM bcbeats.oak_detail_object d
   JOIN obds.m_oak_objek_pengamatan o ON o.id=d.id_object_of_observation
   LEFT JOIN obds.m_oak_detail_objek dd ON dd.id=d.id_detail_object
   WHERE toString(d.id_oak_register) IN (SELECT task FROM t) GROUP BY task),
b AS (SELECT t.*, c.items items, intDiv(dateDiff('day', toDate('2025-12-28'), t.tgl),7)+1 wk,
     multiIf(t.pt IN ('PT Berau Coal','PT Berau Coal Energy','PT Primac Perkasa Indonesia','PT Unggul Jaya Berkah'),'BC',
       transform(t.pt,['PT Bukit Makmur Mandiri Utama','PT Fajar Anugerah Dinamika','PT Madhani Talatah Nusantara','PT Kaltim Diamond Coal','PT Mutiara Tanjung Lestari','PT Pamapersada Nusantara','PT Bumi Artlantis Raya'],
                    ['BUMA','FAD','MTN','KDC','MTL','PAMA','BAR'],'Subkon')) pg,
     arrayFirst(x -> has(['BUMA','FAD','MTN','KDC','MTL','PAMA','BAR'], x), splitByChar(',', replaceAll(t.pic,' ',''))) picmc,
     ifNull(lay.l,'') ILIKE 'Safety%' saf
   FROM t JOIN c ON c.task=t.task LEFT JOIN lay ON lay.lsid=t.sid WHERE c.ccv=1)
SELECT toString(tgl) tgl, wk, site, ld, akt, sub, toUInt8(stp) stp, pel, pt, pic, items FROM b WHERE stp OR length(items)>0 ORDER BY tgl
```

### 17_util.sql

```sql
-- Dataset util : utilisasi BeWELL per minggu × site RFID × grup perusahaan (semua pekerja onsite & pekerja penyakit kritis)
-- pakai = punya minimal 1 aktivitas BeWELL (PVT, log makanan, workout, skor kesehatan, login) di minggu itu
WITH lm AS (SELECT e.kode_sid ksid, argMax(h.id, h.created_at) hid                      -- MCU terakhir per SID
   FROM bemcu.hasil_mcu h FINAL
   JOIN bemcu.jadwal_pemanggilan_pelaksanaan j FINAL ON j.id = h.jadwal_id
   JOIN bemcu.employee e FINAL ON e.id = j.employee_id
   WHERE h.deleted_at IS NULL AND ifNull(e.kode_sid,'') != '' GROUP BY ksid),
ci AS (SELECT lm.ksid sid, groupUniqArray(f.name) items                                  -- item kritis abnormal di MCU terakhir
   FROM lm JOIN bemcu.detail_hasil_mcu d FINAL ON d.hasil_mcu_id = lm.hid
   JOIN bemcu.ftw_crit_item f ON f.sub_parameter_id = toString(d.sub_parameter_pemeriksaan_id)
   WHERE lower(d.penilaian) = 'abnormal' GROUP BY sid),
on AS (SELECT kode_sid_pelapor sid, toDate(`date time`) d, any(ifNull(`site RFID`,'')) site,
     any(`perusahaan pelapor all karyawan`) pt, any(ifNull(`jabatan fungsional pelapor all karyawan`,'')) jab
   FROM obds.ch_rfid_sap_cuti_all_site
   WHERE jenis_data='RFID' AND `date time` >= toDateTime('2026-11-08') AND `date time` < toStartOfWeek(today()) GROUP BY sid, d),
ev AS (SELECT DISTINCT sid, d, f FROM (
     SELECT k.kode_sid sid, toDate(s.tested_at) d, 'PVT' f FROM bewell.cognitive_test_sessions s FINAL JOIN bcsid.m_karyawan k ON k.id=s.user_id WHERE s.tested_at >= toDateTime('2026-11-08')
     UNION ALL SELECT k.kode_sid, toDate(x.created_at), 'Log makanan'    FROM bewell.food_analyses x FINAL     JOIN bcsid.m_karyawan k ON k.id=x.user_id WHERE x.created_at >= toDateTime('2026-11-08')
     UNION ALL SELECT k.kode_sid, toDate(x.created_at), 'Workout'        FROM bewell.workout_analyses x FINAL  JOIN bcsid.m_karyawan k ON k.id=x.user_id WHERE x.created_at >= toDateTime('2026-11-08')
     UNION ALL SELECT k.kode_sid, toDate(x.score_date), 'Skor kesehatan' FROM bewell.daily_health_scores x FINAL JOIN bcsid.m_karyawan k ON k.id=x.user_id WHERE x.score_date >= toDate('2026-11-08')
     UNION ALL SELECT x.kode_sid, toDate(x.created_at), 'Buka aplikasi'  FROM bewell.login_audit x FINAL WHERE x.created_at >= toDateTime('2026-11-08'))),
uw AS (SELECT DISTINCT sid, intDiv(dateDiff('day', toDate('2025-12-28'), d),7)+1 w FROM ev),
b AS (SELECT intDiv(dateDiff('day', toDate('2025-12-28'), on.d),7)+1 w, on.site site, multiIf(on.pt IN ('PT Berau Coal','PT Berau Coal Energy','PT Primac Perkasa Indonesia','PT Unggul Jaya Berkah'),'BC',
       transform(on.pt,['PT Bukit Makmur Mandiri Utama','PT Fajar Anugerah Dinamika','PT Madhani Talatah Nusantara','PT Kaltim Diamond Coal','PT Mutiara Tanjung Lestari','PT Pamapersada Nusantara','PT Bumi Artlantis Raya'],
                    ['BUMA','FAD','MTN','KDC','MTL','PAMA','BAR'],'Subkon')) g,
     on.sid sid, on.sid IN (SELECT sid FROM ci) k FROM on)
SELECT w wk, site, g, uniqExact(sid) orang, uniqExactIf(sid, k) k_orang,
  uniqExactIf(sid, (sid, w) IN (SELECT sid, w FROM uw)) users, uniqExactIf(sid, k AND (sid, w) IN (SELECT sid, w FROM uw)) k_users
FROM b GROUP BY wk, site, g ORDER BY wk, site, g
```

### 18_fitur.sql

```sql
-- Dataset fitur : pemakaian per fitur BeWELL per minggu × site × grup perusahaan
--   orang/k_orang = pekerja onsite (semua / kritis); users/k_users = yang memakai fitur f di minggu itu
--   hari_pakai = jumlah hari pemakaian fitur f oleh para pemakai di minggu itu (tidak harus hari onsite); hon_users = total hari onsite para pemakai fitur f (penyebut konsistensi)
WITH lm AS (SELECT e.kode_sid ksid, argMax(h.id, h.created_at) hid                      -- MCU terakhir per SID
   FROM bemcu.hasil_mcu h FINAL
   JOIN bemcu.jadwal_pemanggilan_pelaksanaan j FINAL ON j.id = h.jadwal_id
   JOIN bemcu.employee e FINAL ON e.id = j.employee_id
   WHERE h.deleted_at IS NULL AND ifNull(e.kode_sid,'') != '' GROUP BY ksid),
ci AS (SELECT lm.ksid sid, groupUniqArray(f.name) items                                  -- item kritis abnormal di MCU terakhir
   FROM lm JOIN bemcu.detail_hasil_mcu d FINAL ON d.hasil_mcu_id = lm.hid
   JOIN bemcu.ftw_crit_item f ON f.sub_parameter_id = toString(d.sub_parameter_pemeriksaan_id)
   WHERE lower(d.penilaian) = 'abnormal' GROUP BY sid),
on AS (SELECT kode_sid_pelapor sid, toDate(`date time`) d, any(ifNull(`site RFID`,'')) site,
     any(`perusahaan pelapor all karyawan`) pt, any(ifNull(`jabatan fungsional pelapor all karyawan`,'')) jab
   FROM obds.ch_rfid_sap_cuti_all_site
   WHERE jenis_data='RFID' AND `date time` >= toDateTime('2026-11-08') AND `date time` < toStartOfWeek(today()) GROUP BY sid, d),
ev AS (SELECT DISTINCT sid, d, f FROM (
     SELECT k.kode_sid sid, toDate(s.tested_at) d, 'PVT' f FROM bewell.cognitive_test_sessions s FINAL JOIN bcsid.m_karyawan k ON k.id=s.user_id WHERE s.tested_at >= toDateTime('2026-11-08')
     UNION ALL SELECT k.kode_sid, toDate(x.created_at), 'Log makanan'    FROM bewell.food_analyses x FINAL     JOIN bcsid.m_karyawan k ON k.id=x.user_id WHERE x.created_at >= toDateTime('2026-11-08')
     UNION ALL SELECT k.kode_sid, toDate(x.created_at), 'Workout'        FROM bewell.workout_analyses x FINAL  JOIN bcsid.m_karyawan k ON k.id=x.user_id WHERE x.created_at >= toDateTime('2026-11-08')
     UNION ALL SELECT k.kode_sid, toDate(x.score_date), 'Skor kesehatan' FROM bewell.daily_health_scores x FINAL JOIN bcsid.m_karyawan k ON k.id=x.user_id WHERE x.score_date >= toDate('2026-11-08')
     UNION ALL SELECT x.kode_sid, toDate(x.created_at), 'Buka aplikasi'  FROM bewell.login_audit x FINAL WHERE x.created_at >= toDateTime('2026-11-08'))),
b AS (SELECT intDiv(dateDiff('day', toDate('2025-12-28'), on.d),7)+1 w, on.site site, multiIf(on.pt IN ('PT Berau Coal','PT Berau Coal Energy','PT Primac Perkasa Indonesia','PT Unggul Jaya Berkah'),'BC',
       transform(on.pt,['PT Bukit Makmur Mandiri Utama','PT Fajar Anugerah Dinamika','PT Madhani Talatah Nusantara','PT Kaltim Diamond Coal','PT Mutiara Tanjung Lestari','PT Pamapersada Nusantara','PT Bumi Artlantis Raya'],
                    ['BUMA','FAD','MTN','KDC','MTL','PAMA','BAR'],'Subkon')) g, on.sid sid, on.d d, on.sid IN (SELECT sid FROM ci) k FROM on),
pop AS (SELECT w, site, g, uniqExact(sid) orang, uniqExactIf(sid, k) k_orang FROM b GROUP BY w, site, g),
fu AS (SELECT sid, intDiv(dateDiff('day', toDate('2025-12-28'), d),7)+1 w, f, count() nd FROM ev GROUP BY sid, w, f),   -- hari pakai per orang (semua hari, onsite atau tidak)
fx AS (SELECT b.w w, b.site site, b.g g, fu.f f, b.sid sid, any(b.k) k, count() hon, any(fu.nd) nd
   FROM b JOIN fu ON fu.sid=b.sid AND fu.w=b.w GROUP BY w, site, g, f, sid)
SELECT fx.w wk, fx.site site, fx.g g, fx.f f, any(pop.orang) orang, any(pop.k_orang) k_orang,
  uniqExact(fx.sid) users, uniqExactIf(fx.sid, fx.k) k_users, sum(fx.nd) hari_pakai, sum(fx.hon) hon_users
FROM fx JOIN pop ON pop.w=fx.w AND pop.site=fx.site AND pop.g=fx.g
GROUP BY wk, site, g, f ORDER BY wk, site, g, f
```

### 19_pvt.sql

```sql
-- Dataset pvt : partisipasi PVT harian Operator & Mekanik onsite per minggu × site RFID × grup perusahaan
WITH lm AS (SELECT e.kode_sid ksid, argMax(h.id, h.created_at) hid                      -- MCU terakhir per SID
   FROM bemcu.hasil_mcu h FINAL
   JOIN bemcu.jadwal_pemanggilan_pelaksanaan j FINAL ON j.id = h.jadwal_id
   JOIN bemcu.employee e FINAL ON e.id = j.employee_id
   WHERE h.deleted_at IS NULL AND ifNull(e.kode_sid,'') != '' GROUP BY ksid),
ci AS (SELECT lm.ksid sid, groupUniqArray(f.name) items                                  -- item kritis abnormal di MCU terakhir
   FROM lm JOIN bemcu.detail_hasil_mcu d FINAL ON d.hasil_mcu_id = lm.hid
   JOIN bemcu.ftw_crit_item f ON f.sub_parameter_id = toString(d.sub_parameter_pemeriksaan_id)
   WHERE lower(d.penilaian) = 'abnormal' GROUP BY sid),
on AS (SELECT kode_sid_pelapor sid, toDate(`date time`) d, any(ifNull(`site RFID`,'')) site,
     any(`perusahaan pelapor all karyawan`) pt, any(ifNull(`jabatan fungsional pelapor all karyawan`,'')) jab
   FROM obds.ch_rfid_sap_cuti_all_site
   WHERE jenis_data='RFID' AND `date time` >= toDateTime('2026-11-08') AND `date time` < toStartOfWeek(today()) GROUP BY sid, d),
pv AS (SELECT DISTINCT k.kode_sid sid, toDate(s.tested_at) d FROM bewell.cognitive_test_sessions s FINAL JOIN bcsid.m_karyawan k ON k.id=s.user_id WHERE s.tested_at >= toDateTime('2026-11-08')),
b AS (SELECT intDiv(dateDiff('day', toDate('2025-12-28'), on.d),7)+1 w, on.site site, multiIf(on.pt IN ('PT Berau Coal','PT Berau Coal Energy','PT Primac Perkasa Indonesia','PT Unggul Jaya Berkah'),'BC',
       transform(on.pt,['PT Bukit Makmur Mandiri Utama','PT Fajar Anugerah Dinamika','PT Madhani Talatah Nusantara','PT Kaltim Diamond Coal','PT Mutiara Tanjung Lestari','PT Pamapersada Nusantara','PT Bumi Artlantis Raya'],
                    ['BUMA','FAD','MTN','KDC','MTL','PAMA','BAR'],'Subkon')) g,
     on.sid sid, (on.sid, on.d) IN (SELECT sid, d FROM pv) t, on.sid IN (SELECT sid FROM ci) k
   FROM on WHERE on.jab ILIKE '%operator%' OR on.jab ILIKE '%mekanik%')
SELECT w wk, site, g, uniqExact(sid) orang, count() hari, countIf(t) hari_tes, uniqExactIf(sid, t) orang_ikut,
  uniqExactIf(sid, k) k_orang, countIf(k) k_hari, countIf(k AND t) k_hari_tes, uniqExactIf(sid, k AND t) k_ikut
FROM b GROUP BY wk, site, g ORDER BY wk, site, g
```

### 20_pvtq.sql

```sql
-- Dataset pvtq : kualitas tes PVT semua pengguna BeWELL per minggu (1 baris per minggu)
-- user-hari = pasangan (user, tanggal) yang punya tes PVT; urutan tes dalam sehari menurut tested_at
-- Ambang gagal (disimpulkan dari data, bukan dokumen resmi): lapses > 6, median RT > 500 ms, false start > 5
WITH r AS (SELECT user_id uid, toDate(tested_at) d, tested_at ts, passed, lapses, median_rt_ms, false_starts FROM bewell.cognitive_pvt_results FINAL
   WHERE tested_at >= toDateTime('2026-11-08') AND tested_at < toStartOfWeek(today())),
ud AS (SELECT uid, d, count() n, arrayMap(x -> x.2, arraySort(x -> x.1, groupArray((ts, passed)))) ps FROM r GROUP BY uid, d),
dd AS (SELECT intDiv(dateDiff('day', toDate('2025-12-28'), d),7)+1 wk, count() userhari, uniqExact(uid) users,
     countIf(ps[1]=1) lulus1,                         -- lulus di tes pertama hari itu
     countIf(n>=2) ulang, countIf(n=2) n2, countIf(n>=3) n3,
     countIf(ps[1]=0 AND has(ps,1)) lulus_ulang,      -- gagal dulu lalu lulus
     countIf(NOT has(ps,1)) tetap_gagal,              -- semua tes hari itu gagal
     countIf(n>=2 AND ps[1]=1) ulang_lulus            -- sudah lulus di tes pertama tetapi tetap mengulang
   FROM ud GROUP BY wk),
tt AS (SELECT intDiv(dateDiff('day', toDate('2025-12-28'), d),7)+1 wk, count() tes, countIf(passed=0) gagal,
     countIf(passed=0 AND lapses>6) g_lapses, countIf(passed=0 AND median_rt_ms>500) g_rt, countIf(passed=0 AND false_starts>5) g_fs,
     countIf(passed=0 AND (lapses>6)+(median_rt_ms>500)+(false_starts>5) >= 2) g_multi
   FROM r GROUP BY wk),
ss AS (SELECT intDiv(dateDiff('day', toDate('2025-12-28'), toDate(tested_at)),7)+1 wk,
     countIf(overall_level='layak') layak, countIf(overall_level='waspada') waspada, countIf(overall_level='tidak_layak') tidak_layak,
     countIf(JSONHas(memory_json,'evaluation','pass') AND NOT JSONExtractBool(memory_json,'evaluation','pass')) mem_gagal
   FROM bewell.cognitive_test_sessions FINAL WHERE tested_at >= toDateTime('2026-11-08') AND tested_at < toStartOfWeek(today()) GROUP BY wk)
SELECT wk, userhari, users, lulus1, ulang, n2, n3, lulus_ulang, tetap_gagal, ulang_lulus, tes, gagal, g_lapses, g_rt, g_fs, g_multi, layak, waspada, tidak_layak, mem_gagal
FROM dd JOIN tt USING wk JOIN ss USING wk ORDER BY wk
```

### 21_pvtp2.sql

```sql
-- Dataset pvtp2 : per orang (W46–W50) — gagal tes pertama, mengulang, penyebab gagal, jam tidur FTW saat gagal vs lulus
WITH r AS (SELECT p.user_id uid, toDate(p.tested_at) d, p.tested_at ts, p.passed passed, p.lapses lapses, p.median_rt_ms rt, p.false_starts fs
   FROM bewell.cognitive_pvt_results p FINAL WHERE p.tested_at >= toDateTime('2026-11-08') AND p.tested_at < toStartOfWeek(today())),
ud AS (SELECT uid, d, intDiv(dateDiff('day', toDate('2025-12-28'), d),7)+1 wk, count() n, arrayMap(x -> x.2, arraySort(x -> x.1, groupArray((ts, passed)))) ps,
     countIf(passed=0) nf, countIf(passed=0 AND lapses>6) fl, countIf(passed=0 AND rt>500) fr, countIf(passed=0 AND fs>5) ff
   FROM r GROUP BY uid, d),
k AS (SELECT k.id kid, k.kode_sid sid, k.nama nama, p.nama pt FROM bcsid.m_karyawan k LEFT JOIN bcsid.m_perusahaan p ON p.id=k.id_perusahaan),
ftw AS (SELECT sid fsid, toDate(tanggal_pemeriksaan) fd, avg(toFloat64OrNull(jumlah_jam_tidur)) jam FROM behealth.clean_data_fatigue_check
   WHERE tanggal_pemeriksaan >= '2026-11-08'  /* kolom bertipe String */ GROUP BY fsid, fd),
x AS (SELECT ud.*, k.sid sid, k.nama nama, k.pt pt, ftw.jam jam FROM ud JOIN k ON k.kid=ud.uid LEFT JOIN ftw ON ftw.fsid=k.sid AND ftw.fd=ud.d)
SELECT sid, any(nama) nama, any(pt) pt, count() hari, countIf(ps[1]=0) gagal1, countIf(NOT has(ps,1)) tetap, countIf(n>=2) ulang,
  countIf(n>=2 AND ps[1]=1) ul_lulus, sum(n) tes, sum(fl) fl, sum(fr) fr, sum(ff) ff, sum(nf) nf,
  round(avgIf(jam, ps[1]=0 AND jam IS NOT NULL),1) jam_gagal, round(avgIf(jam, ps[1]=1 AND jam IS NOT NULL),1) jam_lulus,
  [countIf(wk=46 AND ps[1]=0), countIf(wk=47 AND ps[1]=0), countIf(wk=48 AND ps[1]=0), countIf(wk=49 AND ps[1]=0), countIf(wk=50 AND ps[1]=0)] gw,
  [countIf(wk=46 AND n>=2), countIf(wk=47 AND n>=2), countIf(wk=48 AND n>=2), countIf(wk=49 AND n>=2), countIf(wk=50 AND n>=2)] uw
FROM x WHERE ifNull(sid,'') != '' GROUP BY sid HAVING gagal1 > 0 OR ulang >= 2
ORDER BY gagal1 DESC
-- gw/uw: daftar minggu ditulis eksplisit (W46..W50); ganti bila rentang minggu berubah
```

### 22_tidur.sql

```sql
-- Dataset tidur : % gagal PVT di tes pertama per kelompok jam tidur (Fit to Work di tanggal yang sama), W46–W50
WITH r AS (SELECT user_id uid, toDate(tested_at) d, tested_at ts, passed FROM bewell.cognitive_pvt_results FINAL
   WHERE tested_at >= toDateTime('2026-11-08') AND tested_at < toStartOfWeek(today())),
ud AS (SELECT uid, d, arrayMap(x -> x.2, arraySort(x -> x.1, groupArray((ts, passed))))[1] p1 FROM r GROUP BY uid, d),
ftw AS (SELECT sid fsid, toDate(tanggal_pemeriksaan) fd, avg(toFloat64OrNull(jumlah_jam_tidur)) jam FROM behealth.clean_data_fatigue_check
   WHERE tanggal_pemeriksaan >= '2026-11-08'  /* kolom bertipe String */ GROUP BY fsid, fd),
x AS (SELECT ud.p1 p1, ftw.jam jam FROM ud JOIN bcsid.m_karyawan k ON k.id=ud.uid LEFT JOIN ftw ON ftw.fsid=k.kode_sid AND ftw.fd=ud.d)
SELECT multiIf(jam IS NULL,'Tidak ada data FTW', jam<5,'< 5 jam', jam<6,'5–<6 jam', jam<7,'6–<7 jam','≥ 7 jam') b, count() hari, countIf(p1=0) gagal
FROM x GROUP BY b
ORDER BY indexOf(['< 5 jam','5–<6 jam','6–<7 jam','≥ 7 jam','Tidak ada data FTW'], b)
```

### 23_kritis.sql

```sql
-- Dataset kritis (v6.1): item kritis abnormal di MCU terakhir + meta, satu query.
-- t=item: k=nama item, a=semua karyawan ber-MCU, b=Op/Mek onsite minggu terakhir
-- t=meta: a=n_mcu, b=n_ons, c=n_kritis, d2=n_kritis_ons ; t=meta2: a=inti, b=inti_ons
-- Simpan sebagai _kr lalu ubah ke data/kritis.json (lihat scripts/kritis_split.py)
WITH lm AS (SELECT e.kode_sid ksid, argMax(h.id, h.created_at) hid
   FROM bemcu.hasil_mcu h FINAL
   JOIN bemcu.jadwal_pemanggilan_pelaksanaan j FINAL ON j.id = h.jadwal_id
   JOIN bemcu.employee e FINAL ON e.id = j.employee_id
   WHERE h.deleted_at IS NULL AND ifNull(e.kode_sid,'') != '' GROUP BY ksid),
ci AS (SELECT lm.ksid sid, groupUniqArray(f.name) items
   FROM lm JOIN bemcu.detail_hasil_mcu d FINAL ON d.hasil_mcu_id = lm.hid
   JOIN bemcu.ftw_crit_item f ON f.sub_parameter_id = toString(d.sub_parameter_pemeriksaan_id)
   WHERE lower(d.penilaian) = 'abnormal' GROUP BY sid),
on AS (SELECT kode_sid_pelapor sid, toDate(`date time`) d, any(ifNull(`jabatan fungsional pelapor all karyawan`,'')) jab
   FROM obds.ch_rfid_sap_cuti_all_site
   WHERE jenis_data='RFID' AND `date time` >= toDateTime('2026-11-08') AND `date time` < toStartOfWeek(today()) GROUP BY sid, d),
ons AS (SELECT DISTINCT sid FROM on WHERE (jab ILIKE '%operator%' OR jab ILIKE '%mekanik%') AND d >= toStartOfWeek(today()) - 7),
x AS (SELECT sid, arrayExists(i -> NOT (i ILIKE '%Gula Darah Puasa%' OR i ILIKE '%miopi%'), items) inti FROM ci)
SELECT 'item' t, item k, count() a, countIf(sid IN (SELECT sid FROM ons)) b, 0 c, 0 d2 FROM (SELECT sid, arrayJoin(items) item FROM ci) z GROUP BY item
UNION ALL
SELECT 'meta', '', (SELECT count() FROM lm), (SELECT count() FROM ons), count(), countIf(sid IN (SELECT sid FROM ons)) FROM x
UNION ALL
SELECT 'meta2', '', countIf(inti), countIf(inti AND sid IN (SELECT sid FROM ons)), 0, 0 FROM x
```

### 24_kritdet2.sql

```sql
-- Dataset kritdet2 : pekerja penyakit kritis onsite >= 3 hari di minggu terakhir yang memakai BeWELL < separuh hari onsite (tanpa nama, hanya SID)
-- kolom it = indeks ke daftar items (urutan alfabet nama item) yang disimpan terpisah di JSON
WITH lm AS (SELECT e.kode_sid ksid, argMax(h.id, h.created_at) hid                      -- MCU terakhir per SID
   FROM bemcu.hasil_mcu h FINAL
   JOIN bemcu.jadwal_pemanggilan_pelaksanaan j FINAL ON j.id = h.jadwal_id
   JOIN bemcu.employee e FINAL ON e.id = j.employee_id
   WHERE h.deleted_at IS NULL AND ifNull(e.kode_sid,'') != '' GROUP BY ksid),
ci AS (SELECT lm.ksid sid, groupUniqArray(f.name) items                                  -- item kritis abnormal di MCU terakhir
   FROM lm JOIN bemcu.detail_hasil_mcu d FINAL ON d.hasil_mcu_id = lm.hid
   JOIN bemcu.ftw_crit_item f ON f.sub_parameter_id = toString(d.sub_parameter_pemeriksaan_id)
   WHERE lower(d.penilaian) = 'abnormal' GROUP BY sid),
on AS (SELECT kode_sid_pelapor sid, toDate(`date time`) d, any(ifNull(`site RFID`,'')) site,
     any(`perusahaan pelapor all karyawan`) pt, any(ifNull(`jabatan fungsional pelapor all karyawan`,'')) jab
   FROM obds.ch_rfid_sap_cuti_all_site
   WHERE jenis_data='RFID' AND `date time` >= toDateTime('2026-11-08') AND `date time` < toStartOfWeek(today()) GROUP BY sid, d),
ev AS (SELECT DISTINCT sid, d, f FROM (
     SELECT k.kode_sid sid, toDate(s.tested_at) d, 'PVT' f FROM bewell.cognitive_test_sessions s FINAL JOIN bcsid.m_karyawan k ON k.id=s.user_id WHERE s.tested_at >= toDateTime('2026-11-08')
     UNION ALL SELECT k.kode_sid, toDate(x.created_at), 'Log makanan'    FROM bewell.food_analyses x FINAL     JOIN bcsid.m_karyawan k ON k.id=x.user_id WHERE x.created_at >= toDateTime('2026-11-08')
     UNION ALL SELECT k.kode_sid, toDate(x.created_at), 'Workout'        FROM bewell.workout_analyses x FINAL  JOIN bcsid.m_karyawan k ON k.id=x.user_id WHERE x.created_at >= toDateTime('2026-11-08')
     UNION ALL SELECT k.kode_sid, toDate(x.score_date), 'Skor kesehatan' FROM bewell.daily_health_scores x FINAL JOIN bcsid.m_karyawan k ON k.id=x.user_id WHERE x.score_date >= toDate('2026-11-08')
     UNION ALL SELECT x.kode_sid, toDate(x.created_at), 'Buka aplikasi'  FROM bewell.login_audit x FINAL WHERE x.created_at >= toDateTime('2026-11-08'))),
w AS (SELECT on.sid sid, on.d d, on.site site, on.pt pt, on.jab jab FROM on WHERE on.d >= toStartOfWeek(today()) - 7 AND on.sid IN (SELECT sid FROM ci)),
a AS (SELECT w.sid sid, any(w.pt) pt, topK(1)(w.site)[1] site, any(w.jab) jab, uniqExact(w.d) hon,
     uniqExactIf(w.d, (w.sid, w.d) IN (SELECT sid, d FROM ev)) hp,
     uniqExactIf(w.d, (w.sid, w.d, 'PVT') IN (SELECT sid, d, f FROM ev)) hpvt
   FROM w GROUP BY sid)
SELECT a.sid sid, a.pt pt, a.site site, a.jab jab, a.hon hon, a.hp hp, a.hpvt hpvt, ci.items items
FROM a JOIN ci ON ci.sid=a.sid WHERE a.hon >= 3 AND a.hp < a.hon/2
```

### 25_roster_sap.sql

```sql
-- Dataset roster_sap (perantara, tidak masuk HTML) : SAP personil roster per SID × tanggal foto × lokasi × detail lokasi
-- {sids} = daftar SID unik dari file roster (SOD_BC.xlsx + SOD_Minecont.xlsx), hasil scripts/roster.py -> data/roster_sids.json
SELECT kode_sid_pelapor sid, toString(d) tgl, lk, dl, count() c FROM (
  SELECT task, any(kode_sid_pelapor) kode_sid_pelapor, toDate(min(`date time`)) d, any(ifNull(lokasi,'')) lk, any(ifNull(`detail lokasi`,'')) dl, any(ifNull(status,'')) st
  FROM obds.ch_rfid_sap_cuti_all_site
  WHERE jenis_data IN ('COACHING','HAZARD','INSPEKSI','OBSERVASI','OBSERVASI AREA KRITIS')
    AND kode_sid_pelapor IN {sids:Array(String)}
    AND `date time` >= toDateTime('2026-10-04') AND `date time` < toStartOfWeek(today())
  GROUP BY task HAVING st != 'BUKAN TEMUAN')
GROUP BY sid, tgl, lk, dl
```

### 26_inv.sql

```sql
-- Dataset inv (investigasi) : header insiden BeInvestigasi sejak 2025 + lead time LPI + teks detail (untuk pop-up)
WITH appr AS (SELECT id_investigasi AS n, maxIf(tanggal_pengesahan, output_pengesahan = 'Approved' AND tahap_pengesahan ILIKE 'Disetujui%') AS appr FROM obds.bep_vw_investigasi_history_ GROUP BY n)
SELECT d.No_Kecelakaan AS n, formatDateTime(d.Tanggal_Kejadian, '%Y-%m-%d') AS tgl, toHour(d.Tanggal_Kejadian) AS jam, toDayOfWeek(d.Tanggal_Kejadian) AS hari_ke, ifNull(d.site, '') AS site, ifNull(d.perusahaan, '') AS perusahaan, ifNull(d.Kategori_Kecelakaan, '') AS kategori, ifNull(d.Status_LPI, '') AS status_lpi, if(a.appr IS NULL, NULL, formatDateTime(a.appr, '%Y-%m-%d')) AS tgl_disetujui, if(a.appr IS NULL, NULL, dateDiff('day', toDate(d.Tanggal_Kejadian), toDate(a.appr))) AS lead_time_hari, formatDateTime(now('Asia/Makassar'), '%Y-%m-%d %H:%i') AS diambil_pada, (SELECT formatDateTime(toTimeZone(max(_airbyte_extracted_at), 'Asia/Makassar'), '%Y-%m-%d %H:%i') FROM obds.bep_vw_beinvestigasi_detail_incident) AS sinkron_bi,
 ifNull(d.lokasi,'') lokasi, ifNull(d.Detil_Lokasi,'') detil_lokasi, ifNull(d.PJA_BC,'') pja_bc, left(ifNull(d.Kronologi_Kecelakaan,''),1500) kronologi, left(ifNull(d.Fakta_Kecelakaan,''),1200) fakta, left(ifNull(d.Potensi_Kejadian,''),400) potensi
FROM obds.bep_vw_beinvestigasi_detail_incident d LEFT JOIN appr a ON a.n = d.No_Kecelakaan
WHERE d.Tanggal_Kejadian >= '2025-01-01' AND ifNull(d.Status_LPI, '') != 'DELETED' ORDER BY n
```

### 27_rc.sql

```sql
-- Dataset rc (investigasi) : temuan layer & root cause per insiden
SELECT No_Kecelakaan AS n, toUInt8OrZero(replaceAll(ifNull(Layer, ''), 'Layer ', '')) AS layer, ifNull(Status_Layer, '') AS status_layer, ifNull(Klasifikasi_Layer, '') AS klasifikasi, count() AS jml
FROM obds.bep_vw_beinvestigasi_rootcause
WHERE No_Kecelakaan IN (SELECT No_Kecelakaan FROM obds.bep_vw_beinvestigasi_detail_incident WHERE Tanggal_Kejadian >= '2025-01-01' AND ifNull(Status_LPI,'') != 'DELETED')
GROUP BY n, layer, status_layer, klasifikasi ORDER BY n, layer
```

### 28_pk.sql

```sql
-- Dataset pk (investigasi) : korban/pelaku
SELECT No_Kecelakaan AS n, ifNull(p.Jabatan_Fungsional, '') AS jabatan, toUInt16OrNull(trim(ifNull(p.Hari_Kerja, ''))) AS hari_kerja, if(p.joindate_kar IS NULL, NULL, dateDiff('day', toDate(p.joindate_kar), toDate(d.Tanggal_Kejadian))) AS masa_kerja_hari
FROM obds.bep_vw_beinvestigasi_pekerja_terlibat p INNER JOIN obds.bep_vw_beinvestigasi_detail_incident d ON d.No_Kecelakaan = p.No_Kecelakaan
WHERE p.Kategori_Pekerja_Terlibat = 'Korban/Pelaku' AND d.Tanggal_Kejadian >= '2025-01-01' ORDER BY n
```

### 29_tpd.sql

```sql
-- Dataset tpd (investigasi) : SEMUA tindakan perbaikan per insiden (detail + klasifikasi hirarki + aging); agregat tp dihitung di browser
SELECT No_Kecelakaan AS n, ifNull(Layer_Tindakan_Perbaikan, '') AS layer, left(ifNull(Tindakan_Perbaikan___Pencegahan, ''),300) AS tindakan,
multiIf(match(x, '\\bapd\\b|alat pelindung diri|sarung tangan|kacamata|ear ?plug|masker|full body harness|pelampung|life ?jacket|safety shoes'), 'APD', match(x, 'eliminasi|dieliminasi|menghilangkan|meniadakan|ditiadakan|dihilangkan|tidak lagi (di)?gunakan|menutup (akses|jalur|area)|penutupan (akses|jalur|area)|relokasi|memindahkan|pemindahan|menghentikan penggunaan|stop operasi|tidak (diperbolehkan|boleh) (lagi )?(beroperasi|digunakan)'), 'Eliminasi', match(x, 'substitusi|mengganti|penggantian|diganti|upgrade|replace|menggunakan unit|beralih|ganti'), 'Substitusi', match(x, 'pemasangan|memasang|dipasang|install|modifikasi|fabrikasi|rekayasa|tanggul|bundwall|safety berm|portal|sensor|alarm|buzzer|guard|barrier|pembatas|perbaikan (jalan|area|akses|tanggul|drainase|lantai|median)|pengerasan|perkerasan|penimbunan|drainase|pelebaran|redesign|re-?design|fire suppression|thermal|pelindung|stopper|kanopi|penerangan|pengecoran|grounding|\\bmcb\\b|elcb|interlock|limiter|governor|automatic|otomatis|penyalur petir|median|cctv|kamera|\\bdms\\b|in cabin|rambu|lampu|\\bapar\\b|menyediakan|penyediaan'), 'Rekayasa', 'Administrasi') AS hirarki,
ifNull(Status_Perbaikan, '(kosong)') AS status, if(Target_Waktu IS NULL, '', formatDateTime(Target_Waktu, '%Y-%m-%d')) AS target, if(Waktu_Aktual_Perbaikan IS NULL, '', formatDateTime(Waktu_Aktual_Perbaikan, '%Y-%m-%d')) AS aktual,
ifNull(Perusahaan_PIC_Perbaikan, '') AS perusahaan_pic, ifNull(Jabatan_PIC_Perbaikan, '') AS jabatan_pic, if(match(ifNull(document_evidence,''), '/file/[0-9]+'), document_evidence, '') AS evidence,
multiIf(ifNull(Status_Perbaikan, '') IN ('CLOSED', 'CLOSED OVERDUE', 'REJECT'), 'Selesai', Target_Waktu IS NULL, 'Tanpa target', toDate(Target_Waktu) < today(), 'Lewat target', dateDiff('day', today(), toDate(Target_Waktu)) <= 14, '0-14 hari', dateDiff('day', today(), toDate(Target_Waktu)) <= 30, '15-30 hari', '> 30 hari') AS aging
FROM (SELECT *, lowerUTF8(ifNull(Tindakan_Perbaikan___Pencegahan, '')) AS x FROM obds.bep_vw_beinvestigasi_tindakan_perbaikan WHERE No_Kecelakaan IN (SELECT No_Kecelakaan FROM obds.bep_vw_beinvestigasi_detail_incident WHERE Tanggal_Kejadian >= '2025-01-01' AND ifNull(Status_LPI,'') != 'DELETED'))
ORDER BY n, target
```
