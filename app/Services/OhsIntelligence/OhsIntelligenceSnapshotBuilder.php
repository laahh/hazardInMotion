<?php

namespace App\Services\OhsIntelligence;

use App\Services\OhsIntelligence\Domain\LineUpBuilder;
use App\Services\SportEvaluation\RfidClickHouseClient;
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
            'line' => fn () => (new LineUpBuilder())->build($ch, $snapshotId, $workDate, $shift, $shiftStartLocal, $shiftEndLocal),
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
                    'note' => null,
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
