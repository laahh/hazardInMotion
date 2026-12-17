<?php

namespace App\Services\OhsIntelligence\Domain;

use App\Services\OhsIntelligence\OhsIntelligenceSiteNames;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Illuminate\Support\Facades\DB;

class CoverageBuilder
{
    private const DOMAIN = 'coverage';

    /** Site di lokasi_histori yang tidak ditampilkan di Coverage Area (huruf besar). */
    private const HIDDEN_SITES = ['JAKARTA'];

    public function build(
        RfidClickHouseClient $ch,
        int $snapshotId,
        string $weekStartLocal,
        string $cutoffLocal,
        string $dayStartLocal,
        string $dayEndLocal
    ): array {
        $locations = $this->computeLocations($ch, $weekStartLocal, $cutoffLocal, $dayStartLocal, $dayEndLocal);

        $this->write($snapshotId, $locations);

        return [
            'status' => 'available',
            'population_count' => count($locations),
            'gap_count' => count(array_filter($locations, fn ($l) => $l['wgap'] || $l['dgap'])),
        ];
    }

    /** Pure ClickHouse-to-locations computation, with no MySQL side effect. */
    public function computeLocations(
        RfidClickHouseClient $ch,
        string $weekStartLocal,
        string $cutoffLocal,
        string $dayStartLocal,
        string $dayEndLocal
    ): array {
        $rows = $ch->select($this->sql($weekStartLocal, $cutoffLocal, $dayStartLocal, $dayEndLocal));

        return array_map(function (array $row) {
            $sapWtd = (int) ($row['sap_wtd'] ?? 0);
            $sapDaily = (int) ($row['sap_daily'] ?? 0);
            $critical = (int) ($row['critical'] ?? 0) === 1;
            $site = $row['site'] ?? null;

            return [
                'detail_id' => $row['detail_id'],
                'site' => $site !== null ? OhsIntelligenceSiteNames::normalize($site) : null,
                'detail' => $row['detail'] ?? null,
                'critical' => $critical,
                'pic' => $row['pic'] ?? null,
                'sap_wtd' => $sapWtd,
                'sap_daily' => $sapDaily,
                'last_sap' => $row['last_sap'] ?? null,
                'wgap' => $sapWtd === 0,
                'dgap' => $sapDaily === 0,
            ];
        }, $rows);
    }

    /** @return array<string, array<string, int|float|null>> */
    public function computeMetrics(array $locations): array
    {
        $metricsBySite = [];
        $sites = array_unique(array_filter(array_column($locations, 'site')));
        foreach ([...$sites, 'ALL'] as $site) {
            $group = $site === 'ALL' ? $locations : array_values(array_filter($locations, fn ($l) => $l['site'] === $site));

            $criticalTotal = count(array_filter($group, fn ($l) => $l['critical']));
            $criticalCoveredWtd = count(array_filter($group, fn ($l) => $l['critical'] && $l['sap_wtd'] > 0));
            $noncriticalTotal = count(array_filter($group, fn ($l) => ! $l['critical']));
            $noncriticalCoveredWtd = count(array_filter($group, fn ($l) => ! $l['critical'] && $l['sap_wtd'] > 0));
            $criticalCoveredDaily = count(array_filter($group, fn ($l) => $l['critical'] && $l['sap_daily'] > 0));
            $noncriticalCoveredDaily = count(array_filter($group, fn ($l) => ! $l['critical'] && $l['sap_daily'] > 0));
            $totalLocations = $criticalTotal + $noncriticalTotal;
            $overallWtd = $criticalCoveredWtd + $noncriticalCoveredWtd;
            $overallDaily = $criticalCoveredDaily + $noncriticalCoveredDaily;

            $metricsBySite[$site] = [
                'coverage_critical_total' => $criticalTotal,
                'coverage_critical_covered_wtd' => $criticalCoveredWtd,
                'coverage_gap_critical_wtd' => $criticalTotal - $criticalCoveredWtd,
                'coverage_noncritical_total' => $noncriticalTotal,
                'coverage_noncritical_covered_wtd' => $noncriticalCoveredWtd,
                'coverage_gap_noncritical_wtd' => $noncriticalTotal - $noncriticalCoveredWtd,
                'coverage_critical_covered_daily' => $criticalCoveredDaily,
                'coverage_gap_critical_daily' => $criticalTotal - $criticalCoveredDaily,
                'coverage_noncritical_covered_daily' => $noncriticalCoveredDaily,
                'coverage_gap_noncritical_daily' => $noncriticalTotal - $noncriticalCoveredDaily,
                'coverage_critical_wtd_pct' => $criticalTotal > 0 ? round($criticalCoveredWtd / $criticalTotal * 100, 2) : null,
                'coverage_noncritical_wtd_pct' => $noncriticalTotal > 0 ? round($noncriticalCoveredWtd / $noncriticalTotal * 100, 2) : null,
                'coverage_critical_daily_pct' => $criticalTotal > 0 ? round($criticalCoveredDaily / $criticalTotal * 100, 2) : null,
                'coverage_noncritical_daily_pct' => $noncriticalTotal > 0 ? round($noncriticalCoveredDaily / $noncriticalTotal * 100, 2) : null,
                'coverage_total_locations' => $totalLocations,
                'coverage_overall_wtd' => $overallWtd,
                'coverage_overall_daily' => $overallDaily,
                'coverage_overall_wtd_pct' => $totalLocations > 0 ? round($overallWtd / $totalLocations * 100, 2) : null,
                'coverage_overall_daily_pct' => $totalLocations > 0 ? round($overallDaily / $totalLocations * 100, 2) : null,
            ];
        }

        return $metricsBySite;
    }

