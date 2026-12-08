<?php

declare(strict_types=1);

namespace App\Services\OASe;

use App\Services\SportEvaluation\RfidClickHouseClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Master data untuk dropdown Lokasi/Detail Lokasi/Ketidaksesuaian/Sub
 * Ketidaksesuaian/Quick Action di form "Tambah Laporan Hazard/Inspeksi"
 * (panel BEATS, index Findings & CAPA) — semua dari ClickHouse OBDS
 * (koneksi `clickhouse_obds`, lintas database lewat SQL qualified "bcbeats." dan "obds.",
 * sama seperti OasePerusahaanRelasiService):
 *  - Lokasi/Detail Lokasi: bcbeats.m_lokasi (hierarki id_tipe 100 site → 200
 *    lokasi → 300 detail lokasi, via id_parent).
 *  - Tools Pengamatan: bcbeats.m_lookup (parent_id 24684 = kategori
 *    TOOLS_OBSERVATION), 17 opsi aktif — dikonfirmasi cocok dengan tampilan
 *    combobox produksi (urutan A-Z, bukan sort_order aslinya).
 *  - Ketidaksesuaian/Sub Ketidaksesuaian: obds.ketidaksesuaian_temp.
 *  - Quick Action: obds.indra_car_register_2025 (satu-satunya tabel dengan
 *    teks Quick Action terisi nyata; m_quick_action & vw_car_fil kosong).
 */
final class OaseBeatsLookupService
{
    private const CACHE_TTL_MASTER = 3600;

    private const CACHE_TTL_QUICK_ACTION = 86400;

    /** bcbeats.m_lookup: kategori "TOOLS_OBSERVATION" (TOOLS PENGAMATAN). */
    private const TOOLS_PENGAMATAN_PARENT_ID = 24684;

    public function __construct(private readonly RfidClickHouseClient $clickhouse) {}

    /** @return list<array{id: int, value: string}> */
    public function toolsPengamatanOptions(): array
    {
        return $this->remember('oase:beats:tools-pengamatan', self::CACHE_TTL_MASTER, function (): array {
            $sql = 'SELECT id, name AS nama
                FROM bcbeats.m_lookup
                WHERE parent_id = '.self::TOOLS_PENGAMATAN_PARENT_ID.' AND is_active = 1
                ORDER BY name';

            return $this->mapIdNama($this->clickhouse->select($sql));
        });
    }

    /** @return list<array{id: int, value: string}> */
    public function lokasiOptions(string $site): array
    {
        $site = trim($site);
        if ($site === '') {
            return [];
        }

        $key = 'oase:beats:lokasi:'.mb_strtolower($site);

        return $this->remember($key, self::CACHE_TTL_MASTER, function () use ($site): array {
            $sql = 'SELECT child.id AS id, child.nama AS nama
                FROM bcbeats.m_lokasi AS child
                INNER JOIN bcbeats.m_lokasi AS site ON site.id = child.id_parent
                WHERE child.id_tipe = 200
                  AND child.is_active = \'1\'
                  AND site.id_tipe = 100
                  AND upper(trim(site.nama)) = upper('.RfidClickHouseClient::quote($site).')
                ORDER BY child.nama';

            return $this->mapIdNama($this->clickhouse->select($sql));
        });
    }

    /** @return list<array{id: int, value: string}> */
    public function detailLokasiOptions(int $lokasiId): array
    {
        if ($lokasiId <= 0) {
            return [];
        }

        return $this->remember('oase:beats:detail-lokasi:'.$lokasiId, self::CACHE_TTL_MASTER, function () use ($lokasiId): array {
            $sql = 'SELECT id, nama
                FROM bcbeats.m_lokasi
                WHERE id_tipe = 300 AND id_parent = '.$lokasiId.' AND is_active = \'1\'
                ORDER BY nama';

            return $this->mapIdNama($this->clickhouse->select($sql));
        });
    }

    /** @return list<array{id: int, value: string}> */
    public function ketidaksesuaianOptions(): array
    {
        return $this->remember('oase:beats:ketidaksesuaian', self::CACHE_TTL_MASTER, function (): array {
            $sql = "SELECT id_ketidaksesuaian AS id, any(Ketidaksesuaian) AS nama
                FROM obds.ketidaksesuaian_temp
                WHERE Status_Ketidaksesuaian = 1
                  AND Ketidaksesuaian IS NOT NULL AND trim(Ketidaksesuaian) != ''
                GROUP BY id_ketidaksesuaian
                ORDER BY nama";

            return $this->mapIdNama($this->clickhouse->select($sql));
        });
    }

    /** @return list<array{id: int, value: string}> */
    public function subKetidaksesuaianOptions(int $ketidaksesuaianId): array
    {
        if ($ketidaksesuaianId <= 0) {
            return [];
        }

        return $this->remember('oase:beats:sub-ketidaksesuaian:'.$ketidaksesuaianId, self::CACHE_TTL_MASTER, function () use ($ketidaksesuaianId): array {
            $sql = "SELECT id_subketidaksesuaian AS id, any(Sub_Ketidaksesuaian) AS nama
                FROM obds.ketidaksesuaian_temp
                WHERE id_ketidaksesuaian = {$ketidaksesuaianId}
                  AND status_subketidaksesuaian = 1
                  AND Sub_Ketidaksesuaian IS NOT NULL AND trim(Sub_Ketidaksesuaian) != ''
                GROUP BY id_subketidaksesuaian
                ORDER BY nama";

            return $this->mapIdNama($this->clickhouse->select($sql));
        });
    }

    /** @return list<string> */
    public function quickActionOptions(): array
    {
        return $this->remember('oase:beats:quick-action', self::CACHE_TTL_QUICK_ACTION, function (): array {
            $sql = "SELECT trim(Quick_Action) AS nama, count() AS c
                FROM obds.indra_car_register_2025
                WHERE Quick_Action IS NOT NULL AND trim(Quick_Action) != ''
                GROUP BY nama
                ORDER BY c DESC";

            return collect($this->clickhouse->select($sql))
                ->map(fn (array $row) => trim((string) ($row['nama'] ?? '')))
                ->filter(fn (string $v) => $v !== '')
                ->unique()
                ->values()
                ->all();
        });
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array{id: int, value: string}>
     */
    private function mapIdNama(array $rows): array
    {
        return collect($rows)
            ->map(fn (array $row) => [
                'id' => (int) ($row['id'] ?? 0),
                'value' => trim((string) ($row['nama'] ?? '')),
            ])
            ->filter(fn (array $row) => $row['id'] > 0 && $row['value'] !== '')
            ->values()
            ->all();
    }

    /**
     * @param  callable(): mixed  $callback
     */
    private function remember(string $key, int $ttl, callable $callback): mixed
    {
        try {
            return Cache::remember($key, $ttl, $callback);
        } catch (Throwable $e) {
            Log::warning('OaseBeatsLookupService: '.$e->getMessage());

            return [];
        }
    }
}
