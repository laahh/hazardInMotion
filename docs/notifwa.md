# OHS Intelligence Center — Master Technical Specification & Handover v1.3

**Project:** DCRS HO NEW / Safety Evaluator PT Berau Coal  
**Reference application:** `OHS_Intelligence_Center_Unified_v1.3_Week50.html`  
**Supersedes:** v0.9 handover for implementation rules; v1.2 HTML for UI and data regression.  
**Date:** 10 Desember 2026 (Asia/Makassar / WITA)  
**Purpose:** rebuild, duplicate, maintain, validate and automate the application without losing approved calculation rules.  
**Classification:** internal; contains operational and personnel data. Read-only access to source DB. No credentials, tokens, or database writes in the artifact.

## 0. How to use this specification

This is the authoritative **as-built** specification for v1.3 plus an explicit production backlog. Do not confuse a historical reconstruction with an immutable snapshot captured in real time. Do not use the HTML's embedded values as new live data. Copy the HTML for presentation reference, use the rules and query templates in this document to implement the engine, and validate source schema in the target environment before running the pipeline.

| Mark | Meaning |
|---|---|
| IMPLEMENTED | Rule or feature exists in the delivered v1.3 HTML. |
| SOURCE-VERIFIED | Source tables/fields or values checked using read-only OBDS queries; not all SQL templates have been executed together. |
| PROPOSED | Recommended improvement, not enabled automatically in v1.3. |
| PENDING | Missing business decision, bridge, source history, or production validation. |

### 0.1 Decisions explicitly made in v1.3

1. HSPA and SDCER are excluded **only from Repeat Banned**; do not remove them from Line Up, Daily or Weekly BeARC solely for this reason.
2. Coverage measures reporting coverage on active detail-location IDs. Daily and WTD each have Overall, Kritis and Non Kritis. All four gap categories have complete detail for the reconstructed 6–10 December dates.
3. Incident recommendations are separate from SAP recommendations. Only source status `OPEN` contributes to incident OPEN and OPEN Overdue. `PENDING APPROVAL` is closed operationally, not verified closed. `REJECT`/NULL are separate audit buckets.
4. For incident monitoring the primary scope is **target date >= 2026-01-01 OR target missing**, not incident occurrence year. This is a design decision for this delivery, not a policy requiring removal of older obligations. All-year backlog is also displayed. Detail priority scope is target up to 12 December or missing target; not all-year detail.
5. The stale DMS fallback of four S2 alerts is no longer counted as S1 10 December. Reference is accessible via the original period; S1 is unavailable (N/A) rather than a claimed zero.
6. The audit DG-01–DG-18 remains a separate backlog. Unless an item is explicitly marked implemented, this release does not silently change attendance, BMO2 mapping, RIC eligibility, location historical denominator, BeARC deadlines, OKK compliance or other policy.

### 0.2 Inputs and freshness

| Domain | Source / artifact | Scope of snapshot |
|---|---|---|
| Personnel master | `Data_Karyawan_Revisi_RFID(1).xlsx`, sheet `Data Karyawan`, final column `Site Final` | 101 unique active SID; same as v1.2 |
| Line Up, RIC, BeARC, Project, IKK, SAP rec, DMS | v1.2 payload sourced from OBDS | 10 Dec 14:36 WITA baseline; historical 6–9 Dec reconstructed |
| Coverage | OBDS `ALL_SITE` and `ch_rfid_sap_cuti_all_site` | Re-query on 10 Dec, event and submission cutoff **< 14:36 WITA**; latest source may revise records, so replay differs from earlier snapshot |
| Repeat history / department | OBDS Weekly BeARC and actual weekly ban log | Rechecked current W50 candidates and W46–W49 success history; preserve baseline candidate flags |
| Incident recommendation | `obds.bep_vw_beinvestigasi_tindakan_perbaikan` + `bep_vw_beinvestigasi_detail_incident` | Read-only query 10 Dec 16:50 WITA; source extraction 10 Dec 16:03 WITA (08:03 UTC) |
| HTML | `S`, `H` JSON and deterministic JS | Self-contained offline HTML; not live database; mixed module freshness stated in notes |

For future implementation persist `query_at`, `event_cutoff`, `source_extracted_at`, `snapshot_id`, `source_timezone`, `scope_version`, `rule_version`, `is_reconstructed`, `data_state` per module. Do not advertise 16:50 as freshness of the entire app. DMS last event 10 Dec 04:07 WITA; Project source sync 10 Dec 01:03 WITA; RFID/SAP/BeARC baseline sync 14:30 WITA; RIC source sync 14:35; IKK and OKK source sync ~13:42–43 WITA at v1.0 extraction.

## 1. System architecture

```mermaid
flowchart TD
 A[Master Excel: SID, Site Final, department] --> B[Canonical dim_person]
 R[Roster + RFID + offsite + RIC plan/attendance] --> C[Line Up fact by SID date shift]
 B --> C
 B --> D[BeARC master intersection]
 E[Daily and Weekly view + SUCCESS ban log] --> D
 F[ProjectIssueTracker] --> G[Project fact]
 L[ALL_SITE + SAP reporting] --> H[Coverage fact by detail location/date]
 I[IKK -> IPK -> OKK] --> J[Permit activity fact]
 S[Hazard/Inspeksi] --> K[SAP recommendation fact]
 T[Incident recommendation + incident header] --> M[Incident action fact]
 N[True alert DMS + dimensions] --> O[DMS event fact]
 C --> P[Calculation engine and site aggregation]
 D --> P
 G --> P
 H --> P
 J --> P
 K --> P
 M --> P
 O --> P
 P --> Q[Private versioned snapshot store]
 Q --> U[Executive Summary]
 Q --> V[Action and Gap Monitoring]
 Q --> W[WA General]
 Q --> X[WA Strategic Command]
 Q --> Y[Filtered CSV]
```

**Principles:** never join all raw fact tables together. Aggregate each domain to its own canonical grain, then join site-level results using `snapshot_id + site`. Avoid multiplying rows through 1:N joins. All Site is ratio of summed numerator and denominator, not arithmetic mean of site rates. Do not cast SID to numeric. Preserve raw fields, normalized fields, and reason codes. Null/missing must not be coerced to zero. Rates denominator zero => N/A. Count unique IDs before percentages; round only for presentation.

| Output | Modules | Behavior |
|---|---|---|
| Executive Summary | 7: line, ban, project, coverage, ikk, rec, inc | KPI, site matrix, site insight, project accountability, full extracted record detail |
| Action & Gap Monitoring | 8: line, ban, project, coverage, ikk, rec, inc, dms | Site selector + flat parameter sections, prioritized action queue; filters by status, PIC, search |
| WA General | 7 modules | Generated dynamically from same calculated arrays, all site |
| WA Strategic Command | 8 modules | Adds actionable person-level gaps, repeat list, incident overdue/due and DMS |
| CSV | selected module / site / search / filter | Export of filtered records, not a claim of entire universe when detail limited |

The static HTML has no outbound API calls and no automatic sending, scheduler or writeback. For duplication use secure backend extraction and a private data mart; keep secrets out of HTML.

## 2. Calendar, cutoff, shift, history

### 2.1 Date policy

W50 2026 = Sunday 6 December through Saturday 12 December. Calendar day boundaries local WITA; DMS event timestamps UTC converted to WITA once. For RFID, SAP and IPK use verified source wall-clock semantics, not another +8 conversion. ClickHouse DateTime timezone annotations alone are insufficient to infer semantic timezone. Compare known physical gate scans with source before implementing.

| Shift | Check-in monitoring interval (half-open) | Reporting milestones WITA |
|---|---|---|
| 1 | work date 05:00 <= CI < 17:00 | 08:00, 12:00, 17:00 |
| 2 | work date 17:00 <= CI < next day 05:00 | 20:00, 00:00 (+1d), 06:00 (+1d) |

Operational working shifts / BeARC rules are separate from these monitoring windows. `Terkini` uses min(window end, actual extraction cutoff); early/mid/end use min(requested milestone, actual extraction cutoff) with CI limited to the shift interval. Shift 2 work date anchored on evening date, not morning date. The HTML uses minute offsets from 5 Dec 00:00: `cutoff=8076`, i.e. 10 Dec 14:36. RIC attendance cutoff uses report time (can be after CI window). For completed `terkini` or `akhir`, session pairing may look ahead up to S1 end+300 min or S2 end+420 min, capped by extraction cutoff; this is retrospective classification evidence, not as-of presence. This window is a monitoring convention, not a timekeeping or overtime policy.

### 2.2 Parameter time basis (implemented)

| Parameter | Date scope | Shift applied? | History behavior |
|---|---|---|---|
| Line | work date and CI window | yes | 6–10 Dec from reconstructed roster, RFID, RIC; future plan only |
| BeARC Daily | `tanggal kerja` selected | no | source result known at extraction; not true as-of |
| BeARC Weekly / Repeat | W50 `minggu mulai=2026-12-06`; L4W | no | reference 10 Dec on older dates |
| Project | due vs 10 Dec calendar snapshot | no | latest reference 10 Dec for older dates |
| Coverage | Daily calendar date, WTD from 6 Dec | no | reconstructed date/event + submit cutoff 14:36 10 Dec; not historical hour |
| IKK/OKK | calendar overlap with qualifying IPK | no | activity reconstruction; current OKK states, historical RUNNING unknown |
| SAP rec | due date [selected date, date+3), status known at extraction | no | historical retrospective due list; latest status, not true past outstanding |
| Incident rec | current state reference 10 Dec; due benchmark 10–12 Dec | no | do not reclassify latest statuses as past states |
| DMS | source shift + work date, report cutoff | yes | historical by event; source-shift mismatch retained, 10 Dec S1 unavailable |

