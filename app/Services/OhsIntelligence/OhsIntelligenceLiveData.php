<?php

namespace App\Services\OhsIntelligence;

use App\Services\OhsIntelligence\Domain\BeArcBuilder;
use App\Services\OhsIntelligence\Domain\CoverageBuilder;
use App\Services\OhsIntelligence\Domain\DmsFatigueBuilder;
use App\Services\OhsIntelligence\Domain\IkkBuilder;
use App\Services\OhsIntelligence\Domain\IncidentRecBuilder;
use App\Services\OhsIntelligence\Domain\LineUpBuilder;
use App\Services\OhsIntelligence\Domain\ProjectTrackerBuilder;
use App\Services\OhsIntelligence\Domain\RecommendationBuilder;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Carbon\Carbon;

/**
 * Computes one domain's records + metrics straight from ClickHouse, with no MySQL
 * snapshot in between: every request sees whatever ClickHouse has right now, and a
 * ClickHouse-side failure surfaces directly in the response instead of only in a
 * separate table/log the caller has to go find.
 */
class OhsIntelligenceLiveData
{
    public const DOMAINS = ['line', 'ban', 'project', 'coverage', 'ikk', 'rec', 'inc', 'dms'];

    /** Oldest selectable date; RFID and SAP records start in December 2025. */
    public const EARLIEST_DATE = '2026-01-01';

    /** Sources that only hold the present status, so they ignore the selected date. */
    public const CURRENT_ONLY_DOMAINS = ['project', 'inc'];

    /**
     * @return array{records: list<array<string, mixed>>, metrics: array<string, array<string, mixed>>, population_count: int, gap_count: int}
     *
     * @throws \InvalidArgumentException if $domain is not one of self::DOMAINS, or the selected shift has not started
     * @throws OhsIntelligenceNoHistoryException if the source holds nothing for the selected past date
     */
    public function fetch(RfidClickHouseClient $ch, string $domain, ?Carbon $nowWita = null, ?string $date = null, ?int $shift = null): array
    {
        $time = $this->domainTimeContext($domain, $nowWita, $date, $shift);

        return match ($domain) {
            'line' => $this->fetchLine($ch, $time),
            'ban' => $this->fetchBan($ch, $time),
            'project' => $this->fetchProject($ch, $time),
            'coverage' => $this->fetchCoverage($ch, $time),
            'ikk' => $this->fetchIkk($ch, $time),
            'rec' => $this->fetchRec($ch, $time),
            'inc' => $this->fetchInc($ch, $time),
            'dms' => $this->fetchDms($ch, $time),
            default => throw new \InvalidArgumentException("Unknown OHS Intelligence domain: {$domain}"),
        };
    }

    /** timeContext(), except that domains without history always stay on the running shift. */
    public function domainTimeContext(string $domain, ?Carbon $nowWita = null, ?string $date = null, ?int $shift = null): array
    {
        return in_array($domain, self::CURRENT_ONLY_DOMAINS, true)
            ? $this->timeContext($nowWita)
            : $this->timeContext($nowWita, $date, $shift);
    }

    /**
     * Same time-slot derivation OhsIntelligenceSnapshotBuilder uses for the scheduled sync. With $date and $shift
     * it describes that (finished) shift instead of the running one.
     *
     * @throws \InvalidArgumentException if the selected shift has not started yet
     */
    public function timeContext(?Carbon $nowWita = null, ?string $date = null, ?int $shift = null): array
    {
        $slot = OhsIntelligenceClock::resolveSlot($nowWita);
        $isBackdate = false;
        if ($date !== null && $shift !== null) {
            $order = [$date, $shift] <=> [$slot['work_date'], $slot['shift']];
            if ($order > 0) {
                throw new \InvalidArgumentException('Shift yang dipilih belum berlangsung.');
            }
            if ($order < 0) {
                $isBackdate = true;
                // The last minute of the shift resolves to that shift with window "akhir".
                $lastMinute = Carbon::parse($date.' 00:00:00', 'Asia/Makassar')->addMinutes($shift === 1 ? 17 * 60 - 1 : 29 * 60 - 1);
                $slot = OhsIntelligenceClock::resolveSlot($lastMinute);
            }
        }
        $workDate = $slot['work_date'];
        $shift = $slot['shift'];
        $window = $slot['window'];
        $shiftStartLocal = $slot['shift_start_local'];
        $shiftEndLocal = $slot['shift_end_local'];

        $nowLocal = ($nowWita ?? Carbon::now('Asia/Makassar'))->copy()->timezone('Asia/Makassar');
        $cutoffLocal = $nowLocal->format('Y-m-d H:i:s');
        $dayStartLocal = $workDate.' 00:00:00';
        $dayEndLocal = Carbon::parse($workDate)->addDay()->format('Y-m-d').' 00:00:00';
        // Day/week-to-date domains stop at the end of a past day; Line Up keeps the real cutoff because it pairs
        // check-outs from after the shift.
        $dayCutoffLocal = $isBackdate ? min($cutoffLocal, $dayEndLocal) : $cutoffLocal;
        $weekStartLocal = Carbon::parse($workDate)->startOfWeek(Carbon::SUNDAY)->format('Y-m-d').' 00:00:00';

        $shiftEndForUtc = $nowLocal->lt(Carbon::parse($shiftEndLocal, 'Asia/Makassar')) ? $cutoffLocal : $shiftEndLocal;
        $shiftStartUtc = Carbon::parse($shiftStartLocal, 'Asia/Makassar')->timezone('UTC')->format('Y-m-d H:i:s');
        $shiftEndUtc = Carbon::parse($shiftEndForUtc, 'Asia/Makassar')->timezone('UTC')->format('Y-m-d H:i:s');

        return compact(
            'workDate', 'shift', 'window', 'shiftStartLocal', 'shiftEndLocal',
            'cutoffLocal', 'dayStartLocal', 'dayEndLocal', 'weekStartLocal', 'shiftStartUtc', 'shiftEndUtc',
            'isBackdate', 'dayCutoffLocal'
        );
    }

