<?php

declare(strict_types=1);

namespace App\Services\OASe;

/**
 * Skor performa berbobot per assessor (OASe_End_to_End_Workflow_2026.pdf
 * hlm. 12): Completion 20%, On Schedule 10%, Frequency 10%, Closing on
 * Time 20%, Critical Intervention 25%, Converted to BEATS 15%.
 *
 * "Finding per Event" (bobot 0%) murni diagnostik dan dihitung terpisah di
 * luar service ini (bukan rasio capaian, jadi tidak ikut skor berbobot).
 *
 * Skor dinormalisasi atas bobot metrik yang applicable saja (denominator >
 * 0), sesuai PDF: "dinormalisasi atas bobot yang applicable".
 */
final class OaseLeaderboardService
{
    private const WEIGHTS = [
        'completion' => 0.20,
        'on_schedule' => 0.10,
        'frequency' => 0.10,
        'closing_on_time' => 0.20,
        'critical_intervention' => 0.25,
        'converted_to_beats' => 0.15,
    ];

    public function score(OaseLeaderboardMetrics $metrics): OaseLeaderboardScore
    {
        $rows = [
            'completion' => [$metrics->completionActual, $metrics->completionPlan],
            'on_schedule' => [$metrics->onScheduleActual, $metrics->onScheduleWithSchedule],
            'frequency' => [$metrics->frequencyActual, $metrics->frequencyTarget],
            'closing_on_time' => [$metrics->closedOnTime, $metrics->closedValidTotal],
            'critical_intervention' => [$metrics->criticalWithFullStop, $metrics->criticalEventTotal],
            'converted_to_beats' => [$metrics->findingWithBeats, $metrics->findingTotal],
        ];

        $achieved = 0.0;
        $applicableWeight = 0.0;
        $breakdown = [];

        foreach ($rows as $key => [$numerator, $denominator]) {
            $weight = self::WEIGHTS[$key];
            $applicable = $denominator > 0;

            if ($applicable) {
                $achievement = min(1.0, $numerator / $denominator);
                $achieved += $achievement * $weight;
                $applicableWeight += $weight;
            }

            $breakdown[$key] = [
                'numerator' => $numerator,
                'denominator' => $denominator,
                'weight' => $weight,
                'applicable' => $applicable,
            ];
        }

        $score = $applicableWeight > 0 ? ($achieved / $applicableWeight) * 100 : 0.0;

        // Dibulatkan supaya jumlah bobot pecahan desimal (mis. 0.20+0.10+0.15)
        // tidak bocor sebagai error presisi floating point ke pemanggil/tampilan.
        return new OaseLeaderboardScore($score, round($applicableWeight, 4), $breakdown);
    }
}
