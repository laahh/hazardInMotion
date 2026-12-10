# OHS Intelligence Center — Master Technical Handover

**Baseline:** Unified v0.9 Actual Shift 1  
**Tujuan:** duplikasi aplikasi, rekonstruksi kalkulasi, integrasi read-only OBDS ClickHouse, dan pengembangan automated reporting tanpa kehilangan business rule.  
**Tanggal dokumen:** 10 Desember 2026 (WITA)  
**Status:** spesifikasi teknis berdasarkan audit HTML dan master aktual; template SQL untuk implementasi ulang, bukan sertifikasi production.

## 0. Petunjuk untuk developer / AI penerima handover

Baca dokumen ini seluruhnya sebelum membuat aplikasi baru. Gunakan HTML v0.9 sebagai referensi tampilan dan regression fixture, bukan sebagai database live. Jangan menyalin angka snapshot menjadi angka aktual periode baru. Jangan membuat data dummy, menganggap data kosong sebagai nol, atau mengubah business rule diam-diam. Implementasikan satu calculation engine, dua workspace, dan dua generator WhatsApp yang membaca snapshot yang sama. Sumber OBDS hanya dibaca; data mart/snapshot ditulis ke penyimpanan privat terpisah. Jangan menyimpan credential di HTML.

### 0.1 Sumber referensi yang diperiksa

| Artefak/sumber | Fungsi |
|---|---|
| `OHS_Intelligence_Center_Unified_v0.9_Actual_Shift1.html` | Audit langsung `const S`, `S.data`, `S.cov`, `S.rec`, `S.pending`, `S.projecttot`, fungsi JS `calc`, `siteInsights`, `filteredActions`, `renderQueue`, `BRIEFS`, filter snapshot. |
| `Data_Karyawan_Revisi_RFID(1).xlsx` | Sheet `Data Karyawan`, kolom A–L; L = `Site Final`; 101 SID aktif unik. Sheet `Audit RFID` sebagai referensi audit, bukan populasi kedua. |
| `OHS_General_v0.9_10Des.txt` / `OHS_Strategic_v0.9_10Des.txt` | Format pesan WA existing. |
| OBDS ClickHouse | Metadata kolom dicek ulang melalui `system.columns` pada penyusunan handover; query historis pada pengembangan v0.6–v0.9 sebagai acuan ekstraksi. |

### 0.2 Cara membaca status aturan

- **BASELINE**: perilaku yang memang ada pada HTML v0.9 atau aturan eksplisit pengguna yang digunakan untuk snapshot itu.
- **PRODUCTION**: penguatan yang direkomendasikan agar duplikasi aman, belum menjadi hasil UAT production.
- **PENDING**: definisi/join/eligibility belum terbukti; jangan mengisi hasil dengan asumsi.

SQL di bawah adalah template SELECT ClickHouse yang mengikuti nama tabel/kolom yang ditemukan dan query pengembangan sebelumnya. Nama parameter menggunakan sintaks `{param:Type}`; adapter wajib binding parameter. Template gabungan belum dieksekusi end-to-end sebagai satu pipeline. Lakukan DESCRIBE, tes query kecil dan rekonsiliasi sebelum deployment. Tidak ada DDL/DML terhadap OBDS dalam handover ini.

## 1. Konsep sistem dan arsitektur

```mermaid
flowchart TD
  A[Master Excel Site Final] --> B[Master SID & site mapping]
  C[OBDS RFID / roster / offsite] --> D[Line Up]
  B --> D
  E[BeARC Daily / Weekly / log] --> F[Potential Banned]
  B -. site bridge dan audit scope .-> F
  G[ALL_SITE / SAP] --> H[Coverage]
  I[ProjectIssueTracker] --> J[Project]
  K[IKK / IPK / OKK] --> L[Permit Activity]
  M[Hazard / Inspeksi] --> N[Recommendation]
  O[DMS / fatigue / PVT / Speak Up] --> P[Fatigue]
  D --> Q[Validation & canonical facts]
  F --> Q
  H --> Q
  J --> Q
  L --> Q
  N --> Q
  P --> Q
  Q --> R[Private snapshot store]
  R --> S[Executive Summary]
  R --> T[Action & Gap Monitoring]
  R --> U[WA General]
  R --> V[WA Strategic Command]
```

### 1.1 Output dan tanggung jawab

| Output | Scope | Orientasi |
|---|---|---|
| Executive Summary | 6 parameter (tanpa fatigue) | Pencapaian seluruh populasi; matrix site; Project Accountability per PIC; actionable insight; detail data. |
| Action & Gap Monitoring | 7 parameter | Site tabs di atas; detail gap langsung per parameter, tanpa nested accordion; PIC, target, deadline, action. |
| WA OHS General | 6 parameter | Performance ringkas, per-site; PIC project overdue & due <3 hari. |
| WA Strategic Command | 7 parameter | Kebutuhan pemenuhan per site; detail prioritas singkat, termasuk DMS. |

### 1.2 Prinsip data

Satu entity tidak boleh dihitung berkali-kali karena join 1:N. Semua fact dikalkulasi pada grain masing-masing terlebih dahulu. Agregat lintas domain hanya melalui site dan snapshot_id, **jangan** join raw RFID × raw SAP × raw OKK × raw rekomendasi. Gunakan unique ID, bukan nama, sebagai primary join. PIC, site, roster, status dan nama mengikuti sumber serta aturan mapping, dengan raw value dipertahankan untuk audit. All Site = sum numerator/sum denominator, bukan rata-rata persentase site. Persentase dibulatkan hanya di display (1 desimal). Denominator nol → N/A; sumber tidak tersedia → unavailable, bukan 0.

## 2. Kalender, cutoff, timezone, dan filter

**BASELINE:** tanggal kerja 10 Desember 2026, W50 (Minggu 6 Desember sampai Sabtu 12 Desember). Untuk aplikasi ini gunakan week start Sunday; jangan menyalin kalender Senin dari proyek lain tanpa validasi. Weekly BeARC menggunakan field `minggu mulai` dari sumber; bila kalender sumber berbeda, tampilkan periode asli dan flag.

| Parameter | Filter event | Filter tanggal/shift dashboard |
|---|---|---|
| Line Up | CHECK IN valid dalam window monitoring | Tanggal kerja + shift + window kumulatif |
| BeARC Daily | `tanggal kerja` | Tanggal kerja, semua shift dalam view |
| BeARC Weekly / Repeat | `minggu mulai` / 4 minggu histori | WTD, semua shift |
| Project | Status & due as-of snapshot | Tanpa filter shift |
| Coverage WTD | `date time` sejak awal minggu + `date submit` sebelum cutoff | WTD, tanpa shift |
| Coverage Daily | `date time` sejak 00.00 tanggal kerja + submit sebelum cutoff | Daily kritis saja, tanpa shift |
| IKK/IPK/OKK | Aktivitas IPK beririsan dengan tanggal kalender hingga cutoff | Daily/as-of, tanpa shift |
| Rekomendasi | Due date kalender dan status as-of | Tanpa shift |
| DMS | Event time dan shift sumber | Window kumulatif, fallback eksplisit |

**Monitoring window (rencana disepakati):**

| Shift | Awal | Tengah | Akhir | Window event |
|---|---|---|---|---|
| 1 | 08.00 | 12.00 | 17.00 | 05.00–17.00 WITA |
| 2 | 20.00 | 00.00 (+1 hari) | 06.00 (+1 hari) | 17.00–05.00 (+1 hari); satu jam jeda sinkronisasi |

Gunakan interval `[start,end)` dan cap `end` dengan cutoff aktual. Timestamp tepat 17.00 menjadi Shift 2; tepat 05.00 menjadi Shift 1. Untuk shift lintas tengah malam, roster dan coverage Daily tetap menggunakan tanggal kerja awal shift. Untuk IKK/as-of dan due date, dokumentasikan tanggal kalender referensi pada snapshot; pada 00.00/06.00 jangan diam-diam mencampurkan tanggal kerja dengan tanggal kalender. Rekomendasi production: due date menggunakan tanggal kalender saat snapshot; coverage Daily dan BeARC Daily memakai tanggal kerja awal shift sesuai pembahasan terdahulu; tampilkan label keduanya jika berbeda.

**Penting: per-domain timestamp.** Server ClickHouse UTC tidak berarti semua kolom berisi instant UTC. Pada v0.9, `ch_rfid_sap_cuti_all_site.date time`, `date submit` dan `beIKK.v_ipk_detail.ipk_start/ipk_end` diperlakukan sebagai wall-clock WITA (nilai jam lokal tersimpan di DateTime); raw DMS `event_time` diperlakukan sebagai UTC lalu ditampilkan WITA. Validasi kembali terhadap known event dan waktu ekstraksi. Jangan menambahkan +8 dua kali. Contoh parameter:

```text
work_date = 2026-12-10
week_start = 2026-12-06
cutoff_local = 2026-12-10 10:18:00
shift_start_local = 2026-12-10 05:00:00
shift_end_local = 2026-12-10 17:00:00
rfid_end_local = min(cutoff_local, shift_end_local)
cutoff_utc = 2026-12-10 02:18:00
```

Template memakai `toDateTime({cutoff_local:String},'UTC')` **hanya untuk kolom yang terbukti menyimpan wall-clock** pada server UTC; untuk instant gunakan `toDateTime({cutoff_utc:String},'UTC')`. Jika tipe kolom sudah Asia/Makassar/instant UTC, adapter wajib menyesuaikan. Jangan menerapkan `now()` dalam kalkulasi historis tanpa snapshot cutoff. `formatDateTime(...,'%H:%M')` pada ClickHouse bisa menghasilkan nama bulan; gunakan `substring(toString(ts),12,5)` atau format menit `%i` sesuai versi yang teruji.

### 2.1 Snapshot yang benar-benar ada

v0.9 hanya memiliki tanggal kerja 10 Desember, Shift 1, slot Awal. Cutoff Line Up 10.18 WITA; modul lain 09.58 WITA (BeARC view refresh 09.50; IKK/OKK sync 09.38–09.39; Project 01.03; DMS terakhir 04.07). Ini bukan snapshot persis 08.00, dan bukan snapshot serentak. Filter tanggal/shift/window lain menampilkan unavailable. Jangan menyalin data terbaru ke slot historis.

## 3. Data source registry dan join map

