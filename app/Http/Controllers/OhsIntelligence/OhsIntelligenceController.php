<?php

namespace App\Http\Controllers\OhsIntelligence;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OhsIntelligenceController extends Controller
{
    public function index(): View
    {
        return view('ohs-intelligence.index');
    }

    public function lineData(Request $request): JsonResponse
    {
        $snapshot = DB::table('ohsic_snapshots')->where('status', 'complete')->orderByDesc('id')->first();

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
                'work_date' => $snapshot->work_date,
                'shift' => $snapshot->shift,
                'window' => $snapshot->window,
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
            ->get(['id', 'work_date', 'shift', 'window', 'captured_at', 'status']);

        return response()->json($rows);
    }
}
