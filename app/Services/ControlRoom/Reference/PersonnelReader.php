<?php

declare(strict_types=1);

namespace App\Services\ControlRoom\Reference;

use App\Models\OhsDashboard\Employee;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Personil aktif untuk Control Room, dari ClickHouse (dulu view Postgres OLAP
 * lewat model Employee, yang sering timeout). Hasil tetap berupa Employee
 * supaya pemanggil tidak berubah, tapi hanya sid, emp_name, position,
 * dan site_dedicated yang terisi, dan model ini jangan dipakai untuk query lanjutan.
 *
 * Sumber utama `bcsid.m_safety_all_karyawan`, dilengkapi salinan view BCSID di
 * `obds.bep_vw_safety_all_karyawan` karena di tabel utama (cek 30 Des 2026):
 *   - site_dedicated kosong untuk semua orang;
 *   - ±5% orang yang masih tap RFID tidak ada atau tidak berstatus AKTIF.
 * Jangan ganti ke `obds.bep_vw_safety_karyawan_aktif`: isinya berhenti di 27 Okt 2026.
 */
final class PersonnelReader
{
    /** Satu baris per SID aktif; nama & jabatan dari bcsid didahulukan. %s = saringan SID. */
    private const SOURCE_SQL = <<<'SQL'
        SELECT sid,
               argMinIf(nama, urutan, nama != '') AS emp_name,
               argMinIf(jabatan, urutan, jabatan != '') AS position,
               max(site) AS site_dedicated
        FROM (
            SELECT upper(trimBoth(ifNull(kode_sid, ''))) AS sid, trimBoth(ifNull(nama, '')) AS nama,
                   trimBoth(ifNull(jabatan_struktural, '')) AS jabatan, trimBoth(ifNull(site_dedicated, '')) AS site, 1 AS urutan
            FROM bcsid.m_safety_all_karyawan FINAL
            WHERE status_karyawan = 'AKTIF'
            UNION ALL
            SELECT upper(trimBoth(ifNull(kode_sid, ''))) AS sid, trimBoth(ifNull(nama, '')) AS nama,
                   trimBoth(ifNull(jabatan_struktural, '')) AS jabatan, trimBoth(ifNull(site_dedicated, '')) AS site, 2 AS urutan
            FROM obds.bep_vw_safety_all_karyawan
            WHERE status_karyawan = 'AKTIF'
        )
        WHERE sid != ''%s
        GROUP BY sid
        ORDER BY emp_name, sid
        SQL;

    /** Tanpa batas umur: jadi cadangan bila ClickHouse tidak terjangkau. */
    private const CACHE_KEY = 'control-room:personnel:clickhouse:v2';

    private const FRESH_SECONDS = 3600;

    private const TIMEOUT_SECONDS = 15;

    public function __construct(
        private readonly RfidClickHouseClient $clickHouse,
    ) {}

    /**
     * Semua karyawan aktif dari seluruh site (bukan hanya site filter halaman).
     * Filter site di jadwal/absen hanya membatasi kalender & record, bukan picker personil.
     * Kosong hanya bila ClickHouse tidak terjangkau dan belum pernah ada salinan.
     *
     * @return Collection<int, Employee>
     */
    public function all(): Collection
    {
        $copy = $this->copy();
        if ($copy !== null && $copy['at'] > now()->timestamp - self::FRESH_SECONDS) {
            return $this->toEmployees($copy['rows']);
        }

        try {
            $rows = $this->select();
        } catch (Throwable $e) {
            $this->logFailure($e);

            return $this->toEmployees($copy['rows'] ?? []);
        }

        if ($rows === []) {
            return $this->toEmployees($copy['rows'] ?? []);
        }

        Cache::forever(self::CACHE_KEY, ['at' => now()->timestamp, 'rows' => $rows]);

        return $this->toEmployees($rows);
    }

    /**
     * @throws Throwable bila ClickHouse tidak terjangkau dan belum ada salinan —
     *                   supaya tidak terbaca sebagai "personil tidak aktif"
     */
    public function find(string $sourceKey): ?Employee
    {
        $sid = strtoupper(trim($sourceKey));
        if ($sid === '') {
            return null;
        }

        try {
            $rows = $this->select([$sid]);
        } catch (Throwable $e) {
            $copy = $this->copy();
            if ($copy === null) {
                throw $e;
            }
            $this->logFailure($e);
            $rows = array_values(array_filter($copy['rows'], static fn (array $row): bool => $row['sid'] === $sid));
        }

        return $this->toEmployees($rows)->first();
    }

    /** Sumber sudah disaring ke status AKTIF — ditemukan berarti aktif. */
    public function existsAndActive(string $sourceKey): bool
    {
        return $this->find($sourceKey) !== null;
    }

    /**
     * Jabatan struktural per SID (huruf besar). SID yang tidak aktif tidak ikut.
     *
     * @param  list<string>  $sids
     * @return array<string, string>
     */
    public function positions(array $sids): array
    {
        return $sids === [] ? [] : array_column($this->select($sids), 'position', 'sid');
    }

    /**
     * @param  list<string>  $sids  kosong = semua karyawan aktif
     * @return list<array{sid: string, emp_name: string, position: string, site_dedicated: string}>
     */
    private function select(array $sids = []): array
    {
        $filter = $sids === [] ? '' : ' AND sid IN ('.implode(', ', array_map(
            static fn (string $sid): string => RfidClickHouseClient::quote(strtoupper(trim($sid))),
            $sids,
        )).')';

        return $this->clickHouse->select(sprintf(self::SOURCE_SQL, $filter), self::TIMEOUT_SECONDS);
    }

    /** @return array{at: int, rows: list<array{sid: string, emp_name: string, position: string, site_dedicated: string}>}|null */
    private function copy(): ?array
    {
        $copy = Cache::get(self::CACHE_KEY);

        return is_array($copy) ? $copy : null;
    }

    /**
     * @param  list<array{sid: string, emp_name: string, position: string, site_dedicated: string}>  $rows
     * @return Collection<int, Employee>
     */
    private function toEmployees(array $rows): Collection
    {
        return collect($rows)->map(static fn (array $row): Employee => (new Employee())->setRawAttributes($row, true));
    }

    private function logFailure(Throwable $e): void
    {
        Log::warning('PersonnelReader: ClickHouse gagal, memakai salinan personil terakhir.', [
            'galat' => mb_substr($e->getMessage(), 0, 300),
        ]);
    }
}
