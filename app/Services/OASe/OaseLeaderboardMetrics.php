<?php

declare(strict_types=1);

namespace App\Services\OASe;

/**
 * Numerator/denominator mentah satu assessor pada satu periode, sumber bagi
 * OaseLeaderboardService (OASe_End_to_End_Workflow_2026.pdf hlm. 12).
 */
final class OaseLeaderboardMetrics
{
    public function __construct(
        public readonly int $completionActual,
        public readonly int $completionPlan,
        public readonly int $onScheduleActual,
        public readonly int $onScheduleWithSchedule,
        public readonly int $frequencyActual,
        public readonly int $frequencyTarget,
        public readonly int $closedOnTime,
        public readonly int $closedValidTotal,
        public readonly int $criticalWithFullStop,
        public readonly int $criticalEventTotal,
        public readonly int $findingWithBeats,
        public readonly int $findingTotal,
    ) {
    }
}
