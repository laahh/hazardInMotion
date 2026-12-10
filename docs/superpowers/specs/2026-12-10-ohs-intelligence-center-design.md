# OHS Intelligence Center — Design Doc

**Status:** menunggu persetujuan user
**Sumber kebenaran bisnis:** [docs/monitoring.md](../../monitoring.md) (866 baris, handover teknis). Dokumen ini TIDAK mengulang business rule/SQL dari sana — selalu rujuk monitoring.md untuk detail grain/join/formula/SQL per parameter. Dokumen ini hanya menjawab: *bagaimana* dibangun di codebase Admin ini.

## 1. Intent dan why

User minta satu halaman monitoring publik (tanpa login), gaya "OHS Intelligence Center" (referensi desain: artifact claude.ai + file asli `OHS_Intelligence_Center_Unified_v0.5.html` yang dikirim user — dipakai sebagai inspirasi tampilan, bukan acuan pixel-perfect). Datanya dari ClickHouse (OBDS, read-only). `docs/monitoring.md` adalah hasil audit user sendiri terhadap HTML v0.9 (versi lebih baru dari v0.5 yang dikirim) + Excel master + metadata ClickHouse — dokumen itu adalah spesifikasi bisnis definitif untuk rebuild ini.

**Koreksi penting dari pembacaan v0.5.html:** halaman ini **bukan 4 tab**, melainkan **2 mode utama** (sesuai monitoring.md §12.4 "dua menu utama"): tombol pertama berlabel dua baris "Executive Summary" / "Performance & detail" (kecil), tombol kedua "Action & Gap" / "Operational follow-up" (kecil). Dugaan saya sebelumnya soal "4 tab terpisah" salah — itu cuma judul+subjudul dari 2 tombol switch.

## 2. Goals

- Satu halaman publik (tanpa middleware `auth`) menampilkan 2 mode seperti referensi: **Executive Summary** (termasuk tampilan "Performance & detail" — KPI + matrix + drill-down) dan **Action & Gap** (termasuk "Operational follow-up" — queue tindakan per site + generator WA).
- 7 parameter sesuai monitoring.md §5–§11: Line Up (RFID/roster), Potential Banned (BeARC), Project Tracker, Coverage Area (SAP), IKK/IPK/OKK, Tindak Lanjut Rekomendasi, DMS Fatigue.
- Data dari ClickHouse, read-only, lewat snapshot lokal (lihat §5 Arsitektur) — bukan live-query per request.
- BASELINE rules apa adanya sesuai monitoring.md (scope BeARC lama, kategori kritis coverage apa adanya, dll.) — PENDING item ditandai jelas di UI, tidak diam-diam "diselesaikan".
- Filter tanggal kerja / shift / window seperti artifact; tampilkan freshness/cutoff per domain (monitoring.md §2.1, §12.2).
- Tombol "WA Brief" menampilkan/copy teks brief (General 6 param, Strategic 7 param) hasil generator — **bukan** mengirim ke WhatsApp.

## 3. Non-goals (untuk versi ini)

- Tidak ada pengiriman WhatsApp otomatis / integrasi WA API (monitoring.md §15.1 gate 6 — butuh otorisasi terpisah, bukan bagian task ini).
- Tidak ada scheduler yang "mengaktifkan" pengiriman apa pun; hanya scheduler read-only untuk refresh snapshot (konsisten dengan sync command lain yang sudah ada di Kernel.php, misal `peta-risiko:sync`).
- Tidak menyelesaikan 14 item GAP-01..GAP-14 sebagai keputusan bisnis baru — hanya mereplikasi BASELINE dan menandai PENDING di UI (sesuai jawaban user: "ikuti baseline apa adanya").
- Tidak membangun snapshot historis multi-hari/compare delta (monitoring.md §14 bagian delta) — hanya snapshot terkini + riwayat minimal untuk date/shift/window picker.
- Tidak menulis apa pun balik ke OBDS/ClickHouse.

## 4. Anti-goals / batasan keras

