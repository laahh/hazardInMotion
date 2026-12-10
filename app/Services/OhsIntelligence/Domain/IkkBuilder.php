<?php

namespace App\Services\OhsIntelligence\Domain;

use App\Services\OhsIntelligence\OhsIntelligenceSiteNames;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Illuminate\Support\Facades\DB;

class IkkBuilder
{
    private const DOMAIN = 'ikk';

    public function build(RfidClickHouseClient $ch, int $snapshotId, string $cutoffLocal, string $dayStartLocal): array
    {
        $permits = $this->computePermits($ch, $cutoffLocal, $dayStartLocal);

        $this->write($snapshotId, $permits);

        return [
            'status' => 'available',
            'population_count' => count($permits),
            'gap_count' => count(array_filter($permits, fn ($p) => ! $p['complete'])),
        ];
    }

    /** Pure ClickHouse-to-permits computation, with no MySQL side effect. */
    public function computePermits(RfidClickHouseClient $ch, string $cutoffLocal, string $dayStartLocal): array
    {
        $rows = $ch->select($this->sql($cutoffLocal, $dayStartLocal));

        return array_map(function (array $row) {
            $ipkCount = (int) ($row['ipk_count'] ?? 0);
            $ipkWithOkk = (int) ($row['ipk_with_okk'] ?? 0);
            $site = $row['ra_site_name'] ?? null;

            return [
                'permit_id' => $row['permit_id'],
                'permit_code' => $row['permit_code'] ?? null,
                'site' => $site !== null ? OhsIntelligenceSiteNames::normalize($site) : null,
                'job' => $row['job'] ?? null,
                'company' => $row['company'] ?? null,
                'detail_lokasi' => $row['detail_lokasi'] ?? null,
                'ipk_count' => $ipkCount,
                'running_count' => (int) ($row['running_count'] ?? 0),
                'ipk_with_okk' => $ipkWithOkk,
                'okk_count' => (int) ($row['okk_count'] ?? 0),
                'complete' => $ipkCount > 0 && $ipkWithOkk === $ipkCount,
            ];
        }, $rows);
    }

    /** @return array<string, array<string, int|float|null>> */
    public function computeMetrics(array $permits): array
    {
        $metricsBySite = [];
        $sites = array_unique(array_filter(array_column($permits, 'site')));
        foreach ([...$sites, 'ALL'] as $site) {
            $group = $site === 'ALL' ? $permits : array_values(array_filter($permits, fn ($p) => $p['site'] === $site));

            $beraktivitas = count($group);
            $allOkk = count(array_filter($group, fn ($p) => $p['complete']));

            $metricsBySite[$site] = [
                'ikk_beraktivitas' => $beraktivitas,
                'ikk_running' => count(array_filter($group, fn ($p) => $p['running_count'] > 0)),
                'ikk_semua_ipk_ada_okk' => $allOkk,
                'ikk_gap_verifikasi' => $beraktivitas - $allOkk,
                'ipk_total' => array_sum(array_column($group, 'ipk_count')),
                'ikk_record_availability_pct' => $beraktivitas > 0 ? round($allOkk / $beraktivitas * 100, 2) : null,
            ];
        }

        return $metricsBySite;
    }

    /** The public-facing record shape (IKK data has no sensitive/NIK-equivalent field). */
    public function toPublicRecord(array $p): array
    {
        return array_merge($p, [
            'record_key' => (string) $p['permit_id'],
            'site' => $p['site'],
            'pic' => null,
            'is_action' => ! $p['complete'],
            'deadline_date' => null,
        ]);
    }

    private function write(int $snapshotId, array $permits): void
    {
        $now = now();

        DB::table('ohsic_records')->where('snapshot_id', $snapshotId)->where('domain', self::DOMAIN)->delete();
        DB::table('ohsic_metrics')->where('snapshot_id', $snapshotId)->where('domain', self::DOMAIN)->delete();

        $records = array_map(function (array $p) use ($snapshotId, $now) {
            $public = $this->toPublicRecord($p);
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
        }, $permits);

        foreach (array_chunk($records, 200) as $chunk) {
            if ($chunk !== []) {
                DB::table('ohsic_records')->insert($chunk);
            }
        }

        $rows = [];
        foreach ($this->computeMetrics($permits) as $site => $metrics) {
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
        DB::table('ohsic_metrics')->insert($rows);
    }

    private function sql(string $cutoffLocal, string $dayStartLocal): string
    {
        $cutoff = RfidClickHouseClient::quote($cutoffLocal);
        $dayStart = RfidClickHouseClient::quote($dayStartLocal);

        return <<<SQL
            WITH p AS (
             SELECT DISTINCT permit_id,ipk_id,ra_site_name,permit_code,ipk_job_status,
                    supervisor_employee_name,ipk_start,ipk_end
             FROM beIKK.v_ipk_detail
             WHERE ipk_start < toDateTime({$cutoff},'UTC')
               AND (ipk_end >= toDateTime({$dayStart},'UTC')
                    OR ipk_start >= toDateTime({$dayStart},'UTC'))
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
            SELECT p.ra_site_name AS ra_site_name,p.permit_id AS permit_id,p.permit_code AS permit_code,any(i.job) AS job,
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
            GROUP BY p.ra_site_name,p.permit_id,p.permit_code
            SQL;
    }
}
