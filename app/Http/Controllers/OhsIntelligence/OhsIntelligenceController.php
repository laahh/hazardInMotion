<?php

namespace App\Http\Controllers\OhsIntelligence;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OhsIntelligenceController extends Controller
{
    private const DOMAINS = ['line', 'ban', 'project', 'coverage', 'ikk', 'rec', 'inc', 'dms'];

    public function index(): View
    {
        return view('ohs-intelligence.index');
    }

    public function domainData(Request $request, string $domain): JsonResponse
    {
        if (! in_array($domain, self::DOMAINS, true)) {
            return response()->json(['message' => 'Unknown domain.'], 404);
        }

        $snapshot = $this->resolveSnapshot($request);

        if (! $snapshot) {
            return response()->json(['snapshot' => null, 'metrics' => [], 'records' => []]);
        }

        $status = DB::table('ohsic_domain_status')
            ->where('snapshot_id', $snapshot->id)->where('domain', $domain)->first();

        $metricRows = DB::table('ohsic_metrics')
            ->where('snapshot_id', $snapshot->id)->where('domain', $domain)->get();

        $metrics = [];
        foreach ($metricRows as $row) {
            $metrics[$row->site][$row->metric_key] = $row->value;
        }

        $records = DB::table('ohsic_records')
            ->where('snapshot_id', $snapshot->id)->where('domain', $domain)
            ->orderBy('record_key')
            ->get()
            ->map(function ($row) {
                $payload = json_decode($row->payload, true) ?? [];

                return array_merge($payload, [
                    'record_key' => $row->record_key,
                    'site' => $row->site,
                    'pic' => $row->pic,
                    'is_action' => (bool) $row->is_action,
                    'deadline_date' => $row->deadline_date,
                ]);
            });

        return response()->json([
            'domain' => $domain,
            'snapshot' => [
                'id' => $snapshot->id,
                'work_date' => $snapshot->work_date,
                'shift' => $snapshot->shift,
                'window' => $snapshot->window,
                'revision' => $snapshot->revision,
                'captured_at' => $snapshot->captured_at,
            ],
            'status' => $status ? [
                'status' => $status->status,
                'population_count' => $status->population_count,
                'gap_count' => $status->gap_count,
                'note' => $status->note,
            ] : null,
            'metrics' => $metrics,
            'records' => $records,
        ]);
    }

    public function lineData(Request $request): JsonResponse
    {
        $snapshot = $this->resolveSnapshot($request);

        if (! $snapshot) {
            return response()->json(['snapshot' => null, 'metrics' => [], 'records' => []]);
        }

        $metricRows = DB::table('ohsic_metrics')
            ->where('snapshot_id', $snapshot->id)->where('domain', 'line')->get();

        $metrics = [];
        foreach ($metricRows as $row) {
            $metrics[$row->site][$row->metric_key] = $row->value;
        }

        $records = DB::table('ohsic_records')
            ->where('snapshot_id', $snapshot->id)->where('domain', 'line')
            ->orderBy('record_key')
            ->get()
            ->map(function ($row) {
                $payload = json_decode($row->payload, true);

                return [
                    'sid' => $payload['sid'] ?? $row->record_key,
                    'nama' => $payload['nama'] ?? null,
                    'site_evaluasi' => $payload['site_evaluasi'] ?? $row->site,
                    'status' => $payload['status'] ?? null,
                    'note' => $payload['note'] ?? null,
                ];
            });

        return response()->json([
            'snapshot' => [
                'id' => $snapshot->id,
                'work_date' => $snapshot->work_date,
                'shift' => $snapshot->shift,
                'window' => $snapshot->window,
                'revision' => $snapshot->revision,
                'captured_at' => $snapshot->captured_at,
            ],
            'metrics' => $metrics,
            'records' => $records,
        ]);
    }

    public function snapshots(): JsonResponse
    {
        $rows = DB::table('ohsic_snapshots')
            ->orderByDesc('id')
            ->limit(10)
            ->get(['id', 'work_date', 'shift', 'window', 'revision', 'captured_at', 'status']);

        return response()->json($rows);
    }

    /**
     * Resolve the snapshot to read: an explicit ?snapshot_id= if it names a
     * complete snapshot, otherwise the latest complete snapshot.
     */
    private function resolveSnapshot(Request $request): ?object
    {
        $requested = $request->query('snapshot_id');

        if ($requested !== null) {
            $snapshot = DB::table('ohsic_snapshots')
                ->where('id', $requested)->where('status', 'complete')->first();

            if ($snapshot) {
                return $snapshot;
            }
        }

        return DB::table('ohsic_snapshots')->where('status', 'complete')->orderByDesc('id')->first();
    }
}