When selected date is future or shift has not started, show roster plan only, all KPI N/A and WA disabled. On historical dates show reference notes explicitly. **Known limitation:** non-shift modules do not follow hour-level filter; do not compare 08/12/17 as true as-of for these modules. Production should persist immutable snapshots for all 6 daily milestones plus hourly freshness. DG-07/08 remain unresolved for historical as-of separation and ranking of reference data.

## 3. Source registry and keys

| Domain | Table/view | Grain / key | Required fields / join |
|---|---|---|---|
| Master | Excel Data Karyawan | SID | Kode SID, Nama, Departemen, Perusahaan, Site Final, Status Karyawan, Jabatan |
| Roster | `obds.vw_roster_harian_eval` | SID × date | sid, tanggal, kode_roster, is_hari_kerja, status_roster |
| RFID/offsite/SAP | `obds.ch_rfid_sap_cuti_all_site` | event | kode_sid_pelapor, jenis_data, date time, date submit, site RFID, status_checkin_out RFID, status_passed RFID, kategory offsite, id detail lokasi, last_update |
| RFID raw audit | `obds.aaj_vw_checkinout_rfid` | raw scan ID | kode_sid, date, pintu_gate, status_passed, status_checkin_out |
| RIC | `app_mixer_besentry.control_room_schedule_plans` | id plan | date, site_code, shift_code, status, personnel_source_key, personnel_name_snapshot, updated_at |
| RIC | `app_mixer_besentry.control_room_attendances` | id attendance | schedule_plan_id → plan.id; date, site_code, shift_code, status, personnel_source_key, replacing_source_key, checked_in_at |
| RIC changes | `app_mixer_besentry.control_room_schedule_changes` | id change | schedule_plan_id, field, old_value, new_value, changed_at; audit only |
| Daily ban | `obds.ch_banned_layer_daily` | SID × tanggal kerja | `sid pelapor all karyawan`, status banned, is_banned, shift, actuals and targets, last_update |
| Weekly ban | `obds.ch_banned_layer_weekly` | SID × minggu mulai | same keys, dept, actuals and targets, is_banned |
| Repeat | `app_mixer_besentry.sid_pengawas_weekly_banned_log` | log id | sid, tanggal_kerja, automation_status, banned_status, created_at, banned_reason |
| Project | `app_mixer_besentry.ProjectIssueTracker` | TrackerId | Site, ProjectIssueName, PICName, ProjectLeaderName, OwnerName, Status, DueDate, CurrentPercentComplete, Description, LastUpdated |
| Location | `obds.ALL_SITE` | Id_Detil_Lokasi | Site, Detail_Lokasi, Status_Detail_Lokasi, Area_Kritis, PIC_Detail_Lokasi |
| Location history | `obds.mv_lokasi_histori_daily` | ID × Date | Id Detil Lokasi, Date, status_detil_lokasi ('1' observed); pending historical alignment |
| Permit | `beIKK.v_ikk_detail` | permit_id | permit_code, job_name, company_name, location_detail_name |
| IPK | `beIKK.v_ipk_detail` | ipk_id | permit_id, permit_code, ipk_start/end, ipk_job_status, supervisor_employee_name, ra_site_name |
| OKK | `beIKK.v_okk_detail` | okk_id | ipk_id, permit_id, okk_status, latest_approval_status |
| SAP rec | `obds.ch_inspeksi_hazard` | id_laporan | site, jenis_laporan, nama_pic, kode_sid_pic, departemen_pic, perusahaan_pic, status_laporan, tanggal_janji_penyelesaian |
| Incident rec | `obds.bep_vw_beinvestigasi_tindakan_perbaikan` | composite proxy (see §10) | No_Kecelakaan, PIC_Perbaikan, Perusahaan_PIC_Perbaikan, Target_Waktu, Status_Perbaikan, Tindakan_Perbaikan___Pencegahan, evidence and actual dates |
| Incident header | `obds.bep_vw_beinvestigasi_detail_incident` | No_Kecelakaan | site, Tanggal_Kejadian, ccr_id; pre-aggregate before join |
| Incident raw history | `obds.insiden_ccr_investigation_car`, `obds.insiden_ccr_investigation_car_task_history` | car.id; history id | potential native ID + status timeline; bridge not validated |
| DMS | `dms_consolidation.dms_alert` | alert.id | driver_sid, driver_name, event_time, shift, vehicle_no, speed_gps, l1_context_status, mapping ids |
| DMS dims | `dms_consolidation.dms_alert_mapping`, `dms_mine_operation`, `dms_contractor` (same schema) | id | name |
| Sleep | `obds.mv_fatigue_narkoba_kritis` | test/record | kode_sid, date, shift, jumlah_jam_tidur; unjoined |
| PVT | `bewell.cognitive_pvt_results` | id | user_id, tested_at; bridge to SID pending |
| Speak Up | `obds.raw_data_speak_up` | id | sid_karyawan__orang_yg_speak_up_, tanggal, shift_ke_, timestamp; unjoined |

Normalize site `BMO 1/BMO 2/BMO 3` to BMO1/BMO2/BMO3, `EKSPLORASI` to EKS; uppercase and trim. PMO alias is used for RFID matching, not necessarily all domains. Do not automatically map unknown HOTE or other unmapped locations to HO. Preserve original site for audit. Normalize all SID strings with uppercase/trim (no leading-zero loss). Use a left join master-first for attendance; a missing roster is unknown, not OFF. Do not cross-join raw events with all SAP/IKK records.

## 4. Master person and mapping rules

The 101 unique active SID from master Excel sheet `Data Karyawan` constitute Line Up universe. Column L `Site Final` is grouping key. Department and names from master; site overrides based on SID, not name matching. The current BeARC extraction intersects the 101 SID with view candidates; absence in candidate payload is not proven compliance.

| SID | Personel | Site Final original | Site evaluasi | RFID rule |
|---|---|---|---|---|
| 4FRDF | Heru Prasetya | HO | MARINE | any valid mapped site |
| O7IYG | Ferry Eddyantha Ginting | HO | MARINE | any valid mapped site |
| QQURV | Hasdiman Aludin | HO | MARINE | any valid mapped site |
| 3PX6K | La Ode Amril Kasir | BMO3 | BMO3 | BMO3 |

Implemented BMO1 accepts BMO1/PMO; BMO2 accepts BMO1/PMO (direct BMO2 is still mismatch in as-built, DG-04 awaits policy revision). Other sites match own site. RIC HO assignment matches HO even when person grouped under different Site Final. No reassignment of evaluation site because of one RFID. Preserve `masterSite`, `site`, `expectedSite`, `department`, `sid`, raw event site. Apply same mapped site for BeARC SID in master. For incident/SAP recommendations use **site of incident/report**, not site of PIC.

## 5. Module 01 — Line Up Personnel (Roster & Actual Shift Reconciliation)

### 5.1 Grain and extraction

Canonical row = `SID × work_date × selected_shift × cutoff`. Master 101 rows per available shift, including unplanned/offsite/unknown. Raw event extraction covers previous-day evening through next morning for session inference; v1.3 embeds minute-resolution unique RFID tokens by SID for 5–10 Dec. Do not count scans as person count. Exclude `NOT PASSED` from valid evidence but preserve in detail. Use explicit offsite table in production. As-built `offLabel` uses roster codes OFF/CT/I/S/KG; no separate offsite fact stored in H. This limitation is documented; source may have independent offsite records not represented by code.

```sql
SELECT sid,tanggal,groupUniqArray(kode_roster) AS codes,
       groupUniqArray(is_hari_kerja) AS work_flag,
       groupUniqArray(status_roster) AS roster_status
FROM obds.vw_roster_harian_eval
WHERE tanggal BETWEEN toDate({from_date:String}) AND toDate({to_date:String})
 AND sid IN {master_sids:Array(String)}
GROUP BY sid,tanggal;

SELECT kode_sid_pelapor AS sid, `date time` AS local_event_time,
 `site RFID` AS raw_site, `pintu_gate RFID` AS gate,
 `status_checkin_out RFID` AS direction,`status_passed RFID` AS passed
FROM obds.ch_rfid_sap_cuti_all_site
WHERE jenis_data='RFID'
 AND `date time` >= toDateTime({event_from_local:String})
 AND `date time` < toDateTime({event_to_local:String})
 AND kode_sid_pelapor IN {master_sids:Array(String)}
ORDER BY sid,local_event_time;

SELECT kode_sid_pelapor AS sid,toDate(`date time`) AS work_date,
 groupUniqArray(`kategory offsite`) AS offsite
FROM obds.ch_rfid_sap_cuti_all_site
WHERE jenis_data='OFFSITE'
 AND toDate(`date time`) BETWEEN toDate({from_date:String}) AND toDate({to_date:String})
 AND kode_sid_pelapor IN {master_sids:Array(String)}
GROUP BY sid,work_date;
```

If roster conflict (>1 distinct code) do not arbitrary select; validate source/latest. Use `sid + work_date` join. When raw RFID differs from consolidated, compare gate and seconds, ingestion timestamps. Never use check-out as check-in. Dedup raw by event ID; if absent, composite SID + timestamp + gate + direction + pass, preserve seconds in production (v1.3 token minute dedup may collapse multiple scans in same minute).

