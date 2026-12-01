# Pengajuan & Persetujuan Status Relevansi + Jadwal Aktivitas Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Turn `/peta-risiko-pja/master/relevansi` from an instant-apply page into a submit-then-approve workflow, and replace its single-day "status harian" with a date-range schedule, so every change (manual or Excel) becomes effective only after `admin@gmail.com` approves it.

**Architecture:** Two new tables (`drm_status_relevansi_pengajuan` = submission queue, `drm_status_relevansi_jadwal` = approved date-range schedule, replacing `drm_status_aktivitas_harian`). A new service (`DrmStatusRelevansiPersetujuanService`) owns submit/approve/reject and is the only writer of the three "effective" tables (`drm_status_relevansi_aktivitas`, `drm_status_relevansi_bahaya`, `drm_status_relevansi_jadwal`). The existing Excel unduh→unggah→pratinjau flow is extended with a second sheet ("Jadwal Aktivitas") and its last step changes from "Terapkan" (apply) to "Ajukan" (submit for approval). The existing per-row AJAX edit does the same: it now creates a one-item submission instead of writing directly.

**Tech Stack:** Laravel (PHP 8.2), MySQL via Eloquent/DB facade, PhpSpreadsheet, Blade, vanilla JS (no build step) — matches the rest of `app/Services/PetaRisiko`.

**Spec:** `docs/peta-risiko-relevansi-approval-design.md`

## Global Constraints

- Approver = accounts listed in `config('peta_risiko_drm.master.approver')`, default `admin@gmail.com` (env `PETA_RISIKO_MASTER_APPROVER`). Submitter permission (`master.editor`) is unchanged and separate.
- Self-approval is explicitly ALLOWED (no `diajugan_oleh !== direview_oleh` guard) — do not add one.
- A new submission is REJECTED outright (never queued) if an existing `PENDING` submission already touches the same row: same `(field, site, perusahaan, aktivitas-or-ri)` for relevansi, same `(site, perusahaan, aktivitas)` for jadwal — independent of the existing DB-version conflict check, which stays as-is for the Excel-vs-live-DB case.
- `drm_status_relevansi_aktivitas` / `drm_status_relevansi_bahaya` keep their current schema and meaning (point-in-time "current approved value"); they are written ONLY by the approval step from now on.
- `drm_status_aktivitas_harian` is retired. Migration drops it ONLY if it has zero rows; if it has rows, leave it and do not fail the migration.
- Jadwal status on date **D** for one `(site, perusahaan, aktivitas)` = the row in `drm_status_relevansi_jadwal` with matching `kunci`, `tanggal_mulai <= D`, and (`tanggal_selesai` is null or `>= D`), picking the one with the latest `tanggal_mulai` when several match. Default `relevan` if none match.
- `tanggal_mulai` may be in the past; no floor.
- Migrations are never run by the agent — create the file only.
- Tests that touch the DB use a dedicated in-memory SQLite connection swapped in for the test only (see `tests/Unit/PetaRisiko/DrmMasterBarisUnggahTest.php` for the exact pattern: `config(['database.connections.uji_drm' => ...])`, `DB::setDefaultConnection('uji_drm')`, load migration files directly, restore in `tearDown()`). Never run a test against the app's default connection — `.env` points at a shared/production database.

## Review Focus

- Self-approval must keep working end-to-end (submit and approve with the same user id) — easy for a future "obvious" fix to break.
- Three or more overlapping approved jadwal ranges for the same `(site, perusahaan, aktivitas)` must resolve to the one with the latest `tanggal_mulai`, not just "the last one inserted" or "the first one found".
- Rejecting a submission must leave `drm_status_relevansi_aktivitas`, `drm_status_relevansi_bahaya`, and `drm_status_relevansi_jadwal` completely untouched — no partial apply.
- A backdated `tanggal_mulai` (before today) must be accepted, not rejected by validation.
- The duplicate-pending guard must match on the exact key (field+site+perusahaan+aktivitas-or-ri for relevansi; site+perusahaan+aktivitas for jadwal) — neither so loose it blocks unrelated rows, nor so tight it misses a real duplicate (e.g. same row submitted with different casing/whitespace must still count as the same key, same normalisation as `DrmMaster::norm()`).

---

## File Structure