| Domain | Source table/view | Grain / key | Relasi |
|---|---|---|---|
| Master | Excel `Data Karyawan` | SID | `Kode SID` ke seluruh data personel |
| Roster | `obds.vw_roster_harian_eval` | SID × tanggal | `sid`, `tanggal`, `kode_roster`, `is_hari_kerja`, `status_roster` |
| RFID/offsite/SAP | `obds.ch_rfid_sap_cuti_all_site` | event/record | `kode_sid_pelapor`; `jenis_data`; `date time`; `id detail lokasi` |
| RFID raw (audit) | `obds.aaj_vw_checkinout_rfid` | scan event | cek `kode_sid`, `date`, gate, status sebelum memakai |
| BeARC | `obds.ch_banned_layer_daily` | SID × tanggal kerja × shift/eligibility | `sid pelapor all karyawan` |
| BeARC | `obds.ch_banned_layer_weekly` | SID × minggu | `sid pelapor all karyawan`, `minggu mulai` |
| Repeat | `app_mixer_besentry.sid_pengawas_weekly_banned_log` | action log | `sid`, `tanggal_kerja`, `automation_status`, `banned_status` |
| Project | `app_mixer_besentry.ProjectIssueTracker` | `TrackerId` | PICName / PICEmpId, site project |
| Coverage master | `obds.ALL_SITE` | `Id_Detil_Lokasi` | ke SAP `id detail lokasi` |
| IKK | `beIKK.v_ikk_detail` | `permit_id` | parent IPK |
| IPK | `beIKK.v_ipk_detail` | `ipk_id` | `permit_id` ke IKK |
| OKK | `beIKK.v_okk_detail` | `okk_id` | `ipk_id` ke IPK (cek juga permit_id) |
| Rekomendasi | `obds.ch_inspeksi_hazard` | `id_laporan` | PIC `kode_sid_pic`, site lokasi temuan |
| DMS | `dms_consolidation.dms_alert` | `id` | `alert_name_mapping_id`, `mine_operation_id`, `contractor_id` |
| DMS dimensions | `dms_consolidation.dms_alert_mapping`, `dms_mine_operation`, `dms_contractor` (schema sama) | `id` | `name` |
| Sleep | `obds.mv_fatigue_narkoba_kritis` | record pengukuran | `kode_sid`, `date`, `shift`, `jumlah_jam_tidur` |
| PVT | `bewell.cognitive_pvt_results` | test ID | `user_id`, `tested_at`; bridge user_id→SID pending |
| Speak Up | `obds.raw_data_speak_up` | `id` | `sid_karyawan__orang_yg_speak_up_`, `tanggal`, `shift_ke_`, `jenis_speak_up` |

Key wajib dinormalisasi trim, SID uppercase string (jangan numeric cast; pertahankan leading zero). Detail location ID cast konsisten Int64 atau string digit; reject invalid ID. Nama site `BMO 1`→`BMO1`, `BMO 2`→`BMO2`, `BMO 3`→`BMO3`; PMO→BMO1 **khusus RFID alignment**, bukan otomatis mengubah site dedicated semua domain. Alias HOTE→HO hanya jika referensi mapping resmi menyatakan demikian; simpan unmapped bucket.

## 4. Master populasi OHS dan site mapping

### 4.1 Source of truth Line Up

Sheet `Data Karyawan` kolom: `Kode SID`, `Nama`, `NIK`, `Departemen`, `Perusahaan`, `Level Jabatan`, `Jabatan Fungsional`, `Jabatan Struktural`, `Site Dedicated`, `Status Karyawan`, `Site RFID Dominan 3 Bulan`, `Site Final`. Abaikan baris kosong/footer. Status AKTIF dan SID valid; tidak mengambil seluruh pekerja OBDS. 101 SID unik. Gunakan `Site Final` paling kanan untuk grouping, bukan dominant RFID mentah atau dedicated. Jangan menghitung ulang dominant RFID 3 bulan untuk Line Up kecuali diminta memperbarui master. NIK tidak perlu dikirim ke frontend.

Override eksplisit yang dipertahankan dari instruksi pengguna:

| SID | Nama | Site Final | Site evaluasi | Gate diterima |
|---|---|---|---|---|
| 4FRDF | Heru Prasetya | HO | MARINE | Semua RFID valid |
| O7IYG | Ferry Eddyantha Ginting | HO | MARINE | Semua RFID valid |
| QQURV | Hasdiman Aludin | HO | MARINE | Semua RFID valid |
| 3PX6K | La Ode Amril Kasir | BMO3 | BMO3 | BMO3 |

Override diterapkan berdasarkan SID sebelum agregasi. Simpan `masterSite`, `site`, `expectedSite`, `override_reason`, `master_version`. Bila master terbaru kelak mengubah site ketiga personel, konfirmasi apakah override masih berlaku. BMO2 tetap dilaporkan sebagai BMO2, gate BMO1/PMO; gate BMO2 saja diperlakukan sebagai mismatch dalam baseline, bukan otomatis valid. BMO1 menerima BMO1/PMO. BMO3/GMO/LMO/SMO/HO/EKS memakai site masing-masing. Tiga personel MARINE menerima semua gate PASSED; jangan memperluas pengecualian ke seluruh personel tanpa persetujuan.

### 4.2 BeARC scope — jangan salah mereplikasi

**BASELINE:** Line Up sudah 101 SID, tetapi BeARC v0.9 masih mempertahankan hasil ekstraksi v0.8 (populasi BC Group/OHS berdasarkan departemen, plus pengecualian), **bukan intersection penuh master 101 SID**. Audit JSON menunjukkan 46 record BeARC (43 kandidat, 3 status non-kandidat), 6 SID BeARC tidak ada pada master Line Up; 6 SID yang cocok mempunyai site berbeda antar-domain. Jangan menyebut keduanya telah satu populasi sepenuhnya. Scope note HTML masih mengandung frasa awal "Satu master SID" yang bertentangan dengan kalimat terakhir; gunakan caveat yang benar.

**PRODUCTION:** usulan pemisahan `dim_person` (master), `eligible_bearc_daily/weekly` (eligibility dari view), `fact_bearc` (hasil). Jika pemilik menetapkan 101 SID sebagai scope kedua domain, lakukan left join master→BeARC, jangan menghilangkan personel not evaluated atau missing view; override site mapping yang sama untuk SID yang match, laporkan SID sumber di luar master ke audit. Jangan memaksa target BeARC bagi orang yang tidak eligible. Jalankan dual run dan minta approval sebelum mengganti angka resmi. Baseline replay tetap mempertahankan 27/17/15, bukan menghitung ulang memakai master 101 secara diam-diam.

## 5. Parameter 01 — Line Up Personnel

### 5.1 Grain dan join

Satu baris per SID master × tanggal kerja × shift × snapshot. Join roster SID+tanggal (LEFT), RFID SID dengan filter waktu (LEFT), offsite SID+tanggal (LEFT). Jangan inner join roster: orang tanpa roster harus tampil. Ambil semua scan untuk audit, valid = `CHECK IN` dan `PASSED` dalam window. CHECK OUT tidak menggantikan check-in dalam metrik ini. Gunakan satu SID unik, bukan jumlah scan. Status gate NOT PASSED tidak dihitung hadir. Jika ada NOT PASSED lalu PASSED, hadir valid; simpan kedua evidence. Bila ada scan gate sesuai dan berbeda, baseline menggunakan **any valid matching gate**, bukan latest gate saja; simpan waktu check-in yang mendukung alignment dan audit semua event.

### 5.2 SQL ekstraksi (source-backed template)

Excel dibaca adapter; kirim daftar SID sebagai array parameter; mapping site dilakukan di adapter agar tidak menulis tabel master ke OBDS.

```sql
WITH p AS (SELECT arrayJoin({sids:Array(String)}) AS sid),
r AS (
 SELECT sid, groupUniqArray(kode_roster) AS roster,
        groupUniqArray(status_roster) AS roster_status,
        max(is_hari_kerja) AS work_flag
 FROM obds.vw_roster_harian_eval
 WHERE tanggal=toDate({work_date:String}) AND sid IN (SELECT sid FROM p)
 GROUP BY sid
), a AS (
 SELECT kode_sid_pelapor AS sid,
   groupUniqArray(tuple(`site RFID`,toString(`date time`),`status_passed RFID`)) AS scans
 FROM obds.ch_rfid_sap_cuti_all_site
 WHERE jenis_data='RFID' AND `status_checkin_out RFID`='CHECK IN'
   AND `date time` >= toDateTime({shift_start_local:String},'UTC')
   AND `date time` < toDateTime({rfid_end_local:String},'UTC')
   AND kode_sid_pelapor IN (SELECT sid FROM p)
 GROUP BY sid
), o AS (
 SELECT kode_sid_pelapor AS sid,groupUniqArray(`kategory offsite`) AS offsite
 FROM obds.ch_rfid_sap_cuti_all_site
 WHERE jenis_data='OFFSITE' AND toDate(`date time`)=toDate({work_date:String})
   AND kode_sid_pelapor IN (SELECT sid FROM p)
 GROUP BY sid
)
SELECT p.sid,r.roster,r.roster_status,r.work_flag,a.scans,o.offsite
FROM p LEFT JOIN r ON p.sid=r.sid LEFT JOIN a ON p.sid=a.sid
LEFT JOIN o ON p.sid=o.sid ORDER BY p.sid;
```

Confirm field `kategory offsite` (spelling sumber) dan status enum dengan DESCRIBE. View union sudah meng-expand offsite harian; jika raw episode digunakan, filter tanggal berada dalam start/end (inclusive), dedup episode dan terbaru per SID+tanggal; jangan hanya filter start date. Multiple roster code pada tanggal sama → conflict dan review; jangan pakai `any()` tanpa audit. Jika work_flag berbeda dari kode D/N, flag, jangan menebak. Window awal/akhir tetap untuk check-in, bukan status keberadaan saat ini.

### 5.3 Calculation engine

```python
valid_scans = [e for e in scans if e.status == 'PASSED']
present = len(valid_scans) > 0
unknown = not roster_codes or roster_conflict
planned = (not unknown and roster_code.startswith('D' if shift == 1 else 'N')
           and not valid_offsite)
# baseline D* / N*; production cross-check is_hari_kerja + roster status
matched = any(is_allowed_gate(person, normalize_rfid(e.site)) for e in valid_scans)
aligned = planned and matched
mismatch = planned and present and not matched
missing = planned and not present
outside = (not unknown) and (not planned) and present
not_scheduled = (not unknown) and (not planned) and not present
```

