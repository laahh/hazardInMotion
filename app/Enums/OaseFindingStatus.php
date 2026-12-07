<?php

declare(strict_types=1);

namespace App\Enums;

enum OaseFindingStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::InProgress => 'In Progress',
            self::Closed => 'Closed',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Open => 'oase-badge--danger',
            self::InProgress => 'oase-badge--wait',
            self::Closed => 'oase-badge--ok',
        };
    }
}