| File | Responsibility |
|---|---|
| `database/migrations/2026_12_02_100000_create_drm_status_relevansi_pengajuan_dan_jadwal_tables.php` | New tables; safe-drop of `drm_status_aktivitas_harian` |
| `config/peta_risiko_drm.php` | Add `master.approver` |
| `app/Models/DrmStatusRelevansiPengajuan.php` | Eloquent model for the submission queue |
| `app/Services/PetaRisiko/Drm/Master/DrmStatusRelevansiPersetujuanService.php` | Submit / duplicate-guard / approve / reject / date-range lookup |
| `app/Services/PetaRisiko/Drm/Master/DrmStatusRelevansiExcel.php` | *(modify)* drop `status_harian` from sheet 1, add sheet "Jadwal Aktivitas" |
| `app/Services/PetaRisiko/Drm/Master/DrmStatusRelevansiUnggah.php` | *(modify)* `ekspor()` reads jadwal table instead of harian table; `pratinjau()` also validates jadwal rows; `terapkan()`/`ubahSatu()` removed (superseded by the service) |
| `app/Http/Controllers/PetaRisiko/PetaRisikoStatusRelevansiController.php` | *(modify)* `ubah()`→submits instead of writing; `terapkan()`→submits instead of applying; new `pengajuanIndex/Show/Setujui/Tolak` |
| `routes/PetaRisikoPja/peta-risiko-pja.php` | *(modify)* rename `.terapkan` → `.ajukan`, add `.pengajuan.*` routes |
| `resources/views/peta-risiko-pja/drm/status-relevansi.blade.php` | *(modify)* daily column becomes read-only + "+ Jadwal" link; edits show "diajukan" state |
| `resources/views/peta-risiko-pja/drm/relevansi-jadwal-form.blade.php` | New: one-row manual jadwal submission form |
| `resources/views/peta-risiko-pja/drm/status-relevansi-unggah.blade.php` | *(modify)* shows jadwal rows too; button becomes "Ajukan untuk Disetujui" |
| `resources/views/peta-risiko-pja/drm/relevansi-pengajuan.blade.php` | New: submission list (Pending/Approved/Rejected) |
| `resources/views/peta-risiko-pja/drm/relevansi-pengajuan-show.blade.php` | New: one submission's diff + jadwal rows + approve/reject form |

---

### Task 1: Schema — pengajuan + jadwal tables, safe-drop of the old daily table, approver config

**Files:**
- Create: `database/migrations/2026_12_02_100000_create_drm_status_relevansi_pengajuan_dan_jadwal_tables.php`
- Modify: `config/peta_risiko_drm.php` (inside the existing `'master' => [...]` array, alongside `'editor'`)
- Test: `tests/Unit/PetaRisiko/DrmStatusRelevansiSchemaTest.php`

**Interfaces:**
- Produces: table `drm_status_relevansi_pengajuan` (`id, sumber, nama_berkas, status, ringkasan, perubahan_relevansi (json), jadwal_baru (json), diajukan_oleh_id, diajukan_oleh_nama, direview_oleh_id, direview_oleh_nama, direview_pada, catatan_review, created_at, updated_at`); table `drm_status_relevansi_jadwal` (`id, kunci (unsignedInteger), site, perusahaan, aktivitas, tanggal_mulai (date), tanggal_selesai (date, nullable), status, pengajuan_id (FK, restrictOnDelete), diubah_oleh, created_at, updated_at`, index on `(kunci, tanggal_mulai)`). Produces `config('peta_risiko_drm.master.approver')` → array of strings.

- [ ] **Step 1: Write the failing test**

```php
// tests/Unit/PetaRisiko/DrmStatusRelevansiSchemaTest.php
public function test_migrasi_membuat_tabel_pengajuan_dan_jadwal(): void
{
    $this->jalankanMigrasi();
    $this->assertTrue(Schema::hasTable('drm_status_relevansi_pengajuan'));
    $this->assertTrue(Schema::hasColumns('drm_status_relevansi_pengajuan', ['sumber', 'status', 'perubahan_relevansi', 'jadwal_baru', 'diajukan_oleh_id', 'direview_oleh_id']));
    $this->assertTrue(Schema::hasTable('drm_status_relevansi_jadwal'));
    $this->assertTrue(Schema::hasColumns('drm_status_relevansi_jadwal', ['kunci', 'site', 'perusahaan', 'aktivitas', 'tanggal_mulai', 'tanggal_selesai', 'status', 'pengajuan_id']));
}

public function test_tabel_harian_lama_di_drop_kalau_kosong(): void
{
    $this->jalankanMigrasiLengkapDenganTabelLama(); // lihat Step 3: muat migrasi 2026_12_01_120000 dulu, lalu yang baru
    $this->assertFalse(Schema::hasTable('drm_status_aktivitas_harian'));
}

public function test_tabel_harian_lama_tidak_di_drop_kalau_ada_isinya(): void
{
    // muat migrasi 2026_12_01_120000, insert 1 baris ke drm_status_aktivitas_harian, BARU jalankan migrasi baru
    $this->assertTrue(Schema::hasTable('drm_status_aktivitas_harian'));
    $this->assertSame(1, DB::table('drm_status_aktivitas_harian')->count());
}
```

Set up `setUp()`/`tearDown()` exactly like `DrmMasterBarisUnggahTest` (own `uji_drm` sqlite connection, restore default in `tearDown`).

- [ ] **Step 2: Run test to verify it fails**