### 5.2 RIC HO scheduling and attendance

```sql
SELECT p.id AS plan_id,p.date AS work_date,p.site_code,p.shift_code,p.status AS plan_status,
 p.personnel_source_key AS planned_sid,p.personnel_name_snapshot AS planned_name,
 a.id AS attendance_id,a.personnel_source_key AS actual_sid,a.replacing_source_key,
 a.status AS attendance_status,a.checked_in_at,a.personnel_name_snapshot AS actual_name,
 p.updated_at,a.updated_at
FROM app_mixer_besentry.control_room_schedule_plans p
LEFT JOIN app_mixer_besentry.control_room_attendances a ON a.schedule_plan_id=p.id
WHERE p.site_code='HO'
 AND p.date BETWEEN toDate({from_date:String}) AND toDate({to_date:String})
ORDER BY p.date,p.shift_code,p.id,a.checked_in_at;
```

Only RIC HO plan rows are incorporated. Other RIC site rows found but not approved to override roster. Source `personnel_source_key` matches SID, `S1/S2` maps to shift 1/2. As-built uses current plan including `draft` as provisional roster assignment. Valid `hadir_sesuai_jadwal` / `hadir_menggantikan` attendance before report cutoff is evidence; for replacement `actual_sid` substitutes planned SID for the slot. For S2 attendance local time before 12:00 anchored to next date (assumption based on source date). If attendance not yet available, planned SID remains effective. If same SID has RIC assignment other shift, regular roster is suppressed for selected shift in existing logic. If multiple simultaneous plans or offsite conflict, flag and audit, do not declare double work. For production version status corrections use `schedule_changes` and attendance latest versions; don't retroactively assign latest replacement to earlier windows.

### 5.3 As-built classification algorithm

```text
regular_shift = 1 if roster begins D, 2 if begins N, else 0
regular_off = roster in OFF/CT/I/S/KG
RIC slots = HO plans on work_date assigned to SID (actual replacement if attendance before reportCut)
ric = slot in selected shift; ricOther = slot in other shift
planned = ric exists OR (not ricOther AND regular_shift == shift AND not regular_off)
effectiveRoster = RIC HO S{shift} if ric; RIC HO shift lain if ricOther; else raw roster
unknown = roster missing AND no RIC slot
rawCI = unique valid CHECK IN PASSED within [start, ciCut)
for each rawCI: find first same-site CHECK OUT PASSED >= CI and <= pairCut and within 1200 minutes
boundary = local minute in [05:00,08:00) OR [16:00,19:00)
transit = HO CI in boundary AND paired HO CO within <=30 min
uncertain = boundary HO CI without CO, no RIC attendance, and roster/assignment/site conditions indicate possible transit
work = rawCI excluding transit and uncertain
match = RIC: HO; MARINE: mapped any; BMO1/BMO2: PMO or BMO1; else own site
present = any rawCI (RFID mentah)
workPresent = any work CI OR ricAtt
aligned = planned AND (ricAtt OR any work CI matches site/assignment)
mismatch = planned AND NOT aligned AND workPresent
outside = NOT planned AND NOT unknown AND workPresent
missing = planned AND NOT workPresent AND no uncertain HO CI
verify = uncertain OR unknown OR planned_not_aligned OR outside work only unpaired and no RIC attendance
otherShift = planned_not_aligned AND CI evidence in other shift (known by reportCut)
```

State precedence implemented: aligned (regular/RIC) → site mismatch → planned gap (other-shift / uncertain / no valid) → outside → uncertain transit → transit → roster missing → RIC other shift → unplanned. A single non-transit CI can be treated as provisional work. **Do not treat attendance as proven actual hours or sanction evidence.** Pairing currently can reuse same CO for multiple CI; non-exclusive pairing and no gate route/direction distinction are open DG-01/DG-03. Transit applies all job levels, not just supervisor/supt; the 30 min threshold and morning/evening bands are illustrative approved development logic, not definitive transport history. Actual change of roster needs authorized schedule evidence. Hendra has valid RIC HO S2 schedule #1242 and attendance 18:11 on 9 Dec. Heru and Paian short HO sessions classified transit; Ferry CI without CO remains verify; Hamka regular N with morning CI/afternoon CO remains roster mismatch indicator. Do not infer physical purpose of travel solely from RFID.

### 5.4 KPI formulas and filter

```text
RFID count = count distinct SID present
Roster denominator = count distinct SID planned
Hadir sesuai roster/site = count distinct SID aligned
Belum sesuai roster = planned - aligned
Site mismatch = count planned & !aligned & workPresent
Belum check-in valid = count missing
Di luar roster = count outside
Rate = aligned / planned * 100
```

Do not assume `planned-aligned=missing+mismatch` if uncertain pending evidence exists. Three-way main filter: Hadir=`workPresent`, Tidak hadir=`planned && missing`, Lainnya=all other; Semua=101. Filter is distinct from detailed state dropdown (RIC, transit, outside, mismatch, raw CI, other shift, unknown). Filter counts may not equal KPI numerator/denominator; explicitly explain attendance vs site compliance. Both filters intersect with selected date/shift/site and search. No daily combined shift view. Baseline 10 Dec S1: 62 raw CI; 52/76 aligned; 24 gap; 5 mismatch; 19 missing; 3 outside; 3 unknown roster (2 with raw CI). `Hadir` includes legitimate/indicative work outside roster or site mismatch, not identical to aligned. Baseline 9 Dec S2: 13 raw CI, 7/8 aligned, 3 outside; Hendra included as RIC. Four KPI display and record list read same row flags.

### 5.5 Proposed production improvement (not yet active)

Separate Planned/Effective/Actual Shift, confirmed/provisional/unconfirmed evidence; one-to-one pairing with movement evidence, allow site assignment exceptions only when validated; treat RIC draft/offsite conflicts as provisional; optionally allow direct BMO2 scan if approved. Preserve raw roster and original result. Do not infer `NOT EVALUATED` as present or absent. Require reconciliation/UAT for all 101 SID across 9 windows before automated escalation.

## 6. Module 02 — Potential Banned BeARC / Repeat Banned

### 6.1 Scope and business logic

As-built candidate population = master 101 SID intersect source view with `is_banned=1`. Daily selected work date, no shift restriction in this dashboard. Weekly W50 current reference (`minggu mulai=2026-12-06`); `daily`/`weekly` independent flags one record per SID. Weekly reference remains visible on old dates with explicit label. Do not add Daily count + Weekly count to obtain unique people; calculate union. Do not force targets for missing view or `NOT EVALUATED`; the snapshot contains candidate rows and limited noncandidate context, not an eligibility-complete denominator.

Targets use source actual/target fields, never derive a uniform requirement from roster alone. Daily OBS/OAK, INS, HZR; weekly OBS/OAK, INS, HZR, COACH, TBC, REAL TIME, POST EVENT. Gap per type = max(target - actual, 0), `target=0` no requirement for that type. Keep source `status banned`, `is_banned`, reasons, roster, shift, timestamps. A potential flag before cut-off is not an executed ban. Future pipeline should separate Potential, Eligible after cutoff, Actual SUCCESS, and failed/pending, aligned to BeARC daily/weekly system schedule. This release does not alter BeARC execution policy.

```sql
SELECT `sid pelapor all karyawan` AS sid,`pelapor all karyawan` AS nama,
 `departement pelapor all karyawan` AS dept,`site dedicated pelapor all karyawan` AS source_site,
 `tanggal kerja`,shift,`kode roster`,`status roster`,`status kehadiran`,`status rfid`,
 `status banned`,is_banned,last_update,`banned reason`,
 `n obs oak`,`target obs oak`,`n ins`,`target ins`,`n hzr`,`target hzr`
FROM obds.ch_banned_layer_daily
WHERE `tanggal kerja` BETWEEN toDate({from_date:String}) AND toDate({to_date:String})
 AND `sid pelapor all karyawan` IN {master_sids:Array(String)};

SELECT `sid pelapor all karyawan` AS sid,`pelapor all karyawan` AS nama,
 `departement pelapor all karyawan` AS dept,`site dedicated pelapor all karyawan` AS source_site,
 `minggu mulai`,`status banned`,is_banned,last_update,`banned reason`,
 `n obs oak`,`target obs oak`,`n ins`,`target ins`,`n hzr`,`target hzr`,
 `n coach`,`target coach`,`n tbc ok`,`target tbc`,
 `n real time`,`target real time`,`n post event`,`target post event`
FROM obds.ch_banned_layer_weekly
WHERE `minggu mulai`=toDate({week_start:String})
 AND `sid pelapor all karyawan` IN {master_sids:Array(String)};
```

Audit distinct SID/period rows and latest last_update, avoid SUM repeated targets. `n obs oak` combines OBS/OAK as in source; do not treat as separate double requirement. Use authoritative fields. Reconcile all master statuses in production including Not Evaluated, Not Banned and missing view (DG-09).

### 6.2 Repeat calculation (FB-78–80 + department exclusion)

Window previous 4 completed weeks: 8 Nov inclusive, 6 Dec exclusive; W46/47/48/49. Current W50 candidate from weekly view. Source query with SUCCESS and distinct `tanggal_kerja` (not distinct execution ID) was checked. `tanggal_kerja` is work date, not precise execution timestamp. Validate action/banned_status and actual WP log in production; current source SUCCESS is the existing proxy for actual ban. Week grouping Sunday start via `toStartOfWeek(date,0)`; test W46=8 Nov and W49=29 Nov. In the current actual payload repeat week derived from `46+floor((date-8Nov)/7)`.

