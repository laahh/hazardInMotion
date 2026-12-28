<?php

namespace App\Services\OhsIntelligence\Domain;

use App\Services\OhsIntelligence\OhsIntelligenceMasterPopulation;
use App\Services\OhsIntelligence\OhsIntelligenceSiteNames;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Illuminate\Support\Facades\DB;

class BeArcBuilder
{
    private const DOMAIN = 'ban';

    // monitoring.md §6.4: OBS/INS/HAZ evaluated daily; COACH/TBC/RT/PE evaluated weekly only.
    private const DAILY_METRICS = ['obs' => 'obs', 'ins' => 'ins', 'haz' => 'haz'];

    private const WEEKLY_METRICS = ['coach' => 'coach', 'tbc' => 'tbc', 'rt' => 'real_time', 'pe' => 'post_event'];

    // notifwa.md §6.2: HSPA/SDCER department excludes a SID from `repeat` only, never from
    // daily/weekly counts. Match by department text, not a hardcoded SID list — the source
    // spelling includes a known typo ("ASSSURANCE") alongside the correct "ASSURANCE".
    private const DEPT_EXCLUDED_PATTERN = '/HSPA|SDCER|HEALTH\s*&\s*SAFETY\s*PERFORMANCE\s*AS{2,3}URANCE/i';

    public function build(RfidClickHouseClient $ch, int $snapshotId, string $workDate, string $weekStart): array
    {
        $candidates = $this->computeCandidates($ch, $workDate, $weekStart);

        $this->write($snapshotId, $candidates);

        return [
            'status' => 'available',
            'population_count' => count($candidates),
            'gap_count' => count($candidates),
        ];
    }

    /** The source only keeps a few weeks; "no rows at all" must not be read as "nobody is a candidate". */
    public function hasDailyData(RfidClickHouseClient $ch, string $workDate): bool
    {
        $date = RfidClickHouseClient::quote($workDate);
        $rows = $ch->select("SELECT count() AS n FROM obds.ch_banned_layer_daily WHERE `tanggal kerja`=toDate({$date})");

        return (int) ($rows[0]['n'] ?? 0) > 0;
    }

    /** Pure ClickHouse-to-candidates computation, with no MySQL side effect. */
    public function computeCandidates(RfidClickHouseClient $ch, string $workDate, string $weekStart): array
    {
        $scope = $this->resolveScope();

        $dailyRows = $scope === [] ? [] : $ch->select($this->dailySql($scope, $workDate));
        $weeklyRows = $scope === [] ? [] : $ch->select($this->weeklySql($scope, $weekStart));

        $dailyBySid = collect($dailyRows)->keyBy('sid');
        $weeklyBySid = collect($weeklyRows)->keyBy('sid');

        $weeklyCandidateSids = $weeklyBySid->filter(fn ($r) => (int) ($r['is_banned'] ?? 0) === 1)->keys()->all();
        $repeatBySid = [];
        if ($weeklyCandidateSids !== []) {
            foreach ($ch->select($this->repeatSql($weeklyCandidateSids, $weekStart)) as $row) {
                $repeatBySid[$row['sid']] = (int) ($row['prior_weekly_bans'] ?? 0);
            }
        }

        $allSids = array_unique(array_merge($dailyBySid->keys()->all(), $weeklyBySid->keys()->all()));
        $candidates = [];
        foreach ($allSids as $sid) {
            $d = $dailyBySid[$sid] ?? null;
            $w = $weeklyBySid[$sid] ?? null;
            $isDailyCandidate = $d && (int) ($d['is_banned'] ?? 0) === 1;
            $isWeeklyCandidate = $w && (int) ($w['is_banned'] ?? 0) === 1;
            if (! $isDailyCandidate && ! $isWeeklyCandidate) {
                continue;
            }

            $gaps = [];
            foreach (self::DAILY_METRICS as $key => $col) {
                $gaps[$key] = $this->gap($d["{$col}_actual"] ?? null, $d["{$col}_target"] ?? null);
            }
            foreach (self::WEEKLY_METRICS as $key => $col) {
                $gaps[$key] = $this->gap($w["{$col}_actual"] ?? null, $w["{$col}_target"] ?? null);
            }

            $dept = (string) ($w['dept'] ?? $d['dept'] ?? '');
            $departmentExcluded = preg_match(self::DEPT_EXCLUDED_PATTERN, $dept) === 1;
            $repeatRaw = $isWeeklyCandidate && ($repeatBySid[$sid] ?? 0) > 0;

            $candidates[] = [
                'sid' => $sid,
                'nama' => $d['nama'] ?? $w['nama'] ?? null,
                'source_site' => $this->normalizeSite($d['source_site'] ?? $w['source_site'] ?? null),
                'department' => $dept !== '' ? $dept : null,
                'daily' => $isDailyCandidate,
                'weekly' => $isWeeklyCandidate,
                'repeat_raw' => $repeatRaw,
                'department_excluded' => $departmentExcluded,
                'repeat' => $repeatRaw && ! $departmentExcluded,
                'gaps' => $gaps,
            ];
        }

        return $candidates;
    }