Run: `vendor/bin/phpunit tests/Unit/PetaRisiko/DrmStatusRelevansiSchemaTest.php`
Expected: FAIL (migration file doesn't exist yet)

- [ ] **Step 3: Write the migration**

Two `Schema::create` blocks per the Interfaces block above, then:
```php
if (Schema::hasTable('drm_status_aktivitas_harian') && (int) DB::table('drm_status_aktivitas_harian')->count() === 0) {
    Schema::drop('drm_status_aktivitas_harian');
}
```
`down()`: drop the two new tables only (do not attempt to recreate `drm_status_aktivitas_harian`; note why in a one-line comment).
Also add to `config/peta_risiko_drm.php`, next to `'editor' => ...`:
```php
'approver' => array_values(array_filter(array_map('trim', explode(',', (string) env('PETA_RISIKO_MASTER_APPROVER', 'admin@gmail.com'))))),
```

- [ ] **Step 4: Run test to verify it passes**

Run: `vendor/bin/phpunit tests/Unit/PetaRisiko/DrmStatusRelevansiSchemaTest.php`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add database/migrations/2026_12_02_100000_create_drm_status_relevansi_pengajuan_dan_jadwal_tables.php config/peta_risiko_drm.php tests/Unit/PetaRisiko/DrmStatusRelevansiSchemaTest.php
git commit -m "feat: add drm_status_relevansi_pengajuan and drm_status_relevansi_jadwal tables"
```

---

### Task 2: `DrmStatusRelevansiPengajuan` model + `DrmStatusRelevansiPersetujuanService`

**Files:**
- Create: `app/Models/DrmStatusRelevansiPengajuan.php`
- Create: `app/Services/PetaRisiko/Drm/Master/DrmStatusRelevansiPersetujuanService.php`
- Test: `tests/Unit/PetaRisiko/DrmStatusRelevansiPersetujuanServiceTest.php`

**Interfaces:**
- Consumes: `App\Services\PetaRisiko\Drm\Master\DrmMasterDb::catat(string $tabel, string $kunci, string $aksi, ?array $sebelum, ?array $sesudah): void` (constructor-injected, same as `DrmStatusRelevansiUnggah`).
- Produces (used by Task 4 and Task 5):
  - `DrmStatusRelevansiPengajuan::STATUS_PENDING|STATUS_APPROVED|STATUS_REJECTED` (string consts), `isPending(): bool`.
  - `DrmStatusRelevansiPersetujuanService::ajukan(string $sumber, ?string $namaBerkas, array $perubahanRelevansi, array $jadwalBaru, ?int $diajukanOlehId, ?string $diajukanOlehNama): DrmStatusRelevansiPengajuan` — `$perubahanRelevansi` is exactly the shape of `DrmStatusRelevansiUnggah::pratinjau()['ubah']` (list of `{baris, ri, site, perusahaan, aktivitas, sub, bahaya, ubah: {field => {label, dari, ke}}, versiDb}`); `$jadwalBaru` is a list of `{site, perusahaan, aktivitas, tanggal_mulai, tanggal_selesai, status}`. Throws `RuntimeException` naming the conflicting row(s) if `adaBentrok()` finds a clash; otherwise inserts one `PENDING` row with `ringkasan` computed as `"{n} perubahan relevansi, {m} jadwal baru"`.
  - `DrmStatusRelevansiPersetujuanService::adaBentrok(array $perubahanRelevansi, array $jadwalBaru): list<string>` — list of human-readable conflict descriptions (empty = no conflict). Used standalone by Task 5 to pre-validate before calling `ajukan()`. Matches `site`/`perusahaan`/`aktivitas` through `App\Services\PetaRisiko\Drm\DrmMaster::norm()` (same normalisation the existing `kunciAktivitas()` crc32 already uses), so "Jalan Tambang" and "jalan tambang " count as the same key.
  - `DrmStatusRelevansiPersetujuanService::setujui(DrmStatusRelevansiPengajuan $p, int $approverId, string $approverNama): void` — one DB transaction: `lockForUpdate()`, throw `RuntimeException` if not pending, upsert each `perubahan_relevansi` row's `ubah` keys into `drm_status_relevansi_aktivitas`/`drm_status_relevansi_bahaya` (same upsert-by-key logic as today's `DrmStatusRelevansiUnggah::simpanSatu()`, moved here), insert each `jadwal_baru` row into `drm_status_relevansi_jadwal` with `pengajuan_id` + `diubah_oleh`, call `$this->db->catat(...)` once per changed item (same granularity as today), then update the pengajuan to `APPROVED` with reviewer fields.
  - `DrmStatusRelevansiPersetujuanService::tolak(DrmStatusRelevansiPengajuan $p, int $approverId, string $approverNama, string $catatan): void` — just flips status to `REJECTED` + reviewer fields, no table writes.
  - `DrmStatusRelevansiPersetujuanService::statusJadwalPadaTanggal(string $site, string $perusahaan, string $aktivitas, string $tanggal): string` — `'relevan'` (default) or `'tidak_relevan'`, per the Global Constraints resolution rule.
  - `DrmStatusRelevansiPersetujuanService::kunciAktivitas(string $site, string $perusahaan, string $aktivitas): int` — same `crc32(norm|norm|norm)` as `DrmStatusRelevansiUnggah::kunciAktivitas()` (duplicate the one-liner here so this service has no dependency on `DrmStatusRelevansiUnggah`; both may call `DrmMaster::norm()`).

- [ ] **Step 1: Write the failing tests**

```php
// tests/Unit/PetaRisiko/DrmStatusRelevansiPersetujuanServiceTest.php
public function test_ajukan_menyimpan_pending_dengan_ringkasan(): void { /* 1 perubahan_relevansi + 1 jadwal_baru -> ringkasan "1 perubahan relevansi, 1 jadwal baru", status PENDING */ }

public function test_ajukan_menolak_kalau_sudah_ada_pending_untuk_baris_sama(): void {
    // ajukan() pertama untuk (site, perusahaan, aktivitas X) jadwal_baru -> sukses
    // ajukan() kedua untuk (site, perusahaan, aktivitas X) jadwal_baru lagi -> RuntimeException
}

public function test_ajukan_mendeteksi_bentrok_walau_beda_spasi_dan_huruf_besar_kecil(): void {
    // pending pertama: aktivitas 'Jalan Tambang'; pengajuan kedua: aktivitas ' jalan tambang ' (site/perusahaan sama)
    // -> RuntimeException juga (dicocokkan lewat DrmMaster::norm(), bukan string persis)
}

public function test_setujui_menulis_ke_tabel_efektif_dan_mencatat_log(): void {
    // ajukan() 1 perubahan status_aktivitas + 1 jadwal_baru, lalu setujui()
    // assert drm_status_relevansi_aktivitas berisi nilai baru
    // assert drm_status_relevansi_jadwal berisi 1 baris baru dengan pengajuan_id terisi
    // assert drm_master_log punya baris untuk tabel 'drm_status_relevansi_aktivitas' dan 'drm_status_relevansi_jadwal'
    // assert pengajuan->status === APPROVED, direview_oleh_id terisi
}

public function test_setujui_oleh_pengaju_sendiri_tetap_berhasil(): void {
    // diajukan_oleh_id = 7, setujui($p, approverId: 7, ...) -> tidak melempar exception
}

public function test_tolak_tidak_mengubah_tabel_efektif(): void {
    // ajukan() lalu tolak() -> drm_status_relevansi_aktivitas/_bahaya/_jadwal tetap kosong, status REJECTED
}

public function test_status_jadwal_pada_tanggal_memilih_tanggal_mulai_terbaru(): void {
    // 3 baris approved untuk kunci yang sama: [2026-11-01..null]=relevan, [2026-11-10..2026-11-15]=tidak_relevan, [2026-11-05..2026-11-20]=tidak_relevan
    // statusJadwalPadaTanggal(..., '2026-11-12') harus ambil tanggal_mulai TERBARU yang mencakup 12 Nov -> baris mulai 2026-11-10 (lebih baru dari 11-05), bukan yang open-ended dari 11-01
}

public function test_tanggal_mulai_boleh_tanggal_lampau(): void {
    // ajukan() dengan tanggal_mulai '2020-01-01' -> tidak melempar, setujui() berhasil
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `vendor/bin/phpunit tests/Unit/PetaRisiko/DrmStatusRelevansiPersetujuanServiceTest.php`
Expected: FAIL (class not found)

- [ ] **Step 3: Implement the model and service**

Model: plain Eloquent model per Interfaces, `$casts = ['perubahan_relevansi' => 'array', 'jadwal_baru' => 'array', 'direview_pada' => 'datetime']`.

Service: constructor `__construct(private readonly DrmMasterDb $db)`. For the upsert-by-key logic inside `setujui()`, port the existing `if ($ada !== null) update else insert` pattern from `DrmStatusRelevansiUnggah::simpanSatu()` (status_aktivitas/status_bahaya branches only — the status_harian branch is replaced by a plain insert into `drm_status_relevansi_jadwal`). For `adaBentrok()`, load `DrmStatusRelevansiPengajuan::where('status', STATUS_PENDING)->get(['perubahan_relevansi', 'jadwal_baru'])` and scan in PHP (volume at PENDING state is always small — no DB-side JSON querying needed).

- [ ] **Step 4: Run tests to verify they pass**

Run: `vendor/bin/phpunit tests/Unit/PetaRisiko/DrmStatusRelevansiPersetujuanServiceTest.php`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add app/Models/DrmStatusRelevansiPengajuan.php app/Services/PetaRisiko/Drm/Master/DrmStatusRelevansiPersetujuanService.php tests/Unit/PetaRisiko/DrmStatusRelevansiPersetujuanServiceTest.php
git commit -m "feat: add status relevansi submission/approval service"
```

---

### Task 3: Excel — two-sheet workbook (Status Relevansi without the daily column + new Jadwal Aktivitas sheet)

**Files:**
- Modify: `app/Services/PetaRisiko/Drm/Master/DrmStatusRelevansiExcel.php`
- Test: `tests/Unit/PetaRisiko/DrmStatusRelevansiExcelTest.php` (new)

**Interfaces:**
- Consumes: nothing new.
- Produces (used by Task 5's controller):
  - `DrmStatusRelevansiExcel::KOLOM` loses the `status_harian` entry (sheet 1 is now 2 editable status columns, not 3). `STATUS`/`STATUS_BALIK`/`PESAN`/`PESAN_GALAT` lose their `status_harian` keys too.
  - `DrmStatusRelevansiExcel::SHEET_JADWAL = 'Jadwal Aktivitas'` (new const).
  - `DrmStatusRelevansiExcel::KOLOM_JADWAL = ['site' => [...], 'perusahaan' => [...], 'aktivitas' => [...], 'tanggal_mulai' => [...], 'tanggal_selesai' => [...], 'status' => [...]]` (same `[judul, lebar, edit]` shape as `KOLOM`; all editable, header labels "Site", "Perusahaan", "Aktivitas", "Tanggal Mulai (YYYY-MM-DD)", "Tanggal Selesai (kosongkan jika masih berlaku)", "Status (Aktif/Non Aktif)").
  - `DrmStatusRelevansiExcel::tulis(array $baris): string` keeps its signature but now also appends the "Jadwal Aktivitas" sheet (headers + dropdown for `status`, 200 blank editable rows, no data rows) to the same workbook before saving.
  - `DrmStatusRelevansiExcel::bacaJadwal(string $path): list<array{baris:int, site:string, perusahaan:string, aktivitas:string, tanggal_mulai:string, tanggal_selesai:string, status:string, galat:?string}>` — reads the second sheet; `galat` is null when the row is usable, else a Indonesian message (missing site/perusahaan/aktivitas/tanggal_mulai, bad date format, or `tanggal_selesai < tanggal_mulai`); blank rows are skipped entirely (not returned).

- [ ] **Step 1: Write the failing tests**

```php
// tests/Unit/PetaRisiko/DrmStatusRelevansiExcelTest.php
public function test_sheet_status_relevansi_tidak_lagi_punya_kolom_harian(): void {
    $path = (new DrmStatusRelevansiExcel())->tulis([/* 1 baris contoh dengan status_aktivitas, status_bahaya */]);
    $b = IOFactory::load($path);
    $s = $b->getSheetByName(DrmStatusRelevansiExcel::SHEET);
    $judul = $s->rangeToArray('A1:'.$s->getHighestColumn().'1')[0];
    $this->assertNotContains('Status aktivitas (daily)', $judul);
}

public function test_sheet_jadwal_aktivitas_ada_dengan_dropdown_aktif_non_aktif(): void {
    $path = (new DrmStatusRelevansiExcel())->tulis([]);
    $b = IOFactory::load($path);
    $this->assertNotNull($b->getSheetByName(DrmStatusRelevansiExcel::SHEET_JADWAL));
    $s = $b->getSheetByName(DrmStatusRelevansiExcel::SHEET_JADWAL);
    $dv = $s->getDataValidation('F2'); // kolom status
    $this->assertSame(['list', '"Aktif,Non Aktif"'], [$dv->getType(), $dv->getFormula1()]);
}

public function test_baca_jadwal_round_trip_dan_validasi(): void {
    $path = (new DrmStatusRelevansiExcel())->tulis([]);
    // tulis manual ke sheet Jadwal Aktivitas: baris 1 valid (Aktif, tanpa tanggal selesai), baris 2 tanpa tanggal_mulai, baris 3 selesai < mulai
    $rows = (new DrmStatusRelevansiExcel())->bacaJadwal($path);
    $this->assertSame(['relevan', null, null], [$rows[0]['status'], $rows[0]['galat'], $rows[1]['galat'] === null ? null : 'ada']);
    $this->assertStringContainsString('Tanggal Mulai', $rows[1]['galat']);
    $this->assertStringContainsString('selesai', mb_strtolower($rows[2]['galat']));
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `vendor/bin/phpunit tests/Unit/PetaRisiko/DrmStatusRelevansiExcelTest.php`
Expected: FAIL

- [ ] **Step 3: Implement**

Remove `status_harian` from the four constant maps. Add `SHEET_JADWAL`/`KOLOM_JADWAL`. In `tulis()`, after writing sheet 1, create a second sheet the same way `dropdown()`/header-styling already works for sheet 1 (reuse the same styling calls, just against the new sheet and column map), write 200 blank data-validated rows (no values). Add `bacaJadwal()` mirroring `baca()`'s header-matching-by-title approach, with the per-row validation listed in Interfaces.

- [ ] **Step 4: Run tests to verify they pass**

Run: `vendor/bin/phpunit tests/Unit/PetaRisiko/DrmStatusRelevansiExcelTest.php`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add app/Services/PetaRisiko/Drm/Master/DrmStatusRelevansiExcel.php tests/Unit/PetaRisiko/DrmStatusRelevansiExcelTest.php
git commit -m "feat: split status relevansi Excel into relevance + jadwal sheets"
```

---

### Task 4: `DrmStatusRelevansiUnggah` — read from jadwal table, validate jadwal rows in pratinjau, drop direct-write methods

**Files:**
- Modify: `app/Services/PetaRisiko/Drm/Master/DrmStatusRelevansiUnggah.php`
- Test: `tests/Unit/PetaRisiko/DrmStatusRelevansiUnggahTest.php` (new)

**Interfaces:**
- Consumes: `DrmStatusRelevansiPersetujuanService::statusJadwalPadaTanggal()` (Task 2), `DrmStatusRelevansiExcel::bacaJadwal()`'s return shape (Task 3, as plain arrays passed in — this class does not call Excel methods itself, same separation it already has with `baca()`).
- Produces (used by Task 5):
  - Constructor becomes `__construct(DrmMasterGrup $grup, DrmMasterDb $db, DrmStatusRelevansiPersetujuanService $persetujuan)`.
  - `ekspor(array $filter = []): array` — same return shape, but each row's `status_harian` now comes from `$this->persetujuan->statusJadwalPadaTanggal($site, $perusahaan, $aktivitas, now()->toDateString())` instead of the old `drm_status_aktivitas_harian` lookup.
  - `pratinjau(array $berkasRows, array $jadwalRows = []): array` — gains the `$jadwalRows` parameter (the raw list from `DrmStatusRelevansiExcel::bacaJadwal()`) and the return array gains a `jadwal` key: `list<array{site, perusahaan, aktivitas, tanggal_mulai, tanggal_selesai, status}>` (only rows with no `galat`), plus existing `galat` entries get one new message type appended for jadwal rows that failed validation (reuse the same `{baris, ri, site, perusahaan, pesan}` shape, `ri` left `0` since jadwal rows have none).
  - `terapkan()` and `ubahSatu()` are DELETED from this class (no longer called by anything after Task 5).

- [ ] **Step 1: Write the failing tests**

```php
// tests/Unit/PetaRisiko/DrmStatusRelevansiUnggahTest.php
public function test_ekspor_membaca_status_harian_dari_tabel_jadwal(): void {
    // approve satu jadwal tidak_relevan yang mencakup hari ini (lewat DrmStatusRelevansiPersetujuanService), lalu
    $rows = $u->ekspor(['site' => 'BMO 1']);
    $this->assertSame('tidak_relevan', $rows[0]['status_harian']);
}

public function test_ekspor_default_relevan_kalau_tidak_ada_jadwal(): void { /* ... */ }

public function test_pratinjau_mengembalikan_jadwal_valid_dan_galat_terpisah(): void {
    $jadwalRows = [
        ['baris' => 2, 'site' => 'BMO 1', 'perusahaan' => 'CV Hulu Putra Banua', 'aktivitas' => 'Aktifitas Kantor', 'tanggal_mulai' => '2026-12-01', 'tanggal_selesai' => '', 'status' => 'tidak_relevan', 'galat' => null],
        ['baris' => 3, 'site' => '', 'perusahaan' => '', 'aktivitas' => '', 'tanggal_mulai' => '', 'tanggal_selesai' => '', 'status' => '', 'galat' => 'Site, Perusahaan, Aktivitas, dan Tanggal Mulai wajib diisi.'],
    ];
    $p = $u->pratinjau([], $jadwalRows);
    $this->assertCount(1, $p['jadwal']);
    $this->assertCount(1, $p['galat']);
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `vendor/bin/phpunit tests/Unit/PetaRisiko/DrmStatusRelevansiUnggahTest.php`
Expected: FAIL

- [ ] **Step 3: Implement**

Update constructor + `ekspor()` per Interfaces. Extend `pratinjau()` to append valid `$jadwalRows` (those with `galat === null`) into the returned `jadwal` list, and invalid ones into `galat`. Delete `terapkan()` and `ubahSatu()` and their now-unused private helpers (`nilaiSekarang()`, `simpanSatu()` — logic already ported to the service in Task 2).

- [ ] **Step 4: Run tests to verify they pass**

Run: `vendor/bin/phpunit tests/Unit/PetaRisiko/DrmStatusRelevansiUnggahTest.php`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add app/Services/PetaRisiko/Drm/Master/DrmStatusRelevansiUnggah.php tests/Unit/PetaRisiko/DrmStatusRelevansiUnggahTest.php
git commit -m "refactor: read daily status from jadwal table, validate jadwal rows in pratinjau"
```

---

### Task 5: Controller + routes — submit instead of apply, approval queue endpoints

**Files:**
- Modify: `app/Http/Controllers/PetaRisiko/PetaRisikoStatusRelevansiController.php`
- Modify: `routes/PetaRisikoPja/peta-risiko-pja.php`

**Interfaces:**
- Consumes: `DrmStatusRelevansiPersetujuanService` (Task 2) injected via constructor alongside the existing `DrmMasterGrup`/`DrmStatusRelevansiUnggah`; `DrmStatusRelevansiExcel::bacaJadwal()` (Task 3).
- Produces (used by Task 6's views): routes and their view data, listed below.

Route changes in `routes/PetaRisikoPja/peta-risiko-pja.php`, inside the existing `master/relevansi` group:
- `POST /ubah` → keep name `.ubah`, controller method `ajukan()` (replaces `ubah()`); same JSON request shape plus two new optional fields `mulai`/`selesai` (required together when `field === 'status_harian'`).
- Rename `POST /unggah/{token}/terapkan` route name from `.terapkan` to `.ajukan` (method `ajukanDariPratinjau()`).
- Add: `GET /pengajuan` → `.pengajuan.index` (method `pengajuanIndex`), `GET /pengajuan/{id}` → `.pengajuan.show` (method `pengajuanShow`), `POST /pengajuan/{id}/setujui` → `.pengajuan.setujui` (method `pengajuanSetujui`, throttled `30,1`), `POST /pengajuan/{id}/tolak` → `.pengajuan.tolak` (method `pengajuanTolak`, throttled `30,1`).

Controller method signatures:
- `ajukan(Request $request): JsonResponse` — validates `ri, site, perusahaan, aktivitas, field (in: status_aktivitas,status_bahaya,status_harian), status (in: relevan,tidak_relevan)`, plus `mulai (required_if:field,status_harian|date_format:Y-m-d)`, `selesai (nullable|date_format:Y-m-d|after_or_equal:mulai)`. Builds one `perubahan_relevansi`/`jadwal_baru` item (per Task 2's shapes) and calls `$this->persetujuan->ajukan('manual', null, ..., $request->user()?->id, $request->user()?->name)`. Returns `['ok' => true, 'diajukan' => true]` on success, `422` with the service's `RuntimeException` message on conflict.
- `unggah(Request $request, DrmStatusRelevansiExcel $excel): RedirectResponse` — unchanged file validation; reads `$excel->baca()` AND `$excel->bacaJadwal()`, calls `$this->unggah->pratinjau($berkasRows, $jadwalRows)`, caches `{pratinjau, berkas}` under the existing token scheme.
- `ajukanDariPratinjau(Request $request, string $token): RedirectResponse` — replaces `terapkan()`: loads the cached pratinjau, calls `$this->persetujuan->ajukan('excel', $data['berkas'], $data['pratinjau']['ubah'], $data['pratinjau']['jadwal'], $request->user()?->id, $request->user()?->name)`, forgets the cache token, redirects to `.pengajuan.index` with a flash message. On the service's `RuntimeException` (conflict), redirect back with `->withErrors(['berkas' => $e->getMessage()])` and keep the cache token alive so the user can retry without re-uploading.
- `pengajuanIndex(Request $request): View` — lists `DrmStatusRelevansiPengajuan::query()->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))->orderByDesc('created_at')->paginate(20)`; visible to anyone in `master.editor` (reuse existing `bolehUbah()`), passes `bolehApprove` to the view.
- `pengajuanShow(int $id): View` — `DrmStatusRelevansiPengajuan::findOrFail($id)` + `bolehApprove`.
- `pengajuanSetujui(Request $request, int $id): RedirectResponse` — `abort_unless($this->bolehApprove($request), 403)`, calls `$this->persetujuan->setujui(...)`, catches `RuntimeException` (already reviewed) into a flash error.
- `pengajuanTolak(Request $request, int $id): RedirectResponse` — validates `catatan_review: required|string|max:1000`, `abort_unless($this->bolehApprove($request), 403)`, calls `$this->persetujuan->tolak(...)`.
- `bolehApprove(Request $request): bool` — same shape as the existing `bolehUbah()` but checks `config('peta_risiko_drm.master.approver')`.

- [ ] **Step 1: Update routes**

Edit `routes/PetaRisikoPja/peta-risiko-pja.php` per the list above.

- [ ] **Step 2: Implement the controller changes**

Implement each method per the Interfaces block. Remove the old `ubah()`/`terapkan()` bodies (superseded).

- [ ] **Step 3: Verify routing**

Run: `php artisan route:list --name=peta-risiko-pja.master.relevansi`
Expected: shows `ubah`, `unduh`, `unggah`, `pratinjau`, `ajukan`, `pengajuan.index`, `pengajuan.show`, `pengajuan.setujui`, `pengajuan.tolak` — no leftover `terapkan`.

- [ ] **Step 4: Commit**

```bash
git add app/Http/Controllers/PetaRisiko/PetaRisikoStatusRelevansiController.php routes/PetaRisikoPja/peta-risiko-pja.php
git commit -m "feat: route status relevansi changes through submit/approve instead of applying directly"
```

---

### Task 6: Views — daily column becomes a schedule link, pratinjau shows jadwal, new pengajuan list/show pages

**Files:**
- Modify: `resources/views/peta-risiko-pja/drm/status-relevansi.blade.php`
- Create: `resources/views/peta-risiko-pja/drm/relevansi-jadwal-form.blade.php`
- Modify: `resources/views/peta-risiko-pja/drm/status-relevansi-unggah.blade.php`
- Create: `resources/views/peta-risiko-pja/drm/relevansi-pengajuan.blade.php`
- Create: `resources/views/peta-risiko-pja/drm/relevansi-pengajuan-show.blade.php`

**Interfaces:**
- Consumes: view data produced by Task 5's controller methods, and `DrmStatusRelevansiPengajuan::STATUS_*` constants for status badges.

- [ ] **Step 1: `status-relevansi.blade.php`**

Replace the "Status aktivitas (daily)" `<select>` cell with a read-only badge (`relevan`/`tidak_relevan` styling, reusing `.sr-sel` classes without the `<select>`) showing today's computed value, plus a small link `+ Jadwal` to `relevansi-jadwal-form` (query string carries `site`/`perusahaan`/`aktivitas`). For the two remaining editable dropdowns (`status_aktivitas`, `status_bahaya`), keep the existing AJAX wiring but change the success handler: instead of recoloring the cell as applied, show a neutral "Menunggu persetujuan admin@gmail.com" badge next to it (the dropdown itself reverts to its prior value, since nothing changed yet) — on `422` (duplicate pending), surface the service's message exactly as the existing `.catch()` already does. Add a banner linking to the new `peta-risiko-pja.master.relevansi.pengajuan.index` route, replacing the current "Riwayat siapa & kapan..." banner's mention of `drm_status_aktivitas_harian`.

- [ ] **Step 2: `relevansi-jadwal-form.blade.php`**

Plain POST form to `peta-risiko-pja.master.relevansi.ubah` with hidden `field=status_harian`, `ri` (pass `0`, unused for this field), `site`/`perusahaan`/`aktivitas` pre-filled from the query string, and visible inputs `status` (Aktif/Non Aktif), `mulai` (date, defaults to today), `selesai` (date, optional). On success redirect to `status-relevansi.index` with a flash message; on validation/conflict error, redisplay with `$errors`.

- [ ] **Step 3: `status-relevansi-unggah.blade.php`**

Keep the existing `ubah`/`tetap`/`konflik`/`galat` summary and table for `$p['ubah']`. Add a second table for `$p['jadwal']` (Site, Perusahaan, Aktivitas, Mulai, Selesai, Status). Change the submit button's label to "Ajukan untuk Disetujui" and its `action` to `peta-risiko-pja.master.relevansi.ajukan` (renamed route), and its confirm text to mention submission rather than applying. Update the hero `<p>` text to drop the "Status aktivitas (daily) akan dicatat untuk hari ini" sentence (no longer true).

- [ ] **Step 4: `relevansi-pengajuan.blade.php`**

Table of `$daftar` (paginated): kolom/badge for `sumber`, `ringkasan`, `status` (color-coded like the DMS `pengajuan.blade.php` list), `diajukan_oleh_nama`, `created_at`, link to `pengajuan.show`. Status filter tabs (All/Pending/Approved/Rejected) as GET links, mirroring `dms.roster-master.pengajuan`'s structure.

- [ ] **Step 5: `relevansi-pengajuan-show.blade.php`**

Render `$pengajuan->perubahan_relevansi` with the same diff table markup already used in `status-relevansi-unggah.blade.php` (extract nothing new — just reuse the same HTML shape), and `$pengajuan->jadwal_baru` as a plain table. If `$bolehApprove` and `$pengajuan->isPending()`, show two forms: Approve (POST `.pengajuan.setujui`, no extra fields) and Reject (POST `.pengajuan.tolak`, requires `catatan_review` textarea). Otherwise show `direview_oleh_nama`/`direview_pada`/`catatan_review` read-only.

- [ ] **Step 6: Manual verification**

Start the app, log in, visit `/peta-risiko-pja/master/relevansi` with a Site selected: confirm the daily column shows a badge + "+ Jadwal" link (not a dropdown), submitting a relevansi dropdown change shows the "menunggu persetujuan" state, uploading an Excel file lands on a pratinjau page showing both tables and an "Ajukan untuk Disetujui" button, and `/peta-risiko-pja/master/relevansi/pengajuan` lists the result with working Approve/Reject (as `admin@gmail.com`) that then shows up reflected back on the index page's badges.

- [ ] **Step 7: Commit**

```bash
git add resources/views/peta-risiko-pja/drm/status-relevansi.blade.php resources/views/peta-risiko-pja/drm/relevansi-jadwal-form.blade.php resources/views/peta-risiko-pja/drm/status-relevansi-unggah.blade.php resources/views/peta-risiko-pja/drm/relevansi-pengajuan.blade.php resources/views/peta-risiko-pja/drm/relevansi-pengajuan-show.blade.php
git commit -m "feat: submission/approval UI for status relevansi and jadwal aktivitas"
```
