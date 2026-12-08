<?php

declare(strict_types=1);

namespace App\Http\Controllers\OASe;

use App\Http\Controllers\Controller;
use App\Models\OASe\OaseEvent;
use App\Models\OASe\OaseFinding;
use App\Models\OASe\OaseSite;
use App\Services\OASe\OaseAccessScope;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Overview & hierarchical decision intelligence (PDF hlm. 11): plan vs
 * actual per minggu, risk exposure, CAPA per site, distribusi klasifikasi.
 *
 * Struktur panel mengikuti layout prototype Phase 1 (Mini_CA_OASe_Ready
 * Push.html -> function overview()): metrics, plan-vs-actual, execution
 * compliance, execution per site, risk exposure, risk breakdown per site,
 * priority attention per event, priority findings, dan distribusi
 * klasifikasi (criteria/criteria_detail/analysis) - semua dihitung dari
 * data asli (oase_events/oase_findings), bukan data dummy prototype.
 */
class OaseDashboardController extends Controller
{
    private const WEEKS_SHOWN = 6;

    private const RISK_KEYS = ['Red', 'Yellow', 'Blue', 'Green', 'Other'];

    private const STATUS_KEYS = ['Open', 'Overdue', 'Closed', 'Closed OD'];

    public function index(Request $request): View
    {
        $scope = new OaseAccessScope($request->user());
        $siteFilter = $request->get('site');

        $events = OaseEvent::query()
            ->when($scope->allowedSites(), fn ($q, $sites) => $q->whereIn('site', $sites))
            ->when($scope->restrictedToOwnEvents(), fn ($q) => $q->where('assessor_user_id', $request->user()->getKey()))
            ->when($siteFilter, fn ($q) => $q->where('site', $siteFilter))
            ->get();

        $findings = OaseFinding::query()
            ->with('event')
            ->when($scope->allowedSites(), fn ($q, $sites) => $q->whereIn('site', $sites))
            ->when($scope->restrictedToOwnEvents(), fn ($q) => $q->whereHas(
                'event',
                fn ($eq) => $eq->where('assessor_user_id', $request->user()->getKey())
            ))
            ->when($siteFilter, fn ($q) => $q->where('site', $siteFilter))
            ->get();

        $currentWeek = (int) now()->format('W');
        $weeks = [];
        for ($i = self::WEEKS_SHOWN - 1; $i >= 0; $i--) {
            $weeks[] = $currentWeek - $i;
        }

        $planVsActual = collect($weeks)->map(fn ($week) => [
            'week' => $week,
            'plan' => $events->where('plan_week', $week)->count(),
            'actual' => $events->where('actual_week', $week)->count(),
        ]);

        $doneEvents = $events->filter(fn (OaseEvent $e) => $e->actual_date !== null || $e->status === 'done');
        $onScheduleEvents = $doneEvents->filter(fn (OaseEvent $e) => $e->actual_week !== null && $e->actual_week === $e->plan_week);
        $offScheduleEvents = $doneEvents->filter(fn (OaseEvent $e) => $e->actual_week === null || $e->actual_week !== $e->plan_week);
        $pendingEvents = $events->count() - $doneEvents->count();

        $metrics = [
            'total_plan' => $events->count(),
            'executed' => $doneEvents->count(),
            'execution_rate' => $this->pct($doneEvents->count(), $events->count()),
            'on_schedule' => $onScheduleEvents->count(),
            'on_schedule_pct' => $this->pct($onScheduleEvents->count(), $doneEvents->count()),
            'off_schedule' => $offScheduleEvents->count(),
            'open_findings' => $findings->filter(fn (OaseFinding $f) => $f->status !== 'closed')->count(),
            'open_findings_critical' => $findings->filter(fn (OaseFinding $f) => $f->status !== 'closed' && $f->critical_flag)->count(),
        ];

        $executionCompliance = [
            'on_schedule' => $this->pct($onScheduleEvents->count(), $events->count()),
            'off_schedule' => $this->pct($offScheduleEvents->count(), $events->count()),
            'pending' => $this->pct($pendingEvents, $events->count()),
        ];

        $executionBySite = $events->groupBy(fn (OaseEvent $e) => $e->site ?: 'Unassigned')
            ->map(function (Collection $group) {
                $done = $group->filter(fn (OaseEvent $e) => $e->actual_date !== null || $e->status === 'done')->count();

                return [
                    'done' => $done,
                    'total' => $group->count(),
                    'pct' => $this->pct($done, $group->count()),
                ];
            })
            ->sortByDesc('total');

        $riskExposure = $findings->groupBy(fn (OaseFinding $f) => $this->normalizeRisk($f->risk))->map->count();

        $riskBreakdownPerSite = $findings->groupBy(fn (OaseFinding $f) => $f->site ?: 'Unassigned')
            ->map(fn (Collection $group) => $this->buildRiskStatusRow($group))
            ->sortByDesc('total');

        $riskBreakdownTotal = $this->buildRiskStatusRow($findings);

        $priorityAttentionThemes = $events->map(function (OaseEvent $event) use ($findings) {
            $eventFindings = $findings->where('event_id', $event->id);
            $critical = $eventFindings->filter(fn (OaseFinding $f) => $f->critical_flag);
            $priority = $eventFindings->filter(fn (OaseFinding $f) => $f->status !== 'closed'
                && ($f->critical_flag || $this->normalizeRisk($f->risk) === 'Red' || $f->isOverdue()));
            $stop = strtolower((string) $event->stop_operation);

            return [
                'event' => $event,
                'full_stop' => $stop === 'ya',
                'partial_stop' => str_contains($stop, 'parsial') || str_contains($stop, 'partial'),
                'priority_count' => $priority->count(),
                'critical_count' => $critical->count(),
            ];
        })->filter(fn ($row) => $row['full_stop'] || $row['partial_stop'] || $row['critical_count'] || $row['priority_count'])
            ->sortByDesc(fn ($row) => (int) $row['full_stop'] * 1000 + (int) $row['partial_stop'] * 100 + $row['priority_count'])
            ->values();

        $priorityFindings = $findings->filter(fn (OaseFinding $f) => $f->critical_flag
            || ($f->status !== 'closed' && ($this->normalizeRisk($f->risk) === 'Red' || $f->isOverdue())))
            ->sortByDesc(fn (OaseFinding $f) => (int) $f->critical_flag)
            ->values();

        $classificationDistribution = [
            'criteria' => $this->distribution($findings, 'criteria', 'Kriteria Temuan'),
            'criteria_detail' => $this->distribution($findings, 'criteria_detail', 'Detail Kriteria Temuan'),
            'analysis' => $this->distribution($findings, 'analysis', 'Analisa Temuan'),
        ];

        return view('oase.dashboard.index', [
            'sites' => OaseSite::query()->where('is_active', true)->orderBy('name')->get(),
            'siteFilter' => $siteFilter,
            'metrics' => $metrics,
            'planVsActual' => $planVsActual,
            'executionCompliance' => $executionCompliance,
            'executionBySite' => $executionBySite,
            'riskExposure' => $riskExposure,
            'riskBreakdownPerSite' => $riskBreakdownPerSite,
            'riskBreakdownTotal' => $riskBreakdownTotal,
            'priorityAttentionThemes' => $priorityAttentionThemes,
            'priorityFindings' => $priorityFindings,
            'classificationDistribution' => $classificationDistribution,
            'totalEvents' => $events->count(),
            'totalFindings' => $findings->count(),
            'criticalOpen' => $findings->where('critical_flag', true)->where('status', '!=', 'closed')->count(),
        ]);
    }