Offsite valid mengeluarkan personel dari denominator planned, bukan menghapus record master. OFF/CT/I/S/N pada Shift 1 bukan gap roster siang. Jika offsite/roster malam tetapi scan valid, kategorikan check-in di luar roster dan verifikasi penugasan. Roster kosong+RFID valid adalah `Roster belum tersedia`, bukan outside. Prioritas status: unknown → planned/aligned → planned/mismatch → planned/missing → outside → tidak terjadwal. Semua status mutually exclusive. Untuk production, status unknown dapat mengandung indikasi data konflik, jangan menganggap planned false sama dengan tidak dijadwalkan.

| KPI | Formula |
|---|---|
| Total personel check-in RFID | COUNT DISTINCT SID `present` |
| Personel roster | COUNT SID `planned` |
| Hadir sesuai roster | COUNT SID `aligned` |
| Attendance sesuai roster % | aligned / planned × 100 |
| Belum check-in sesuai roster | planned − aligned = missing + mismatch |
| Belum sesuai roster % | (planned − aligned)/planned × 100 |
| Check-in di luar roster | COUNT SID `outside` |
| Check-in beda site | COUNT SID `mismatch` |
| Belum check-in valid | COUNT SID `missing` |
| Roster belum tersedia | COUNT SID `unknown` |
| Check-in dengan roster belum tersedia | COUNT SID `unknown AND present` |

Hindari redaksi yang menyatakan semua 25 belum memiliki scan: 21 belum scan valid, 4 sudah scan tapi beda site. `present = aligned + mismatch + outside + unknown_present`. `planned = aligned + mismatch + missing`. Full master = aligned+mismatch+missing+outside+not_scheduled+unknown. Semua agregasi site memakai `Site Final`+override, bukan site gate scan. Lihat fixture §13.

### 5.4 Output dan action

Executive detail: seluruh master, nama/SID/site evaluasi/site master/roster/RFID/waktu/status offsite/status/scan NOT PASSED. Filter semua, gap, missing, mismatch, outside, unknown, off, hadir; 25/50/semua baris; search nama/SID/site. Action hanya missing/mismatch/outside/unknown; 31 record baseline; tombol Lihat semua personel menuju Executive. Jangan memberi tindakan palsu pada personel comply. PIC jika belum terpetakan tulis belum terpetakan; tidak mengarang PIC.

## 6. Parameter 02 — Potential Banned (BeARC)

### 6.1 Grain, eligibility dan konsep

Daily: tanggal kerja, semua shift di view (dashboard tidak memfilter shift), distinct SID kandidat. Weekly: `minggu mulai` WTD, distinct SID kandidat. Join berdasarkan SID setelah normalisasi; satu record UI per SID, flags `daily`, `weekly` dapat bersamaan. Jumlah orang gabungan = distinct union, bukan W+D. Kandidat potential berbeda dari actual banned dan bukan otomatis pelanggaran saat window berjalan. `is_banned=1` dari materialized source dipakai sebagai kandidat baseline. Ambil `status banned`, `status roster`, `status kehadiran`, `status rfid`, job layer dan target sumber, bukan memberi target seragam. `NOT EVALUATED` ≠ comply. Daily RFID dan SAP dapat menjadi penyebab berbeda; dashboard v0.9 fokus pada kebutuhan SAP, tetapi production harus mengekspos rule reason (RFID, SAP, TBC, real time, post event) secara terpisah dan tidak mengarang kekurangan SAP jika flag bersumber RFID.

### 6.2 SQL Daily dan Weekly (scope parameterized)

```sql
-- Daily: tarik seluruh row eligible/ noneligible untuk audit, bukan hanya kandidat.
SELECT `sid pelapor all karyawan` AS sid, `pelapor all karyawan` AS nama,
 `site dedicated pelapor all karyawan` AS source_site,
 `departement pelapor all karyawan` AS dept, `tanggal kerja`, shift,
 `kode roster`, `status roster`, `status kehadiran`, `status rfid`,
 `status banned`, is_banned, last_update,
 `n obs oak` AS obs_actual, `target obs oak` AS obs_target,
 `n ins` AS ins_actual, `target ins` AS ins_target,
 `n hzr` AS haz_actual, `target hzr` AS haz_target
FROM obds.ch_banned_layer_daily
WHERE `tanggal kerja`=toDate({work_date:String})
 AND `sid pelapor all karyawan` IN {bearc_scope:Array(String)};

-- Weekly
SELECT `sid pelapor all karyawan` AS sid, `pelapor all karyawan` AS nama,
 `site dedicated pelapor all karyawan` AS source_site,
 `minggu mulai`, `status banned`, is_banned, last_update,
 `n obs oak` AS obs_actual, `target obs oak` AS obs_target,
 `n ins` AS ins_actual, `target ins` AS ins_target,
 `n hzr` AS haz_actual, `target hzr` AS haz_target,
 `n coach` AS coach_actual, `target coach` AS coach_target,
 `n tbc ok` AS tbc_actual, `target tbc` AS tbc_target,
 `n real time` AS rt_actual, `target real time` AS rt_target,
 `n post event` AS pe_actual, `target post event` AS pe_target
FROM obds.ch_banned_layer_weekly
WHERE `minggu mulai`=toDate({week_start:String})
 AND `sid pelapor all karyawan` IN {bearc_scope:Array(String)};
```

Baseline scope lama dibentuk dari BC/MK = BC dan departemen regex `SAFETY|ER&SS|ER & SS|OHS` (uppercase), plus SID pengecualian. Master BC Group hanya scope personel, bukan filter coverage/rekomendasi. Production scope harus dikonfigurasi dan disetujui, bukan tersembunyi di SQL. Jika view punya >1 row per SID per periode, audit `last_update`, shift, eligibility dan conflict; dedup versi identik dengan key+latest, lalu bentuk satu SID flag `any(is_banned=1)` hanya setelah aturan penggabungan shift tervalidasi. Jangan SUM target antar-row yang ternyata duplikat snapshot.

### 6.3 Repeat Weekly L4W

Baseline: kandidat Weekly saat ini yang memiliki histori `automation_status='SUCCESS'` pada log weekly dalam empat minggu selesai sebelumnya (W46–49; 8 Nov inklusif sampai 6 Des eksklusif). `priorWeeklyBans` = distinct `tanggal_kerja` historis; `repeat` = 1 bila kandidat weekly dan jumlah histori >0. Ini adalah jumlah **personel repeat**, bukan jumlah event. Query baseline historis memakai SUCCESS tanpa filter tambahan `banned_status`; production wajib membuktikan bahwa SUCCESS benar-benar aksi ban, bukan unban atau jenis action lainnya, dan canonical week key benar.

```sql
SELECT sid,uniqExact(tanggal_kerja) AS prior_weekly_bans
FROM app_mixer_besentry.sid_pengawas_weekly_banned_log
WHERE tanggal_kerja >= subtractWeeks(toDate({week_start:String}),4)
  AND tanggal_kerja < toDate({week_start:String})
  AND automation_status='SUCCESS'
  AND sid IN {weekly_candidate_sids:Array(String)}
GROUP BY sid;
```

Untuk production repeat actual, audit log event action, status, tanggal kerja dan WP actual ban/unban; bila perlu filter `banned_status` setelah enum tervalidasi, dedup event/period. Jangan mencampurkan histori Daily ke Repeat Weekly. `repeat <= weekly`.

### 6.4 Gap calculation

Untuk setiap parameter p:

```text
actual[p] = nilai source n_* yang sah
 target[p] = nilai target_* dari source eligibility
 gap[p] = max(target[p] − actual[p], 0) jika keduanya tersedia dan applicable
 gap_site[p,period] = SUM(gap[p] per kandidat unique SID applicable)
```

OBS = Observasi/OAK, INS = Inspeksi, HAZ = Hazard, COACH = Coaching, TBC = TBC valid (`n tbc ok`), RT = Real Time, PE = Post Event. Target 0 = tidak ada requirement, jangan menyebut 14/0 sebagai 100% compliance. Unknown target/actual = null. Jangan menutupi kekurangan antar-personel menggunakan surplus laporan orang lain. Tampilkan actual/target, gap, reason dan deadline. Actual Ban dan Potential Ban tidak dijumlahkan. Rule cut-off BeARC historis: daily shift siang 00.00, malam 12.00; weekly Senin 18.00; ini bukan window dashboard. Validasi kalender tanggal evaluasi dan versi rule resmi sebelum menetapkan deadline numerik; v0.9 hanya menampilkan `Cut-off sesuai rule BeARC`.

Baseline 27 Weekly, 17 Daily, 15 Repeat, 43 unique kandidat (overlap 1), 3 record non-kandidat. General tampil jumlah orang per site; Strategic tampil kebutuhan SAP agregat per site + breakdown individu di web. Kekurangan SAP tidak otomatis sama dengan jumlah kandidat. **Audit redaksi:** pada BMO1 ada Ovan (COACH +2) dan Sepriyanto (TBC +2); jangan menyalin baris agregat WA lama jika tidak sesuai detail terbaru. Generator production harus menghitung dari fakta, tidak mengandalkan teks statis.

## 7. Parameter 03 — Project Tracker

### 7.1 Grain dan source

`app_mixer_besentry.ProjectIssueTracker`, unique `TrackerId`; latest per TrackerId (check `LastUpdated`, `_airbyte_extracted_at`, deterministic tie-breaker). Site = `Site` project, bukan site PIC. `PICName` fallback `ProjectLeaderName`, lalu `OwnerName` jika tersedia dan disetujui; tampilkan PIC belum terpetakan bila kosong. Jangan join berdasarkan judul. Data snapshot terakhir masih 01.03 WITA, query ulang tidak berarti sync baru. Baseline detail 18 belum closed; closed 204 hanya agregat. Judul dari `ProjectIssueName`; description pada seluruh 18 row baseline mengulang judul, **bukan deskripsi lengkap**.

```sql
SELECT TrackerId,Site,ProjectIssueName,Title,PICName,ProjectLeaderName,
       PICEmpId,PICSiteDedicated,Status,DueDate,CurrentPercentComplete,
       DescriptionProject,Description,CurrentRemarks,ProgressUpdate,
       LastUpdated,_airbyte_extracted_at
FROM app_mixer_besentry.ProjectIssueTracker;
```

Adapter pilih versi terbaru per ID; parse DueDate sebagai tanggal kalender pada baseline. `CurrentPercentComplete` adalah source progress, bukan turunan jumlah closed. Jika source kosong, tampilkan null. Simpan raw `Status`.

