<?php

namespace App\Services\OhsIntelligence\Domain;

use App\Services\OhsIntelligence\OhsIntelligenceMasterPopulation;
use App\Services\OhsIntelligence\OhsIntelligenceSiteNames;
use App\Services\SportEvaluation\RfidClickHouseClient;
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

    private const SITES = ['BMO1', 'BMO2', 'BMO3', 'GMO', 'LMO', 'SMO', 'MARINE', 'HO', 'EKS', 'ALL'];

    public function build(
        RfidClickHouseClient $ch,
        int $snapshotId,
        string $workDate,
        int $shift,
        string $shiftStartLocal,
        string $shiftEndLocal
    ): array {
        $master = (new OhsIntelligenceMasterPopulation())->load();
        $sids = array_column($master, 'sid');

        $rfidEndLocal = $shiftEndLocal;
        $sql = $this->buildSql($sids, $workDate, $shiftStartLocal, $rfidEndLocal);
        $chRows = $sids === [] ? [] : $ch->select($sql);
        $chBySid = collect($chRows)->keyBy('sid');

        $results = [];
        foreach ($master as $person) {
            $chRow = $chBySid[$person['sid']] ?? null;
            $results[] = $this->evaluate($person, $chRow, $shift);
        }

        DB::table('ohsic_records')->where('snapshot_id', $snapshotId)->where('domain', self::DOMAIN)->delete();
        DB::table('ohsic_metrics')->where('snapshot_id', $snapshotId)->where('domain', self::DOMAIN)->delete();

        $this->writeRecords($snapshotId, $results);
        $this->writeMetrics($snapshotId, $results);

        return [
            'status' => 'available',
            'population_count' => count($results),
            'gap_count' => count(array_filter($results, fn ($r) => $r['status'] === 'unknown')),
        ];
    }

    private function evaluate(array $person, ?array $chRow, int $shift): array
    {
        $rosterCodes = array_values(array_filter((array) ($chRow['roster'] ?? [])));
        $rosterConflict = count($rosterCodes) > 1;
        $unknown = $rosterCodes === [] || $rosterConflict;

        $validScans = array_values(array_filter((array) ($chRow['scans'] ?? []), fn ($s) => ($s[2] ?? null) === 'PASSED'));
        $present = count($validScans) > 0;

        $offsite = array_values(array_filter((array) ($chRow['offsite'] ?? [])));
        $validOffsite = $offsite !== [];

        $prefix = $shift === 1 ? 'D' : 'N';
        $planned = ! $unknown
            && isset($rosterCodes[0])
            && str_starts_with($rosterCodes[0], $prefix)
            && ! $validOffsite;

        $matched = $this->matchesGate($person['site_evaluasi'], $validScans);

        $aligned = $planned && $matched;
        $mismatch = $planned && $present && ! $matched;
        $missing = $planned && ! $present;
        $outside = ! $unknown && ! $planned && $present;
        $notScheduled = ! $unknown && ! $planned && ! $present;

        $status = match (true) {
            $unknown => 'unknown',
            $aligned => 'aligned',
            $mismatch => 'mismatch',
            $missing => 'missing',
            $outside => 'outside',
            default => 'not_scheduled',
        };

        return [
            'sid' => $person['sid'],
            'nama' => $person['nama'],
            'site_final' => $person['site_final'],
            'site_evaluasi' => $person['site_evaluasi'],
            'roster_codes' => $rosterCodes,
            'status' => $status,
            'present' => $present,
            'planned' => $planned,
            'unknown' => $unknown,
        ];
    }

    private function matchesGate(string $siteEvaluasi, array $validScans): bool
    {
        if ($siteEvaluasi === 'MARINE') {
            return count($validScans) > 0;
        }

        $accepted = self::GATES[$siteEvaluasi] ?? [$siteEvaluasi];
        foreach ($validScans as $scan) {
            $normalized = OhsIntelligenceSiteNames::normalize((string) ($scan[0] ?? ''));
            if (in_array($normalized, $accepted, true)) {
                return true;
            }
        }

        return false;
    }

    private function writeRecords(int $snapshotId, array $results): void
    {
        $now = now();
        $rows = array_map(function (array $r) use ($snapshotId, $now) {
            $isAction = in_array($r['status'], ['missing', 'mismatch', 'outside', 'unknown'], true);

            return [
                'snapshot_id' => $snapshotId,
                'domain' => self::DOMAIN,
                'record_key' => $r['sid'],
                'site' => $r['site_evaluasi'],
                'pic' => null,
                'priority' => null,
                'is_action' => $isAction,
                'deadline_date' => null,
                'payload' => json_encode([
                    'sid' => $r['sid'],
                    'nama' => $r['nama'],
                    'site_final' => $r['site_final'],
                    'site_evaluasi' => $r['site_evaluasi'],
                    'roster_codes' => $r['roster_codes'],
                    'status' => $r['status'],
                    'note' => null,
                ]),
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

        foreach (self::SITES as $site) {
            $group = $site === 'ALL'
                ? $results
                : array_values(array_filter($results, fn ($r) => $r['site_evaluasi'] === $site));

            $masterTotal = count($group);
            $planned = count(array_filter($group, fn ($r) => $r['planned']));
            $aligned = count(array_filter($group, fn ($r) => $r['status'] === 'aligned'));
            $mismatch = count(array_filter($group, fn ($r) => $r['status'] === 'mismatch'));
            $missing = count(array_filter($group, fn ($r) => $r['status'] === 'missing'));
            $outside = count(array_filter($group, fn ($r) => $r['status'] === 'outside'));
            $unknown = count(array_filter($group, fn ($r) => $r['status'] === 'unknown'));
            $unknownPresent = count(array_filter($group, fn ($r) => $r['status'] === 'unknown' && $r['present']));
            $present = count(array_filter($group, fn ($r) => $r['present']));

            $belumSesuai = $missing + $mismatch;

            $metrics = [
                'master_total' => $masterTotal,
                'personel_roster' => $planned,
                'hadir_sesuai_roster' => $aligned,
                'attendance_pct' => $planned > 0 ? round($aligned / $planned * 100, 2) : null,
                'belum_sesuai_roster' => $belumSesuai,
                'belum_sesuai_roster_pct' => $planned > 0 ? round($belumSesuai / $planned * 100, 2) : null,
                'checkin_luar_roster' => $outside,
                'checkin_beda_site' => $mismatch,
                'belum_checkin_valid' => $missing,
                'roster_belum_tersedia' => $unknown,
                'checkin_dengan_roster_belum_tersedia' => $unknownPresent,
                'total_checkin_rfid' => $present,
            ];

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

    private function buildSql(array $sids, string $workDate, string $shiftStartLocal, string $rfidEndLocal): string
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
               groupUniqArray(tuple(`site RFID`,toString(`date time`),`status_passed RFID`)) AS scans
             FROM obds.ch_rfid_sap_cuti_all_site
             WHERE jenis_data='RFID' AND `status_checkin_out RFID`='CHECK IN'
               AND `date time` >= toDateTime({$this->quoteDate($shiftStartLocal)},'UTC')
               AND `date time` < toDateTime({$this->quoteDate($rfidEndLocal)},'UTC')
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

    private function quoteDate(string $value): string
    {
        return RfidClickHouseClient::quote($value);
    }
}