    private function requireHistory(array $t, bool $hasData, string $source): void
    {
        if ($t['isBackdate'] && ! $hasData) {
            $date = Carbon::parse($t['workDate'])->locale('id')->translatedFormat('j M Y');
            throw new OhsIntelligenceNoHistoryException("Data {$source} untuk {$date} tidak tersedia di sumber.");
        }
    }

    private function fetchLine(RfidClickHouseClient $ch, array $t): array
    {
        $builder = new LineUpBuilder();
        $results = $builder->computeResults($ch, $t['workDate'], $t['shift'], $t['shiftStartLocal'], $t['shiftEndLocal'], $t['cutoffLocal']);
        $this->requireHistory($t, in_array(true, array_column($results, 'present'), true), 'check-in RFID');

        return [
            'records' => array_map([$builder, 'toPublicRecord'], $results),
            'metrics' => $builder->computeMetrics($results),
            'population_count' => count($results),
            'gap_count' => count(array_filter($results, fn ($r) => in_array($r['status'], ['missing', 'mismatch', 'uncertain'], true))),
        ];
    }

    private function fetchBan(RfidClickHouseClient $ch, array $t): array
    {
        $builder = new BeArcBuilder();
        $this->requireHistory($t, ! $t['isBackdate'] || $builder->hasDailyData($ch, $t['workDate']), 'Potential Banned');
        $candidates = $builder->computeCandidates($ch, $t['workDate'], $t['weekStartLocal']);

        return [
            'records' => array_map([$builder, 'toPublicRecord'], $candidates),
            'metrics' => $builder->computeMetrics($candidates),
            'population_count' => count($candidates),
            'gap_count' => count($candidates),
        ];
    }

    private function fetchProject(RfidClickHouseClient $ch, array $t): array
    {
        $builder = new ProjectTrackerBuilder();
        $projects = $builder->computeProjects($ch, $t['workDate']);

        return [
            'records' => array_map([$builder, 'toPublicRecord'], $projects),
            'metrics' => $builder->computeMetrics($projects),
            'population_count' => count($projects),
            'gap_count' => count(array_filter($projects, fn ($p) => ! $p['closed'])),
        ];
    }

    private function fetchCoverage(RfidClickHouseClient $ch, array $t): array
    {
        $builder = new CoverageBuilder();
        $locations = $builder->computeLocations($ch, $t['weekStartLocal'], $t['dayCutoffLocal'], $t['dayStartLocal'], $t['dayEndLocal']);
        $this->requireHistory($t, array_sum(array_column($locations, 'sap_wtd')) > 0, 'SAP per lokasi');

        return [
            'records' => array_map([$builder, 'toPublicRecord'], $locations),
            'metrics' => $builder->computeMetrics($locations),
            'population_count' => count($locations),
            'gap_count' => count(array_filter($locations, fn ($l) => $l['wgap'] || $l['dgap'])),
        ];
    }

    private function fetchIkk(RfidClickHouseClient $ch, array $t): array
    {
        $builder = new IkkBuilder();
        $permits = $builder->computePermits($ch, $t['dayCutoffLocal'], $t['dayStartLocal']);
        $this->requireHistory($t, $permits !== [], 'IKK');

        return [
            'records' => array_map([$builder, 'toPublicRecord'], $permits),
            'metrics' => $builder->computeMetrics($permits),
            'population_count' => count($permits),
            'gap_count' => count(array_filter($permits, fn ($p) => ! $p['complete'])),
        ];
    }

    private function fetchRec(RfidClickHouseClient $ch, array $t): array
    {
        $builder = new RecommendationBuilder();
        $records = $builder->computeRecords($ch, $t['workDate'], $t['isBackdate']);

        return [
            'records' => array_map([$builder, 'toPublicRecord'], $records),
            'metrics' => $builder->computeMetrics($records),
            'population_count' => count($records),
            'gap_count' => count(array_filter($records, fn ($r) => $r['is_due'])),
        ];
    }

    private function fetchInc(RfidClickHouseClient $ch, array $t): array
    {
        $builder = new IncidentRecBuilder();
        $records = $builder->computeRecords($ch, $t['workDate']);
        $aggregateRows = $builder->fetchAggregateRows($ch, $t['workDate']);

        return [
            'records' => array_map([$builder, 'toPublicRecord'], $records),
            'metrics' => $builder->computeMetrics($aggregateRows),
            'population_count' => count($records),
            'gap_count' => count(array_filter($records, fn ($r) => $r['is_action'])),
        ];
    }

    private function fetchDms(RfidClickHouseClient $ch, array $t): array
    {
        $builder = new DmsFatigueBuilder();
        $records = $builder->computeRecords($ch, $t['shiftStartUtc'], $t['shiftEndUtc'], $t['shift']);

        return [
            'records' => array_map([$builder, 'toPublicRecord'], $records),
            'metrics' => $builder->computeMetrics($records),
            'population_count' => count($records),
            'gap_count' => count(array_filter($records, fn ($r) => ! $r['is_fallback'])),
        ];
    }
}