```text
closed = normalized(Status) == 'CLOSED'
days_remaining = due_date - as_of_calendar_date
Overdue = not closed AND due_date valid AND days_remaining < 0
Due <3 hari = not closed AND 0 <= days_remaining < 3
On Going = not closed AND days_remaining >= 3
Unknown due = not closed AND due_date missing/invalid
Completion rate = unique closed / unique total * 100
Overdue days = max(-days_remaining,0)
```

HTML menyimpan `hours=days_remaining*24` untuk sorting; bukan jam kejadian aktual bila due date tanpa timestamp. Jangan menampilkan durasi jam presisi palsu. Jika future source menyediakan timestamp valid, due window rolling 72 jam merupakan definisi baru; jangan campur dengan basis kalender. Contoh 10 Des: due 10–12 Des termasuk, 13 Des tidak. Status On Going dengan due lewat tetap overdue; Closed selalu dikeluarkan dari queue. PIC accountability COUNT DISTINCT tracker ID per PIC dan status; filter site konsisten. Production tarik seluruh populasi, deskripsi/progress/histori asli, bukan mengisi placeholder dengan judul. Baseline 222 total, 204 closed, 18 open (6 OD, 0 due <3 hari, 12 ongoing); completion 91,9%.

## 8. Parameter 04 — Coverage Area

### 8.1 Denominator dan join

Grain `Id_Detil_Lokasi` aktif unik. Join master `obds.ALL_SITE.Id_Detil_Lokasi` ke `obds.ch_rfid_sap_cuti_all_site.id detail lokasi`. Dua detail lokasi bernama sama tetap berbeda bila ID berbeda. Ambil site/kategori/PIC dari master, jangan dari nama pelapor atau site RFID. Baseline `Status_Detail_Lokasi='Aktif'`, ID numeric >0, critical = `Area_Kritis` nonempty. **PENDING:** nilai nonempty seperti `Tidak`, `#N/A`, `#REF!` jika ada tidak boleh otomatis menjadi kritis pada production; audit distinct enum dan tetapkan whitelist resmi. Konflik satu ID dengan >1 site/PIC/kategori harus ditandai. Baseline memakai `any(Site/Detail_Lokasi/PIC)` dan max critical; production gunakan master latest effective-date dengan duplicate conflict audit.

SAP coverage baseline dari seluruh pelapor dengan SID tidak kosong dan ID cocok; jenis data `OBSERVASI`, `OBSERVASI AREA KRITIS`, `HAZARD`, `INSPEKSI`, `COACHING`. Tidak memfilter shift, tidak hanya OHS, tidak ada filter approved/valid formal lain yang telah dibuktikan. Validasi rule resmi SAP eligible (termasuk OAK/TBC bila disyaratkan, status, lokasi histori, actor/layer); jangan menambahkan atau menghapus jenis data diam-diam. `date time` menentukan periode kejadian, `date submit` menentukan sudah tersedia pada cutoff; event sebelum cutoff tapi submit sesudah cutoff tidak boleh masuk snapshot saat itu. Master saat ini bukan master historis otomatis; untuk reconstruct WTD simpan master snapshot/histori effective date.

### 8.2 SQL full universe (detail, bukan hanya gap)

```sql
WITH loc AS (
 SELECT toInt64OrNull(toString(Id_Detil_Lokasi)) AS detail_id,
   any(Site) AS site,any(Detail_Lokasi) AS detail,
   max(toUInt8(notEmpty(ifNull(Area_Kritis,'')))) AS critical,
   any(PIC_Detail_Lokasi) AS pic,
   uniqExact(Site) AS site_versions,uniqExact(Area_Kritis) AS cat_versions
 FROM obds.ALL_SITE
 WHERE Status_Detail_Lokasi='Aktif'
   AND toInt64OrNull(toString(Id_Detil_Lokasi))>0
 GROUP BY detail_id
), sap AS (
 SELECT toInt64OrNull(toString(`id detail lokasi`)) AS detail_id,
   count() AS n_wtd, max(`date time`) AS last_sap,
   countIf(`date time` >= toDateTime({day_start_local:String},'UTC')
       AND `date time` < toDateTime({day_end_local:String},'UTC')) AS n_daily
 FROM obds.ch_rfid_sap_cuti_all_site
 WHERE `date time` >= toDateTime({week_start_local:String},'UTC')
   AND `date time` < toDateTime({cutoff_local:String},'UTC')
   AND `date submit` < toDateTime({cutoff_local:String},'UTC')
   AND jenis_data IN ('OBSERVASI','OBSERVASI AREA KRITIS','HAZARD','INSPEKSI','COACHING')
   AND notEmpty(ifNull(kode_sid_pelapor,''))
   AND toInt64OrNull(toString(`id detail lokasi`))>0
 GROUP BY detail_id
)
SELECT loc.*,ifNull(sap.n_wtd,0) AS sap_wtd,
       ifNull(sap.n_daily,0) AS sap_daily,sap.last_sap,
       ifNull(sap.n_wtd,0)=0 AS wgap,
       critical=1 AND ifNull(sap.n_daily,0)=0 AS dgap
FROM loc LEFT JOIN sap USING (detail_id)
SETTINGS join_use_nulls=1;
```

`day_end_local` = midnight following work_date, cap via cutoff filter. Khusus snapshot Shift 2 lintas tanggal minggu, WTD target harus mengikuti week_start yang disetujui; jangan tanpa sadar memasukkan minggu berikutnya. Gunakan `n_wtd>0` (explicit count) daripada `last_sap IS NULL` jika setting default join menghasilkan zero timestamp. Untuk audit kinerja SAP lanjut simpan source report IDs dan last SAP; source union tidak semua memiliki ID laporan uniform, validasi grain per jenis. Jika query menghasilkan >1 row per detail_id, fail validation sebelum agregat.

### 8.3 Rumus

```text
critical_total = COUNT unique detail_id WHERE critical=1
critical_covered_wtd = COUNT critical AND sap_wtd>0
noncritical_total = COUNT WHERE critical=0
noncritical_covered_wtd = COUNT noncritical AND sap_wtd>0
critical_covered_daily = COUNT critical AND sap_daily>0
gap_critical_wtd = critical_total - critical_covered_wtd
gap_noncritical_wtd = noncritical_total - noncritical_covered_wtd
gap_critical_daily = critical_total - critical_covered_daily
rate = respective covered / respective total *100
```

Hanya Daily kritis. **Tidak ada critical coverage Shift 1/2**, tidak filter `Status_Aktifitas_Malam` pada versi ini. Nonkritis Daily N/A. Gap WTD dan Daily bisa overlap. Action queue satu detail ID per row dengan flags, bukan jumlah tiga KPI dijumlahkan. Baseline: 119 kritis +1226 nonkritis = 1345 master aktif, 116/119 WTD kritis, 1201/1226 WTD nonkritis, 73/119 Daily kritis. Gap 3+25+46 =74 indikasi periode, tetapi 3 overlap Daily & WTD → 71 unique detail gap. Action priority Daily kritis, WTD kritis, WTD nonkritis. Belum tercover saat pagi adalah kebutuhan pemenuhan berjalan, bukan ketidakpatuhan akhir hari. Baseline detail hanya 71 gap, tidak seluruh 1345 lokasi; production harus tarik full universe agar Executive menunjukkan comply maupun gap.

## 9. Parameter 05 — IKK Aktivitas & OKK Tercatat

### 9.1 Grain dan period

IKK (`permit_id`) 1:N IPK (`ipk_id`) 1:N OKK (`okk_id`). Jangan join ketiganya lalu COUNT(*) atau menghitung satu OKK wajib per IKK. Evaluasi berdasarkan IPK beraktivitas (`ipk_job_status IN RUNNING,FINISHED,CLOSED`) yang beririsan dengan tanggal kalender 00.00 hingga cutoff, bukan seluruh IKK approved/valid dan bukan hanya IPK dimulai hari ini. IPK lintas tengah malam termasuk bila masih overlap. Exclude NOT_STARTED / cancelled sesuai rule aktual. `RUNNING` IKK = terdapat ≥1 IPK RUNNING. IKK approved tetapi belum bekerja bukan otomatis gap OKK. Koreksi v0.8: timestamp IPK terbukti diperlakukan wall-clock WITA, jangan konversi ulang. Status OKK SUBMITTED berarti record tercatat, bukan approval atau compliance. Join per IPK terkait, bukan sekadar permit_code.

### 9.2 SQL template agregasi IPK→IKK

```sql
WITH p AS (
 SELECT DISTINCT permit_id,ipk_id,ra_site_name,permit_code,ipk_job_status,
        supervisor_employee_name,ipk_start,ipk_end
 FROM beIKK.v_ipk_detail
 WHERE ipk_start < toDateTime({cutoff_local:String},'UTC')
   AND (ipk_end >= toDateTime({day_start_local:String},'UTC')
        OR ipk_start >= toDateTime({day_start_local:String},'UTC'))
   AND ipk_job_status IN ('RUNNING','FINISHED','CLOSED')
), o AS (
 SELECT ipk_id,uniqExact(okk_id) AS total,
        groupUniqArray(okk_status) AS states
 FROM beIKK.v_okk_detail
 WHERE ipk_id IN (SELECT ipk_id FROM p)
 GROUP BY ipk_id
), i AS (
 SELECT permit_id,any(job_name) AS job,any(company_name) AS company,
        any(location_detail_name) AS loc
 FROM beIKK.v_ikk_detail WHERE permit_id IN (SELECT permit_id FROM p)
 GROUP BY permit_id
)
SELECT p.ra_site_name,p.permit_id,p.permit_code,any(i.job) AS job,
 any(i.company) AS company,any(i.loc) AS detail_lokasi,
 groupUniqArray(p.supervisor_employee_name) AS supervisors,
 uniqExact(p.ipk_id) AS ipk_count,
 uniqExactIf(p.ipk_id,p.ipk_job_status='RUNNING') AS running_count,
 uniqExactIf(p.ipk_id,ifNull(o.total,0)>0) AS ipk_with_okk,
 sum(ifNull(o.total,0)) AS okk_count,
 groupUniqArrayArray(o.states) AS okk_states,
 groupUniqArray(p.ipk_job_status) AS ipk_states
FROM p LEFT JOIN o ON p.ipk_id=o.ipk_id
LEFT JOIN i ON p.permit_id=i.permit_id
GROUP BY p.ra_site_name,p.permit_id,p.permit_code;
```