```sql
SELECT sid,groupUniqArray(toString(tanggal_kerja)) AS ban_dates,
 uniqExact(tanggal_kerja) AS prior_ban_work_dates,
 uniqExact(toStartOfWeek(tanggal_kerja,0)) AS prior_ban_weeks
FROM app_mixer_besentry.sid_pengawas_weekly_banned_log
WHERE tanggal_kerja>=subtractWeeks(toDate({week_start:String}),4)
 AND tanggal_kerja<toDate({week_start:String})
 AND automation_status='SUCCESS'
 AND sid IN {weekly_candidate_sids:Array(String)}
GROUP BY sid;
```

Join after aggregation by SID, current weekly candidate and normalized department from weekly view (fallback master only with reason). Alias exact HSPA/SDCER and source spelling `HEALTH & SAFETY PERFORMANCE ASSSURANCE` (including standard spelling `ASSURANCE`), uppercase trim. Do not use substring names. Unknown department must be audited, not silently excluded. As-built normalized regex matches `HSPA`, `SDCER`, and health & safety performance assurance variants.

```text
repeatRaw = weekly AND count(distinct SUCCESS ban_work_date in L4W)>0
departmentExcluded = normalized_department in approved HSPA/SDCER mapping
repeatExcluded = repeatRaw AND departmentExcluded
repeat = repeatRaw AND NOT repeatExcluded
repeat_people = countDistinct(SID where repeat)
repeat_work_dates = sum(priorWeeklyBans for repeat SID)
repeat_weeks_per_person = countDistinct(week_start(ban_work_date))
```

**Only** `repeat` is affected by exclusion; preserve source dates, `repeatRaw`, `departmentExcluded`, `repeatExcluded`. Daily/Weekly count and target shortfalls unaffected. Current 20 raw repeat → exclude 4 → 16 repeat and 22 historical work-date occurrences. Raw 20 had 28 work-date occurrences. Do not count raw log retries as repeated bans. Four excluded SIDs: CADRF, QQURV, U6GT1 (HSPA), GAO5P (SDCER). Raw history remains in record, not in repeat list/WA/action repeat filter. Details show `priorWeeklyBans`, `repeatWeeks`, `repeatDates`, department and current actual/target gaps. Historical dates use same current weekly repeat reference with label. Filter in both workspaces `all`, `daily`, `wtd`, `repeat`; intersection with site/PIC/search. Week counts vs ban dates explicitly separate. Exact prior ban reasons were not extracted for v1.3; production add `groupArray` of reason with validated ban ID rather than guessing.

## 7. Module 03 — Project Tracker

Canonical grain TrackerId; select latest revision by parseable LastUpdated or extraction timestamp and validate uniqueness. Source `Status` kept distinct from calculated state. PIC fallback PICName → ProjectLeaderName → OwnerName → unassigned. `Site` source project grouping, not personnel master. DueDate may be String; parse dates safely, don't infer hour for date-only. Current project reference 222 total, 204 Closed, 18 open; 6 overdue, 0 upcoming due, 12 other open. Source status Overdue=4 while calculated based on due date=6; latter is valid for deadline-based KPI. Source project statuses independent of incident recommendation. Indra's Well Connect API is separate and must not be closed by incident Pending Approval rule.

```sql
SELECT TrackerId,Site,ProjectIssueName,Title,Status,DueDate,
 PICName,ProjectLeaderName,OwnerName,CurrentPercentComplete,Description,
 CurrentRemarks,LastUpdated,_airbyte_extracted_at
FROM app_mixer_besentry.ProjectIssueTracker;
```

```text
closed = normalized(sourceStatus) == 'CLOSED'
days_remaining = due_date - reference_date
Overdue = !closed & valid_due & days_remaining<0
Due <3 hari = !closed & valid_due & 0<=days_remaining<3
On Going = !closed & days_remaining>=3
Unknown due = !closed & invalid/null due
Completion rate = closed / total *100
```

Current 10 Dec reference for all historical date views, not real 6–9 Dec status. `hours=days_remaining*24` used in sorting only, not a measured hour. Data old sync 01:03 WITA. History as-of not verified; no fake historical snapshots. Project Accountability table per PIC, open items, overdue and upcoming due. Full progress description/historical update not fully extracted; retain provenance.

## 8. Module 04 — Area Coverage (FB-81–83)

### 8.1 Population, granularity, eligibility

Canonical location `Id_Detil_Lokasi` positive numeric, one row per unique ID in active master `Status_Detail_Lokasi='Aktif'`. Site, Detail_Lokasi and PIC_Detail_Lokasi from master. `Area_Kritis` nonempty => Kritis, empty/null => Non Kritis. Observed source values Mining, IKK, Marine, Ya; do not treat string as Boolean without explicit normalization. Current denominator 1,345 unique locations (119 Kritis, 1,226 Non Kritis), reused across replay dates; not true historical active universe. Source history view has varying totals (1355/1363/1349/1349/1346 for 6–10 Dec); differences in scope/status remain DG-11, don't silently replace with history table. Denominator policy needs owner validation before production.

SAP reporting event must have `jenis_data IN ('OBSERVASI','OBSERVASI AREA KRITIS','HAZARD','INSPEKSI','COACHING')`, nonempty kode_sid_pelapor, matching positive `id detail lokasi`. Daily uses calendar event date; WTD from 6 Dec through selected date. Both event timestamp and submission timestamp < extraction cutoff. Duplicate reports at a location count one coverage flag; no join multiplication. No assertion of PJA eligibility or quality of supervision; actual activity and critical control not evaluated. Do not call this control effectiveness. Current data is **SAP Reporting Coverage**.

### 8.2 Actual query pattern (read-only replay)

```sql
WITH loc AS (
 SELECT toInt64OrNull(Id_Detil_Lokasi) AS id,any(Site) AS site,
        any(Detail_Lokasi) AS detail,
        max(if(notEmpty(ifNull(Area_Kritis,'')),1,0)) AS critical,
        any(PIC_Detail_Lokasi) AS pic
 FROM obds.ALL_SITE
 WHERE Status_Detail_Lokasi='Aktif' AND toInt64OrNull(Id_Detil_Lokasi)>0
 GROUP BY id
), sap AS (
 SELECT `id detail lokasi` AS id,
        groupUniqArray(toDayOfMonth(`date time`)) AS days
 FROM obds.ch_rfid_sap_cuti_all_site
 WHERE `date time` >= toDateTime('2026-12-06 00:00:00')
 AND `date time` < toDateTime('2026-12-10 14:36:00')
 AND `date submit` < toDateTime('2026-12-10 14:36:00')
 AND jenis_data IN ('OBSERVASI','OBSERVASI AREA KRITIS','HAZARD','INSPEKSI','COACHING')
 AND notEmpty(ifNull(kode_sid_pelapor,''))
 GROUP BY id
)
SELECT loc.site,loc.id,loc.detail,loc.critical,loc.pic,days
FROM loc LEFT JOIN sap ON loc.id=sap.id
WHERE length(days)<5
ORDER BY loc.site,loc.id;
```

This query was run for the nine sites, producing 319 distinct IDs with at least one gap in the 5-day window. Remaining locations covered all five days. For general production windows crossing months/years, use `groupUniqArray(toDate(date time))` instead of day-of-month; compare full dates, not just day numbers. Use `countIf` grouped by site to independently reconcile numerator/denominator. `any(Site)`/`any(PIC)` are current baseline after dedup ID; validate site/PIC conflicts and effective date instead of arbitrary any if multiple records differ. Missing/null PIC becomes 'Belum terpetakan'. Day of last covered SAP in WTD is embedded, not precise timestamp or full historical last report.

```sql
-- With loc/sap CTEs above, repeat expressions per day (here day=10).
SELECT loc.site,
 countIf(critical=1) AS k_total,countIf(critical=0) AS nk_total,
 countIf(critical=1 AND has(days,10)) AS k_daily,
 countIf(critical=0 AND has(days,10)) AS nk_daily,
 countIf(critical=1 AND arrayExists(x->x<=10,days)) AS k_wtd,
 countIf(critical=0 AND arrayExists(x->x<=10,days)) AS nk_wtd
FROM loc LEFT JOIN sap ON loc.id=sap.id GROUP BY loc.site;
```

### 8.3 Calculation engine

For date d, `dailyCovered = 1 if day d in days`, `wtdCovered = 1 if at least one day from week start to d in days`. Use unique location grain. Define K=active critical count, N=active noncritical; KD/KW = daily/weekly covered critical, ND/NW = daily/weekly covered noncritical.

```text
Kritis Daily       = KD/K * 100
Non Kritis Daily   = ND/N * 100
Overall Daily      = (KD+ND)/(K+N) * 100
Kritis WTD         = KW/K * 100
Non Kritis WTD     = NW/N * 100
Overall WTD        = (KW+NW)/(K+N) * 100
Gap Kritis Daily   = K-KD
Gap Kritis WTD     = K-KW
Gap NonKritis Daily= N-ND
Gap NonKritis WTD  = N-NW
```

