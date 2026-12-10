<?php

namespace App\Services\OhsIntelligence\Domain;

use App\Services\OhsIntelligence\OhsIntelligenceSiteNames;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class IncidentRecBuilder
{
    private const DOMAIN = 'inc';

    // notifwa.md §10B.3: main KPI scope is target-year, not incident year.
    private const SCOPE_START = '2026-01-01 00:00:00';

    private const METRIC_KEYS = [
        'open_total', 'open_overdue', 'open_due', 'closed_op',
        'pending_approval', 'reject', 'closed_overdue', 'open_missing_target', 'unknown_status',
        'backlog_open_total', 'backlog_open_overdue',
    ];

    // notifwa.md §10B.4-5: detail rows kept only for OPEN/PENDING APPROVAL/REJECT — CLOSED and
    // CLOSED OVERDUE bulk (thousands of rows) are reflected in metrics only, never persisted
    // as individual ohsic_records.
    private const DETAIL_STATUSES = ['OPEN', 'PENDING APPROVAL', 'REJECT'];

    public function build(RfidClickHouseClient $ch, int $snapshotId, string $refDate): array
    {
        $records = $this->computeRecords($ch, $refDate);
        $aggregateRows = $this->fetchAggregateRows($ch, $refDate);

        $this->write($snapshotId, $records, $aggregateRows);

        return [
            'status' => 'available',
            'population_count' => count($records),
            'gap_count' => count(array_filter($records, fn ($r) => $r['is_action'])),
        ];
    }

    /** Pure ClickHouse-to-records computation (detail rows only), with no MySQL side effect. */
    public function computeRecords(RfidClickHouseClient $ch, string $refDate): array
    {
        $detailRows = $ch->select($this->detailSql($refDate));

        $counts = [];
        $records = [];
        foreach ($detailRows as $index => $row) {
            $classification = $this->classify($row['status'] ?? null, $row['target_waktu'] ?? null, $refDate);
            $noKecelakaan = $row['no_kecelakaan'] ?? null;
            $counts[$noKecelakaan] = ($counts[$noKecelakaan] ?? 0) + 1;

            $records[] = [
                'record_key' => $noKecelakaan !== null ? "{$noKecelakaan}#{$counts[$noKecelakaan]}" : "row#{$index}",
                'no_kecelakaan' => $noKecelakaan,
                'site' => OhsIntelligenceSiteNames::normalize((string) ($row['site'] ?? 'UNMAPPED')),
                'pic' => $row['pic'] ?? null,
                'company' => $row['company'] ?? null,
                'target_waktu' => $row['target_waktu'] ?? null,
                'status' => $row['status'] ?? null,
                'corrective_action' => $row['corrective_action'] ?? null,
                'classification' => $classification['classification'],
                'is_overdue' => $classification['is_overdue'],
                'is_action' => $classification['is_action'],
            ];
        }

        return $records;
    }

    /** Pure ClickHouse-to-rows fetch for the separate per-site aggregate query. */
    public function fetchAggregateRows(RfidClickHouseClient $ch, string $refDate): array
    {
        return $ch->select($this->aggregateSql($refDate));
    }

    /** @return array<string, array<string, int|float|null>> prefixed inc_* metric keys, from the separate aggregate query. */
    public function computeMetrics(array $aggregateRows): array
    {
        $totals = array_fill_keys(self::METRIC_KEYS, 0);
        $metricsBySite = [];
        foreach ($aggregateRows as $row) {
            $site = OhsIntelligenceSiteNames::normalize((string) ($row['site'] ?? 'UNMAPPED'));
            $metricsBySite[$site] = [];
            foreach (self::METRIC_KEYS as $key) {
                $value = (int) ($row[$key] ?? 0);
                $totals[$key] += $value;
                $metricsBySite[$site]["inc_{$key}"] = $value;
            }
        }

        $metricsBySite['ALL'] = [];
        foreach (self::METRIC_KEYS as $key) {
            $metricsBySite['ALL']["inc_{$key}"] = $totals[$key];
        }

        return $metricsBySite;
    }

    /** The public-facing record shape (already curated at computeRecords() time, no NIK). */
    public function toPublicRecord(array $r): array
    {
        return array_merge($r, ['deadline_date' => $r['target_waktu']]);
    }

    /** @return array{classification: string, is_overdue: bool, is_due: bool, is_future: bool, is_missing_target: bool, is_action: bool} */
    private function classify(?string $status, ?string $targetWaktu, string $refDate): array
    {
        $result = [
            'classification' => 'DQ, separate',
            'is_overdue' => false,
            'is_due' => false,
            'is_future' => false,
            'is_missing_target' => false,
            'is_action' => false,
        ];

        $normalized = $status !== null ? trim($status) : null;
        if ($normalized === null) {
            return $result;
        }

        if ($normalized === 'OPEN') {
            if ($targetWaktu === null) {
                $result['classification'] = 'OPEN / target missing DQ';
                $result['is_missing_target'] = true;
                $result['is_action'] = true;

                return $result;
            }

            $target = Carbon::parse($targetWaktu)->startOfDay();
            $ref = Carbon::parse($refDate)->startOfDay();

            if ($target->lt($ref)) {
                $result['classification'] = 'OPEN Overdue';
                $result['is_overdue'] = true;
                $result['is_action'] = true;
            } elseif ($target->lt($ref->copy()->addDays(3))) {
                $result['classification'] = 'OPEN Due <3 hari';
                $result['is_due'] = true;
                $result['is_action'] = true;
            } else {
                $result['classification'] = 'OPEN future';
                $result['is_future'] = true;
            }

            return $result;
        }

        // notifwa.md §10B.2/§10B.6: PENDING APPROVAL is an operational closure — overdue stays
        // false and it is never part of the action queue, even though the source leaves the
        // actual-improvement/verification timestamps null (Indra Nur Sidiq regression).
        if ($normalized === 'PENDING APPROVAL') {
            $result['classification'] = 'Closed — Pending Approval';

            return $result;
        }

        if ($normalized === 'CLOSED') {
            $result['classification'] = 'Closed';

            return $result;
        }

        if ($normalized === 'CLOSED OVERDUE') {
            $result['classification'] = 'Closed Overdue (historical late closure)';

            return $result;
        }

        if ($normalized === 'REJECT') {
            $result['classification'] = 'Reject — Verifikasi';

            return $result;
        }

        return $result;
    }

    private function write(int $snapshotId, array $records, array $aggregateRows): void
    {
        $now = now();

        DB::table('ohsic_records')->where('snapshot_id', $snapshotId)->where('domain', self::DOMAIN)->delete();
        DB::table('ohsic_metrics')->where('snapshot_id', $snapshotId)->where('domain', self::DOMAIN)->delete();

        $rows = array_map(function (array $r) use ($snapshotId, $now) {
            $public = $this->toPublicRecord($r);
            $wrapperKeys = ['record_key', 'site', 'pic', 'is_action', 'deadline_date'];

            return [
                'snapshot_id' => $snapshotId,
                'domain' => self::DOMAIN,
                'record_key' => $public['record_key'],
                'site' => $public['site'],
                'pic' => $public['pic'],
                'priority' => null,
                'is_action' => $public['is_action'],
                'deadline_date' => $public['deadline_date'],
                'payload' => json_encode(array_diff_key($public, array_flip(['deadline_date']))),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }, $records);

        foreach (array_chunk($rows, 200) as $chunk) {
            if ($chunk !== []) {
                DB::table('ohsic_records')->insert($chunk);
            }
        }

        $metricRows = [];
        foreach ($this->computeMetrics($aggregateRows) as $site => $metrics) {
            foreach ($metrics as $key => $value) {
                $metricRows[] = [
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

        DB::table('ohsic_metrics')->insert($metricRows);
    }

    private function aggregateSql(string $refDate): string
    {
        $ref = RfidClickHouseClient::quote($refDate);
        $scopeStart = RfidClickHouseClient::quote(self::SCOPE_START);

        // notifwa.md §10B.3/10B.4/10B.5: "Main KPI" is target-year scoped (Target_Waktu >=
        // 2026-01-01 OR NULL) across every column — that scope is what notifwa.md's own
        // baseline table and the detail record list (detailSql(), same SCOPE_START) both use.
        // An earlier fix here removed the scope filter entirely to stop undercounting true
        // all-year-old overdue items, which did surface them — but then the KPI headline
        // (411 OPEN / 284 overdue, all-year) no longer matched the detail-derived breakdown
        // (156 OPEN / 21 overdue, scoped), confusing readers (feedback 2026-12-10). Main
        // metrics are scoped again to match the detail list; the unscoped all-year totals
        // survive as separate backlog_* fields (notifwa.md: "419 OPEN, 284 OPEN Overdue").
        $scope = "(Target_Waktu>=toDateTime({$scopeStart}) OR Target_Waktu IS NULL)";

        return <<<SQL
            WITH i AS (
             SELECT No_Kecelakaan,any(site) AS site
             FROM obds.bep_vw_beinvestigasi_detail_incident GROUP BY No_Kecelakaan
            ), a AS (
             SELECT DISTINCT No_Kecelakaan,PIC_Perbaikan,Target_Waktu,Status_Perbaikan,
             Tindakan_Perbaikan___Pencegahan,Perusahaan_PIC_Perbaikan
             FROM obds.bep_vw_beinvestigasi_tindakan_perbaikan
            )
            SELECT ifNull(i.site,'UNMAPPED') AS site,
             countIf(Status_Perbaikan='OPEN' AND {$scope}) AS open_total,
             countIf(Status_Perbaikan='OPEN' AND Target_Waktu>=toDateTime({$scopeStart})
               AND toDate(Target_Waktu)<toDate({$ref})) AS open_overdue,
             countIf(Status_Perbaikan='OPEN' AND toDate(Target_Waktu)>=toDate({$ref})
               AND toDate(Target_Waktu)<addDays(toDate({$ref}),3)) AS open_due,
             countIf(Status_Perbaikan IN ('CLOSED','CLOSED OVERDUE','PENDING APPROVAL') AND {$scope}) AS closed_op,
             countIf(Status_Perbaikan='PENDING APPROVAL' AND {$scope}) AS pending_approval,
             countIf(Status_Perbaikan='REJECT' AND {$scope}) AS reject,
             countIf(Status_Perbaikan='CLOSED OVERDUE' AND {$scope}) AS closed_overdue,
             countIf(Status_Perbaikan='OPEN' AND Target_Waktu IS NULL) AS open_missing_target,
             countIf(Status_Perbaikan IS NULL AND {$scope}) AS unknown_status,
             countIf(Status_Perbaikan='OPEN') AS backlog_open_total,
             countIf(Status_Perbaikan='OPEN' AND toDate(Target_Waktu)<toDate({$ref})) AS backlog_open_overdue
            FROM a LEFT JOIN i ON a.No_Kecelakaan=i.No_Kecelakaan
            GROUP BY site ORDER BY site
            SQL;
    }

    private function detailSql(string $refDate): string
    {
        $ref = RfidClickHouseClient::quote($refDate);
        $scopeStart = RfidClickHouseClient::quote(self::SCOPE_START);
        $statusList = implode(',', array_map(fn ($s) => RfidClickHouseClient::quote($s), self::DETAIL_STATUSES));

        return <<<SQL
            WITH i AS (
             SELECT No_Kecelakaan,any(site) AS site
             FROM obds.bep_vw_beinvestigasi_detail_incident GROUP BY No_Kecelakaan
            ), a AS (
             SELECT DISTINCT No_Kecelakaan,PIC_Perbaikan,Target_Waktu,Status_Perbaikan,
             Tindakan_Perbaikan___Pencegahan,Perusahaan_PIC_Perbaikan
             FROM obds.bep_vw_beinvestigasi_tindakan_perbaikan
            )
            SELECT a.No_Kecelakaan AS no_kecelakaan, ifNull(i.site,'UNMAPPED') AS site,
             a.PIC_Perbaikan AS pic, a.Perusahaan_PIC_Perbaikan AS company,
             a.Target_Waktu AS target_waktu, a.Status_Perbaikan AS status,
             a.Tindakan_Perbaikan___Pencegahan AS corrective_action
            FROM a LEFT JOIN i ON a.No_Kecelakaan=i.No_Kecelakaan
            WHERE a.Status_Perbaikan IN ({$statusList})
              AND ((a.Target_Waktu>=toDateTime({$scopeStart})
                    AND toDate(a.Target_Waktu)<addDays(toDate({$ref}),3))
                   OR a.Target_Waktu IS NULL)
            ORDER BY a.Target_Waktu, a.No_Kecelakaan
            SQL;
    }
}