Template follows baseline; sebelum production, dedup IPK by ipk_id/latest `updated_at` (distinct row tidak cukup jika versi berbeda) dan OKK by okk_id/latest; cek cross-permit integrity. Hitung OKK total dari daftar unique OKK IDs agar tidak double jika parent IPK konflik. Jika end time null untuk RUNNING, tentukan overlap dengan status dan approved effective window, bukan menebak end. Batas >= pada baseline termasuk end tepat 00.00; rekomendasi production gunakan overlap strict `end>day_start` bila end bersifat eksklusif, UAT kasus boundary. Pastikan OKK yang dibuat setelah cutoff tidak masuk replay; source latest mungkin tidak menyimpan histori, sehingga gunakan snapshot asli. `ra_site_name` berasal dari IPK (field ditemukan dalam query pengembangan). Tarik juga detail child IPK dan OKK untuk drill-down (bukan hanya agregat).

### 9.3 Formula dan penamaan

```text
IKK beraktivitas = COUNT DISTINCT permit_id dengan qualifying IPK
Total IPK = COUNT DISTINCT ipk_id terkait
IKK RUNNING = COUNT permit_id dengan running_count>0
IKK seluruh IPK memiliki OKK = COUNT permit_id dengan ipk_count>0 AND ipk_with_okk=ipk_count
Record availability rate = IKK seluruh IPK memiliki OKK / IKK beraktivitas ×100
Gap verifikasi record = IKK beraktivitas − IKK seluruh IPK memiliki OKK
```

Partial coverage (1 dari 2 IPK memiliki OKK) masuk verifikasi, meskipun ada satu OKK pada permit. Label harus "IKK dengan seluruh IPK memiliki record OKK" atau "OKK tercatat", bukan "OKK Compliance". Jika 0 IPK denominator N/A. Baseline 24 IKK, 28 IPK, 17 IKK running, 21 IKK semua IPK ada OKK, 3 perlu verifikasi. GMO dan LMO pekerjaan RUNNING diprioritaskan; MARINE finished review histori. PENDING: rule requirement OKK menurut tipe pekerjaan, tahapan, kewajiban per IPK, approval/compliance, status checklist, evidence. Jangan menyatakan 87,5% sebagai final compliance. Production compliance hanya setelah requirement engine disepakati:

```text
eligible_requirement = unit requirement resmi yang wajib dipenuhi (grain ditetapkan pemilik)
compliance = requirement terpenuhi dan tervalidasi / eligible_requirement
```

Detail Executive seluruh IKK/IPK/OKK; Action fokus record belum lengkap/requirement belum terverifikasi; jangan menginstruksikan pembuatan laporan retrospektif yang tidak valid.

## 10. Parameter 06 — Tindak Lanjut Rekomendasi

### 10.1 Scope, grain, filter

`obds.ch_inspeksi_hazard`, seluruh PIC semua departemen/perusahaan (tidak hanya OHS). Site dari laporan temuan, PIC dari `nama_pic`/`kode_sid_pic`; jangan reassign site berdasarkan master PIC. Grain baseline `id_laporan`; jika satu laporan memiliki >1 rekomendasi/PIC, audit apakah key resmi rekomendasi lebih granular sebelum mengubah denominator. Due berdasarkan `tanggal_janji_penyelesaian` bertipe tanggal kalender. As-of date 10 Des → 10,11,12 Des. `OPEN`, `PROGRESS`, `REJECT 2`, `REJECT 3` sebagai status perlu tindak lanjut. `DONE` terpisah (menunggu verifikasi), CLOSED bukan outstanding. Unknown status/invalid due → audit, bukan nol. Tidak mengisi jam deadline jika sumber hanya tanggal.

```sql
-- Full detail, jangan LIMIT 2 BY site pada production.
SELECT site,id_laporan,jenis_laporan,nama_pic,kode_sid_pic,
       departemen_pic,perusahaan_pic,tanggal_janji_penyelesaian,
       tanggal_aktual_penyelesaian,status_laporan,
       deskripsi_temuan,uraian_temuan_tindak_lanjut,tindakan_perbaikan
FROM obds.ch_inspeksi_hazard
WHERE tanggal_janji_penyelesaian >= toDate({as_of_date:String})
  AND tanggal_janji_penyelesaian < addDays(toDate({as_of_date:String}),3)
  AND status_laporan IN ('OPEN','PROGRESS','REJECT 2','REJECT 3','DONE')
ORDER BY tanggal_janji_penyelesaian,id_laporan;

-- Agregat baseline (pastikan tidak ada status konflik pada satu id_laporan)
SELECT site,
 uniqExactIf(id_laporan,status_laporan IN ('OPEN','PROGRESS','REJECT 2','REJECT 3')) AS due,
 uniqExactIf(id_laporan,status_laporan='DONE') AS pending_verify
FROM obds.ch_inspeksi_hazard
WHERE tanggal_janji_penyelesaian >= toDate({as_of_date:String})
 AND tanggal_janji_penyelesaian < addDays(toDate({as_of_date:String}),3)
GROUP BY site;
```

Jika source tidak memiliki versi/timestamp update status yang dapat dipakai, cek conflict ID/PIC/site/status dan jangan memilih `any()` sembarang. Gunakan snapshot query sebagai as-of aktual, bukan merekonstruksi historical status dari latest view. Due count = unique outstanding ID in date range. Pending verification = unique DONE in same range. Overdue sebelum as_of_date adalah metrik terpisah **belum diekstrak untuk v0.9** (JS `calc('rec')` mengisi indeks lain nol; jangan tampilkan sebagai zero actual). Closure rate memerlukan denominator/cohort terdefinisi, belum tersedia. Baseline 484 due, 231 DONE; hanya 18 detail (2 per site). Action detail count berbeda dari KPI; label `18/484 detail tersedia`. WA strategic satu item earliest due per site + jumlah sisanya. Prioritaskan keselamatan/risiko kritis bila data severity tersedia, bukan hanya urutan ID.

## 11. Parameter 07 — True Alert Fatigue DMS

### 11.1 Source, filter, join

Raw `dms_consolidation.dms_alert` alias a; `a.alert_name_mapping_id=m.id` ke `dms_alert_mapping`, `a.mine_operation_id=op.id` ke `dms_mine_operation`, `a.contractor_id=c.id` ke `dms_contractor`. Grain unique alert `a.id` (bukan unique driver). Gunakan `l1_context_status=true` (bukan L2 atau semua raw) dan kategori fatigue `Menguap`, `Menutup Mata`. Filter event window shift UTC (convert batas monitoring WITA menjadi UTC), dan shift sumber hanya jika konsisten; simpan mismatch `a.shift` vs computed shift untuk audit. Baseline fallback Shift 2 sebelumnya, 4 alert (2 BMO2, 2 GMO). Data Shift 1 belum mencakup window. Jangan menampilkan fallback sebagai alert Shift 1 atau menyimpulkan nol alert. Freshness event vs ingestion berbeda. Jika data fresh dan query lengkap memang 0, boleh tampil nol.

```sql
SELECT a.id AS alert_id,a.driver_sid,a.driver_name,a.vehicle_no,a.shift,
       a.event_time,toTimeZone(a.event_time,'Asia/Makassar') AS event_wita,
       a.speed_gps,m.name AS alert_name,op.name AS site,c.name AS contractor,
       a.l1_context_status,a._airbyte_extracted_at
FROM dms_consolidation.dms_alert a
LEFT JOIN dms_consolidation.dms_alert_mapping m ON a.alert_name_mapping_id=m.id
LEFT JOIN dms_consolidation.dms_mine_operation op ON a.mine_operation_id=op.id
LEFT JOIN dms_consolidation.dms_contractor c ON a.contractor_id=c.id
WHERE a.event_time>=toDateTime({start_utc:String},'UTC')
  AND a.event_time<toDateTime({end_utc:String},'UTC')
  AND a.l1_context_status=true
  AND m.name IN ('Menguap','Menutup Mata')
  AND a.shift={source_shift:UInt8}
ORDER BY a.event_time;
```

Dedup latest record per a.id, validate dimension key uniqueness. Source shift type/enum harus dicek; bila berbeda adapt binding. Jika shift code mengikuti jadwal 07/19, sementara dashboard 05/17, audit overlap terlebih dahulu dan jangan drop event valid tanpa kebijakan eksplisit. KPI total alerts = distinct alert ID, drivers = distinct SID valid, moving = count unique alert dengan speed_gps>0 (null speed unknown), repeat driver = driver dengan >1 alert pada periode yang disebutkan; metrik driver/moving/repeat merupakan extension, bukan KPI wajib v0.9. WA satu baris per alert: site | driver/unit | jenis alert | jam tidur | PVT | Speak Up. Tidak tampilkan status intervensi di WA sesuai feedback; tetap rekomendasikan verifikasi FTW sesuai prosedur dan tidak menjadikan pesan periodik pengganti intervensi langsung.

### 11.2 Enrichment fatigue (PENDING, tidak ada join berhasil pada baseline)

```sql
-- Jam tidur: kandidat event yang harus dipilih as-of alert, bukan langsung dijoin raw.
SELECT kode_sid,date,shift,jumlah_jam_tidur,sumber_data,tanggal_upload
FROM obds.mv_fatigue_narkoba_kritis
WHERE kode_sid IN {driver_sids:Array(String)}
  AND toDate(date) BETWEEN toDate({from_date:String}) AND toDate({to_date:String});

-- PVT: user_id bukan otomatis SID.
SELECT id,user_id,tested_at
FROM bewell.cognitive_pvt_results
WHERE tested_at>=toDateTime({from_utc:String},'UTC')
  AND tested_at<toDateTime({to_utc:String},'UTC');

-- Speak Up: SID karyawan yang speak up, bukan SID observer.
SELECT id,site,tanggal,shift_ke_,jenis_speak_up,
 `sid_karyawan__orang_yg_speak_up_`,
 `observer_speak_up__sid_pengawas_`,
 `alert__wajib_diisi_khusus_speak_up_dari_dms_`,data_status
FROM obds.raw_data_speak_up
WHERE `sid_karyawan__orang_yg_speak_up_` IN {driver_sids:Array(String)};
```

