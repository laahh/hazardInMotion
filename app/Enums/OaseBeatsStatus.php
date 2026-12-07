<?php

declare(strict_types=1);

namespace App\Enums;

enum OaseBeatsStatus: string
{
    case Draft = 'draft';
    case Reported = 'reported';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Reported => 'Reported / Locked',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'oase-badge--wait',
            self::Reported => 'oase-badge--ok',
        };
    }
}
