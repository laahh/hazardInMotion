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
use Illuminate\Support\Facades\DB;
use Throwable;

class OhsIntelligenceSnapshotBuilder
{
    public function build(?string $workDate = null, ?int $shift = null, ?string $window = null): int
    {
        $slot = OhsIntelligenceClock::resolveSlot();
        $workDate ??= $slot['work_date'];
        $shift ??= $slot['shift'];
        $window ??= $slot['window'];
        $shiftStartLocal = $slot['shift_start_local'];
        $shiftEndLocal = $slot['shift_end_local'];

        $nowLocal = Carbon::now('Asia/Makassar');
        $cutoffLocal = $nowLocal->format('Y-m-d H:i:s');
        $dayStartLocal = $workDate.' 00:00:00';
        $dayEndLocal = Carbon::parse($workDate)->addDay()->format('Y-m-d').' 00:00:00';
        $weekStartLocal = Carbon::parse($workDate)->startOfWeek(Carbon::SUNDAY)->format('Y-m-d').' 00:00:00';

        $shiftEndForUtc = $nowLocal->lt(Carbon::parse($shiftEndLocal, 'Asia/Makassar')) ? $cutoffLocal : $shiftEndLocal;
        $shiftStartUtc = Carbon::parse($shiftStartLocal, 'Asia/Makassar')->timezone('UTC')->format('Y-m-d H:i:s');
        $shiftEndUtc = Carbon::parse($shiftEndForUtc, 'Asia/Makassar')->timezone('UTC')->format('Y-m-d H:i:s');

        $revision = 1 + (int) DB::table('ohsic_snapshots')
            ->where('work_date', $workDate)->where('shift', $shift)->where('window', $window)
            ->max('revision');

        $snapshotId = DB::table('ohsic_snapshots')->insertGetId([
            'work_date' => $workDate,
            'shift' => $shift,
            'window' => $window,
            'revision' => $revision,
            'scheduled_at' => now(),
            'rules_version' => 'baseline-v1',
            'status' => 'building',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $ch = new RfidClickHouseClient();

        $domains = [
            'line' => fn () => (new LineUpBuilder())->build($ch, $snapshotId, $workDate, $shift, $shiftStartLocal, $shiftEndLocal, $cutoffLocal),
            'ban' => fn () => (new BeArcBuilder())->build($ch, $snapshotId, $workDate, $weekStartLocal),
            'project' => fn () => (new ProjectTrackerBuilder())->build($ch, $snapshotId, $workDate),
            'coverage' => fn () => (new CoverageBuilder())->build($ch, $snapshotId, $weekStartLocal, $cutoffLocal, $dayStartLocal, $dayEndLocal),
            'ikk' => fn () => (new IkkBuilder())->build($ch, $snapshotId, $cutoffLocal, $dayStartLocal),
            'rec' => fn () => (new RecommendationBuilder())->build($ch, $snapshotId, $workDate),
            'inc' => fn () => (new IncidentRecBuilder())->build($ch, $snapshotId, $workDate),
            'dms' => fn () => (new DmsFatigueBuilder())->build($ch, $snapshotId, $shiftStartUtc, $shiftEndUtc, $shift),
        ];

        foreach ($domains as $domain => $callback) {
            try {
                $summary = $callback();
                DB::table('ohsic_domain_status')->insert([
                    'snapshot_id' => $snapshotId,
                    'domain' => $domain,
                    'status' => $summary['status'] ?? 'available',
                    'detail_complete' => true,
                    'population_count' => $summary['population_count'] ?? null,
                    'gap_count' => $summary['gap_count'] ?? null,
                    'note' => $summary['note'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } catch (Throwable $e) {
                report($e);
                DB::table('ohsic_domain_status')->insert([
                    'snapshot_id' => $snapshotId,
                    'domain' => $domain,
                    'status' => 'unavailable',
                    'detail_complete' => false,
                    'note' => $e->getMessage(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        DB::table('ohsic_snapshots')->where('id', $snapshotId)->update([
            'status' => 'complete',
            'captured_at' => now(),
            'updated_at' => now(),
        ]);

        return $snapshotId;
    }
}