The payload `S.cov[site]=[KW,K,NW,N,K-KD,N-ND,0]`, `H.covhist[day]` same structure. Index 5 formerly placeholder is now meaningful **Non Kritis Daily gap**. `coverageBoxes` and `brief` use same array; site matrix shows all 6. Overall denominator is K+N, not average percentages. When K=0 (HO/EKS), K rate N/A, overall still valid if N>0. Gap count is 0 only within known scope. Invariant WTD covered >= Daily covered for same master/date. Gap categories:

| Key | Label | Predicate |
|---|---|---|
| critwtd | Area Kritis Tidak Tercover WTD | critical && wgap |
| critdaily | Area Kritis Tidak Tercover Daily | critical && dgap |
| noncritwtd | Area Non Kritis Tidak Tercover WTD | !critical && wgap |
| noncritdaily | Area Non Kritis Tidak Tercover Daily | !critical && dgap |

A single location can appear in both WTD and Daily, but stored once per selected date. Union gap = count distinct location with `wgap || dgap`, not sum four categories. With same universe & WTD inclusion, `wgap` subset `dgap`. For current date 267 unique gap = 21+246; 28 WTD gap (3+25) subset of 267. Do not show duplicate rows for same ID when both flags true. Prioritize Kritis (P1) vs Non Kritis (P2) as visual/operational ordering, not incident risk rating. CSV uses filtered detail rows and flags.

### 8.4 Regression fixture (all site)

| Date | Overall Daily numerator | Kritis Daily | Non Kritis Daily | Overall WTD numerator | Kritis WTD | Non Kritis WTD | Unique gap Daily |
|---|---:|---:|---:|---:|---:|---:|---:|
| 6 Dec | 1250 | 108 | 1142 | 1250 | 108 | 1142 | 95 |
| 7 Dec | 1286 | 110 | 1176 | 1301 | 111 | 1190 | 59 |
| 8 Dec | 1301 | 115 | 1186 | 1316 | 116 | 1200 | 44 |
| 9 Dec | 1285 | 110 | 1175 | 1317 | 116 | 1201 | 60 |
| 10 Dec | 1078 | 98 | 980 | 1317 | 116 | 1201 | 267 |

Daily/weekly denominator constant 1,345; K=119; N=1,226. 10 Dec event cutoff 14:36, replay Kritis Daily 98 vs prior snapshot 96: late changes in source possible, don't call this 2 additional live reports after cutoff. All site/category/day aggregate and detail exact reconciliation checked independently. The location mask `days='11110'` means covered on 6–9, not covered 10. `H.covGapUnion` 319 rows; `H.covDetail[d]` one per gap ID for d. Historical dates use current master, not as-of hour. User requested daily coverage; Daily does not itself prove every noncritical location is required daily or open at night; use as diagnostic until requirement agreed.

## 9. Module 05 — IKK / IPK / OKK

### 9.1 Join and extraction

Canonical IKK activity fact = unique permit_id on calendar date with qualifying IPK. IKK 1:N IPK 1:N OKK. Source `ipk_job_status IN ('RUNNING','FINISHED','CLOSED')`, IPK start < cutoff and overlaps calendar day; exclude NOT_STARTED. Current baseline used `ipk_end>=day_start OR ipk_start>=day_start` (includes null end if started today), historical uses overlap known. IPK times treated as local wall-clock. Parent join permit_id, child join ipk_id; do not join by permit code or name. Preaggregate OKK per IPK before joining IKK; dedup by native ID and latest versions in production.

```sql
WITH p AS (
 SELECT DISTINCT permit_id,ipk_id,ra_site_name,permit_code,ipk_job_status,
 supervisor_employee_name,ipk_start,ipk_end
 FROM beIKK.v_ipk_detail
 WHERE ipk_start < toDateTime({cutoff_local:String})
 AND (ipk_end >= toDateTime({day_start_local:String}) OR ipk_start >= toDateTime({day_start_local:String}))
 AND ipk_job_status IN ('RUNNING','FINISHED','CLOSED')
), o AS (
 SELECT ipk_id,uniqExact(okk_id) AS total,groupUniqArray(okk_status) AS states
 FROM beIKK.v_okk_detail WHERE ipk_id IN (SELECT ipk_id FROM p) GROUP BY ipk_id
), i AS (
 SELECT permit_id,any(job_name) AS job,any(company_name) AS company,
 any(location_detail_name) AS loc FROM beIKK.v_ikk_detail
 WHERE permit_id IN (SELECT permit_id FROM p) GROUP BY permit_id
)
SELECT p.ra_site_name,p.permit_id,p.permit_code,any(i.job),any(i.company),any(i.loc),
 groupUniqArray(p.supervisor_employee_name),uniqExact(p.ipk_id) AS ipk_count,
 uniqExactIf(p.ipk_id,p.ipk_job_status='RUNNING') AS running_count,
 uniqExactIf(p.ipk_id,ifNull(o.total,0)>0) AS ipk_with_okk,
 sum(ifNull(o.total,0)) AS okk_count,groupUniqArrayArray(o.states)
FROM p LEFT JOIN o ON p.ipk_id=o.ipk_id LEFT JOIN i ON p.permit_id=i.permit_id
GROUP BY p.ra_site_name,p.permit_id,p.permit_code;
```

### 9.2 KPI formulas

```text
IKK = count distinct permit_id with >=1 qualifying IPK
IPK = count distinct qualifying ipk_id
IKK running = count permit_id having >=1 RUNNING IPK
IKK with all IPK OKK recorded = count permit_id where ipk_count>0 and ipk_with_okk==ipk_count
Gap IKK record = IKK - IKK with all IPK OKK recorded
OKK record availability = numerator / IKK *100
```

Partial coverage 1/2 IPK with OKK is gap. This is record availability, NOT compliance. SUBMITTED doesn't prove approval, adequate number, frequency or layer. Production requirement sources identified `beIKK.m_compliance_rule_ipk` (okk_amount, interval_okk, evaluation_rule, evaluation_offset, m_job_duration_id,m_compliance_layer_id), `beIKK.ipk_assessment_compliance_layer` (ipk_assessment_id, layer, is_comply), `beIKK.v_okk_extract` (ikk_id,ipk_id,okk_id,layer,ipk_duration_minute). Join requirement engine not validated; don't calculate compliance or infer requirement. Historical IKK 6–9 Dec based on activity overlap and OKK as known at query; runningCount placeholder 0 not evidence no running work. DG-13/14 pending. Baseline 37 IKK, 43 IPK, 26 running, 33 fully record OKK, 4 verify, at 14:36. Later source changes not merged into v1.3.

## 10. Module 06 and 07 — Recommendation separation

### 10A. SAP recommendation (Hazard/Inspeksi): existing logic, unchanged

All PIC all companies/departments; grain id_laporan; site from report, PIC from source. Due calendar date d..d+2 (inclusive). `OPEN`, `PROGRESS`, `REJECT 2`, `REJECT 3` are current SAP outstanding statuses; `DONE` separate pending verification. **Do not apply incident OPEN-only to SAP unless user explicitly changes SAP business policy.** Current due aggregate 467, DONE 236; detail only 18 earliest (2/site). Historical due cohort d..d+2 and report issued <= d, latest known status from extraction; not true historical closure. `overdue before d` not calculated in SAP module. Do not sum with incident rec because different lifecycle and grains; no dedup cross-system unless validated link.

```sql
SELECT site,
 uniqExactIf(id_laporan,status_laporan IN ('OPEN','PROGRESS','REJECT 2','REJECT 3')) AS due,
 uniqExactIf(id_laporan,status_laporan='DONE') AS done_pending
FROM obds.ch_inspeksi_hazard
WHERE tanggal_janji_penyelesaian >= toDate({as_of_date:String})
 AND tanggal_janji_penyelesaian < addDays(toDate({as_of_date:String}),3)
GROUP BY site;

SELECT site,id_laporan,jenis_laporan,nama_pic,kode_sid_pic,departemen_pic,perusahaan_pic,
 tanggal_janji_penyelesaian,tanggal_aktual_penyelesaian,status_laporan,
 deskripsi_temuan,uraian_temuan_tindak_lanjut,tindakan_perbaikan
FROM obds.ch_inspeksi_hazard
WHERE tanggal_janji_penyelesaian>=toDate({as_of_date:String})
 AND tanggal_janji_penyelesaian<addDays(toDate({as_of_date:String}),3)
 AND status_laporan IN ('OPEN','PROGRESS','REJECT 2','REJECT 3')
ORDER BY tanggal_janji_penyelesaian,id_laporan;
```

For historical reconstruction add `toDate(tanggal_laporan)<=d`. Current payload limited detail; production remove LIMIT 2 BY site, validate native recommendation grain vs report ID, avoid counting conflicting status twice. `DONE` is not verified closure. Full details not in this release (DG-16). Executive detail and CSV are limited to extracted items; clearly label coverage.

### 10B. Incident recommendations — FB-84–88 (new module `inc`)

#### 10B.1 Source and grain

Source `obds.bep_vw_beinvestigasi_tindakan_perbaikan` with `No_Kecelakaan`, PIC, target, `Status_Perbaikan`, action description, company, evidence, actual improvement and verification dates. Header join via No_Kecelakaan to pre-aggregated `obds.bep_vw_beinvestigasi_detail_incident` (site from incident). Never count incident IDs as recommendation counts: one incident can have many actions. Current view lacks native recommendation ID; proxy dedup uses DISTINCT full tuple `(No_Kecelakaan, PIC_Perbaikan, Target_Waktu, Status_Perbaikan, Tindakan_Perbaikan___Pencegahan, Perusahaan_PIC_Perbaikan)`. Keep full source description for query dedup; UI display can shorten. Proxy can merge genuine identical recommendations or split conflicting status versions. Counts are not certified native action-ID counts. Use `insiden_ccr_investigation_car.id` and investigation bridge in production only after validating join, status lookup and task history (`insiden_ccr_investigation_car_task_history.insiden_ccr_investigation_car_id`) for as-of snapshots. Header `any(site)` used after GROUP BY No_Kecelakaan to prevent doubling; validate multi-site conflicts. Preserve unmapped bucket if present (none in retrieved summary).

