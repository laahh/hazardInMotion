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

    /**
     * @return array{records: list<array<string, mixed>>, metrics: array<string, array<string, mixed>>, population_count: int, gap_count: int}
     *
     * @throws \InvalidArgumentException if $domain is not one of self::DOMAINS
     */
    public function fetch(RfidClickHouseClient $ch, string $domain, ?Carbon $nowWita = null): array
    {
        $time = $this->timeContext($nowWita);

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

    /** Same time-slot derivation OhsIntelligenceSnapshotBuilder uses for the scheduled sync. */
    public function timeContext(?Carbon $nowWita = null): array
    {
        $slot = OhsIntelligenceClock::resolveSlot($nowWita);
        $workDate = $slot['work_date'];
        $shift = $slot['shift'];
        $window = $slot['window'];
        $shiftStartLocal = $slot['shift_start_local'];
        $shiftEndLocal = $slot['shift_end_local'];

        $nowLocal = ($nowWita ?? Carbon::now('Asia/Makassar'))->copy()->timezone('Asia/Makassar');
        $cutoffLocal = $nowLocal->format('Y-m-d H:i:s');
        $dayStartLocal = $workDate.' 00:00:00';
        $dayEndLocal = Carbon::parse($workDate)->addDay()->format('Y-m-d').' 00:00:00';
        $weekStartLocal = Carbon::parse($workDate)->startOfWeek(Carbon::SUNDAY)->format('Y-m-d').' 00:00:00';

        $shiftEndForUtc = $nowLocal->lt(Carbon::parse($shiftEndLocal, 'Asia/Makassar')) ? $cutoffLocal : $shiftEndLocal;
        $shiftStartUtc = Carbon::parse($shiftStartLocal, 'Asia/Makassar')->timezone('UTC')->format('Y-m-d H:i:s');
        $shiftEndUtc = Carbon::parse($shiftEndForUtc, 'Asia/Makassar')->timezone('UTC')->format('Y-m-d H:i:s');

        return compact(
            'workDate', 'shift', 'window', 'shiftStartLocal', 'shiftEndLocal',
            'cutoffLocal', 'dayStartLocal', 'dayEndLocal', 'weekStartLocal', 'shiftStartUtc', 'shiftEndUtc'
        );
    }

    private function fetchLine(RfidClickHouseClient $ch, array $t): array
    {
        $builder = new LineUpBuilder();
        $results = $builder->computeResults($ch, $t['workDate'], $t['shift'], $t['shiftStartLocal'], $t['shiftEndLocal'], $t['cutoffLocal']);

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
        $locations = $builder->computeLocations($ch, $t['weekStartLocal'], $t['cutoffLocal'], $t['dayStartLocal'], $t['dayEndLocal']);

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
        $permits = $builder->computePermits($ch, $t['cutoffLocal'], $t['dayStartLocal']);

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
        $records = $builder->computeRecords($ch, $t['workDate']);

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
