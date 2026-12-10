# OHS Intelligence Center — Foundation & Line Up (Plan A of 3) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Stand up the OHS Intelligence Center snapshot architecture end-to-end (ClickHouse → local snapshot tables → public page) with one real domain — Line Up (Parameter 01) — proving the pattern before the other 6 domains and the full two-mode UI are added in Plan B and Plan C.

**Architecture:** An Artisan command builds a "snapshot" row (`work_date`+`shift`+`window`+`revision`) and calls domain builder services; each builder reads ClickHouse read-only, applies its BASELINE calculation engine, and writes canonical facts into four generic local tables (`ohsic_snapshots`, `ohsic_domain_status`, `ohsic_metrics`, `ohsic_records`). A public (no-login) controller reads the latest complete snapshot and renders Line Up KPIs + a detail table. This plan implements only the Line Up domain; the orchestrator and tables are built generically so Plan B adds the other 6 domains without changing this plan's code.

**Tech Stack:** Laravel 11, MySQL (migrations, `DB::table()` — no new Eloquent models, matching this codebase's `DrmMasterDb`/`DrmSql` convention), ClickHouse via existing `App\Services\SportEvaluation\RfidClickHouseClient` (HTTP, `Http::fake()` for tests), Blade + vanilla JS (no new JS framework), PHPUnit 10.

**Spec:**
- `docs/superpowers/specs/2026-12-10-ohs-intelligence-center-design.md` (architecture — §5, §6.1–6.4, §6.5, §7 phase 1–2)
- `docs/monitoring.md` §1.2 (data principles), §2 (calendar/shift/window), §4.1 (Line Up master + override table), §5 (Line Up grain/SQL/calc engine), §12.1–12.2 (output contract), §13.1 (regression fixture), §14 (snapshot/idempotency), §15 QA table rows L01–L10
- `docs/master_ohs_div.json` (101-SID master population)

## Global Constraints

- ClickHouse access is **read-only**. No query in this plan writes to OBDS/ClickHouse.
- **No NIK** in any `ohsic_records.payload` or any JSON response (monitoring.md §4.1: "NIK tidak perlu dikirim ke frontend").
- Public route carries **no `auth` middleware** — registered in its own `routes/OhsIntelligence/*.php` file, `require`-d in `routes/web.php` **before** line 148 (`Route::middleware(['auth', ...])->group(...)`), matching the existing pattern used for `routes/PetaRisikoPja/rapor_public.php` etc.
- Calculation uses **BASELINE** rules exactly as documented in monitoring.md §5.3 — no production hardening, no silent reinterpretation.
- Snapshot idempotency key is `work_date + shift + window + revision` (monitoring.md §14) — re-running the sync for an existing slot must not create a duplicate "complete" snapshot silently; it creates a new revision.
- A denominator of zero is `NULL` (displayed N/A), never `0` (monitoring.md §1.2).
- Full master population (101 rows) must always appear in Line Up output — unknown/unscheduled status is not the same as "excluded" (monitoring.md §5.4).

## Review Focus

- **Roster conflict** (a SID has more than one `kode_roster` on the same `work_date`) — monitoring.md §5.2 says this must become `unknown`/flagged, not silently resolved with `any()`. Task 4's tests exercise this.
- **Valid offsite removes a SID from the `planned` denominator but keeps it in the full master output** (§5.3) — a SID with valid offsite and no RFID scan must not show as `missing`. Task 4's tests exercise this (mirrors QA L08).
- **Full master retention** — every one of the 101 SIDs appears in `ohsic_records` for domain `line` even with no roster and no RFID at all (`unknown`), never silently dropped (§5.4, QA L01). Task 4's tests exercise this.
- **NIK never serialized** — even though the master JSON contains `NIK`, no builder output (metrics or records payload) may contain it. Task 4's tests exercise this.
- **Public, unauthenticated access actually works** — a route accidentally placed inside the `auth` middleware group fails silently in a way manual testing (as the logged-in developer) would miss. Task 7's Feature test exercises this (hits the route with no `actingAs()`).

---

## File Structure

```
database/migrations/2026_12_10_110000_create_ohsic_snapshots_table.php
database/migrations/2026_12_10_110100_create_ohsic_domain_status_table.php
database/migrations/2026_12_10_110200_create_ohsic_metrics_table.php
database/migrations/2026_12_10_110300_create_ohsic_records_table.php
app/Services/OhsIntelligence/OhsIntelligenceMasterPopulation.php
app/Services/OhsIntelligence/OhsIntelligenceClock.php
app/Services/OhsIntelligence/Domain/LineUpBuilder.php
app/Services/OhsIntelligence/OhsIntelligenceSnapshotBuilder.php
app/Console/Commands/OhsIntelligenceSyncCommand.php
app/Http/Controllers/OhsIntelligence/OhsIntelligenceController.php
routes/OhsIntelligence/ohs_intelligence_public.php
resources/views/ohs-intelligence/index.blade.php
tests/Unit/OhsIntelligence/OhsIntelligenceMasterPopulationTest.php
tests/Unit/OhsIntelligence/OhsIntelligenceClockTest.php
tests/Unit/OhsIntelligence/Domain/LineUpBuilderTest.php
tests/Unit/OhsIntelligence/OhsIntelligenceSnapshotBuilderTest.php
tests/Feature/OhsIntelligence/OhsIntelligencePageTest.php
```

Modify: `routes/web.php` (one `require` line near the other public-route requires, before the `auth` group), `app/Console/Kernel.php` (schedule the sync command).

---

### Task 1: Snapshot schema (4 migrations)

**Files:**
- Create: `database/migrations/2026_12_10_110000_create_ohsic_snapshots_table.php`
- Create: `database/migrations/2026_12_10_110100_create_ohsic_domain_status_table.php`
- Create: `database/migrations/2026_12_10_110200_create_ohsic_metrics_table.php`
- Create: `database/migrations/2026_12_10_110300_create_ohsic_records_table.php`
- Test: `tests/Unit/OhsIntelligence/OhsIntelligenceSchemaTest.php`

**Interfaces:**
- Produces tables (consumed by all later tasks):
  - `ohsic_snapshots(id, work_date date, shift tinyint unsigned, window varchar, revision int unsigned default 1, scheduled_at datetime null, captured_at datetime null, rules_version varchar default 'baseline-v1', master_version varchar null, status varchar default 'building', timestamps)` — unique `(work_date, shift, window, revision)`.
  - `ohsic_domain_status(id, snapshot_id unsigned bigint, domain varchar, status varchar, source_watermark json null, detail_complete boolean default false, population_count int unsigned null, gap_count int unsigned null, note text null, timestamps)` — unique `(snapshot_id, domain)`.
  - `ohsic_metrics(id, snapshot_id unsigned bigint, domain varchar, site varchar, metric_key varchar, value decimal(14,2) null, label varchar null, timestamps)` — index `(snapshot_id, domain, site)`.
  - `ohsic_records(id, snapshot_id unsigned bigint, domain varchar, record_key varchar, site varchar null, pic varchar null, priority tinyint unsigned null, is_action boolean default false, deadline_date date null, payload json, timestamps)` — index `(snapshot_id, domain)`, index `(snapshot_id, domain, is_action)`.

- [ ] **Step 1: Write the failing test** — in-memory sqlite (follow `tests/Unit/PetaRisiko/DrmKorelasiTest.php`'s `setUp()` pattern: register a `uji_ohsic` sqlite connection, `DB::setDefaultConnection('uji_ohsic')`, run all 4 migrations' `up()`), then assert all 4 tables exist via `Schema::hasTable(...)` and the 4 unique/composite indexes above exist (via `Schema::getIndexes('ohsic_snapshots')` etc., Laravel 11 `Schema` facade method).

```php
public function test_migrations_create_four_tables_with_expected_indexes(): void
{
    $this->assertTrue(Schema::hasTable('ohsic_snapshots'));
    $this->assertTrue(Schema::hasTable('ohsic_domain_status'));
    $this->assertTrue(Schema::hasTable('ohsic_metrics'));
    $this->assertTrue(Schema::hasTable('ohsic_records'));
    $this->assertTrue(Schema::hasColumn('ohsic_records', 'payload'));
}
```

- [ ] **Step 2: Run test to verify it fails** — `php artisan test tests/Unit/OhsIntelligence/OhsIntelligenceSchemaTest.php` — Expected: FAIL (migrations don't exist yet / tables missing).
- [ ] **Step 3: Write the 4 migrations** with the exact columns above. Use `$table->json('source_watermark')->nullable()` and `$table->json('payload')` (not nullable on `ohsic_records.payload` — builders always write at least `{}`).
- [ ] **Step 4: Run test to verify it passes** — same command — Expected: PASS.
- [ ] **Step 5: Run real migration against the app's actual MySQL** (`php artisan migrate`) to confirm no SQL dialect issue (sqlite accepts things MySQL doesn't, e.g. JSON defaults) — Expected: migration reports "Migrated" for all 4, no error.
- [ ] **Step 6: Commit.**

```bash
git add database/migrations/2026_12_10_1100*.php tests/Unit/OhsIntelligence/OhsIntelligenceSchemaTest.php
git commit -m "feat: add OHS Intelligence Center snapshot schema"
```

---

### Task 2: Master population loader (`OhsIntelligenceMasterPopulation`)

**Files:**
- Create: `app/Services/OhsIntelligence/OhsIntelligenceMasterPopulation.php`
- Test: `tests/Unit/OhsIntelligence/OhsIntelligenceMasterPopulationTest.php`

**Interfaces:**
- Produces: `OhsIntelligenceMasterPopulation::load(): array<int, array{sid: string, nama: string, nik: string, site_final: string, site_evaluasi: string, override_reason: ?string, status_karyawan: string}>` — one entry per row of `docs/master_ohs_div.json`'s `Data Karyawan` array, `site_final` normalized (see Task 4's normalize table — reuse the same normalizer, see Interfaces below), `site_evaluasi` defaults to `site_final` except for the 3 override SIDs.
- Produces: `OhsIntelligenceMasterPopulation::OVERRIDES` — public constant, the exact override table from monitoring.md §4.1:

