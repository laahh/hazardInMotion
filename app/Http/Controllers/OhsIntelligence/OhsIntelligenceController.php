<?php

namespace App\Http\Controllers\OhsIntelligence;

use App\Http\Controllers\Controller;
use App\Services\OhsIntelligence\OhsIntelligenceLiveData;
use App\Services\OhsIntelligence\OhsIntelligenceNoHistoryException;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class OhsIntelligenceController extends Controller
{
    public function index(): View
    {
        $time = (new OhsIntelligenceLiveData())->timeContext(now('Asia/Makassar'));

        return view('ohs-intelligence.index', [
            'workDate' => $time['workDate'],
            'shift' => $time['shift'],
            'earliestDate' => OhsIntelligenceLiveData::EARLIEST_DATE,
        ]);
    }

    /**
     * Compute one domain's records + metrics straight from ClickHouse on this very request —
     * no MySQL snapshot in between. A ClickHouse-side failure is caught and reported directly
     * in the JSON response (status.note) instead of only in a separate table/log file.
     * Optional ?date=Y-m-d&shift=1|2 shows a past shift instead of the running one.
     */
    public function domainData(Request $request, string $domain): JsonResponse
    {
        if (! in_array($domain, OhsIntelligenceLiveData::DOMAINS, true)) {
            return response()->json(['message' => 'Unknown domain.'], 404);
        }

        $liveData = new OhsIntelligenceLiveData();
        $now = now('Asia/Makassar');
        $selection = Validator::make($request->query(), [
            'date' => ['nullable', 'required_with:shift', 'date_format:Y-m-d', 'after_or_equal:'.OhsIntelligenceLiveData::EARLIEST_DATE],
            'shift' => ['nullable', 'required_with:date', 'in:1,2'],
        ]);
        if ($selection->fails()) {
            return response()->json(['message' => 'Tanggal atau shift tidak valid. Pilih tanggal mulai 1 Januari 2026 dan shift 1 atau 2.'], 422);
        }
        $date = $selection->validated()['date'] ?? null;
        $shift = $date !== null ? (int) $selection->validated()['shift'] : null;
        try {
            $liveData->timeContext($now, $date, $shift);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        $time = $liveData->domainTimeContext($domain, $now, $date, $shift);

        try {
            $result = $liveData->fetch(new RfidClickHouseClient(), $domain, $now, $date, $shift);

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
            if (! $e instanceof OhsIntelligenceNoHistoryException) {
                report($e);
            }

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
            'is_backdate' => $time['isBackdate'],
            'captured_at' => $now->format('Y-m-d H:i:s'),
        ];
    }
}