#### 10B.2 Status mapping (approved)

| Status sumber | Operational classification | Count OPEN | Count OPEN Overdue | Count closed op |
|---|---|---:|---:|---:|
| OPEN, target before reference date | OPEN Overdue | 1 | 1 | 0 |
| OPEN, target today through d+2 | OPEN Due <3 hari | 1 | 0 | 0 |
| OPEN, target later | OPEN future | 1 | 0 | 0 |
| OPEN, target NULL | OPEN / target missing DQ | 1 | 0 | 0 |
| PENDING APPROVAL | Closed — Pending Approval | 0 | 0 | 1 |
| CLOSED | Closed | 0 | 0 | 1 |
| CLOSED OVERDUE | Closed Overdue (historical late closure) | 0 | 0 | 1 |
| REJECT | Reject — Verifikasi | 0 | 0 | 0 |
| NULL/unknown | DQ, separate | 0 | 0 | 0 |

Normalize case and trim in production; source current labels exactly uppercase. Overdue condition strict `< reference_date`; due date equal today is due, not overdue. Pending Approval operational closure means PIC action considered submitted; not approval completed nor necessarily actual timestamp present. `REJECT` is not counted as OPEN per instruction, but must remain separate in governance review. No assumption all non-OPEN are closed. Closed Overdue subset of closed, never sum as open gap. `Status_Perbaikan` field is authoritative for current status, not date comparison alone.

#### 10B.3 Scope and reference timing

Main KPI: Target_Waktu >= 1 Jan 2026 OR NULL, all incidents/all sites (target-year scope, not incident year). Includes future target, so OPEN total includes due far in future; only overdue/upcoming/null target action queue extracted. All-year backlog counts also shown separately (419 OPEN, 284 OPEN Overdue). This split is an implementation decision because user did not specify incident cohort; review before setting policy. Current reference date 10 Dec 2026, query 16:50 WITA (source sync 16:03). On every available filter date/shift show label `REFERENSI 10 Des`, no historical claim. On future not-started shifts dashboard plan only. Need native status history to reconstruct 6–9 Dec. Do not calculate past overdue using today's status and past deadline without flagging retrospective.

#### 10B.4 Query template matching aggregate

```sql
WITH i AS (
 SELECT No_Kecelakaan,any(site) AS site
 FROM obds.bep_vw_beinvestigasi_detail_incident GROUP BY No_Kecelakaan
), a AS (
 SELECT DISTINCT No_Kecelakaan,PIC_Perbaikan,Target_Waktu,Status_Perbaikan,
 Tindakan_Perbaikan___Pencegahan,Perusahaan_PIC_Perbaikan
 FROM obds.bep_vw_beinvestigasi_tindakan_perbaikan
)
SELECT ifNull(i.site,'UNMAPPED') AS site,
 countIf(Status_Perbaikan='OPEN') AS open_total,
 countIf(Status_Perbaikan='OPEN' AND toDate(Target_Waktu)<toDate({ref_date:String})) AS open_overdue,
 countIf(Status_Perbaikan='OPEN' AND toDate(Target_Waktu)>=toDate({ref_date:String})
   AND toDate(Target_Waktu)<addDays(toDate({ref_date:String}),3)) AS open_due,
 countIf(Status_Perbaikan IN ('CLOSED','CLOSED OVERDUE','PENDING APPROVAL')) AS closed_op,
 countIf(Status_Perbaikan='PENDING APPROVAL') AS pending_approval,
 countIf(Status_Perbaikan='REJECT') AS reject,
 countIf(Status_Perbaikan='CLOSED OVERDUE') AS closed_overdue,
 countIf(Status_Perbaikan='OPEN' AND Target_Waktu IS NULL) AS open_missing_target,
 countIf(Status_Perbaikan IS NULL) AS unknown_status
FROM a LEFT JOIN i ON a.No_Kecelakaan=i.No_Kecelakaan
WHERE Target_Waktu>=toDateTime('2026-01-01 00:00:00') OR Target_Waktu IS NULL
GROUP BY site ORDER BY site;
```

Repeat without WHERE target scope for all-year context. For detail (same CTEs), SELECT site, No_Kecelakaan, PIC_Perbaikan, Target_Waktu, Status_Perbaikan, full Tindakan_Perbaikan___Pencegahan and company; WHERE status IN OPEN/PENDING APPROVAL/REJECT and `(Target_Waktu>=2026-01-01 AND toDate(Target_Waktu)<addDays(ref_date,3)) OR Target_Waktu IS NULL`; group/select distinct before shorten. `id` assigned for HTML row only, not native primary key; production use native action ID. Current priority detail 66 records (28 OPEN incl 21 overdue+6 due+1 null; 16 pending approval; 22 reject), all OPEN priority counts reconcile site by site; future and legacy details not loaded, one future reject and remaining pending approval records outside priority horizon not shown. Full all-year 419 OPEN detail not loaded. `incSummary` shows scope and all-year context, including counts not represented in extracted rows. Do not infer 66 is total recommendations.

#### 10B.5 Baseline by site (target >= 2026-01-01 OR missing)

| Site | OPEN | OPEN Overdue | OPEN due 10–12 | Closed op | Pending approval (subset) | Reject | Closed overdue (subset) | OPEN null due | NULL status |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|
| BMO1 | 6 | 3 | 2 | 331 | 3 | 0 | 79 | 0 | 5 |
| BMO2 | 69 | 9 | 1 | 432 | 0 | 9 | 110 | 0 | 0 |
| BMO3 | 10 | 5 | 0 | 264 | 0 | 0 | 43 | 0 | 0 |
| GMO | 12 | 2 | 1 | 394 | 2 | 0 | 63 | 0 | 0 |
| HO | 21 | 1 | 1 | 346 | 11 | 13 | 145 | 1 | 0 |
| LMO | 11 | 0 | 1 | 437 | 9 | 0 | 122 | 0 | 0 |
| MARINE | 2 | 0 | 0 | 84 | 0 | 1 | 18 | 0 | 0 |
| SMO | 25 | 1 | 0 | 135 | 3 | 0 | 37 | 0 | 0 |
| TOTAL | 156 | 21 | 6 | 2423 | 28 | 23 | 617 | 1 | 5 |

EKS absent in target scope aggregate (all-year has 6 OPEN and 6 overdue). `H.incScope` and `H.incAll` array order `[open,overdue,due,closed_op,pending,reject,closed_overdue,open_missing_target,null_status]`. All-year totals `[419,284,6,9947,68,33,4504,1,11]`. Earlier raw view totals 426 OPEN / 291 overdue and 68 Pending Approval were row counts prior to DISTINCT proxy. Do not compare without grain alignment. Detail filter OPEN, OPEN Overdue, OPEN Due <3 hari, Pending Approval (Closed), Reject. Action queue only OPEN needing action (overdue, upcoming, missing due), no pending approval or reject. Executive filter shows available pending/reject records separately. Action chip count = actual available actions, not all-year total. WA and CSV respect scope and labels.

#### 10B.6 Evidence for Indra Nur Sidiq (regression)

No_Kecelakaan 2447, target 4 Dec 2026, corrective action `Menambah item ketidaksesuaian serta subketidaksesuaian terkait Ruang UPS`, `Status_Perbaikan=PENDING APPROVAL`; document_evidence not empty in source, actual improvement timestamp/verification date null. Evaluate as `Closed — Pending Approval`, `overdue=false`, `action=''`. It appears in Executive Pending Approval filter, not OPEN Overdue or Action & Gap. Other source rows CLOSED OVERDUE remain closed operationally. Project Tracker Well Connect API is a different record and status rule remains unchanged.

## 11. Module 08 — True Alert Fatigue DMS

### 11.1 Data and logic

Raw event unique `a.id`; join mapping IDs to dimensional tables (dedup IDs). L1 context TRUE only, mapped category `Menguap` or `Menutup Mata`. Source shift stored, event_time UTC to WITA. As-built `workday` assigns S2 events before local noon to previous day and retains source shift; report cutoff by event timestamp. This differs from RFID monitoring boundaries for four known events (Sujito 6 Dec 05:36 source S2; Sahrul 7 Dec 05:14 S2; Masrudi 7 Dec 17:47 S1; Yohanis 9 Dec 17:05 S1). DG-17 proposed monitoring shift from timestamp as additional field, not overwrite source shift. No silent exclusion of driver SID DMS001 / maintenance; flag for review. Unknown speed remains null not zero. Counts alerts, not distinct driver. Current 42 distinct events in H.dms replay dataset (original query 53 rows before ID dedup).

