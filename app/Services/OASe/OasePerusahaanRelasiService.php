<?php

declare(strict_types=1);

namespace App\Services\OASe;

use App\Services\SportEvaluation\RfidClickHouseClient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Daftar perusahaan untuk dropdown "Perusahaan" di Event Planner, diambil dari
 * pohon kontraktor DMS di ClickHouse OBDS (bukan master lokal oase_companies).
 *
 * Mencakup SEMUA kontraktor DMS yang belum dihapus (termasuk PT Berau Coal
 * dan sub-kontraktor di tingkat mana pun). Dulu hanya anak langsung PT Berau
 * Coal di dms_contractor_tree (92 dari 181), sehingga banyak perusahaan tidak
 * muncul di dropdown.
 */
class OasePerusahaanRelasiService
{
    private const CACHE_KEY = 'oase:perusahaan_relasi:v2';

    private const CACHE_TTL_SECONDS = 21600;

    public function __construct(private readonly RfidClickHouseClient $clickhouse) {}

    /** @return Collection<int, object{name: string}> */
    public function options(): Collection
    {
        try {
            $rows = Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, fn () => $this->fetch());

            return collect($rows)->map(fn (array $row) => (object) ['name' => $row['name']]);
        } catch (Throwable $e) {
            Log::warning('OasePerusahaanRelasiService: '.$e->getMessage());

            return collect();
        }
    }

    /** @return list<array{name: string}> */
    private function fetch(): array
    {
        $sql = "SELECT DISTINCT trimBoth(name) AS name
            FROM dms_consolidation.dms_contractor
            WHERE deleted_at IS NULL AND trimBoth(name) != ''
            ORDER BY name";

        return array_map(
            fn (array $row) => ['name' => (string) $row['name']],
            $this->clickhouse->select($sql)
        );
    }
}
