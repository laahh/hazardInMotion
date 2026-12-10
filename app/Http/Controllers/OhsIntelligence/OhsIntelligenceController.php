<?php

namespace App\Http\Controllers\OhsIntelligence;

use App\Http\Controllers\Controller;
use App\Services\OhsIntelligence\OhsIntelligenceLiveData;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Throwable;

class OhsIntelligenceController extends Controller
{
    public function index(): View
    {
        return view('ohs-intelligence.index');
    }

    /**
     * Compute one domain's records + metrics straight from ClickHouse on this very request —
     * no MySQL snapshot in between. A ClickHouse-side failure is caught and reported directly
     * in the JSON response (status.note) instead of only in a separate table/log file.
     */
    public function domainData(string $domain): JsonResponse
    {
        if (! in_array($domain, OhsIntelligenceLiveData::DOMAINS, true)) {
            return response()->json(['message' => 'Unknown domain.'], 404);
        }

        $liveData = new OhsIntelligenceLiveData();
        $now = now('Asia/Makassar');
        $time = $liveData->timeContext($now);

        try {
            $result = $liveData->fetch(new RfidClickHouseClient(), $domain, $now);

            return response()->json([
                'domain' => $domain,
                'snapshot' => $this->snapshotMeta($time, $now),
                'status' => [
                    'status' => 'available',
                    'population_count' => $result['population_count'],
                    'gap_count' => $result['gap_count'],
                    'note' => null,
                ],
                'metrics' => $result['metrics'],
                'records' => $result['records'],
            ]);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'domain' => $domain,
                'snapshot' => $this->snapshotMeta($time, $now),
                'status' => [
                    'status' => 'unavailable',
                    'population_count' => null,
                    'gap_count' => null,
                    'note' => $e->getMessage(),
                ],
                'metrics' => [],
                'records' => [],
            ]);
        }
    }

    private function snapshotMeta(array $time, \Illuminate\Support\Carbon $now): array
    {
        return [
            'work_date' => $time['workDate'],
            'shift' => $time['shift'],
            'window' => $time['window'],
            'revision' => 1,
            'captured_at' => $now->format('Y-m-d H:i:s'),
        ];
    }
}
