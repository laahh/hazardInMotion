<?php

declare(strict_types=1);

namespace App\Enums;

enum OaseEventStatus: string
{
    case Planned = 'planned';
    case Done = 'done';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Planned',
            self::Done => 'Done',
            self::Cancelled => 'Cancelled',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Planned => 'oase-badge--wait',
            self::Done => 'oase-badge--ok',
            self::Cancelled => 'oase-badge--muted',
        };
    }
}
