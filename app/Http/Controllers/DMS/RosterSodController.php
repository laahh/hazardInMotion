<?php

declare(strict_types=1);

namespace App\Http\Controllers\DMS;

use App\Http\Controllers\Controller;
use App\Services\Dms\Roster\DmsRosterSodMonitor;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * /dms/roster-sod — Monitoring Daily Roster SOD: kalender bulanan kesesuaian
 * roster Tim Safety dan coverage SAP di lokasi penugasannya.
 */
final class RosterSodController extends Controller
{
    public function index(Request $request, DmsRosterSodMonitor $monitor): View
    {
        $teksBulan = (string) $request->query('bulan', '');
        $bulan = preg_match('/^\d{4}-\d{2}$/', $teksBulan) === 1
            ? CarbonImmutable::createFromFormat('!Y-m', $teksBulan)
            : CarbonImmutable::today()->startOfMonth();
        $site = mb_substr(trim((string) $request->query('site', '')), 0, 60);
        $sid = strtoupper(mb_substr(trim((string) $request->query('sid', '')), 0, 20));

        $data = $monitor->bulan($bulan, $site);
        $orang = null;
        if ($data !== null && $sid !== '') {
            $orang = collect($data['personil'])->firstWhere('sid', $sid);
        }

        return view('dms.roster-sod.index', [
            'bulan' => $bulan,
            'site' => $site,
            'sid' => $orang === null ? '' : $sid,
            'orang' => $orang,
            'data' => $data,
            'sites' => $monitor->daftarSite() ?? [],
            'galat' => $monitor->galatTerakhir(),
        ]);
    }
}
