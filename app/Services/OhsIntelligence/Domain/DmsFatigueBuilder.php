<?php

namespace App\Services\OhsIntelligence\Domain;

use App\Services\OhsIntelligence\OhsIntelligenceSiteNames;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Illuminate\Support\Facades\DB;

class DmsFatigueBuilder
{
    private const DOMAIN = 'dms';

    public function build(RfidClickHouseClient $ch, int $snapshotId, string $startUtc, string $endUtc, int $shift, bool $isFallback = false): array
    {
        $records = $this->computeRecords($ch, $startUtc, $endUtc, $shift, $isFallback);

        $this->write($snapshotId, $records);

        return [
            'status' => 'available',
            'population_count' => count($records),
            'gap_count' => count(array_filter($records, fn ($r) => ! $r['is_fallback'])),
            'note' => $isFallback ? 'fallback_period: data shift saat ini belum mencakup window, menampilkan histori shift sebelumnya' : null,
        ];
    }

    /** Pure ClickHouse-to-records computation, with no MySQL side effect. */
    public function computeRecords(RfidClickHouseClient $ch, string $startUtc, string $endUtc, int $shift, bool $isFallback = false): array
    {
        $rows = $ch->select($this->sql($startUtc, $endUtc, $shift));

        $sidCounts = [];
        foreach ($rows as $row) {
            $sid = $row['driver_sid'] ?? null;
            if ($sid !== null) {
                $sidCounts[$sid] = ($sidCounts[$sid] ?? 0) + 1;
            }
        }

        return array_map(function (array $row) use ($isFallback, $sidCounts) {
            $sid = $row['driver_sid'] ?? null;
            $speed = $row['speed_gps'] ?? null;
            $site = $row['site'] ?? null;

            return [
                'alert_id' => $row['alert_id'],
                'site' => $site !== null ? OhsIntelligenceSiteNames::normalize($site) : null,
                'driver_sid' => $sid,
                'driver_name' => $row['driver_name'] ?? null,
                'vehicle_no' => $row['vehicle_no'] ?? null,
                'shift' => $row['shift'] ?? null,
                'event_time' => $row['event_time'] ?? null,
                'event_wita' => $row['event_wita'] ?? null,
                'alert_name' => $row['alert_name'] ?? null,
                'contractor' => $row['contractor'] ?? null,
                'speed_gps' => $speed,
                'is_moving' => $speed !== null ? ($speed > 0) : null,
                'is_repeat_driver' => $sid !== null && ($sidCounts[$sid] ?? 0) > 1,
                'is_fallback' => $isFallback,
            ];
        }, $rows);
    }

    /** @return array<string, array<string, int|float|null>> */
    public function computeMetrics(array $records): array
    {
        $metricsBySite = [];
        $sites = array_unique(array_filter(array_column($records, 'site')));
        foreach ([...$sites, 'ALL'] as $site) {
            $group = $site === 'ALL' ? $records : array_values(array_filter($records, fn ($r) => $r['site'] === $site));

            $sids = array_unique(array_filter(array_column($group, 'driver_sid')));
            $repeatDrivers = array_unique(array_column(array_filter($group, fn ($r) => $r['is_repeat_driver']), 'driver_sid'));

            $metricsBySite[$site] = [
                'dms_alert_count' => count($group),
                'dms_driver_count' => count($sids),
                'dms_moving_count' => count(array_filter($group, fn ($r) => $r['is_moving'] === true)),
                'dms_repeat_driver_count' => count($repeatDrivers),
            ];
        }

        return $metricsBySite;
    }

    /** The public-facing record shape (driver_sid is an employee SID, not a NIK). */
    public function toPublicRecord(array $r): array
    {
        return array_merge($r, [
            'record_key' => (string) $r['alert_id'],
            'site' => $r['site'],
            'pic' => null,
            'is_action' => ! $r['is_fallback'],
            'deadline_date' => null,
        ]);
    }

    private function write(int $snapshotId, array $records): void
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
                'payload' => json_encode(array_diff_key($public, array_flip($wrapperKeys))),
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
        foreach ($this->computeMetrics($records) as $site => $metrics) {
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

    private function sql(string $startUtc, string $endUtc, int $shift): string
    {
        $start = RfidClickHouseClient::quote($startUtc);
        $end = RfidClickHouseClient::quote($endUtc);

        return <<<SQL
            SELECT a.id AS alert_id,any(a.driver_sid) AS driver_sid,any(a.driver_name) AS driver_name,
                   any(a.vehicle_no) AS vehicle_no,any(a.shift) AS shift,
                   any(a.event_time) AS event_time,toTimeZone(any(a.event_time),'Asia/Makassar') AS event_wita,
                   any(a.speed_gps) AS speed_gps,any(m.name) AS alert_name,any(op.name) AS site,any(c.name) AS contractor
            FROM dms_consolidation.dms_alert a
            LEFT JOIN dms_consolidation.dms_alert_mapping m ON a.alert_name_mapping_id=m.id
            LEFT JOIN dms_consolidation.dms_mine_operation op ON a.mine_operation_id=op.id
            LEFT JOIN dms_consolidation.dms_contractor c ON a.contractor_id=c.id
            WHERE a.event_time>=toDateTime({$start},'UTC')
              AND a.event_time<toDateTime({$end},'UTC')
              AND a.l1_context_status=true
              AND m.name IN ('Menguap','Menutup Mata')
              AND a.shift={$shift}
            GROUP BY a.id
            ORDER BY event_wita
            SQL;
    }
}
