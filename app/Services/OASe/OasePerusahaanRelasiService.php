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
 * Scope-nya kontraktor yang terdaftar/aktif di sistem DMS (lihat skill
 * perusahaan-mitra-kerja ClickHouse) — bukan replika penuh seluruh mitra
 * kerja BC, tapi cukup untuk daftar pilihan form ini.
 */
class OasePerusahaanRelasiService
{
    /** PT Berau Coal, root pohon kontraktor DMS (dms_contractor.id). */
    private const BC_NODE_ID = '3d371314-1f71-4c60-ba5a-6555cc9b7435';

    private const CACHE_KEY = 'oase:perusahaan_relasi:v1';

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
        $sql = 'SELECT DISTINCT c.name AS name
            FROM dms_consolidation.dms_contractor_tree t
            JOIN dms_consolidation.dms_contractor c ON c.id = t.contractor_id
            WHERE t.parent_contractor_id = '.RfidClickHouseClient::quote(self::BC_NODE_ID)." AND c.deleted_at IS NULL
            ORDER BY name";

        return array_map(
            fn (array $row) => ['name' => (string) $row['name']],
            $this->clickhouse->select($sql)
        );
    }
}