Join sleep via SID + actual work date/shift dan timestamp terdekat yang sah sebelum alert; jika beberapa sumber P2H/OPA/FTW, prioritas sumber resmi harus disepakati, bukan rata-rata. PVT perlu bridge authoritative `user_id → SID`, hasil/pass threshold dan test timestamp; gunakan latest eligible test sebelum alert sesuai validity window SOP. Jangan mengasumsikan PASS jika ada test. Speak Up perlu normalized SID, waktu, jenis fatigue, alert evidence/ID dan window yang sah; post-event boleh ditautkan sebagai follow-up terpisah dengan timestamp, bukan pre-event evidence. Bedakan "tidak ditemukan pada sumber lengkap" dari "belum terhubung/stale". Tidak ada hasil join yang tervalidasi di baseline, semua tidur null, PVT belum terhubung, Speak Up belum terverifikasi. Jangan menampilkan Yes/No atau jam tidur fiktif. Data individu kesehatan hanya untuk pengguna berwenang.

## 12. Output contract — payload, UI, dan generator WhatsApp

### 12.1 Kontrak existing HTML v0.9 (untuk compatibility)

HTML adalah standalone static JS. `const S` menyimpan snapshot; `const D=S.data`. Struktur berikut diturunkan langsung dari file, bukan rancangan hipotetis.

| Key | Isi |
|---|---|
| `S.sites` | BMO1, BMO2, BMO3, GMO, LMO, SMO, MARINE, HO, EKS |
| `S.data.line/ban/project/coverage/ikk/rec/dms` | Array record masing-masing domain |
| `S.cov[site]` | `[kritis_covered_wtd,kritis_total,nonkritis_covered_wtd,nonkritis_total,kritis_gap_daily,0,0]`; dua indeks terakhir legacy shift, jangan dipakai |
| `S.rec[site]` | Due count penuh |
| `S.pending[site]` | DONE pending verification penuh |
| `S.projecttot[site]` | `[closed,total]` |
| `S.scopeNotes[module]` | Provenance dan batasan per domain |
| `BRIEFS.executive/action` | String WA precomputed/statis; `brief(m)` mengembalikan string, bukan recompute dari filter. |

`calc()` existing: line menghitung boolean flags dari detail (11 posisi array; lihat di bawah); ban counts weekly, daily, sum repeat; project counts state Overdue/Due <3 hari dari detail dan closed/total dari `projecttot`; coverage membaca `S.cov`; IKK counts records, `okk`, runningCount>0, sum ipkCount; rec membaca `S.rec`/`S.pending` dan mengisi 0 di posisi metrik lain yang belum tersedia; dms menghitung jumlah record historis. Jangan menjadikan panjang array partial sebagai total populasi. Production sebaiknya memakai object bernama, bukan indeks numerik.

`calc('line')` urutan: `[aligned,planned,planned&&!aligned,mismatch,aligned,present,outside,missing,master_total,unknown,unknown_present]` (aligned terulang pada indeks 4 karena legacy). Gunakan semantic keys di implementasi baru. `calc('ban')=[weekly,daily,repeat,detail_count]`; `calc('project')=[overdue,due_lt3,closed,total]`; `calc('coverage')` 7 indeks sesuai tabel; `calc('ikk')=[permit_activity,permit_all_ipk_with_okk,permit_running,ipk_total]`; `calc('rec')=[due,0,0,due,pending]`; `calc('dms')=[alert_count,0,0]`. Nol legacy bukan metrik terverifikasi.

Common record fields: `id,module,site,title,pic,summary,action,deadline,state,priority`. ID UI yang berurutan seperti `ban-0001` bukan canonical ID lintas snapshot. Gunakan ID sumber yang stabil. Field khusus:

| Modul | Field existing penting |
|---|---|
| line | sid, masterSite, expectedSite, department, roster, rfid, checkin, offsite, present, aligned, planned, mismatch, missing, outside, unknown, note, events |
| ban | sid, daily, weekly, repeat, priorWeeklyBans, dailyValues, weeklyValues, role, roster, dailyStatus/weeklyStatus bila tersedia. Value array `[actual,target]`. |
| project | trackerId, sourceStatus, hours (hari×24), progress, description |
| coverage | detailId, critical, wgap, dgap, lastSAP, active |
| ikk | permit, activity, worksite, company, okkCount, ipkCount, runningCount, ipkWithOKK, okk, okkStatus, requirement |
| rec | reportId, sourceStatus, source, description, actionSource, company, department, hours |
| dms | sid, unit, alert, eventTime, speed, sleep, pvt, speak |

### 12.2 Kontrak production yang direkomendasikan

```json
{
  "schema_version": "1.0",
  "snapshot_id": "2026-12-10_S1_AWAL_r1",
  "work_date": "2026-12-10",
  "week_start": "2026-12-06",
  "shift": 1,
  "window": "awal",
  "scheduled_at": "2026-12-10T08:00:00+08:00",
  "captured_at": "2026-12-10T10:18:00+08:00",
  "master_version": "sha256:...",
  "rules_version": "approved-rules-version",
  "domains": {
    "line": {
      "status": "available",
      "event_cutoff": "2026-12-10T10:18:00+08:00",
      "source_watermark": null,
      "detail_complete": true,
      "metrics_by_site": {},
      "records": [],
      "validation": []
    }
  }
}
```

Repeat domain block untuk ban/project/coverage/ikk/rec/dms. `status`: available/partial/stale/unavailable/pending_validation; `source_watermark` dapat berupa object per table (event_max, submit_max, extract_max, refresh_max), timestamp dengan timezone semantik eksplisit. `detail_complete` mengindikasikan apakah seluruh universe/detail tersedia. Pisahkan `population_count`, `gap_count`, `detail_count`, `eligible_count` bila applicable. `null` berarti unknown, jangan serialize menjadi 0. `fallback_period` wajib untuk DMS. `scheduled_at != captured_at` perlu label "snapshot terlambat", bukan menyebut persis 08.00. `records` example kosong di atas hanya schema, bukan data live.

### 12.3 Action Register dan insight

Existing `isGap(r)=Boolean(r.action)`; Action memakai `all.filter(isGap)` dan filter site, parameter, PIC, search, priority. Action module order DMS → IKK → Coverage → Project → Rekomendasi → BeARC → Line Up. Sorting existing priority ascending, module, `hours`, site; coverage override sorting Daily gap dahulu lalu critical lalu site. Priority 1/2/3 adalah prioritas visual, **bukan risk score resmi**. DMS fallback harus diberi label histori meskipun ditampilkan pertama; jangan menganggap alert historis sebagai aktif tanpa evidence. Production: tentukan action type `fulfill`, `verify`, `follow_up`, `data_quality`; include source ID dan alasan. Gap diselesaikan dari sumber/record aktual, jangan mengubah status live hanya dengan klik HTML.

Existing `siteInsights`:

| Kondisi | Priority / tindakan |
|---|---|
| Gap kritis Daily >0 | 1; coverage SAP valid, sebut juga WTD gap jika ada |
| Kritis WTD gap tetapi Daily 0 | 2; penuhi WTD |
| IKK beraktivitas − OKK tercatat >0 | 1; verifikasi requirement/record sesuai tahapan |
| Belum sesuai roster / outside | 1 jika aligned/planned <50%, selain itu 2; rekonsiliasi roster/RFID/offsite |
| Potential banned | 2 jika Daily>0; selain itu 3; penuhi target applicable |
| Project | 2 jika overdue; selain itu 3; PIC recovery |
| Rekomendasi due | 3 (overdue 2 jika suatu saat tersedia) |
| Nonkritis WTD gap | 3; penuhi coverage |

Sort by priority; tampilkan insight utama ringkas (maksimal 2 awal per site, detail tambahan optional). Jika data tidak lengkap, tampilkan cakupan sumber alih-alih “tidak ada gap”. Jangan sum semua domain sebagai jumlah orang atau risk index; angka lintas domain hanya jumlah record action berbeda grain.

### 12.4 UI/UX yang harus dipertahankan

- Satu HTML/app, dua menu utama, deep links `?view=executive` / `?view=action&site=BMO1&tab=coverage` (cek adapter aktual query param `tab`). Hak akses divalidasi server, bukan oleh query param.
- Executive: overall KPI 6 parameter, Integrated Site Performance (box teks berwarna seragam, tanpa grafik attendance/achievement berulang), Project Accountability per PIC terpisah, actionable insight tiap site, detail tab seluruh parameter.
- Matrix: Line Up empat indikator, BeARC W/D/Repeat, Coverage Kritis WTD/Nonkritis WTD/Kritis Daily, IKK aktivitas/OKK tercatat, rekomendasi due. Header lengkap tanpa singkatan ambigu; warna hijau target tercapai, amber follow-up, merah prioritas, abu-abu N/A/unavailable. Warna bukan definisi compliance resmi; selalu tampilkan teks status.
- Action: site tabs All Site + 9 site; setelah pilih site, seluruh section parameter terbuka langsung; shortcut parameter memfilter section, bukan nested collapsible; secondary PIC/search/priority filter. Tidak ada drawer berulang; inline tambahan hanya bila informasi baru (deskripsi, histori, evidence). Record sederhana tampil langsung.
- Mobile 360/390/430 px: site tabs wrap/grid, compact stacked records dari tabel, sticky controls seperlunya, tanpa horizontal page overflow; aksesibilitas (label input, keyboard, focus, contrast); tanggal/shift/window konsisten. Detail Line Up 25/50/semua; no-data berbeda dari zero.
- CSV export harus mengikuti filter dan izin. Existing export record snapshot; production export mencantumkan snapshot_id dan source status. Jangan mengklaim filter site pada WA existing: teks `BRIEFS` bersifat All Site statis.

### 12.5 Template generator WA dinamis (production)

Gunakan satu fungsi `generate_brief(snapshot, audience)` setelah QA. Semua angka dan nama diturunkan dari fact dan metrics, jangan edit string manual. WA General 6 parameter: Line Up empat KPI dan per-site; BeARC Weekly/Daily/Repeat; Project OD/Due <3 hari per PIC; coverage WTD kritis/nonkritis dan Daily kritis; IKK aktivitas/record OKK; rekomendasi due All PIC. WA Strategic 7 parameter: Line Up gap/mismatch/outside per site; BeARC kebutuhan pemenuhan per site + prioritas individu; Project overdue/upcoming judul/PIC/due; Coverage detail lokasi kritis Daily dan WTD + nonkritis WTD ringkas; IKK pekerjaan perlu verifikasi OKK; rekomendasi prioritas per site; fatigue one-line per alert. Tidak ada DMS di General. Selalu sertakan tanggal kerja, shift, cutoff dan fallback bila stale. Contoh format existing tersedia di dua file TXT; angka baseline tidak disalin untuk hari baru.

