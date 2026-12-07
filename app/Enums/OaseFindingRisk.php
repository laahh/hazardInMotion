<?php

declare(strict_types=1);

namespace App\Enums;

/** Risk level finding OASe Mini CA (PDF hlm. 11 "Risk Exposure"). */
enum OaseFindingRisk: string
{
    case Red = 'Red';
    case Yellow = 'Yellow';
    case Blue = 'Blue';
    case Green = 'Green';

    public function label(): string
    {
        return $this->value;
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Red => 'oase-badge--danger',
            self::Yellow => 'oase-badge--wait',
            self::Blue => 'oase-badge--info',
            self::Green => 'oase-badge--ok',
        };
    }
}