    /** The public-facing record shape (coverage data has no sensitive/NIK-equivalent field). */
    public function toPublicRecord(array $l): array
    {
        return array_merge($l, [
            'record_key' => (string) $l['detail_id'],
            'site' => $l['site'],
            'pic' => $l['pic'],
            'is_action' => $l['wgap'] || $l['dgap'],
            'deadline_date' => null,
        ]);
    }

    private function write(int $snapshotId, array $locations): void
    {
        $now = now();

        DB::table('ohsic_records')->where('snapshot_id', $snapshotId)->where('domain', self::DOMAIN)->delete();
        DB::table('ohsic_metrics')->where('snapshot_id', $snapshotId)->where('domain', self::DOMAIN)->delete();

        $records = array_map(function (array $l) use ($snapshotId, $now) {
            $public = $this->toPublicRecord($l);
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
        }, $locations);

        foreach (array_chunk($records, 200) as $chunk) {
            if ($chunk !== []) {
                DB::table('ohsic_records')->insert($chunk);
            }
        }

        $rows = [];
        foreach ($this->computeMetrics($locations) as $site => $metrics) {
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

    private function sql(string $weekStartLocal, string $cutoffLocal, string $dayStartLocal, string $dayEndLocal): string
    {
        $weekStart = RfidClickHouseClient::quote($weekStartLocal);
        $cutoff = RfidClickHouseClient::quote($cutoffLocal);
        $dayStart = RfidClickHouseClient::quote($dayStartLocal);
        $dayEnd = RfidClickHouseClient::quote($dayEndLocal);
        $hiddenSites = implode(',', array_map(
            fn (string $site) => RfidClickHouseClient::quote($site),
            self::HIDDEN_SITES
        ));

        return <<<SQL
            WITH hist AS (
             -- Lokasi aktif diambil dari snapshot harian obds.lokasi_histori terakhir
             -- (<= tanggal cutoff), bukan Status_Detail_Lokasi di ALL_SITE yang sering basi.
             SELECT `Id Detil Lokasi` AS detail_id,
               any(Site) AS site, any(`Detil Lokasi`) AS detail
             FROM obds.lokasi_histori
             WHERE Date = (SELECT max(Date) FROM obds.lokasi_histori WHERE Date <= toDate({$cutoff}))
               AND status_detil_lokasi = '1'
               AND `Id Detil Lokasi` > 0
               AND upperUTF8(trimBoth(ifNull(Site, ''))) NOT IN ({$hiddenSites})
             GROUP BY detail_id
            ), master AS (
             -- ALL_SITE hanya dipakai untuk atribut yang tidak ada di lokasi_histori.
             SELECT toInt64OrNull(toString(Id_Detil_Lokasi)) AS detail_id,
               max(toUInt8(notEmpty(ifNull(Area_Kritis,'')))) AS critical,
               any(PIC_Detail_Lokasi) AS pic
             FROM obds.ALL_SITE
             WHERE toInt64OrNull(toString(Id_Detil_Lokasi))>0
             GROUP BY detail_id
            ), loc AS (
             SELECT hist.detail_id AS detail_id, hist.site AS site, hist.detail AS detail,
               ifNull(master.critical, 0) AS critical, master.pic AS pic
             FROM hist LEFT JOIN master ON master.detail_id = hist.detail_id
            ), sap AS (
             SELECT toInt64OrNull(toString(`id detail lokasi`)) AS detail_id,
               count() AS n_wtd, max(`date time`) AS last_sap,
               countIf(`date time` >= toDateTime({$dayStart},'UTC')
                   AND `date time` < toDateTime({$dayEnd},'UTC')) AS n_daily
             FROM obds.ch_rfid_sap_cuti_all_site
             WHERE `date time` >= toDateTime({$weekStart},'UTC')
               AND `date time` < toDateTime({$cutoff},'UTC')
               AND `date submit` < toDateTime({$cutoff},'UTC')
               AND jenis_data IN ('OBSERVASI','OBSERVASI AREA KRITIS','HAZARD','INSPEKSI','COACHING')
               AND notEmpty(ifNull(kode_sid_pelapor,''))
               AND toInt64OrNull(toString(`id detail lokasi`))>0
             GROUP BY detail_id
            )
            SELECT loc.*,ifNull(sap.n_wtd,0) AS sap_wtd,
                   ifNull(sap.n_daily,0) AS sap_daily,sap.last_sap AS last_sap
            FROM loc LEFT JOIN sap USING (detail_id)
            SETTINGS join_use_nulls=1
            SQL;
    }
}