```php
public const OVERRIDES = [
    '4FRDF' => ['site_evaluasi' => 'MARINE', 'gate' => 'any', 'reason' => 'Heru Prasetya — override HO→MARINE, semua RFID valid'],
    'O7IYG' => ['site_evaluasi' => 'MARINE', 'gate' => 'any', 'reason' => 'Ferry Eddyantha Ginting — override HO→MARINE, semua RFID valid'],
    'QQURV' => ['site_evaluasi' => 'MARINE', 'gate' => 'any', 'reason' => 'Hasdiman Aludin — override HO→MARINE, semua RFID valid'],
];
```

(3PX6K/La Ode is NOT in this map — monitoring.md §4.1 documents it only to confirm the general BMO3 gate rule applies, it changes no behavior.)

- Consumes: nothing (reads `docs/master_ohs_div.json` via `base_path('docs/master_ohs_div.json')`, cached in-process static property per request — no `Cache::` facade needed, this is a 76KB file read once per sync run).

- [ ] **Step 1: Write the failing test.**

```php
public function test_loads_101_active_sid_with_override_applied(): void
{
    $rows = (new OhsIntelligenceMasterPopulation())->load();
    $this->assertCount(101, $rows);
    $bySid = collect($rows)->keyBy('sid');
    $this->assertSame('MARINE', $bySid['4FRDF']['site_evaluasi']);
    $this->assertSame('HO', $bySid['4FRDF']['site_final']); // site_final unchanged, only site_evaluasi overridden
    $this->assertSame(25, collect($rows)->where('site_evaluasi', 'HO')->count());
    $this->assertSame(3, collect($rows)->where('site_evaluasi', 'MARINE')->count());
    foreach ($rows as $row) {
        $this->assertArrayNotHasKey('nik', array_change_key_case($row)); // guard: see note below
    }
}
```

