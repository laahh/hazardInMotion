<?php

namespace App\Services\OhsIntelligence\Domain;

use App\Services\OhsIntelligence\OhsIntelligenceMasterPopulation;
use App\Services\OhsIntelligence\OhsIntelligenceSiteNames;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LineUpBuilder
{
    private const DOMAIN = 'line';

    private const GATES = [
        'BMO1' => ['BMO1', 'PMO'],
        'BMO2' => ['BMO1', 'PMO'],
        'BMO3' => ['BMO3'],
        'GMO' => ['GMO'],
        'LMO' => ['LMO'],
        'SMO' => ['SMO'],
        'HO' => ['HO'],
        'EKS' => ['EKS'],
    ];

    private const KNOWN_SITES = ['BMO1', 'BMO2', 'BMO3', 'GMO', 'LMO', 'SMO', 'HO', 'EKS', 'PMO'];

    private const SITES = ['BMO1', 'BMO2', 'BMO3', 'GMO', 'LMO', 'SMO', 'MARINE', 'HO', 'EKS', 'ALL'];

    // notifwa.md §5.1: "no separate offsite fact stored in H; offLabel uses roster codes
    // OFF/CT/I/S/KG" — off-determination is roster-code-only, not the OFFSITE event table.
    private const OFF_CODES = ['OFF', 'CT', 'I', 'S', 'KG'];

    // notifwa.md §5.3: boundary = local minute in [05:00,08:00) OR [16:00,19:00).
    private const BOUNDARY_WINDOWS = [[300, 480], [960, 1140]];

    private const TRANSIT_MAX_MINUTES = 30;

    private const PAIR_MAX_MINUTES = 1200;

    private const RIC_VALID_STATUSES = ['hadir_sesuai_jadwal', 'hadir_menggantikan'];

    public function build(
        RfidClickHouseClient $ch,
        int $snapshotId,
        string $workDate,
        int $shift,
        string $shiftStartLocal,
        string $shiftEndLocal,
        string $cutoffLocal
    ): array {
        $results = $this->computeResults($ch, $workDate, $shift, $shiftStartLocal, $shiftEndLocal, $cutoffLocal);

        DB::table('ohsic_records')->where('snapshot_id', $snapshotId)->where('domain', self::DOMAIN)->delete();
        DB::table('ohsic_metrics')->where('snapshot_id', $snapshotId)->where('domain', self::DOMAIN)->delete();

        $this->writeRecords($snapshotId, $results);
        $this->writeMetrics($snapshotId, $results);

        return [
            'status' => 'available',
            'population_count' => count($results),
            'gap_count' => count(array_filter($results, fn ($r) => in_array($r['status'], ['missing', 'mismatch', 'uncertain'], true))),
        ];
    }

    /**
     * Pure ClickHouse-to-records computation, with no MySQL side effect — used both by
     * build() (which persists the result) and by the live, snapshot-less data path.
     *
     * @return list<array<string, mixed>>
     */
    public function computeResults(
        RfidClickHouseClient $ch,
        string $workDate,
        int $shift,
        string $shiftStartLocal,
        string $shiftEndLocal,
        string $cutoffLocal
    ): array {
        $master = (new OhsIntelligenceMasterPopulation())->load();
        $sids = array_column($master, 'sid');

        $lookaheadMinutes = $shift === 1 ? 300 : 420;
        $ciCut = min(Carbon::parse($shiftEndLocal), Carbon::parse($cutoffLocal))->format('Y-m-d H:i:s');
        $pairWindowEnd = min(
            Carbon::parse($shiftEndLocal)->addMinutes($lookaheadMinutes),
            Carbon::parse($cutoffLocal)
        )->format('Y-m-d H:i:s');
        $fetchStart = Carbon::parse($workDate)->subHours(3)->format('Y-m-d H:i:s');
        $fetchEnd = min(
            Carbon::parse($workDate)->addDays(1)->addHours(12),
            Carbon::parse($cutoffLocal)
        )->format('Y-m-d H:i:s');

        $sql = $this->buildSql($sids, $workDate, $fetchStart, $fetchEnd);
        $chRows = $sids === [] ? [] : $ch->select($sql);
        $chBySid = collect($chRows)->keyBy('sid');

        $ricRows = $ch->select($this->ricSql($workDate));
        $ricSlots = $this->resolveRicSlots($ricRows, $cutoffLocal);

        $otherShiftNum = $shift === 1 ? 2 : 1;

        $results = [];
        foreach ($master as $person) {
            $chRow = $chBySid[$person['sid']] ?? null;
            $results[] = $this->evaluate($person, $chRow, $shift, $otherShiftNum, $ricSlots, $shiftStartLocal, $ciCut, $pairWindowEnd);
        }

        return $results;
    }

    /**
     * Same per-site aggregation writeMetrics() persists, as a pure array — used by the live
     * data path, which has no snapshot row to attach ohsic_metrics rows to.
     *
     * @return array<string, array<string, int|float|null>>
     */
    public function computeMetrics(array $results): array
    {
        $metricsBySite = [];
        foreach (self::SITES as $site) {
            $group = $site === 'ALL'
                ? $results
                : array_values(array_filter($results, fn ($r) => $r['site_evaluasi'] === $site));

            $masterTotal = count($group);
            $planned = count(array_filter($group, fn ($r) => $r['planned']));
            $aligned = count(array_filter($group, fn ($r) => $r['status'] === 'aligned'));
            $mismatch = count(array_filter($group, fn ($r) => $r['status'] === 'mismatch'));
            $missing = count(array_filter($group, fn ($r) => $r['status'] === 'missing'));
            $uncertain = count(array_filter($group, fn ($r) => $r['status'] === 'uncertain'));
            $outside = count(array_filter($group, fn ($r) => $r['status'] === 'outside'));
            $unknown = count(array_filter($group, fn ($r) => $r['status'] === 'unknown'));
            $unknownPresent = count(array_filter($group, fn ($r) => $r['status'] === 'unknown' && $r['present']));
            $present = count(array_filter($group, fn ($r) => $r['present']));

            $belumSesuai = $missing + $mismatch + $uncertain;

            $metricsBySite[$site] = [
                'master_total' => $masterTotal,
                'personel_roster' => $planned,
                'hadir_sesuai_roster' => $aligned,
                'attendance_pct' => $planned > 0 ? round($aligned / $planned * 100, 2) : null,
                'belum_sesuai_roster' => $belumSesuai,
                'belum_sesuai_roster_pct' => $planned > 0 ? round($belumSesuai / $planned * 100, 2) : null,
                'checkin_luar_roster' => $outside,
                'checkin_beda_site' => $mismatch,
                'belum_checkin_valid' => $missing,
                'belum_terverifikasi' => $uncertain,
                'roster_belum_tersedia' => $unknown,
                'checkin_dengan_roster_belum_tersedia' => $unknownPresent,
                'total_checkin_rfid' => $present,
            ];
        }

        return $metricsBySite;
    }

    private function evaluate(
        array $person,
        ?array $chRow,
        int $shift,
        int $otherShiftNum,
        array $ricSlots,
        string $shiftStartLocal,
        string $ciCut,
        string $pairWindowEnd
    ): array {
        $sid = $person['sid'];
        $siteEvaluasi = $person['site_evaluasi'];

        $rosterCodes = array_values(array_filter((array) ($chRow['roster'] ?? [])));
        $rosterConflict = count($rosterCodes) > 1;
        $rosterMissing = $rosterCodes === [] || $rosterConflict;
        $rosterCode = $rosterCodes[0] ?? null;

        $regularShift = match (true) {
            $rosterCode === null => 0,
            str_starts_with($rosterCode, 'D') => 1,
            str_starts_with($rosterCode, 'N') => 2,
            default => 0,
        };
        $regularOff = $rosterCode !== null && in_array($rosterCode, self::OFF_CODES, true);

        $ricSlotSelected = $ricSlots[$sid][$shift] ?? null;
        $ricSlotOther = $ricSlots[$sid][$otherShiftNum] ?? null;
        $ric = $ricSlotSelected !== null;
        $ricOther = $ricSlotOther !== null;
        $ricAtt = $ric && $ricSlotSelected['attended'];

        $unknown = $rosterMissing && ! $ric && ! $ricOther;
        $planned = $ric || (! $ricOther && $regularShift === $shift && ! $regularOff);

        $effectiveRoster = match (true) {
            $ric => "RIC HO S{$shift}",
            $ricOther => 'RIC HO shift lain',
            $rosterCode !== null => $rosterCode,
            default => null,
        };

        $rawScans = (array) ($chRow['scans'] ?? []);
        $events = $this->pairScans($rawScans, $shiftStartLocal, $ciCut, $pairWindowEnd, $siteEvaluasi, $ric);

        $present = count($events) > 0;
        $workEvents = array_values(array_filter($events, fn ($e) => ! $e['transit'] && ! $e['uncertain']));
        $hasUncertain = count(array_filter($events, fn ($e) => $e['uncertain'])) > 0;
        $hasTransit = count(array_filter($events, fn ($e) => $e['transit'])) > 0;

        $workMatch = false;
        foreach ($workEvents as $e) {
            if ($this->matchesAssignment($e['site'], $siteEvaluasi, $ric)) {
                $workMatch = true;
                break;
            }
        }

        $workPresent = count($workEvents) > 0 || $ricAtt;

        $aligned = $planned && ($ricAtt || $workMatch);
        $mismatch = $planned && ! $aligned && $workPresent;
        $outside = ! $unknown && ! $planned && $workPresent;
        $uncertainOnly = $planned && ! $aligned && ! $workPresent && $hasUncertain;
        $missing = $planned && ! $aligned && ! $workPresent && ! $hasUncertain;

        $status = match (true) {
            $unknown => 'unknown',
            $aligned => 'aligned',
            $mismatch => 'mismatch',
            $uncertainOnly => 'uncertain',
            $missing => 'missing',
            $outside => 'outside',
            default => 'not_scheduled',
        };

        $verify = $hasUncertain || $unknown || ($planned && ! $aligned);
        $otherShiftFlag = $planned && ! $aligned && $this->hasOtherShiftEvidence($rawScans, $shift, $siteEvaluasi);

        $offsite = array_values(array_filter((array) ($chRow['offsite'] ?? [])));
        $offsiteReason = $offsite !== [] ? implode(', ', $offsite) : null;

        $primaryEvent = $events[0] ?? null;
        $checkinTime = $primaryEvent !== null ? $primaryEvent['time']->format('Y-m-d H:i:s') : null;
        $rfidSite = $primaryEvent['site'] ?? null;

        return [
            'sid' => $sid,
            'nama' => $person['nama'],
            'site_final' => $person['site_final'],
            'site_evaluasi' => $siteEvaluasi,
            'roster_codes' => $rosterCodes,
            'effective_roster' => $effectiveRoster,
            'status' => $status,
            'present' => $present,
            'planned' => $planned,
            'unknown' => $unknown,
            'ric' => $ric,
            'ric_other' => $ricOther,
            'ric_att' => $ricAtt,
            'transit' => $hasTransit,
            'verify' => $verify,
            'other_shift' => $otherShiftFlag,
            'offsite' => $offsite,
            'offsite_reason' => $offsiteReason,
            'checkin_time' => $checkinTime,
            'rfid_site' => $rfidSite,
        ];
    }

    /**
     * Pair raw CHECK IN scans with the nearest same-site CHECK OUT and flag HO-boundary
     * transit / uncertain sessions per notifwa.md §5.3.
     *
     * @return list<array{site: string, time: Carbon, co_time: ?Carbon, transit: bool, uncertain: bool}>
     */
    private function pairScans(array $rawScans, string $shiftStartLocal, string $ciCut, string $pairWindowEnd, string $siteEvaluasi, bool $ric): array
    {
        $start = Carbon::parse($shiftStartLocal);
        $ciEnd = Carbon::parse($ciCut);
        $pairEnd = Carbon::parse($pairWindowEnd);

        $checkIns = [];
        $checkOuts = [];
        foreach ($rawScans as $scan) {
            $site = OhsIntelligenceSiteNames::normalize((string) ($scan[0] ?? ''));
            $time = Carbon::parse((string) ($scan[1] ?? ''));
            $direction = (string) ($scan[2] ?? '');
            $passed = (string) ($scan[3] ?? '');

            if ($passed !== 'PASSED') {
                continue;
            }

            if ($direction === 'CHECK IN') {
                $checkIns[] = ['site' => $site, 'time' => $time];
            } elseif ($direction === 'CHECK OUT') {
                $checkOuts[] = ['site' => $site, 'time' => $time];
            }
        }

        usort($checkIns, fn ($a, $b) => $a['time']->lte($b['time']) ? -1 : 1);

        $events = [];
        foreach ($checkIns as $ci) {
            if ($ci['time']->lt($start) || $ci['time']->gte($ciEnd)) {
                continue;
            }

            $co = null;
            foreach ($checkOuts as $candidate) {
                if ($candidate['site'] !== $ci['site']) {
                    continue;
                }
                if ($candidate['time']->lt($ci['time']) || $candidate['time']->gt($pairEnd)) {
                    continue;
                }
                if ($candidate['time']->diffInMinutes($ci['time']) > self::PAIR_MAX_MINUTES) {
                    continue;
                }
                if ($co === null || $candidate['time']->lt($co['time'])) {
                    $co = $candidate;
                }
            }

            $isBoundary = $this->inBoundary($ci['time']);
            $isHo = $ci['site'] === 'HO';
            $transit = false;
            $uncertain = false;

            if ($isHo && $isBoundary && $siteEvaluasi !== 'HO' && ! $ric) {
                $pairedMinutes = $co !== null ? $co['time']->diffInMinutes($ci['time']) : null;
                if ($pairedMinutes !== null && $pairedMinutes <= self::TRANSIT_MAX_MINUTES) {
                    $transit = true;
                } else {
                    $uncertain = true;
                }
            }

            $events[] = [
                'site' => $ci['site'],
                'time' => $ci['time'],
                'co_time' => $co['time'] ?? null,
                'transit' => $transit,
                'uncertain' => $uncertain,
            ];
        }

        return $events;
    }

    private function inBoundary(Carbon $time): bool
    {
        $minuteOfDay = $time->hour * 60 + $time->minute;
        foreach (self::BOUNDARY_WINDOWS as [$from, $to]) {
            if ($minuteOfDay >= $from && $minuteOfDay < $to) {
                return true;
            }
        }

        return false;
    }

    private function matchesAssignment(string $site, string $siteEvaluasi, bool $ric): bool
    {
        if ($ric) {
            return $site === 'HO';
        }

        if ($siteEvaluasi === 'MARINE') {
            return in_array($site, self::KNOWN_SITES, true);
        }

        $accepted = self::GATES[$siteEvaluasi] ?? [$siteEvaluasi];

        return in_array($site, $accepted, true);
    }

    private function hasOtherShiftEvidence(array $rawScans, int $shift, string $siteEvaluasi): bool
    {
        foreach ($rawScans as $scan) {
            $direction = (string) ($scan[2] ?? '');
            $passed = (string) ($scan[3] ?? '');
            if ($direction !== 'CHECK IN' || $passed !== 'PASSED') {
                continue;
            }

            $time = Carbon::parse((string) ($scan[1] ?? ''));
            $minuteOfDay = $time->hour * 60 + $time->minute;
            $isShift1Window = $minuteOfDay >= 300 && $minuteOfDay < 1020; // 05:00-17:00
            $scanShift = $isShift1Window ? 1 : 2;

            if ($scanShift !== $shift) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, array<int, array{attended: bool}>> keyed by effective SID then shift number
     */
    private function resolveRicSlots(array $ricRows, string $cutoffLocal): array
    {
        $cutoff = Carbon::parse($cutoffLocal);
        $slots = [];

        foreach ($ricRows as $row) {
            $shiftNum = ($row['shift_code'] ?? null) === 'S1' ? 1 : 2;
            $attendanceStatus = $row['attendance_status'] ?? null;
            $checkedInAt = $row['checked_in_at'] ?? null;
            $attended = $attendanceStatus !== null
                && in_array($attendanceStatus, self::RIC_VALID_STATUSES, true)
                && $checkedInAt !== null
                && Carbon::parse($checkedInAt)->lte($cutoff);

            $effectiveSid = $attended ? ($row['actual_sid'] ?? $row['planned_sid'] ?? null) : ($row['planned_sid'] ?? null);
            if ($effectiveSid === null) {
                continue;
            }

            $slots[$effectiveSid][$shiftNum] = ['attended' => $attended];
        }

        return $slots;
    }

    /**
     * The public-facing record shape (payload fields merged with the record_key/site/pic/
     * is_action/deadline_date wrapper domainData() adds for persisted records) — NIK is
     * deliberately never included. Shared by writeRecords() and the live data path.
     */
    public function toPublicRecord(array $r): array
    {
        $isAction = in_array($r['status'], ['missing', 'mismatch', 'outside', 'unknown', 'uncertain'], true);

        return [
            'sid' => $r['sid'],
            'nama' => $r['nama'],
            'site_final' => $r['site_final'],
            'site_evaluasi' => $r['site_evaluasi'],
            'roster_codes' => $r['roster_codes'],
            'effective_roster' => $r['effective_roster'],
            'status' => $r['status'],
            'ric' => $r['ric'],
            'ric_other' => $r['ric_other'],
            'ric_att' => $r['ric_att'],
            'transit' => $r['transit'],
            'verify' => $r['verify'],
            'other_shift' => $r['other_shift'],
            'checkin_time' => $r['checkin_time'],
            'rfid_site' => $r['rfid_site'],
            'offsite_reason' => $r['offsite_reason'],
            'planned' => $r['planned'],
            'note' => null,
            'record_key' => $r['sid'],
            'site' => $r['site_evaluasi'],
            'pic' => null,
            'is_action' => $isAction,
            'deadline_date' => null,
        ];
    }

    private function writeRecords(int $snapshotId, array $results): void
    {
        $now = now();
        $rows = array_map(function (array $r) use ($snapshotId, $now) {
            $public = $this->toPublicRecord($r);

            return [
                'snapshot_id' => $snapshotId,
                'domain' => self::DOMAIN,
                'record_key' => $public['record_key'],
                'site' => $public['site'],
                'pic' => $public['pic'],
                'priority' => null,
                'is_action' => $public['is_action'],
                'deadline_date' => $public['deadline_date'],
                'payload' => json_encode(array_diff_key($public, array_flip(['record_key', 'site', 'pic', 'is_action', 'deadline_date']))),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }, $results);

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('ohsic_records')->insert($chunk);
        }
    }

    private function writeMetrics(int $snapshotId, array $results): void
    {
        $now = now();
        $rows = [];

        foreach ($this->computeMetrics($results) as $site => $metrics) {
            foreach ($metrics as $key => $value) {
                $rows[] = [
                    'snapshot_id' => $snapshotId,
                    'domain' => self::DOMAIN,
                    'site' => $site,
                    'metric_key' => $key,
                    'value' => $value,
                    'label' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('ohsic_metrics')->insert($chunk);
        }
    }

    private function buildSql(array $sids, string $workDate, string $fetchStart, string $fetchEnd): string
    {
        $sidList = implode(',', array_map(fn ($s) => RfidClickHouseClient::quote($s), $sids));

        return <<<SQL
            WITH p AS (SELECT arrayJoin([{$sidList}]) AS sid),
            r AS (
             SELECT sid, groupUniqArray(kode_roster) AS roster,
                    groupUniqArray(status_roster) AS roster_status,
                    max(is_hari_kerja) AS work_flag
             FROM obds.vw_roster_harian_eval
             WHERE tanggal=toDate({$this->quoteDate($workDate)}) AND sid IN (SELECT sid FROM p)
             GROUP BY sid
            ), a AS (
             SELECT kode_sid_pelapor AS sid,
               groupUniqArray(tuple(`site RFID`,toString(`date time`),`status_checkin_out RFID`,`status_passed RFID`)) AS scans
             FROM obds.ch_rfid_sap_cuti_all_site
             WHERE jenis_data='RFID'
               AND `date time` >= toDateTime({$this->quoteDate($fetchStart)})
               AND `date time` < toDateTime({$this->quoteDate($fetchEnd)})
               AND kode_sid_pelapor IN (SELECT sid FROM p)
             GROUP BY sid
            ), o AS (
             SELECT kode_sid_pelapor AS sid,groupUniqArray(`kategory offsite`) AS offsite
             FROM obds.ch_rfid_sap_cuti_all_site
             WHERE jenis_data='OFFSITE' AND toDate(`date time`)=toDate({$this->quoteDate($workDate)})
               AND kode_sid_pelapor IN (SELECT sid FROM p)
             GROUP BY sid
            )
            SELECT p.sid AS sid,r.roster,r.roster_status,r.work_flag,a.scans,o.offsite
            FROM p LEFT JOIN r ON p.sid=r.sid LEFT JOIN a ON p.sid=a.sid
            LEFT JOIN o ON p.sid=o.sid ORDER BY p.sid
            SQL;
    }

    private function ricSql(string $workDate): string
    {
        $date = RfidClickHouseClient::quote($workDate);

        return <<<SQL
            SELECT p.id AS plan_id,p.date AS work_date,p.site_code AS site_code,p.shift_code AS shift_code,p.status AS plan_status,
             p.personnel_source_key AS planned_sid,p.personnel_name_snapshot AS planned_name,
             a.id AS attendance_id,a.personnel_source_key AS actual_sid,a.replacing_source_key AS replacing_source_key,
             a.status AS attendance_status,toString(a.checked_in_at) AS checked_in_at,a.personnel_name_snapshot AS actual_name
            FROM app_mixer_besentry.control_room_schedule_plans p
            LEFT JOIN app_mixer_besentry.control_room_attendances a ON a.schedule_plan_id=p.id
            WHERE p.site_code='HO'
             AND p.date=toDate({$date})
            ORDER BY p.date,p.shift_code,p.id,a.checked_in_at
            SQL;
    }

    private function quoteDate(string $value): string
    {
        return RfidClickHouseClient::quote($value);
    }
}