```sql
SELECT a.id,any(a.driver_name) AS driver_name,any(a.driver_sid) AS driver_sid,
 any(a.vehicle_no) AS unit,any(m.name) AS alert,any(op.name) AS site,
 any(c.name) AS contractor,toTimeZone(any(a.event_time),'Asia/Makassar') AS event_wita,
 any(a.shift) AS source_shift,any(a.speed_gps) AS speed
FROM dms_consolidation.dms_alert a
LEFT JOIN dms_consolidation.dms_alert_mapping m ON a.alert_name_mapping_id=m.id
LEFT JOIN dms_consolidation.dms_mine_operation op ON a.mine_operation_id=op.id
LEFT JOIN dms_consolidation.dms_contractor c ON a.contractor_id=c.id
WHERE a.event_time>=toDateTime({utc_start:String},'UTC')
 AND a.event_time<toDateTime({utc_end:String},'UTC')
 AND a.l1_context_status=true AND m.name IN ('Menguap','Menutup Mata')
GROUP BY a.id ORDER BY event_wita;
```

In production use latest verified classification of alert id and dedup dimension versions, not arbitrary any if conflicting. Check freshness via max(event_time), max(_airbyte_extracted_at), event/ingestion lag, feed coverage, not just zero filtered true alert. v1.3: current S1 10 Dec no data coverage → `D.dms=[]` + N/A label (internal calc array [0,0,0] from no displayed rows, not an observed zero alert; do not use in analytics). Four S2 previous alerts remain when selecting 9 Dec S2; no fallback in current action queue. DMS only Strategic Command / Action; no standalone Executive KPI. Do not claim sleep/PVT/Speak Up evidence joined. Proposed joins: SID and nearest valid pre-shift sleep record; PVT user_id→SID validated bridge with test pass time before alert; speak up SID and time/shift with valid action, not any mention. Missing evidence stays `Belum tersedia` not negative result.

## 12. UI, calculation contract, data model

### 12.1 Payload

Self-contained HTML `const S` current snapshot and `const H` reconstructable history; `D=S.data`. `H.master` 101 rows, `H.roster` arrays by SID days 6..12, `H.rfid` arrays of compact day-index+HHMM+site code+direction; day index relative to 5 Dec, site H=HO/P=PMO/1=BMO1/2=BMO2/3=BMO3/G=GMO/L=LMO/S=SMO/M=MARINE/E=EKS/X=unmapped, i/o valid CI/CO, x/y NOT PASSED. `H.ric` compact tuple `[dateDD,S1/S2,plannedSID,planId,actualSID or '-',HH:MM or '-']` for HO plan. `H.dailyBan` date arrays; `H.covhist` arrays; `H.covGapUnion` mask records; `H.covDetail` date arrays; `H.ikkhist` aggregate & `H.ikkDetail` date arrays; `H.recHist` per-date counts/pending/rows; `H.incScope` and `H.incAll` reference aggregate arrays; `H.dms` unique event rows; `H.cutoff=8076`. `S.projecttot`, `S.rec`, `S.pending` independent aggregate maps. `S.scopeNotes` all module provenance. `attachPeriod(p)` restores baseline non-line data, replaces date-dependent modules, recalculates Line from H; reference modules intentionally not false history. Do not use string comparison of date unless ISO format. Retain native IDs and schema fields when migrating to backend.

Each record common fields `id,module,site,title,pic,summary,action,deadline,state,priority`. `action` truthy controls action queue. `priority` 1/2/3 is triage ordering only. Per domain required fields:

| Module | Extra fields |
|---|---|
| line | sid,masterSite,department,roster,effectiveRoster,expectedSite,planned,present,workPresent,aligned,mismatch,outside,missing,unknown,ric,ricAtt,ricEvidence,transit,verify,otherShift,classification,events,rfid,checkin,offsite,note |
| ban | sid,daily,weekly,actual/target dictionaries dailyValues/weeklyValues,department,departmentExcluded,repeatRaw,repeatExcluded,repeat,priorWeeklyBans,repeatDates,repeatWeeks,role,dailyStatus/weeklyStatus (if available) |
| project | trackerId,sourceStatus,progress,description,hours |
| coverage | detailId,critical,days,active,wgap,dgap,lastSAP |
| ikk | permit,activity,company,worksite,ipkCount,ipkWithOKK,okkCount,runningCount,okk,requirement |
| rec | reportId,sourceStatus,description,source,department,company |
| inc | incidentNo,sourceStatus,closedOperational,overdue,dueSoon,description,source; synthetic UI ID only |
| dms | eventTime,sourceShift,workday,tmin,sourceSite,sid,alert,unit,speed,sleep,pvt,speak |

### 12.2 `calc(module,site)` index contract

| Module | Ordered result array |
|---|---|
| line | `[aligned,planned,planned-aligned,mismatch,aligned,present,outside,missing,master,unknown,unknown&present]` |
| ban | `[weekly,daily,repeat_people,records]` |
| project | `[overdue,due_soon,closed,total]` |
| coverage | `[KW,K,NW,N,K-KD,N-ND,0_reserved]` |
| ikk | `[IKK,full_OKK_record,running_IKK,total_IPK]` |
| rec | `[due,0_reserved,0_reserved,due,done_pending]` |
| inc | `[OPEN,OPEN_overdue,OPEN_due,closed_op,pending_approval,reject,closed_overdue,OPEN_missing_due,NULL_status]` |
| dms | `[displayed_alert_count,0_reserved,0_reserved]`; if unavailable use data-state, not numeric 0 |

Site `all` sums canonical counts or aggregate maps. Rate `pct(a,b)` denominator zero→'—'. Color display `boxval`/`gapbox` based on observed threshold and known scope; not formal incident severity. For historical reference metrics use explicit labels and provenance. Production separate reference panel from historical priorities (DG-08).

### 12.3 Interaction and export

Filters global date, shift, window, site. Executive `mod` single selected parameter, `recordfilter`, `attendancefilter`, search; record detail defaults 25, page size 25/50/All. Action `amod` single parameter or all, `gapfilter`, `pic`, search; category chips for ban, coverage, incident. Category chip chooses same predicate as status dropdown and rerenders filtered rows. `recordfilter` / `gapfilter` reset on relevant filter changes; no cross-shift combine. `recordRow`/`actionTable` display source status, computed status, and evidence. CSV uses `filteredRecords` or `filteredActions` and raw fields, not paginated subset. All known gap detail is available for coverage; incident and SAP rec details partial as explicitly labelled. Export privacy: do not send full personal evidence to external recipient without authorization. WA `brief(mode)` built from current calculated data all sites and selected temporal filter; includes all-site counts, per-site, names for repeat (Strategic), incident OPEN overdue/due list, DMS state note; no sending. `copy` and `.txt` download only. Reference data retains date label. Web app link placeholder, deployment not performed.

### 12.4 Design invariants

Keep responsive layout, two workspaces, date+shift separate, flat action sections, site selection, filters accessible. No combined daily attendance. Include seven Executive cards and eight action modules, same labels and formulas. Preserve module-level scope notes in all exports and dashboard. `Overall Coverage` should be main coverage KPI; six rates visible in details/matrix; four category chips both workspaces. Repeat count must use post-exclusion flag consistently across KPI/matrix/filter/CSV/WA. Incident Closed operational display distinct from final approval.

## 13. Data reconciliation, UAT and acceptance criteria

### 13.1 Regression table

| Module | 10 Dec baseline | Current expected |
|---|---|---|
| Line Up | master=101, raw CI=62, aligned=52/76 | unchanged |
| BeARC | Weekly=34 Daily=13 raw repeat=20 | Repeat=16, 22 prior work dates; excluded HSPA/SDCER only |
| Project | 204/222 closed, 6 overdue | unchanged |
| Coverage | WTD K=116/119 NK=1201/1226 | Daily K=98/119 NK=980/1226 Overall=1078/1345; WTD Overall=1317/1345 |
| Coverage gaps | current master | 3 K WTD, 21 K Daily, 25 NK WTD, 246 NK Daily; 267 unique current |
| IKK/OKK | 37 IKK / 43 IPK, 33 full record | unchanged, no compliance claim |
| SAP recommendations | 467 due, 236 DONE; 18 detail | unchanged |
| Incident rec | new | 156 OPEN, 21 OPEN overdue, 6 due, 28 Pending Approval, 2423 closed op; all-year 419/284 |
| DMS | v1.2 previously fallback 4 S2 | 10 Dec S1 N/A; no S2 fallback action |

### 13.2 Tests actually executed in build

- Source `ALL_SITE` gap union: exactly 319 distinct IDs and source site distribution reconciled; 45 combinations (5 dates × 9 sites) × 4 gap counts equal independent aggregate. This is a replay with current master, not source history validation.
- 9 available date/shift combinations: 101 master rows, Repeat=16 (reference where historic), all 7 KPI cards render; all four category counts match exact detail count; incident overdue=21 reference.
- Executive Repeat filter=16; Action Repeat=16. Executive and Action Non Kritis Daily filter=246. Incident Overdue filter/action=21; Pending Approval Executive=16 extracted details, Indra present in Pending Approval and absent from overdue. 28 OPEN priority rows across site reconcile exactly 21 overdue+6 due+1 missing target.
- Future dates 11/12: KPI all N/A, WA disabled. Toggling 9 Dec Shift2 and 10 Dec Shift1 preserves date scope. DMS source unavailable current period, no fallback action. WA dynamic text checked, with reference scope/coverage and incident/Repeat fields. Filtered CSV code uses filtered rows, not unfiltered payload.
- Chromium via Playwright on local HTML content, desktop viewport 1440 and mobile viewport 360/390/430; Executive/Action scrollWidth equals viewport; no pageerror in tested transitions. Not a real-device, connected deployment or production pipeline test. Source SQL queries executed read-only for changed modules; not a full end-to-end production pipeline.