- **Tidak expose NIK** ke frontend (monitoring.md §4.1 eksplisit: "NIK tidak perlu dikirim ke frontend").
- **Tidak expose data kesehatan individu** (jam tidur, hasil PVT per orang) di halaman publik ini — monitoring.md §11.2 eksplisit "Data individu kesehatan hanya untuk pengguna berwenang", dan gate U05 "no auth → data individu tidak dapat diakses". Karena halaman ini publik, tab DMS Fatigue hanya menampilkan **agregat** (jumlah alert per site, jenis alert) — detail driver+sleep+PVT+SpeakUp per alert **tidak** ditampilkan di versi publik ini. Ini satu-satunya pengurangan dari full output contract monitoring.md §12.1 tabel `dms`, karena dokumen sendiri menggaris-bawahi batasan ini terlepas dari pertanyaan "tanpa login" yang sudah diputuskan user.
- Nama, SID, site, roster, status kehadiran, PIC tetap ditampilkan (ini inti dari halaman operasional yang user minta publik, sama seperti HTML v0.9 aslinya).
- Tidak ada dummy data / placeholder yang terlihat seperti data asli (instruksi eksplisit §0).

## 5. Approaches (dipilih bersama user)

**A — Sync command → snapshot tabel lokal → halaman publik baca snapshot (DIPILIH).**
**B — Live query ClickHouse tiap page load.** Ditolak: monitoring.md §14 eksplisit minta snapshot immutable agar Executive/Action/WA Brief konsisten dalam satu snapshot; beberapa query (Coverage 1345 lokasi, IKK/IPK/OKK join) berat untuk live tiap request.

Alasan A juga konsisten dengan konvensi codebase ini (`peta-risiko:sync`, `dms:sync-roster-rfid`, dll. — command baca ClickHouse, tulis tabel lokal, dashboard baca tabel lokal).

## 6. Arsitektur

### 6.1 Routing (tanpa login)

Ikuti pola yang sudah ada di [routes/web.php](../../../routes/web.php) (baris 92–146): route publik didaftarkan di file terpisah, di-`require` **sebelum** `Route::middleware(['auth', ...])` di baris 148 — bukan dengan menghapus middleware di tempat lain.

```
routes/OhsIntelligence/ohs_intelligence_public.php
```
- `GET /ohs-intelligence-center` → halaman utama (Blade)
- `GET /ohs-intelligence-center/data/{tab}` → JSON untuk tab (executive|matrix|action|follow-up), query `work_date`, `shift`, `window`
- `GET /ohs-intelligence-center/snapshots` → daftar snapshot yang benar-benar tersedia (untuk mengisi date/shift/window picker, hanya opsi nyata — monitoring.md §2.1)
- `GET /ohs-intelligence-center/brief/{audience}` → teks WA Brief (general|strategic), untuk tombol copy
- Tambahkan `require __DIR__.'/OhsIntelligence/ohs_intelligence_public.php';` di web.php dekat route publik lain, dengan komentar "// OHS Intelligence Center: tanpa login, seperti artifact referensi".
- `throttle` middleware pada endpoint data (ikuti pola `throttle:30,1` / `throttle:60,1` yang dipakai route publik lain).

### 6.2 Sync command

```
php artisan ohs-intelligence:sync {--work-date=} {--shift=} {--window=}
```
Tanpa opsi → pakai waktu WITA sekarang, resolve slot sesuai monitoring.md §2 (shift 1: 08/12/17; shift 2: 20/00/06). Dijadwalkan di `Kernel.php` read-only (misal setiap 15–30 menit), menyusul pola `peta-risiko:sync`. **Tidak** memicu apa pun selain tulis ke tabel lokal.

Orchestrator: `app/Services/OhsIntelligence/OhsIntelligenceSnapshotBuilder.php` (pola sama dengan `DrmSnapshotBuilder`), memanggil 7 service domain secara berurutan, tangani `SourceFailure` per domain (tandai `unavailable`, bukan gagal semua — monitoring.md §14 pseudocode).

### 6.3 Service per domain (`app/Services/OhsIntelligence/`)

Satu service per parameter, masing-masing: jalankan SQL dari monitoring.md (§5.2, §6.2, §6.3, §7, §8.2, §9.2, §10.2, §11.1), terapkan calculation engine BASELINE dari seksi yang sama, kembalikan fakta kanonis:

- `LineUpService.php` — baca master dari `docs/master_ohs_div.json` (di-cache/di-import, lihat §6.5), §5.
- `PotentialBannedService.php` — §6 (Daily, Weekly, Repeat L4W).
- `ProjectTrackerService.php` — §7.
- `CoverageAreaService.php` — §8.
- `IkkActivityService.php` — §9.
- `RekomendasiService.php` — §10.
- `DmsFatigueService.php` — §11 (hanya agregat per anti-goal §4 di atas; query enrichment §11.2 TIDAK dijalankan untuk output publik).

Query ClickHouse lewat client yang sudah ada di codebase (`RfidClickHouseClient` atau MCP-equivalent service — pakai yang sudah dipakai `PetaRisikoMasterDbCommand`/`DrmSql`, jangan buat client baru).

### 6.4 Skema tabel snapshot lokal (MySQL, prefix `ohsic_`)

- `ohsic_snapshots` — `id, work_date, shift, window, revision, scheduled_at, captured_at, rules_version, master_version, status, created_at`. Unique key `work_date+shift+window+revision` (idempotency, monitoring.md §14).
- `ohsic_domain_status` — `snapshot_id, domain, status(available|partial|stale|unavailable|pending_validation), source_watermark(json), detail_complete(bool), population_count, gap_count, note`.
- `ohsic_metrics` — `snapshot_id, domain, site, metric_key, value(nullable decimal), label`. Site `ALL` untuk agregat lintas site. `value NULL` = unknown (jangan 0 palsu, monitoring.md §12.2).
- `ohsic_records` — `snapshot_id, domain, record_key, site, pic, priority, is_action(bool), deadline_date, payload(json)`. Satu tabel generik dengan `payload` JSON karena field per domain sangat berbeda (monitoring.md §12.1 tabel field-per-modul) — hindari 7 tabel bespoke dengan puluhan kolom nullable yang sebagian besar domain tidak pakai (YAGNI). `payload` menyimpan field spesifik modul (sid/roster/rfid untuk line, trackerId/dueDate untuk project, dst).

Keempat tabel ini private/internal — tidak ada endpoint yang expose raw snapshot_id lama secara publik di luar yang ditampilkan picker.

### 6.5 Master Line Up

`docs/master_ohs_div.json` (101 SID, sudah dikonfirmasi cocok dengan fixture monitoring.md §13 setelah override 3 SID HO→MARINE di §4.1) dibaca oleh `LineUpService`. Tidak perlu upload Excel baru. Override table §4.1 (4FRDF, O7IYG, QQURV → MARINE; 3PX6K → BMO3 gate accepted) di-hardcode sebagai konstanta di service (sama pola dengan `DrmMasterDb::DAFTAR_IKK_AWAL`), dengan catatan sumber di komentar kode.

### 6.6 Frontend

Ikuti konvensi yang sudah dipakai di `resources/views/peta-risiko-pja/drm/index.blade.php`: Blade biasa + vanilla JS (switch mode via `data-mode` + `fetch()` ke endpoint JSON di atas), CSS kustom. Tidak memperkenalkan framework JS baru (bukan Vue/React/Alpine) — konsisten dengan dashboard lain di codebase ini.

**Referensi visual** dari `OHS_Intelligence_Center_Unified_v0.5.html` user (dipakai sebagai acuan gaya, boleh disesuaikan): header navy (`#102d36`) + aksen teal (`#087d70`), status 3-warna teal/amber/merah (`#b53339`)/abu-abu "N/A", KPI grid 6 kolom (`.kpis`), matrix tabel yang berubah jadi card per-site di mobile (breakpoint ~700/900px), drawer detail slide-in dari kanan untuk record, textarea monospace untuk preview WA Brief + tombol copy, toast notifikasi kecil. Dark mode (`body.dark`) ada di referensi tapi **tidak wajib** untuk versi ini.

2 mode (bukan 4 tab — lihat koreksi §1), isi mengikuti monitoring.md §12.4 + struktur v0.5.html:

1. **Executive Summary** (dengan sub-bagian "Performance & detail") — KPI 6 parameter (tanpa fatigue, §1.1) grid 6 kolom gaya `.kpi`; Integrated Site Performance / matrix per site (Line Up 4 indikator, BeARC W/D/Repeat, Coverage 3 indikator, IKK aktivitas/OKK, rekomendasi due — warna + teks status, bukan warna saja, gaya `.heat`/`.heat.warn`/`.heat.bad`/`.heat.na`); Project Accountability per PIC; actionable insight per site (§12.3 `siteInsights`, gaya `.insight` card); tabel detail per parameter (drill-down raw record, filter/search/pagination 25/50/semua).
2. **Action & Gap** (dengan sub-bagian "Operational follow-up") — site picker (All Site + 9 site, gaya `.sitepicker`/`.sitepick`), section per parameter terbuka langsung (bukan accordion bersarang, tampil sebagai `.flat-section` per modul), filter PIC/search/priority, urutan modul DMS→IKK→Coverage→Project→Rekomendasi→BeARC→Line Up (§12.3). Tombol **"WA Brief"** (di header, bukan tab) membuka panel berisi teks General & Strategic (§12.5), tombol copy, label jelas "belum dikirim — generate teks saja; tidak terhubung WhatsApp API".

Mobile-first (360/390/430px, §12.4), filter tanggal kerja/shift/window hanya menampilkan slot yang benar-benar ada di `ohsic_snapshots` (§2.1 — jangan menyiratkan data yang tidak ada).

### 6.7 CSV export

Mengikuti filter aktif, sertakan `snapshot_id` dan status sumber (§12.4) — scope kecil, ditambahkan di tahap Action & Gap.

## 7. Urutan pengerjaan (fase, mengikuti monitoring.md §17 yang disederhanakan untuk scope ini)

1. Skema tabel `ohsic_*` + `OhsIntelligenceSnapshotBuilder` kosong + command `ohsi:sync` (skeleton, belum ada domain).
2. **Line Up** end-to-end: service + sync tulis snapshot + endpoint + render di bagian matrix/detail mode Executive Summary (walking skeleton membuktikan arsitektur), validasi terhadap fixture §13.1.
3. **Potential Banned + Project Tracker** (parameter 2–3).
4. **Coverage Area + IKK/IPK/OKK** (parameter 4–5) — paling berat query-nya.
5. **Rekomendasi + DMS Fatigue (agregat saja)** (parameter 6–7).
6. **Mode Executive Summary** lengkap (KPI 6 param + matrix + insight + project accountability + detail drill-down).
7. **Mode Action & Gap** lengkap (site picker + flat-section per modul + filter PIC/search/priority).
8. **Operational follow-up** (generator WA General/Strategic, panel tampil+copy saja, bagian dari mode Action & Gap / tombol header).
9. Route publik + throttle + picker snapshot + responsif mobile + CSV export.
10. Validasi: karena hari ini (10 Des 2026) = tanggal baseline dokumen, bandingkan angka sync pertama ke fixture §13 sebagai sanity check struktural (bukan harus sama persis — data live sudah berjalan, tapi relasi seperti `aligned+mismatch+missing=planned` harus tetap konsisten).

Setiap fase bisa dikerjakan dan direview terpisah (jangan satu PR raksasa) — ini akan dipecah lebih rinci di plan (langkah setelah design doc ini disetujui).

## 8. Apa yang diserahkan ke pembangun (keputusan kecil, boleh diputuskan saat implementasi)

- Nama pasti kolom/tabel detail di `payload` JSON per domain (ikuti field list monitoring.md §12.1 per modul).
- Warna/CSS detail persis (acuan: palet teal/amber/merah/abu-abu dari `OHS_Intelligence_Center_Unified_v0.5.html`, lihat §6.6, boleh diselaraskan dengan gaya dashboard lain di codebase ini seperti `peta-risiko-pja`).
- Interval scheduler sync pasti (15 vs 30 menit) — pilih yang wajar mengingat beban query Coverage/IKK, cek di produksi.
- Detail exact markup "Operational follow-up" (panel WA Brief) — longgar, mudah diubah karena backend-nya generik.

## 9. Open items yang sengaja TIDAK diselesaikan di sini (sesuai jawaban user: ikuti BASELINE)

Semua 14 GAP-01..GAP-14 di monitoring.md §16 tetap sebagai catatan PENDING di UI (misal badge "scope BeARC: baseline lama, belum intersection 101 SID" di tab Performance&detail), bukan diselesaikan sebagai keputusan baru.