```python
for site in ordered_sites:
    line = aggregate_line(snapshot.line, site)
    ban = aggregate_bearc(snapshot.ban, site)
    # kebutuhan = sum gap individu applicable, bukan jumlah orang * target default
    # Pilih maksimal 1–2 detail prioritas per site per kategori, sisanya +N lainnya
    # N = total unique gap eligible - jumlah item unik ditampilkan
    # Jika detail parsial, label N sebagai detail belum tersedia, bukan seolah full list
    # General menggunakan summary; Strategic menggunakan exception + action.
```

Pesan jangan memuat NIK atau data kesehatan di General. Strategic detail fatigue terbatas pengguna berwenang. Gunakan link privat ke snapshot atau current view yang jelas perbedaannya. WhatsApp group sending memerlukan channel/integrasi yang memang mendukung grup tersebut dan otorisasi; generator/copy TXT bukan otomatisasi pengiriman.

## 13. Regression fixture dari HTML v0.9 (hasil audit ulang)

Tabel di bawah dihitung ulang langsung dari payload HTML, **bukan live query baru**. Gunakan untuk regression compatibility mode. Jangan mengharapkan angka sama setelah production correction atau refresh data. Cutoff berbeda per domain sesuai §2.1.

### 13.1 Line Up

| Site | Master | Roster | RFID valid | Sesuai | Belum sesuai | Missing | Mismatch | Outside | Unknown | Unknown+RFID |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| BMO1 | 18 | 11 | 11 | 10 | 1 | 1 | 0 | 1 | 0 | 0 |
| BMO2 | 15 | 13 | 9 | 6 | 7 | 4 | 3 | 0 | 0 | 0 |
| BMO3 | 6 | 4 | 3 | 3 | 1 | 1 | 0 | 0 | 0 | 0 |
| GMO | 14 | 10 | 9 | 6 | 4 | 4 | 0 | 2 | 1 | 1 |
| LMO | 12 | 6 | 6 | 4 | 2 | 1 | 1 | 0 | 1 | 1 |
| SMO | 8 | 6 | 5 | 5 | 1 | 1 | 0 | 0 | 0 | 0 |
| MARINE | 3 | 3 | 0 | 0 | 3 | 3 | 0 | 0 | 0 | 0 |
| HO | 25 | 24 | 18 | 18 | 6 | 6 | 0 | 0 | 1 | 0 |
| EKS | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| ALL | 101 | 77 | 61 | 52 | 25 | 21 | 4 | 3 | 3 | 2 |

Total attendance sesuai roster 52/77 = 67,5%; belum sesuai 25/77 = 32,5%. RFID valid 61 = 52+4+3+2; master 101 = 52+21+4+3+18+3. Action line = 21+4+3+3=31.

### 13.2 BeARC dan Project

| Site | Weekly | Daily | Repeat | Detail BeARC | Project OD | Project due <3 | Closed | Project total |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| BMO1 | 2 | 3 | 0 | 5 | 1 | 0 | 8 | 9 |
| BMO2 | 2 | 4 | 1 | 6 | 0 | 0 | 8 | 9 |
| BMO3 | 3 | 0 | 1 | 4 | 0 | 0 | 7 | 7 |
| GMO | 1 | 2 | 1 | 3 | 0 | 0 | 2 | 2 |
| LMO | 6 | 2 | 4 | 8 | 0 | 0 | 1 | 1 |
| SMO | 2 | 2 | 0 | 4 | 0 | 0 | 5 | 5 |
| MARINE | 2 | 0 | 1 | 4 | 0 | 0 | 19 | 22 |
| HO | 9 | 4 | 7 | 12 | 5 | 0 | 154 | 167 |
| EKS | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| ALL | 27 | 17 | 15 | 46 | 6 | 0 | 204 | 222 |

43 unique kandidat BeARC, overlap W/D=1. Detail 46 termasuk tiga non-kandidat. Project detail 18 belum closed.

### 13.3 Coverage

| Site | Kritis WTD | Nonkritis WTD | Kritis Daily | Gap kritis WTD | Gap nonkritis WTD | Gap kritis Daily | Unique detail gap |
| --- | --- | --- | --- | --- | --- | --- | --- |
| BMO1 | 10/10 | 185/190 | 7/10 | 0 | 5 | 3 | 8 |
| BMO2 | 22/22 | 198/198 | 11/22 | 0 | 0 | 11 | 11 |
| BMO3 | 3/5 | 26/26 | 3/5 | 2 | 0 | 2 | 2 |
| GMO | 19/20 | 143/160 | 10/20 | 1 | 17 | 10 | 27 |
| LMO | 30/30 | 275/275 | 20/30 | 0 | 0 | 10 | 10 |
| SMO | 19/19 | 164/164 | 11/19 | 0 | 0 | 8 | 8 |
| MARINE | 13/13 | 134/134 | 11/13 | 0 | 0 | 2 | 2 |
| HO | N/A | 23/24 | N/A | 0 | 1 | 0 | 1 |
| EKS | N/A | 53/55 | N/A | 0 | 2 | 0 | 2 |
| ALL | 116/119 | 1201/1226 | 73/119 | 3 | 25 | 46 | 71 |

### 13.4 IKK, rekomendasi dan DMS

| Site | IKK | IPK | IKK RUNNING | IKK OKK lengkap* | Gap record | Due rec | DONE | Detail rec | DMS histori |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| BMO1 | 0 | 0 | 0 | 0 | 0 | 72 | 35 | 2 | 0 |
| BMO2 | 4 | 6 | 3 | 4 | 0 | 75 | 37 | 2 | 2 |
| BMO3 | 0 | 0 | 0 | 0 | 0 | 20 | 11 | 2 | 0 |
| GMO | 8 | 8 | 7 | 7 | 1 | 122 | 64 | 2 | 2 |
| LMO | 6 | 7 | 5 | 5 | 1 | 51 | 44 | 2 | 0 |
| SMO | 5 | 6 | 2 | 5 | 0 | 49 | 9 | 2 | 0 |
| MARINE | 1 | 1 | 0 | 0 | 1 | 39 | 8 | 2 | 0 |
| HO | 0 | 0 | 0 | 0 | 0 | 44 | 20 | 2 | 0 |
| EKS | 0 | 0 | 0 | 0 | 0 | 12 | 3 | 2 | 0 |
| ALL | 24 | 28 | 17 | 21 | 3 | 484 | 231 | 18 | 4 |

*Lengkap dalam arti seluruh IPK ada record OKK, bukan compliance. Zero count pada site yang tidak memiliki record harus dibedakan dari site tidak tercakup.

### 13.5 Audit detail vs KPI

| Modul | Record tersimpan | Record action (Boolean(action)) | Cakupan detail |
| --- | --- | --- | --- |
| line | 101 | 31 | Full 101 master |
| ban | 46 | 43 | Kandidat dan 3 status tambahan; bukan full eligibility |
| project | 18 | 6 | Open saja |
| coverage | 71 | 71 | Gap saja |
| ikk | 24 | 3 | 24 permit agregat; child detail belum lengkap |
| rec | 18 | 18 | 2 prioritas/site |
| dms | 4 | 4 | Fallback Shift 2 |

Total action rows = 176 pada payload (termasuk 4 histori DMS dan 18 rekomendasi parsial). Ini bukan total seluruh gap populasi.

### 13.6 Fingerprint sumber

- `OHS_Intelligence_Center_Unified_v0.9_Actual_Shift1.html` SHA-256: `d0a7030b9a7b6999faf7ea427086faebb67207530a3d5b0380e774a2759519d7`
- `Data_Karyawan_Revisi_RFID(1).xlsx` SHA-256: `9121b1948254c25fc3d2f946c291fa6502bc0981f7b466c11e397e51fc1f75c9`
- `OHS_General_v0.9_10Des.txt` SHA-256: `712f78e42ef9b6a98beb510845f1182acf43553fa5c47bc943bde59ac2c0df16`
- `OHS_Strategic_v0.9_10Des.txt` SHA-256: `f11e1bfd15a1a964724774dacb374ee0627d1ee59f41f9e61f1f9798c57b3b62`

## 14. Pipeline refresh, snapshot history, dan automation

**Belum diaktifkan pada v0.9.** HTML hanya static snapshot. Rencana: refresh extract setiap 1 jam, snapshot dan WA pada 08/12/17/20/00/06 WITA. Jadwal fixed lebih sesuai shift dibanding interval 6 jam. Tidak mengklaim WhatsApp otomatis terkirim. Pisahkan refresh engine dari scheduler notification; jika data source update lebih jarang, tampilkan freshness, jangan ubah timestamp source menjadi waktu query.

```python
# Pseudocode orchestration
capture = clock_wita()
slot = resolve_scheduled_slot(capture, explicit_schedule)
master = load_approved_master(version)
for domain in domains:
    try:
        raw, watermark = read_only_extract(domain, slot, capture)
        canonical = transform_dedup_validate(raw, domain, master)
        metrics = aggregate(canonical, domain)
        persist_private_staging(domain, raw_manifest, canonical, metrics, watermark)
    except SourceFailure as e:
        mark_unavailable_or_use_explicit_last_good(domain, e)
qa = cross_domain_and_detail_reconciliation()
if qa.has_blocking_error:
    publish_diagnostic_only()  # no silent false zero / no WA unsafe numbers
else:
    commit_immutable_snapshot(slot, revision, captured_at, source_watermarks)
    update_current_pointer_atomically()
    generate_two_wa_briefs_from_same_snapshot()
    # send only after group integration and authorization verified
```

Snapshot storage grain `work_date, shift, window, revision`; unique idempotency key `slot + rule_version + master_version + revision` with checksum. Retry not duplicate notification; separate send ledger audience/channel/snapshot_id and delivery result. Simpan immutable source manifest, schema versions, query hashes, parameter binding, run start/end, per-domain row counts, data freshness. Backfill reconstruct event period only if source retains event+submission timestamps; project/status/roster latest tables tidak otomatis menghasilkan historical snapshot. Jangan overwrite history saat source berubah; revisi dengan reason dan link ke versi lama. Late data correction boleh menghasilkan revised snapshot tetapi harus jelas bukan original-as-of. Refresh dan publish menggunakan server authenticated access; jangan fetch OBDS credentials dari public browser. Private snapshot store bisa cloud object storage/database/Google Sheets privat untuk volume kecil; jangan expose personal details melalui link publik. Tidak ada external write OBDS.

