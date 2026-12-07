<?php

declare(strict_types=1);

namespace App\Enums;

enum OaseBeatsType: string
{
    case Hazard = 'hazard';
    case Inspeksi = 'inspeksi';

    public function label(): string
    {
        return match ($this) {
            self::Hazard => 'Hazard',
            self::Inspeksi => 'Inspeksi',
        };
    }
}