### 13.3 Required regression / release gate for duplicate implementation

| ID | Test | Acceptance |
|---|---|---|
| T01 | Unique master / mapping | 101 distinct SID, exact site overrides; no row multiplication |
| T02 | Future period | no fake attendance/zero gap; planned only |
| T03 | Boundary 05/17/00 | no double CI across shift windows, night anchor correct |
| T04 | RIC replacement & Hendra | #1242 S2 and attendance valid; not site mismatch/outside; no double slot |
| T05 | Transit HO | Heru/Paian short paired, Ferry unconfirmed; preserve raw CI |
| T06 | Unknown roster/offsite | separate unknown; no automatic noncompliance |
| T07 | Repeat scope | 20 raw, 4 excluded, 16 final; D/W unaffected; test department alias on any new SID |
| T08 | Repeat dates vs weeks | distinct work-date and week counts; verify SUCCESS actual ban vs retry/unban |
| T09 | Coverage denominator | K+N=1345; six weighted ratios; zero denominator N/A |
| T10 | Four category filters | counts equal source aggregate, no duplicate unique ID, WTD gap subset Daily |
| T11 | Late submission | event and submission cutoffs enforced; replay labelled |
| T12 | Incident status truth table | only OPEN overdue, today not overdue; pending closed op, reject/null separate |
| T13 | Incident priority details | 21 overdue, 6 due, 1 OPEN null, Indra not in action; all-year separate |
| T14 | OKK 1:N | permit with 2 IPK and 1 OKK-linked IPK remains record gap |
| T15 | SAP vs incident | separate lifecycle; SAP PROGRESS/REJECT2/3 unchanged |
| T16 | DMS duplicate/freshness | distinct alert id; 10 Dec S1 N/A, S2 previous only original date/shift |
| T17 | Navigation/filter/CSV/WA | all outputs same scope and predicates; names excluded from repeat list |
| T18 | Historical reference | no claim latest status was true past, no false snapshot |
| T19 | Mobile and desktop | no pageerror, no clipped global navigation or horizontal viewport overflow |
| T20 | Privilege | read-only OBDS; credentials never embedded; no unauthorized sends |

## 14. Feedback register and change control

| Feedback | As-built status |
|---|---|
| FB-46–58 | Shift filters/date backfill, WA, detail and historical navigation; no combined shift overview; per-hour history partial |
| FB-59–66 | Paired RFID, transit HO, incomplete evidence and retrospective pairing; direction/confirmed shift pending |
| FB-67–77 | All job levels transit; HO RIC plans/attendances and replacement, effective roster, grouping preserved; draft/offsite conflict validation pending |
| v1.1 | Historical same dashboard renderer, full 101 SID; coverage/IKK reconstructed, latest-reference labels |
| v1.2 | Main Hadir/Tidak Hadir/Lainnya status filter, separate detailed status dropdown |
| FB-78 | Implemented Daily/Weekly/Repeat category chips and dropdown in Executive and Action |
| FB-79 | Implemented repeat names, dates, weeks, count and department; historical reasons not extracted |
| FB-80 | Implemented distinct work dates and distinct weeks separately; native execution count not certified |
| Additional department exclusion | Implemented HSPA & SDCER only repeat, 4 candidates excluded; raw flags retained |
| FB-81 | Implemented Overall/Kritis/Non Kritis |
| FB-82 | Implemented Daily and WTD, six rates on detail/site matrix/WA |
| FB-83 | Implemented four gap filters, full reconstructed coverage gaps for 6–10 Dec |
| FB-84 | Implemented incident OPEN-only outstanding |
| FB-85 | Implemented OPEN and target before reference date for overdue |
| FB-86 | Implemented Pending Approval counted closed operationally and not action |
| FB-87 | Implemented Closed Overdue subset of closed op, separate from OPEN Overdue |
| FB-88 | Implemented separate Incident vs SAP module |
| FB-89 | Implemented KPI/detail/filters/CSV/WA changes for revised modules; native CAR ID bridge and full incident backlog details pending |
| DG-18 | Implemented safe correction: no previous shift fatigue fallback counted in current action. Source still stale. |

## 15. Open issues / production backlog from diagnostic

| ID | Finding | Required correction before automation / decision support |
|---|---|---|
| DG-01 | Single CI may count provisional presence | confidence and pair validation; not sanction evidence |
| DG-02 | Attendance vs roster/site KPI differ | distinct attendance rate and site compliance, label explicit |
| DG-03 | HO transit threshold only and CO reuse | one-to-one sessions, gate route/direction, evidence, RIC override |
| DG-04 | BMO2 direct RFID mismatch | confirm BMO2 accepted rule before changing |
| DG-05 | Planned/effective/actual shift not fully separate | three separate fields, verified shift change |
| DG-06 | RIC draft/replacement/offsite conflict | approved plan and actual attendance status history, non-HO RIC decision |
| DG-07 | Hour filter non-shift snapshot unchanged | immutable per-module snapshots or event replay; label missing data |
| DG-08 | Latest references enter historic matrix/priority | separate reference/context from actual historical ranking |
| DG-09 | BeARC not eligibility-complete | master left join view all statuses, denominator per policy |
| DG-10 | Potential vs actual ban distinction | enforce rule cutoff and actual WP/log statuses |
| DG-11 | Current location universe used on all dates | temporal master + historical effective location/PIC/category; reconcile scope |
| DG-12 | SAP coverage doesn't validate quality | PJA eligibility, direct/remote evidence, activity actual, fraud/dup checks |
| DG-13 | OKK record not compliance | native requirement & layer validation |
| DG-14 | Historical running_count placeholder | true as-of state or explicit N/A; not 0 claim |
| DG-15 | Project source freshness/status | timestamp and status reconciliation |
| DG-16 | SAP rec detail limited 18/467 | full detail query and native grain; incident priority also partial beyond scope |
| DG-17 | Source shift vs monitoring DMS | keep both, align explicit definition |
| DG-18 | DMS fallback counted current | addressed for 10 Dec S1; general availability/freshness pipeline still required |
| NEW-01 | Incident proxy composite, not native action ID | verify bridge and history; make scope configurable, expand all-year/detail |
| NEW-02 | Manual source transcription in static snapshot | automated validated transport of rows, stable hashes and provenance; no silent truncation |

Do not treat these as already fixed. This release is usable for monitored snapshot awareness with caveats, not a production-certified enforcement tool.

## 16. Production duplication workflow and automation design

1. Validate authorized read-only DB connection, access and schema with `system.columns` / `DESCRIBE`. Validate local times. Use source-bound query parameters; avoid SQL injection. Keep DB credentials in backend vault.
2. Build private master version table, normalized SID/site/department. Version business rules (`rule_version`, effective date, authorized owner). Freeze baseline before changing rule.
3. Extract fact tables separately, dedup and validate join cardinality, nulls and source freshness. Execute source and detail aggregate reconciliation per site/date. Each domain stores native or clearly labelled proxy key, source timestamps, data_state and provenance.
4. Build `snapshot_header` and `snapshot_module` with immutable IDs; data_state values actual/reconstructed/reference/unavailable/partial. Add status history for mutable facts instead of assuming latest source reflects past. Store raw evidence access-controlled.
5. Compute canonical fact and aggregates once; both HTML and WA/CSV read same snapshot. Retain module date/cutoff, never label stale reference as current. Do not publish if expected/detail counts disagree; route DQ issue to evaluator.
6. Proposed schedule hourly refresh plus 08/12/17 and 20/00/06 milestones WITA; night after midnight references previous work date; process event late arrivals with revision ID instead of overwriting prior snapshots. On failure retain last good snapshot labelled stale, not zero. Alert idempotency `snapshot_id+module+site+record_key+issue_type`, retry backoff and dedup. Use authorized channel only; no automatic WhatsApp sending or banned changes without permission.
7. Implement UI using original v1.3 for layout reference. Acceptance test T01–T20 on baseline and fresh live pull. Validate all DG items with owner prior to enforcement. Compare WA and CSV output against engine. Privacy/security and performance review; prevent raw SID/health/incident evidence leakage. Deploy to private authenticated environment; archive source, query manifest, test evidence and changelog.

## 17. Handover prompt for duplication

> Rebuild OHS Intelligence Center using `OHS_Intelligence_Center_Unified_v1.3_Week50.html`, this Technical Specification, and the master personnel Excel. First audit OBDS ClickHouse read-only and validate all join keys, timestamps, eligibility and source statuses. Implement eight modules with canonical grain and one calculation engine, seven executive cards and eight action modules. Preserve date and shift filters separately. Implement all approved FB rules, including HSPA/SDCER exclusion only from Repeat Banned, six coverage rates and four gap categories, OPEN-only incident recommendations with Pending Approval closed operationally. Keep incident/SAP distinct and show old backlog separately. Label reference and reconstructed records; never copy static baseline into fresh date or assume missing = zero. Use current v1.3 baseline as regression fixture, not a live source. Do not change unresolved DG rules without documenting impact and receiving business approval. Create private versioned snapshots, dynamic WA General/Strategic and filtered CSV; do not send or write OBDS. Execute all UAT gates, report limitations and retain evidence. No dummy data.

---
End of specification. The source code in v1.3 remains the exact rendering/calculation reference. The documented SQL is a reproducible extraction template, not a claim that an entire new production pipeline was run. All source writes, scheduling and deployment remain unperformed.