    /** @return array<string, array<string, int|float|null>> */
    public function computeMetrics(array $candidates): array
    {
        return [
            'ALL' => [
                'bearc_weekly_count' => count(array_filter($candidates, fn ($c) => $c['weekly'])),
                'bearc_daily_count' => count(array_filter($candidates, fn ($c) => $c['daily'])),
                'bearc_repeat_count' => count(array_filter($candidates, fn ($c) => $c['repeat'])),
                'bearc_detail_count' => count($candidates),
            ],
        ];
    }

    /** The public-facing record shape — NIK is deliberately never included. */
    public function toPublicRecord(array $c): array
    {
        return [
            'sid' => $c['sid'],
            'nama' => $c['nama'],
            'source_site' => $c['source_site'],
            'department' => $c['department'],
            'daily' => $c['daily'],
            'weekly' => $c['weekly'],
            'repeat_raw' => $c['repeat_raw'],
            'department_excluded' => $c['department_excluded'],
            'repeat' => $c['repeat'],
            'gaps' => $c['gaps'],
            'record_key' => $c['sid'],
            'site' => $c['source_site'],
            'pic' => null,
            'is_action' => true,
            'deadline_date' => null,
        ];
    }

    private function gap(mixed $actual, mixed $target): ?int
    {
        if ($actual === null || $target === null) {
            return null;
        }

        return max((int) $target - (int) $actual, 0);
    }

    private function normalizeSite(?string $site): ?string
    {
        return $site !== null ? OhsIntelligenceSiteNames::normalize($site) : null;
    }

    // notifwa.md §6.1: candidate population = full 101-SID active master population,
    // intersected with the source view's is_banned=1 flag — not a department subset.
    private function resolveScope(): array
    {
        return array_column((new OhsIntelligenceMasterPopulation())->load(), 'sid');
    }

    private function write(int $snapshotId, array $candidates): void
    {
        $now = now();

        DB::table('ohsic_records')->where('snapshot_id', $snapshotId)->where('domain', self::DOMAIN)->delete();
        DB::table('ohsic_metrics')->where('snapshot_id', $snapshotId)->where('domain', self::DOMAIN)->delete();

        $records = array_map(function (array $c) use ($snapshotId, $now) {
            $public = $this->toPublicRecord($c);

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
        }, $candidates);

        foreach (array_chunk($records, 200) as $chunk) {
            if ($chunk !== []) {
                DB::table('ohsic_records')->insert($chunk);
            }
        }

        $rows = [];
        foreach ($this->computeMetrics($candidates) as $site => $metrics) {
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

    private function dailySql(array $sids, string $workDate): string
    {
        $sidList = implode(',', array_map(fn ($s) => RfidClickHouseClient::quote($s), $sids));
        $date = RfidClickHouseClient::quote($workDate);

        return <<<SQL
            SELECT `sid pelapor all karyawan` AS sid, `pelapor all karyawan` AS nama,
             `site dedicated pelapor all karyawan` AS source_site,
             `departement pelapor all karyawan` AS dept,
             `status banned` AS status_banned, is_banned,
             `n obs oak` AS obs_actual, `target obs oak` AS obs_target,
             `n ins` AS ins_actual, `target ins` AS ins_target,
             `n hzr` AS haz_actual, `target hzr` AS haz_target
            FROM obds.ch_banned_layer_daily
            WHERE `tanggal kerja`=toDate({$date}) AND `sid pelapor all karyawan` IN ({$sidList})
            SQL;
    }

    private function weeklySql(array $sids, string $weekStart): string
    {
        $sidList = implode(',', array_map(fn ($s) => RfidClickHouseClient::quote($s), $sids));
        $date = RfidClickHouseClient::quote($weekStart);

        return <<<SQL
            SELECT `sid pelapor all karyawan` AS sid, `pelapor all karyawan` AS nama,
             `site dedicated pelapor all karyawan` AS source_site,
             `departement pelapor all karyawan` AS dept,
             `status banned` AS status_banned, is_banned,
             `n obs oak` AS obs_actual, `target obs oak` AS obs_target,
             `n ins` AS ins_actual, `target ins` AS ins_target,
             `n hzr` AS haz_actual, `target hzr` AS haz_target,
             `n coach` AS coach_actual, `target coach` AS coach_target,
             `n tbc ok` AS tbc_actual, `target tbc` AS tbc_target,
             `n real time` AS real_time_actual, `target real time` AS real_time_target,
             `n post event` AS post_event_actual, `target post event` AS post_event_target
            FROM obds.ch_banned_layer_weekly
            WHERE `minggu mulai`=toDate({$date}) AND `sid pelapor all karyawan` IN ({$sidList})
            SQL;
    }

    private function repeatSql(array $sids, string $weekStart): string
    {
        $sidList = implode(',', array_map(fn ($s) => RfidClickHouseClient::quote($s), $sids));
        $date = RfidClickHouseClient::quote($weekStart);

        return <<<SQL
            SELECT sid,uniqExact(tanggal_kerja) AS prior_weekly_bans
            FROM app_mixer_besentry.sid_pengawas_weekly_banned_log
            WHERE tanggal_kerja >= subtractWeeks(toDate({$date}),4)
              AND tanggal_kerja < toDate({$date})
              AND automation_status='SUCCESS'
              AND sid IN ({$sidList})
            GROUP BY sid
            SQL;
    }
}
