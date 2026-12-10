<?php

namespace App\Services\OhsIntelligence;

class OhsIntelligenceSiteNames
{
    private const MAP = [
        'BMO 1' => 'BMO1',
        'BMO 2' => 'BMO2',
        'BMO 3' => 'BMO3',
    ];

    public static function normalize(string $site): string
    {
        $trimmed = trim($site);

        return self::MAP[$trimmed] ?? $trimmed;
    }
}