    private function pct(int $a, int $b): int
    {
        return $b > 0 ? (int) round($a / $b * 100) : 0;
    }

    private function normalizeRisk(?string $risk): string
    {
        return in_array($risk, self::RISK_KEYS, true) ? $risk : 'Other';
    }

    /** Status mutually exclusive: Open / Overdue / Closed / Closed OD (prototype: ovStatus). */
    private function findingStatusBucket(OaseFinding $finding): string
    {
        if ($finding->status === 'closed') {
            return $finding->isOverdue() ? 'Closed OD' : 'Closed';
        }

        return $finding->isOverdue() ? 'Overdue' : 'Open';
    }

    /** @param Collection<int, OaseFinding> $findings */
    private function buildRiskStatusRow(Collection $findings): array
    {
        $row = ['total' => $findings->count()];

        foreach (self::RISK_KEYS as $risk) {
            $row['risk'][$risk] = $findings->filter(fn (OaseFinding $f) => $this->normalizeRisk($f->risk) === $risk)->count();
        }

        foreach (self::STATUS_KEYS as $status) {
            $row['status'][$status] = $findings->filter(fn (OaseFinding $f) => $this->findingStatusBucket($f) === $status)->count();
        }

        $closedDone = $row['status']['Closed'] + $row['status']['Closed OD'];
        $row['completion_pct'] = $this->pct($closedDone, $findings->count());

        return $row;
    }

    /** @param Collection<int, OaseFinding> $findings */
    private function distribution(Collection $findings, string $field, string $title): array
    {
        $total = $findings->count();

        $rows = $findings->groupBy(fn (OaseFinding $f) => $f->{$field} ?: 'Unclassified')
            ->map(fn (Collection $group, string $value) => [
                'value' => $value,
                'count' => $group->count(),
                'pct' => $this->pct($group->count(), $total),
            ])
            ->sortByDesc('count')
            ->values()
            ->all();

        return ['title' => $title, 'rows' => $rows];
    }
}