Delta antar-window: untuk metric count, `current - prior` pada cohort dan definition sama; percentage-point = current rate − prior rate, bukan % relative. Untuk tindakan, gunakan set keys: `new_gap = current_set - prior_set`, `resolved_gap = prior_set - current_set` **hanya bila source lengkap dan cohort tidak berubah**; jika master berubah/stale, label noncomparable. Daily reset dan Weekly reset tidak dianggap sebagai perbaikan. Roster shift berbeda tidak dibandingkan langsung sebagai resolved. Jangan menyimpulkan efektivitas intervensi hanya karena jumlah gap turun; dapat terjadi status/eligibility/master berubah.

## 15. QA/UAT dan definition of done

| Test | Input / pemeriksaan | Expected |
|---|---|---|
| L01 | SID di Excel tidak ada roster | Tetap ada di full master, unknown; bukan outside otomatis |
| L02 | D4, PMO PASSED, master BMO1 | aligned |
| L03 | D4, master BMO2, BMO1/PMO PASSED | aligned, site pelaporan BMO2 |
| L04 | D4, master BMO2, hanya BMO2 PASSED | mismatch sesuai baseline; jangan mengubah tanpa approval |
| L05 | D4, BMO3 NOT PASSED saja | missing; evidence scan gagal |
| L06 | D4, dua gate termasuk gate sesuai PASSED | aligned; hitung satu SID |
| L07 | OFF/CT/I/S/N + PASSED pada Shift 1 | outside; planned false |
| L08 | D4 + valid offsite | exclude denominator; tetap full master; bila scan ada outside |
| L09 | MARINE override tiga SID + gate apa saja PASSED | aligned jika roster sesuai |
| L10 | master 101, semua status | identity formula 101/77/61/52/25 terpenuhi |
| B01 | Daily dan Weekly SID sama | 1 unique record, dua flags; bukan dua orang |
| B02 | actual 5 target 3 | gap 0; tidak menutup gap personel lain |
| B03 | target 0 / not evaluated / missing source | N/A/unknown; bukan 100% |
| B04 | kandidat W + 2 log histori | repeat person=1; prior=2 unique period |
| B05 | source daily/weekly berbeda site master | audit mismatch, approved mapping; no silent rewrite |
| P01 | On Going due kemarin | overdue |
| P02 | Closed due kemarin | bukan overdue |
| P03 | due today/+2/+3 calendar days | include/include/exclude upcoming |
| P04 | due invalid dan progress null | unknown, bukan zero/ongoing otomatis |
| C01 | nama lokasi sama, ID berbeda | dua entity denominator |
| C02 | SAP event hari ini, submit setelah cutoff | tidak tercover pada original snapshot |
| C03 | banyak SAP untuk satu ID | satu covered detail ID |
| C04 | kritis gap Daily dan WTD | satu action record, dua flags |
| C05 | master kategori ambigu/invalid ID | flag/exclude sesuai approved rule; tidak silent classify |
| C06 | ganti filter shift pada snapshot yang sama | coverage Daily/WTD tetap, kecuali cutoff berubah |
| I01 | 1 IKK, 2 IPK, hanya 1 IPK ada OKK | IKK gap verifikasi 1 |
| I02 | 1 IPK, banyak OKK | tidak menggandakan IPK/IKK |
| I03 | approved IKK, no activity/NOT_STARTED | tidak masuk denominator activity |
| I04 | IPK lintas tengah malam, masih overlap | masuk Daily activity |
| I05 | OKK SUBMITTED | record exists, bukan compliance final |
| R01 | due date 10/11/12 Des open + DONE | open due; DONE pending separate |
| R02 | PIC non-OHS | include |
| R03 | detail 18 dari 484 | aggregate 484, tampil coverage detail 18/484 |
| D01 | L1 true + Menguap/Menutup Mata | hitung distinct alert |
| D02 | L1 false atau nonfatigue | exclude |
| D03 | source stale, no current shift rows | fallback label, bukan zero current |
| D04 | PVT user_id belum mapped | unknown, tidak infer Pass/No |
| A01 | dua refresh slot sama | idempotent; no duplicate WA |
| A02 | slot tanpa histori | unavailable; tidak menampilkan latest sebagai histori |
| U01 | All Site vs sum site | angka reconcile, unallocated bucket bila ada |
| U02 | 360/390/430/1440 px | page no overflow, keyboard/filter/navigation usable |
| U03 | WA vs snapshot | aggregate & detail per site cocok; no static old text |
| U04 | gap/filter/search/PIC/CSV | hasil filter sama, tidak menghilangkan master records |
| U05 | no auth | data individu tidak dapat diakses |

### 15.1 Gate minimum sebelum go-live

1. Schema contract dan timezone setiap source lulus audit; query read-only tidak menggunakan wildcard raw join tanpa dedup.
2. Master population approved, scope BeARC terpisah atau diselaraskan resmi; setiap SID dan site mismatch terdokumentasi.
3. Detail vs agregat reconcile atau explicitly partial; tidak ada unsupported zeros. Coverage full universe 1345 baseline dan rec full detail tidak wajib untuk replay UI tetapi wajib untuk full-detail production.
4. Compliance OKK resmi belum boleh ditampilkan sampai requirement/approval rule validated; fatigue enrichment belum boleh disimpulkan bila join belum terbukti.
5. Semua angka WA dan web berasal dari satu committed snapshot, termasuk freshness dan fallback labels.
6. Review UI mobile, data privacy, authorization dan scheduler; pengiriman pesan grup hanya setelah integrasi resmi dan approval.

## 16. Gap assessment / keputusan yang harus diverifikasi sebelum duplikasi production

| ID | Temuan dari audit | Dampak | Tindakan |
|---|---|---|---|
| GAP-01 | BeARC 46 detail; 6 SID di luar master 101 dan 6 site mismatch pada SID yang match | Line Up vs BeARC berbeda denominator/site | Tetapkan scope eligibility + bridge; dual run, jangan paksa semua 101 eligible |
| GAP-02 | Coverage master kategori nonempty dan SAP eligibility provisional | Risiko denominator/valid coverage keliru | Validasi kategori resmi, jenis SAP valid, location history |
| GAP-03 | Detail coverage hanya gap, project closed agregat, rec 18/484 | Executive full-data belum lengkap | Extract all universe + pagination; detail coverage label |
| GAP-04 | OKK record availability, bukan requirement compliance | Tidak boleh label compliance | Validasi requirement matrix dan status approval/checklist |
| GAP-05 | Sleep/PVT/Speak Up tidak terhubung | Profil fatigue tidak lengkap | Bridge SID dan valid timestamp/threshold; null sampai tervalidasi |
| GAP-06 | BRIEFS statis; sebagian redaksi lama mungkin tidak sama dengan detail SAP | WA dan UI bisa berbeda | Dynamic generator dari fact, regression test tiap snapshot |
| GAP-07 | Snapshot awal 10.18 bukan 08.00, domain lain 09.58 | Cross-domain freshness tidak seragam | Per-domain watermark, actual timestamp, immutable snapshots |
| GAP-08 | `hours` dari hari×24 dan due kalender | Risiko false precision | Gunakan hari bila source date-only |
| GAP-09 | Repeat SUCCESS belum audit action type | Repeat bisa salah klasifikasi | Validasi actual ban lifecycle |
| GAP-10 | Priority rule visual, bukan formal risk model | Hindari ranking keselamatan palsu | Label operational urgency, review SOP |
| GAP-11 | Legacy zeros di `calc(rec/dms/coverage)` | Nilai unavailable dapat terbaca sebagai no gap | Schema bernama + null + source coverage |
| GAP-12 | Static HTML menyimpan data personel langsung | File share dapat membocorkan informasi | Private authenticated backend, minimization, role access |
| GAP-13 | Project description 18/18 sama dengan judul | Detail tidak memberi value | Tarik DescriptionProject/Description dan histori nyata |
| GAP-14 | DMS fallback dan source shift definition perlu rekonsiliasi 05/17 vs official shift | Risiko kejadian terdrop/mislabel | Audit source shift dan UTC window |

## 17. Instruksi implementasi untuk aplikasi duplikat

Urutan pengerjaan yang dianjurkan: (1) import master dan mapping; (2) schema audit dan parameterized extraction; (3) canonical fact per domain; (4) regression baseline; (5) resolve gap production yang disetujui; (6) snapshot store; (7) implement Executive & Action; (8) generator WA; (9) scheduler & authentication; (10) UAT end-to-end. Gunakan read-only OBDS dan local/private state; jangan melakukan perubahan pada sumber. Pertahankan seluruh parameter dan site, serta aturan layout. Buat data contract versioned; bila perubahan rule mengubah KPI, tampilkan changelog dan perbandingan lama-baru sebelum deploy.

Prompt handover yang dapat digunakan:

> Bangun ulang OHS Intelligence Center menggunakan dokumen ini, HTML v0.9 sebagai referensi UI dan regression fixture, serta master Data Karyawan sebagai sumber site Line Up. Implementasikan full calculation engine dan SQL extraction read-only berdasarkan grain, join, periode, eligibility, timezone dan output contract. Jangan hardcode KPI baseline sebagai data live. Pisahkan scope BeARC dari master kehadiran sampai eligibility disetujui. Validasi setiap domain terhadap UAT, tampilkan source freshness dan keterbatasan. Executive dan Action menggunakan satu snapshot; WA General enam parameter dan Strategic tujuh parameter dihasilkan secara dinamis dari fakta yang sama. Pertahankan mobile-first UI, no nested accordion, no duplicate drawer, dan seluruh data detail. Jangan mengaktifkan scheduler/pengiriman WhatsApp atau melakukan perubahan database sumber tanpa integrasi dan otorisasi yang sesuai.

---
**Batasan dokumen:** audit langsung HTML, Excel, dan metadata OBDS telah dilakukan. Dokumen ini bukan ekspor seluruh query runtime historis, tidak mengandung credential, dan SQL contoh belum diuji sebagai pipeline lengkap terhadap seluruh periode. Tidak ada data live yang diperbarui atau scheduler yang diaktifkan dalam tugas handover ini. Semua keputusan yang belum ditetapkan dicatat sebagai PENDING/PRODUCTION, bukan diklaim sudah berlaku pada v0.9.