Note for the implementer: the last loop is a placeholder reminder, not a real guard (the struct above intentionally includes `nik` as a loader-internal field) — replace it with an explicit assertion that `OhsIntelligenceMasterPopulation::load()`'s return shape is exactly the keys listed in the Interfaces block (`sid, nama, nik, site_final, site_evaluasi, override_reason, status_karyawan` — `nik` stays in the loader's output, it is `LineUpBuilder` in Task 4 whose job is to never forward it; assert that boundary in Task 4's test, not here).

- [ ] **Step 2: Run test to verify it fails** — Expected: FAIL (class doesn't exist).
- [ ] **Step 3: Implement `OhsIntelligenceMasterPopulation::load(): array`** — `json_decode(file_get_contents(base_path('docs/master_ohs_div.json')), true)['Data Karyawan']`, filter `Status Karyawan === 'AKTIF'`, map `Site Final` through the site-name normalizer (same mapping table as Task 4's `normalizeSite()` — extract it to a small shared `OhsIntelligenceSiteNames` value object/static class so both classes use one source of truth: `'BMO 1' => 'BMO1'`, `'BMO 2' => 'BMO2'`, `'BMO 3' => 'BMO3'`, others pass through unchanged), apply `self::OVERRIDES` to set `site_evaluasi` (default: `site_evaluasi = site_final`).
- [ ] **Step 4: Run test to verify it passes.**
- [ ] **Step 5: Commit.**

```bash
git add app/Services/OhsIntelligence/OhsIntelligenceMasterPopulation.php app/Services/OhsIntelligence/OhsIntelligenceSiteNames.php tests/Unit/OhsIntelligence/OhsIntelligenceMasterPopulationTest.php
git commit -m "feat: load OHS Intelligence master population with site overrides"
```

---

### Task 3: Slot clock (`OhsIntelligenceClock`)

**Files:**
- Create: `app/Services/OhsIntelligence/OhsIntelligenceClock.php`
- Test: `tests/Unit/OhsIntelligence/OhsIntelligenceClockTest.php`

**Interfaces:**
- Produces: `OhsIntelligenceClock::resolveSlot(?CarbonInterface $nowWita = null): array{work_date: string, shift: int, window: string, shift_start_local: string, shift_end_local: string}`.
  - Shift 1 window boundaries: start `05:00`, end `17:00` (monitoring.md §2 table). Shift 2: start `17:00`, end `05:00` next day.
  - `window` is one of `'awal'|'tengah'|'akhir'`, resolved by nearest of 08/12/17 (shift 1) or 20/00/06 (shift 2) to `$nowWita`, not by range — monitoring.md §2 lists these as fixed named points, not ranges; pick the nearest named point to `$nowWita` and if exactly equidistant pick the earlier one.
  - `$nowWita` defaults to `now('Asia/Makassar')` when null.

- [ ] **Step 1: Write the failing test** covering: a timestamp at exactly `2026-12-10 10:18` WITA resolves to `work_date=2026-12-10, shift=1, window=awal` (monitoring.md §2.1's actual Line Up cutoff, nearest to 08.00); a timestamp at `2026-12-10 23:30` WITA resolves to `shift=2, window=tengah` (nearest to 00.00 next day) with `work_date` staying `2026-12-10` per §2's "shift lintas tengah malam, roster dan coverage Daily tetap menggunakan tanggal kerja awal shift"; a timestamp at `2026-12-10 16:59` resolves to `shift=1, window=akhir`.
- [ ] **Step 2: Run test to verify it fails.**
- [ ] **Step 3: Implement `resolveSlot()`** per the rules above.
- [ ] **Step 4: Run test to verify it passes.**
- [ ] **Step 5: Commit.**

```bash
git add app/Services/OhsIntelligence/OhsIntelligenceClock.php tests/Unit/OhsIntelligence/OhsIntelligenceClockTest.php
git commit -m "feat: add OHS Intelligence Center shift/window slot resolver"
```

---

### Task 4: Line Up domain builder (`LineUpBuilder`)

**Files:**
- Create: `app/Services/OhsIntelligence/Domain/LineUpBuilder.php`
- Test: `tests/Unit/OhsIntelligence/Domain/LineUpBuilderTest.php`

**Interfaces:**
- Consumes: `OhsIntelligenceMasterPopulation::load()` (Task 2), `RfidClickHouseClient::select(string $sql, ?int $timeout = null): array` (existing, `App\Services\SportEvaluation\RfidClickHouseClient`).
- Produces: `LineUpBuilder::build(RfidClickHouseClient $ch, int $snapshotId, string $workDate, int $shift, string $shiftStartLocal, string $shiftEndLocal): array{status: string, population_count: int, gap_count: int}` — writes rows directly into `ohsic_metrics` and `ohsic_records` (via `DB::table(...)->insert(...)`) for `domain = 'line'`, then returns the summary used by Task 5 to fill `ohsic_domain_status`.
- Gate-acceptance table (monitoring.md §4.1, exact, pin this literally — do not infer):

| `site_evaluasi` | accepted normalized RFID gate site(s) |
|---|---|
| BMO1 | BMO1, PMO |
| BMO2 | BMO1, PMO |
| BMO3 | BMO3 |
| GMO | GMO |
| LMO | LMO |
| SMO | SMO |
| HO | HO |
| EKS | EKS |
| MARINE | any (the 3 override SIDs only — see Task 2) |

- Gate-site normalizer: reuse `OhsIntelligenceSiteNames` from Task 2 (`'BMO 1'→'BMO1'`, `'BMO 2'→'BMO2'`, `'BMO 3'→'BMO3'`, trim, uppercase comparison; `PMO` passes through unchanged — it is a distinct accepted gate value, not collapsed into BMO1).
- SQL template: monitoring.md §5.2 verbatim (roster CTE `r`, RFID CTE `a` filtering `jenis_data='RFID' AND status_checkin_out RFID='CHECK IN'` within `[shift_start_local, rfid_end_local)`, offsite CTE `o` filtering `jenis_data='OFFSITE'` same `work_date`), parameterized with the SIDs from Task 2's `load()`. For this plan, `rfid_end_local = shift_end_local` (no live cutoff yet — that is a Plan C concern once the snapshot picker exists); pass it as the 4th argument's value.
- Calculation engine: monitoring.md §5.3 verbatim —

```
valid_scans = scans where status == 'PASSED'
present = count(valid_scans) > 0
roster_conflict = count(distinct roster_code for this sid) > 1
unknown = (no roster_code) or roster_conflict
planned = (not unknown) and roster_code starts with ('D' if shift==1 else 'N') and (not has valid offsite category for work_date)
matched = any valid_scan where normalized(scan.site) is in the accepted-gate table for site_evaluasi
aligned = planned and matched
mismatch = planned and present and not matched
missing = planned and not present
outside = (not unknown) and (not planned) and present
not_scheduled = (not unknown) and (not planned) and not present
```

  Exactly one of `aligned, mismatch, missing, outside, unknown, not_scheduled` is true per SID (mutually exclusive, monitoring.md §5.3's "Semua status mutually exclusive").
- Metrics written (domain=`line`, one row per `metric_key` per site in `{BMO1,BMO2,BMO3,GMO,LMO,SMO,MARINE,HO,EKS,ALL}`, `ALL` = sum across sites): `master_total, personel_roster(planned), hadir_sesuai_roster(aligned), attendance_pct, belum_sesuai_roster(planned-aligned), belum_sesuai_roster_pct, checkin_luar_roster(outside), checkin_beda_site(mismatch), belum_checkin_valid(missing), roster_belum_tersedia(unknown), checkin_dengan_roster_belum_tersedia(unknown_present), total_checkin_rfid(present)`. `attendance_pct`/`belum_sesuai_roster_pct` are `NULL` when `planned=0` (Global Constraints: no fake zero).
- Records written (domain=`line`, one per SID, `record_key = sid`, `site = site_evaluasi`, `is_action = status in {missing, mismatch, outside, unknown}`): `payload = {sid, nama, site_final, site_evaluasi, roster_codes: [...], status, note}`. **`nik` is never read from the master row into this payload** (Global Constraints).

- [ ] **Step 1: Write the failing tests** — use `Http::fake()` to stub the 3 ClickHouse HTTP calls the builder's SQL makes (roster/RFID/offsite — `RfidClickHouseClient::select()` posts to the ClickHouse HTTP endpoint and parses `FORMAT JSONEachRow` lines, so `Http::fake(['*' => Http::response("{...}\n{...}", 200)])` with one JSON-line-per-row body per QA scenario). Write one test per monitoring.md §15 QA row, using a small fixed set of SIDs (reuse 2–3 real SIDs from `docs/master_ohs_div.json` for realism, e.g. one with `site_final=BMO1`, one `BMO2`, one `GMO`):
  - `test_l01_sid_without_roster_stays_unknown_not_outside()`
  - `test_l02_day_shift_pmo_gate_passed_master_bmo1_is_aligned()`
  - `test_l04_mismatch_when_only_bmo2_gate_passed_for_bmo2_master()`
  - `test_l07_offsite_code_with_passed_scan_on_shift1_is_outside()`
  - `test_l08_valid_offsite_excludes_from_planned_denominator()`
  - `test_marine_override_sid_any_gate_is_aligned()`
  - `test_roster_conflict_two_codes_same_date_is_unknown()`
  - `test_payload_never_contains_nik()`
  - `test_full_master_population_always_present_in_output_even_with_zero_matches()` — call with a master population stub of 101 SIDs and ClickHouse responses covering only a handful; assert 101 rows land in `ohsic_records`.
  - `test_attendance_pct_is_null_when_planned_is_zero()`

- [ ] **Step 2: Run tests to verify they fail** — `php artisan test tests/Unit/OhsIntelligence/Domain/LineUpBuilderTest.php` — Expected: FAIL (class doesn't exist).
- [ ] **Step 3: Implement `LineUpBuilder::build()`** per the SQL template, gate table, and calculation engine above.
- [ ] **Step 4: Run tests to verify they pass.**
- [ ] **Step 5: Commit.**

```bash
git add app/Services/OhsIntelligence/Domain/LineUpBuilder.php tests/Unit/OhsIntelligence/Domain/LineUpBuilderTest.php
git commit -m "feat: implement OHS Intelligence Line Up domain builder"
```

---

### Task 5: Snapshot orchestrator (`OhsIntelligenceSnapshotBuilder`)

**Files:**
- Create: `app/Services/OhsIntelligence/OhsIntelligenceSnapshotBuilder.php`
- Test: `tests/Unit/OhsIntelligence/OhsIntelligenceSnapshotBuilderTest.php`

**Interfaces:**
- Consumes: `OhsIntelligenceClock::resolveSlot()` (Task 3), `LineUpBuilder::build()` (Task 4) — called as the sole registered domain builder for this plan (Plan B adds 6 more to the same loop without touching this class's control flow).
- Produces: `OhsIntelligenceSnapshotBuilder::build(?string $workDate = null, ?int $shift = null, ?string $window = null): int` (returns the new `ohsic_snapshots.id`). Internally: resolve slot via Task 3 if any arg is null; `DB::table('ohsic_snapshots')->insertGetId([...status=>'building'...])`; for each registered domain builder, call it inside `try { ... } catch (\Throwable $e) { report($e); write domain_status row status='unavailable', note=$e->getMessage(); }`; after all domains attempted, set `ohsic_snapshots.status = 'complete'`.

- [ ] **Step 1: Write the failing tests** (sqlite in-memory, per Task 1's test setup pattern):
  - `test_build_creates_snapshot_row_and_marks_line_domain_available()` — fake a successful `LineUpBuilder` call (bind a test double in the container, or pass a closure-based registry — implementer's choice of DI shape, see note below) and assert `ohsic_snapshots` has 1 row `status='complete'` and `ohsic_domain_status` has 1 row `domain='line', status='available'`.
  - `test_build_marks_domain_unavailable_on_exception_without_failing_whole_sync()` — force the line builder to throw, assert `ohsic_snapshots.status` is still `'complete'` (per monitoring.md §14: one domain failing doesn't block the others) and `ohsic_domain_status` row is `status='unavailable'` with a non-empty `note`.
  - `test_rerunning_same_slot_creates_new_revision_not_duplicate()` — call `build()` twice with the same explicit `work_date/shift/window`; assert two `ohsic_snapshots` rows exist with `revision = 1` and `revision = 2` respectively (same work_date/shift/window).

  Note for implementer: the orchestrator needs a way to call `LineUpBuilder::build()` with a real-or-fake `RfidClickHouseClient`; follow Task 4's own test pattern (`Http::fake()`) rather than introducing a mocking layer for the builder itself — these tests can `Http::fake()` with a trivial empty-rows response and assert on the orchestrator's bookkeeping, not on Line Up's actual numbers (that's Task 4's job).

- [ ] **Step 2: Run tests to verify they fail.**
- [ ] **Step 3: Implement `OhsIntelligenceSnapshotBuilder::build()`** as described.
- [ ] **Step 4: Run tests to verify they pass.**
- [ ] **Step 5: Commit.**

```bash
git add app/Services/OhsIntelligence/OhsIntelligenceSnapshotBuilder.php tests/Unit/OhsIntelligence/OhsIntelligenceSnapshotBuilderTest.php
git commit -m "feat: add OHS Intelligence Center snapshot orchestrator"
```

---

### Task 6: Sync command + scheduler

**Files:**
- Create: `app/Console/Commands/OhsIntelligenceSyncCommand.php`
- Modify: `app/Console/Kernel.php` (add one `$schedule->command(...)` line near the other `*:sync` entries, e.g. `everyFifteenMinutes()`, following the existing style around the `peta-risiko:sync` line)
- Test: `tests/Unit/OhsIntelligence/OhsIntelligenceSyncCommandTest.php`

**Interfaces:**
- Consumes: `OhsIntelligenceSnapshotBuilder::build()` (Task 5).
- Signature: `ohs-intelligence:sync {--work-date=} {--shift=} {--window=}`.

- [ ] **Step 1: Write the failing test** — `$this->artisan('ohs-intelligence:sync', ['--work-date' => '2026-12-10', '--shift' => 1, '--window' => 'awal'])->assertExitCode(0)`, then assert one `ohsic_snapshots` row with those exact values exists.
- [ ] **Step 2: Run test to verify it fails.**
- [ ] **Step 3: Implement the command** — parse options (null when not given, so the builder's own default-to-now path runs), call `OhsIntelligenceSnapshotBuilder::build()`, print the resulting snapshot id, return `self::SUCCESS`.
- [ ] **Step 4: Run test to verify it passes.**
- [ ] **Step 5: Add the Kernel schedule line.** No test for the schedule entry itself (matches this codebase's existing convention — scheduled lines aren't unit-tested elsewhere in `Kernel.php`).
- [ ] **Step 6: Commit.**

```bash
git add app/Console/Commands/OhsIntelligenceSyncCommand.php app/Console/Kernel.php tests/Unit/OhsIntelligence/OhsIntelligenceSyncCommandTest.php
git commit -m "feat: add ohs-intelligence:sync command and schedule"
```

---

### Task 7: Public page (route, controller, view)

**Files:**
- Create: `routes/OhsIntelligence/ohs_intelligence_public.php`
- Create: `app/Http/Controllers/OhsIntelligence/OhsIntelligenceController.php`
- Create: `resources/views/ohs-intelligence/index.blade.php`
- Modify: `routes/web.php` (one `require` line, before line 148's `auth` group — see `routes/PetaRisikoPja/rapor_public.php`'s require at line 124 for the exact placement style)
- Test: `tests/Feature/OhsIntelligence/OhsIntelligencePageTest.php`

**Interfaces:**
- Routes: `GET /ohs-intelligence-center` → `OhsIntelligenceController::index` (returns the Blade view, no data pre-rendered server-side — JS fetches). `GET /ohs-intelligence-center/data/line` → `OhsIntelligenceController::lineData(Request $request)`, JSON: `{snapshot: {work_date, shift, window, captured_at}, metrics: {site: {metric_key: value}}, records: [{sid, nama, site_evaluasi, status, note}]}` — reads the **latest `ohsic_snapshots` row with `status='complete'`** (no query params needed yet; date/shift/window picker is Plan C). `GET /ohs-intelligence-center/snapshots` → JSON list of the last 10 `ohsic_snapshots` rows (id, work_date, shift, window, captured_at, status) — this stub is consumed by Plan C's picker, not used yet by this plan's own view.
- Both data routes get `->middleware('throttle:60,1')` (matches the throttle used on other public ClickHouse-backed routes in `routes/PetaRisikoPja/peta-risiko-pja.php`).
- View: reuses the color tokens from the design doc §6.6 (header navy `#102d36`, accent teal `#087d70`, status colors `#087d70`/`#9a580a`/`#b53339`/muted-gray) — a header bar with title "OHS Intelligence Center", a KPI grid (reuse `.kpi`-like cards) for the 6 Line Up metrics (`total_checkin_rfid, personel_roster, hadir_sesuai_roster, attendance_pct, belum_sesuai_roster, roster_belum_tersedia`) for site `ALL`, and a detail `<table>` of all 101 records with columns SID/Nama/Site/Status, loaded via `fetch('/ohs-intelligence-center/data/line')`. No search/filter/pagination yet (Plan C).

- [ ] **Step 1: Write the failing Feature test:**

```php
public function test_page_and_data_endpoint_are_reachable_without_login(): void
{
    // no $this->actingAs(...) anywhere in this test
    $this->get('/ohs-intelligence-center')->assertOk();
    $response = $this->get('/ohs-intelligence-center/data/line')->assertOk();
    $response->assertJsonStructure(['snapshot', 'metrics', 'records']);
}

public function test_data_endpoint_never_exposes_nik(): void
{
    // seed one ohsic_records row for domain=line with a payload built via LineUpBuilder's real shape
    $response = $this->get('/ohs-intelligence-center/data/line');
    $response->assertDontSee('NIK', escape: false)->assertDontSeeText('nik');
}
```

- [ ] **Step 2: Run tests to verify they fail.**
- [ ] **Step 3: Implement the route file, controller, and view** per the Interfaces block.
- [ ] **Step 4: Add the `require __DIR__.'/OhsIntelligence/ohs_intelligence_public.php';` line to `routes/web.php`** immediately before line 148 (`Route::middleware(['auth', ...])->group(...)`), with a one-line comment `// OHS Intelligence Center: tanpa login` matching the style of the other public-route requires already in that file.
- [ ] **Step 5: Run tests to verify they pass.**
- [ ] **Step 6: Commit.**

```bash
git add routes/OhsIntelligence/ohs_intelligence_public.php routes/web.php app/Http/Controllers/OhsIntelligence/OhsIntelligenceController.php resources/views/ohs-intelligence/index.blade.php tests/Feature/OhsIntelligence/OhsIntelligencePageTest.php
git commit -m "feat: add public OHS Intelligence Center page (Line Up only)"
```

---

### Task 8: Live validation against the fixture (manual, not automated)

This task has no new test file — it is a one-time manual sanity check, because it depends on live ClickHouse data on the day this plan is executed.

- [ ] **Step 1:** Run `php artisan ohs-intelligence:sync` with no options (today is 2026-12-10 — the same calendar date as monitoring.md's baseline).
- [ ] **Step 2:** Query `ohsic_metrics` for the new snapshot, domain `line`, site `ALL`.
- [ ] **Step 3:** Compare structurally against monitoring.md §13.1's `ALL` row (`Master 101, Roster 77, RFID valid 61, Sesuai 52, Belum sesuai 25, Missing 21, Mismatch 4, Outside 3, Unknown 3, Unknown+RFID 2`) — **do not expect an exact match** (live data has moved since the fixture was captured), but verify the identities hold: `master_total == 101`, `personel_roster == hadir_sesuai_roster + belum_checkin_valid + checkin_beda_site` (planned = aligned+missing+mismatch), and `master_total == planned + checkin_luar_roster + roster_belum_tersedia + not_scheduled_count` is internally consistent (no double counting, nothing silently dropped).
- [ ] **Step 4:** If a structural identity fails, that's a real bug — fix it in Task 4 and re-run (do not adjust the fixture comparison to hide the mismatch).
- [ ] **Step 5:** Note the outcome of this check in the PR description — this is evidence of correctness for the reviewer, not just "tests pass."

---

## Self-Review Notes

- **Spec coverage:** monitoring.md §5 (Line Up) is fully covered (Task 4). §2/§2.1 (calendar/cutoff) covered by Task 3. §14 (snapshot idempotency, partial domain failure) covered by Task 5. §4.1 (master + override) covered by Task 2. §12.2 (status enum, null-not-zero) covered by Task 1's schema + Task 4's tests. The other 6 domains, the two UI modes, WA Brief, CSV export, and the snapshot picker are explicitly out of scope for this plan (Plan B / Plan C).
- **Type consistency:** `LineUpBuilder::build()`'s signature (Task 4) matches what `OhsIntelligenceSnapshotBuilder` (Task 5) calls; `OhsIntelligenceClock::resolveSlot()`'s return shape (Task 3) matches the fields `OhsIntelligenceSnapshotBuilder` reads (`work_date, shift, window, shift_start_local, shift_end_local`); `OhsIntelligenceSiteNames` is introduced once in Task 2 and reused (not redefined) in Task 4.
- **Proportion:** this plan covers 1 of 7 domains plus all shared infrastructure; Plan B (6 remaining domains) and Plan C (two UI modes + WA Brief + CSV + picker) are intentionally deferred rather than speculatively planned now, since their service signatures should be written against this plan's actual landed interfaces, not guessed ahead of time.

---

**Next:** once this plan is implemented and reviewed, write **Plan B** (`docs/superpowers/plans/<date>-ohs-intelligence-center-remaining-domains.md`, domains §6–§11: Potential Banned, Project Tracker, Coverage Area, IKK/IPK/OKK, Rekomendasi, DMS Fatigue aggregate) against `OhsIntelligenceSnapshotBuilder`'s and `LineUpBuilder`'s actual landed interfaces, then **Plan C** (Executive Summary mode, Action & Gap mode, WA Brief generator, snapshot picker, CSV export, mobile responsive) once all 7 domains exist.
