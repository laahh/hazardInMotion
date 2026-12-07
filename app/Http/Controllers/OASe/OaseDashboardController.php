<?php

declare(strict_types=1);

namespace App\Http\Controllers\OASe;

use App\Http\Controllers\Controller;
use App\Models\OASe\OaseEvent;
use App\Models\OASe\OaseFinding;
use App\Services\OASe\OaseAccessScope;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Overview & hierarchical decision intelligence (PDF hlm. 11): plan vs
 * actual per minggu, risk exposure, CAPA per site, distribusi klasifikasi.
 */
class OaseDashboardController extends Controller
{
    private const WEEKS_SHOWN = 6;

    public function index(Request $request): View
    {
        $scope = new OaseAccessScope($request->user());

        $events = OaseEvent::query()
            ->when($scope->allowedSites(), fn ($q, $sites) => $q->whereIn('site', $sites))
            ->when($scope->restrictedToOwnEvents(), fn ($q) => $q->where('assessor_user_id', $request->user()->getKey()))
            ->get();

        $findings = OaseFinding::query()
            ->when($scope->allowedSites(), fn ($q, $sites) => $q->whereIn('site', $sites))
            ->when($scope->restrictedToOwnEvents(), fn ($q) => $q->whereHas(
                'event',
                fn ($eq) => $eq->where('assessor_user_id', $request->user()->getKey())
            ))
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

        $riskExposure = $findings->groupBy('risk')->map->count();

        $capaPerSite = $findings->groupBy('site')->map(fn ($group) => [
            'open' => $group->where('status', 'open')->count(),
            'in_progress' => $group->where('status', 'in_progress')->count(),
            'closed' => $group->where('status', 'closed')->count(),
        ]);

        $classificationDistribution = $findings->groupBy('criteria')->map->count();

        return view('oase.dashboard.index', [
            'planVsActual' => $planVsActual,
            'riskExposure' => $riskExposure,
            'capaPerSite' => $capaPerSite,
            'classificationDistribution' => $classificationDistribution,
            'totalEvents' => $events->count(),
            'totalFindings' => $findings->count(),
            'criticalOpen' => $findings->where('critical_flag', true)->where('status', '!=', 'closed')->count(),
        ]);
    }
}
