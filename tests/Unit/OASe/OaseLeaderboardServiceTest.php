<?php

declare(strict_types=1);

namespace Tests\Unit\OASe;

use App\Services\OASe\OaseLeaderboardMetrics;
use App\Services\OASe\OaseLeaderboardService;
use PHPUnit\Framework\TestCase;

/**
 * Skor leaderboard berbobot (OASe_End_to_End_Workflow_2026.pdf hlm. 12):
 * Completion 20%, On Schedule 10%, Frequency 10%, Closing on Time 20%,
 * Critical Intervention 25%, Converted to BEATS 15%, Finding/Event 0%
 * (diagnostik, tidak ikut skor). Dinormalisasi atas bobot yang applicable
 * (denominator > 0), bukan selalu 100%.
 */
class OaseLeaderboardServiceTest extends TestCase
{
    private OaseLeaderboardService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new OaseLeaderboardService();
    }

    public function test_perfect_scores_on_all_metrics_yields_100_percent(): void
    {
        $metrics = new OaseLeaderboardMetrics(
            completionActual: 4,
            completionPlan: 4,
            onScheduleActual: 4,
            onScheduleWithSchedule: 4,
            frequencyActual: 2,
            frequencyTarget: 2,
            closedOnTime: 3,
            closedValidTotal: 3,
            criticalWithFullStop: 1,
            criticalEventTotal: 1,
            findingWithBeats: 3,
            findingTotal: 3,
        );

        $result = $this->service->score($metrics);

        $this->assertSame(100.0, round($result->score, 2));
        $this->assertSame(1.0, $result->weightCoverage);
    }

    public function test_weight_coverage_excludes_metrics_with_zero_denominator(): void
    {
        // Tidak ada critical event sama sekali minggu ini -> metrik Critical
        // Intervention (25%) tidak applicable, dikeluarkan dari normalisasi.
        $metrics = new OaseLeaderboardMetrics(
            completionActual: 2,
            completionPlan: 2,
            onScheduleActual: 2,
            onScheduleWithSchedule: 2,
            frequencyActual: 2,
            frequencyTarget: 2,
            closedOnTime: 1,
            closedValidTotal: 1,
            criticalWithFullStop: 0,
            criticalEventTotal: 0,
            findingWithBeats: 1,
            findingTotal: 1,
        );

        $result = $this->service->score($metrics);

        // Bobot applicable = 1 - 0.25 = 0.75, semua capaian penuh -> skor tetap 100%.
        $this->assertSame(100.0, round($result->score, 2));
        $this->assertSame(0.75, $result->weightCoverage);
    }

    public function test_partial_achievement_is_weighted_proportionally(): void
    {
        $metrics = new OaseLeaderboardMetrics(
            completionActual: 1, // 50% of 20% = 10
            completionPlan: 2,
            onScheduleActual: 0,
            onScheduleWithSchedule: 0, // not applicable, excluded
            frequencyActual: 0,
            frequencyTarget: 0, // not applicable, excluded
            closedOnTime: 0,
            closedValidTotal: 0, // not applicable, excluded
            criticalWithFullStop: 0,
            criticalEventTotal: 0, // not applicable, excluded
            findingWithBeats: 0, // 0% of 15% = 0
            findingTotal: 1,
        );

        $result = $this->service->score($metrics);

        // Applicable weight = Completion(20) + BEATS(15) = 35%.
        // Achieved = 0.5*20 + 0*15 = 10. Normalized = 10 / 35 * 100.
        $this->assertSame(0.35, $result->weightCoverage);
        $this->assertEqualsWithDelta(10 / 35 * 100, $result->score, 0.001);
    }

    public function test_no_applicable_metrics_yields_zero_score_and_zero_coverage(): void
    {
        $metrics = new OaseLeaderboardMetrics(
            completionActual: 0,
            completionPlan: 0,
            onScheduleActual: 0,
            onScheduleWithSchedule: 0,
            frequencyActual: 0,
            frequencyTarget: 0,
            closedOnTime: 0,
            closedValidTotal: 0,
            criticalWithFullStop: 0,
            criticalEventTotal: 0,
            findingWithBeats: 0,
            findingTotal: 0,
        );

        $result = $this->service->score($metrics);

        $this->assertSame(0.0, $result->score);
        $this->assertSame(0.0, $result->weightCoverage);
    }
}
