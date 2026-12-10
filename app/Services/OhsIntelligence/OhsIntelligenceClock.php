<?php

namespace App\Services\OhsIntelligence;

use Carbon\Carbon;
use Carbon\CarbonInterface;

class OhsIntelligenceClock
{
    public static function resolveSlot(?CarbonInterface $nowWita = null): array
    {
        $now = ($nowWita ?? Carbon::now('Asia/Makassar'))->copy()->timezone('Asia/Makassar');
        $minutesOfDay = $now->hour * 60 + $now->minute + $now->second / 60;

        if ($minutesOfDay >= 5 * 60 && $minutesOfDay < 17 * 60) {
            $shift = 1;
            $workDate = $now->copy()->startOfDay();
        } else {
            $shift = 2;
            $workDate = $minutesOfDay >= 17 * 60
                ? $now->copy()->startOfDay()
                : $now->copy()->subDay()->startOfDay();
        }

        if ($shift === 1) {
            $shiftStart = $workDate->copy()->setTime(5, 0);
            $shiftEnd = $workDate->copy()->setTime(17, 0);
            $anchors = [
                'awal' => $workDate->copy()->setTime(8, 0),
                'tengah' => $workDate->copy()->setTime(12, 0),
                'akhir' => $workDate->copy()->setTime(17, 0),
            ];
        } else {
            $shiftStart = $workDate->copy()->setTime(17, 0);
            $shiftEnd = $workDate->copy()->addDay()->setTime(5, 0);
            $anchors = [
                'awal' => $workDate->copy()->setTime(20, 0),
                'tengah' => $workDate->copy()->addDay()->setTime(0, 0),
                'akhir' => $workDate->copy()->addDay()->setTime(6, 0),
            ];
        }

        $window = null;
        $bestDiff = null;
        foreach ($anchors as $label => $anchor) {
            $diff = abs($now->diffInSeconds($anchor));
            if ($bestDiff === null || $diff < $bestDiff) {
                $bestDiff = $diff;
                $window = $label;
            }
        }

        return [
            'work_date' => $workDate->format('Y-m-d'),
            'shift' => $shift,
            'window' => $window,
            'shift_start_local' => $shiftStart->format('Y-m-d H:i:s'),
            'shift_end_local' => $shiftEnd->format('Y-m-d H:i:s'),
        ];
    }
}
