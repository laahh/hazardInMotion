<?php

declare(strict_types=1);

namespace App\Services\OASe;

use Illuminate\Support\Facades\DB;

/**
 * Generator kode sekuensial bergaya prototype (EV-0001, F-0001, BT-0001).
 * Dikunci lewat lockForUpdate() di dalam transaksi supaya aman dari race
 * condition saat dua request menyimpan bersamaan.
 */
final class OaseCodeGenerator
{
    public function nextEventCode(): string
    {
        return $this->next('oase_events', 'event_code', 'EV');
    }

    public function nextFindingCode(): string
    {
        return $this->next('oase_findings', 'finding_code', 'F');
    }

    public function nextBeatsCode(): string
    {
        return $this->next('oase_beats_reports', 'report_code', 'BT');
    }

    private function next(string $table, string $column, string $prefix, int $pad = 4): string
    {
        return DB::transaction(function () use ($table, $column, $prefix, $pad) {
            $last = DB::table($table)
                ->where($column, 'like', $prefix.'-%')
                ->lockForUpdate()
                ->orderByDesc($column)
                ->value($column);

            $nextNumber = $last === null ? 1 : ((int) substr((string) $last, strlen($prefix) + 1)) + 1;

            return sprintf('%s-%s', $prefix, str_pad((string) $nextNumber, $pad, '0', STR_PAD_LEFT));
        });
    }
}
