<?php

declare(strict_types=1);

namespace App\Http\Controllers\OASe;

use App\Http\Controllers\Controller;
use App\Models\OASe\OaseEvent;
use App\Models\OASe\OaseFinding;
use App\Models\User;
use App\Services\OASe\OaseLeaderboardMetrics;
use App\Services\OASe\OaseLeaderboardService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Leaderboard mingguan/bulanan/tahunan (PDF hlm. 12). "Tanpa aktivitas tidak
 * diranking": hanya assessor dengan minimal satu event pada periode ini yang
 * muncul.
 */
class OaseLeaderboardController extends Controller
{
    /** Target sementara (PDF hlm. 12): 2 event/minggu, prorata per periode. */
    private const WEEKLY_TARGET = 2;

    public function index(Request $request): View
    {
        $period = in_array($request->query('period'), ['week', 'month', 'year'], true)
            ? $request->query('period')
            : 'week';

        [$start, $end, $weeksInPeriod] = $this->range($period);

        $assessorIds = OaseEvent::query()
            ->whereBetween('planned_date', [$start, $end])
            ->whereNotNull('assessor_user_id')
            ->distinct()
            ->pluck('assessor_user_id');

        $service = new OaseLeaderboardService();
        $rows = [];

        foreach ($assessorIds as $assessorId) {
            $metrics = $this->buildMetrics((int) $assessorId, $start, $end, $weeksInPeriod);
            $result = $service->score($metrics);

            $rows[] = [
                'assessor' => User::find($assessorId)?->name ?? "User #{$assessorId}",
                'metrics' => $metrics,
                'result' => $result,
            ];
        }

        usort($rows, fn ($a, $b) => $b['result']->score <=> $a['result']->score);

        return view('oase.leaderboard.index', [
            'period' => $period,
            'rows' => $rows,
        ]);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: float} */
    private function range(string $period): array
    {
        $now = CarbonImmutable::now();

        return match ($period) {
            'month' => [$now->startOfMonth(), $now->endOfMonth(), $now->daysInMonth / 7],
            'year' => [$now->startOfYear(), $now->endOfYear(), 52.0],
            default => [$now->startOfWeek(), $now->endOfWeek(), 1.0],
        };
    }

    private function buildMetrics(int $assessorId, CarbonImmutable $start, CarbonImmutable $end, float $weeksInPeriod): OaseLeaderboardMetrics
    {
        $events = OaseEvent::query()
            ->where('assessor_user_id', $assessorId)
            ->whereBetween('planned_date', [$start, $end])
            ->with('findings')
            ->get();

        $executed = $events->whereNotNull('actual_date');
        $onSchedule = $executed->filter(fn (OaseEvent $e) => $e->actual_date->lte($e->planned_date));

        $criticalEvents = $events->filter(fn (OaseEvent $e) => $e->findings->contains('critical_flag', true));
        $criticalFullStop = $criticalEvents->filter(fn (OaseEvent $e) => $e->stop_operation === 'Ya');

        $findings = OaseFinding::query()
            ->whereIn('event_id', $events->pluck('id'))
            ->whereBetween('created_date', [$start, $end])
            ->withCount('beatsReports')
            ->get();

        $closed = $findings->where('status', 'closed')->whereNotNull('closed_date');
        $closedOnTime = $closed->filter(fn (OaseFinding $f) => $f->due_date === null || $f->closed_date->lte($f->due_date));

        return new OaseLeaderboardMetrics(
            completionActual: $executed->count(),
            completionPlan: $events->count(),
            onScheduleActual: $onSchedule->count(),
            onScheduleWithSchedule: $executed->count(),
            frequencyActual: $executed->count(),
            frequencyTarget: (int) round(self::WEEKLY_TARGET * $weeksInPeriod),
            closedOnTime: $closedOnTime->count(),
            closedValidTotal: $closed->count(),
            criticalWithFullStop: $criticalFullStop->count(),
            criticalEventTotal: $criticalEvents->count(),
            findingWithBeats: $findings->filter(fn ($f) => $f->beats_reports_count > 0)->count(),
            findingTotal: $findings->count(),
        );
    }
}
