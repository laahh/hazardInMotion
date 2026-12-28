<?php

declare(strict_types=1);

namespace App\Support\Audit;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/** Catatan siapa melakukan apa, ke storage/logs/audit-*.log. Jangan pernah mengirim password ke sini. */
final class JejakAudit
{
    /** @param array<string, mixed> $rincian */
    public static function catat(string $peristiwa, array $rincian = []): void
    {
        $pelaku = Auth::user();

        Log::channel('audit')->info($peristiwa, [
            'pelaku_id' => $pelaku?->id,
            'pelaku' => $pelaku?->email,
            'ip' => request()->ip(),
        ] + $rincian);
    }
}
