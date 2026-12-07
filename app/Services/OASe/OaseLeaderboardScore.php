<?php

declare(strict_types=1);

namespace App\Services\OASe;

/** Hasil skor OaseLeaderboardService: skor ternormalisasi + detail per metrik. */
final class OaseLeaderboardScore
{
    /** @param array<string, array{numerator:int,denominator:int,weight:float,applicable:bool}> $breakdown */
    public function __construct(
        public readonly float $score,
        public readonly float $weightCoverage,
        public readonly array $breakdown,
    ) {
    }
}
