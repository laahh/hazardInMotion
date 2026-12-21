<?php

declare(strict_types=1);

namespace App\Services\OASe;

use App\Services\Isc\IscHazardSysUserLookupService;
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
 *  - PIC: bcsid.m_safety_all_karyawan (cari by kode_sid/nama), fallback ke
 *    bcsid.m_karyawan langsung kalau nihil — tabel pertama TIDAK LENGKAP
 *    (lihat skill master-data-karyawan: hilang ~150 karyawan AKTIF & 3.726
 *    BARU dari bcsid.m_karyawan).
 *  - Area PJA BC/Mitra Kerja: bcbeats.m_pja (id_pja_type 1=BC, 2=Mitra Kerja,
 *    3=Non PJA, 4=Inspektor — lihat bcbeats.m_pja_type), diskop per site lewat
 *    id_site → bcbeats.m_lokasi (id_tipe=100), sama seperti Lokasi di atas.
 *    Data Mitra Kerja di master ini memang jarang terisi per site (kebanyakan
 *    hanya tipe BC) — bukan bug lookup, itu kondisi data aslinya.
 *  - Pelapor BEATS (untuk auto-input): bcbeats.bep_vw_karyawan_sysuser_user_role,
 *    reuse IscHazardSysUserLookupService (sama persis sumber & logic yang
 *    dipakai /isc/maps) — bukan duplikasi query, supaya satu sumber kebenaran.
 *    Username/password TIDAK pernah dikembalikan ke browser dari sini; server
 *    resolve ulang by SID saat simpan (lihat OaseBeatsController::store()).
 */
final class OaseBeatsLookupService
{
    private const CACHE_TTL_MASTER = 3600;

    private const CACHE_TTL_QUICK_ACTION = 86400;

    /** bcbeats.m_lookup: kategori "TOOLS_OBSERVATION" (TOOLS PENGAMATAN). */
    private const TOOLS_PENGAMATAN_PARENT_ID = 24684;

    public function __construct(
        private readonly RfidClickHouseClient $clickhouse,
        private readonly IscHazardSysUserLookupService $sysUsers,
    ) {}

    /**
     * Pencarian pelapor BEATS by SID/nama/username — untuk autocomplete di
     * form. Hanya mengembalikan identitas (bukan username/password) supaya
     * kredensial tidak pernah terkirim ke browser.
     *
     * @return list<array{id: null, value: string, label: string}>
     */
    public function pelaporOptions(string $query): array
    {
        if (mb_strlen(trim($query)) < 2) {
            return [];
        }

        return collect($this->sysUsers->search($query))
            ->map(function (array $row): array {
                $labelParts = array_filter([
                    $row['nama'],
                    $row['jabatan'] ?: null,
                    $row['company'] ?: null,
                ]);

                return [
                    'id' => null,
                    'value' => $row['sid'],
                    'label' => implode(' · ', $labelParts)." ({$row['sid']})",
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Resolve identitas + kredensial pelapor by SID — dipanggil server-side
     * saat simpan (bukan dari request client), supaya username/password tidak
     * perlu singgah di form/hidden input browser sama sekali.
     *
     * @return array{sid:string,npk:?string,nama:?string,jabatan:?string,username:?string,password:?string}|null
     */
    public function findPelaporBySid(string $sid): ?array
    {
        $sid = trim($sid);
        if ($sid === '') {
            return null;
        }

        return $this->sysUsers->findBySid($sid);
    }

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
    public function areaPjaBcOptions(string $site): array
    {
        return $this->areaPjaOptions($site, 1);
    }

    /** @return list<array{id: int, value: string}> */
    public function areaPjaMitraOptions(string $site): array
    {
        return $this->areaPjaOptions($site, 2);
    }

    /** @return list<array{id: int, value: string}> */
    private function areaPjaOptions(string $site, int $pjaTypeId): array
    {
        $site = trim($site);
        if ($site === '') {
            return [];
        }

        $key = 'oase:beats:area-pja:'.$pjaTypeId.':'.mb_strtolower($site);

        return $this->remember($key, self::CACHE_TTL_MASTER, function () use ($site, $pjaTypeId): array {
            $sql = 'SELECT p.id AS id, p.name AS nama
                FROM bcbeats.m_pja AS p
                INNER JOIN bcbeats.m_lokasi AS site ON site.id = p.id_site
                WHERE p.id_pja_type = '.$pjaTypeId.'
                  AND p.is_active = 1
                  AND site.id_tipe = 100
                  AND upper(trim(site.nama)) = upper('.RfidClickHouseClient::quote($site).')
                ORDER BY p.name';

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
     * Dipakai Finding PIC (free-text "owner" di Execution Tracker) — value
     * tetap NAMA, bukan SID, supaya tidak mengubah arti kolom
     * oase_findings.owner yang sudah ada.
     *
     * @return list<array{id: null, value: string, label: string}>
     */
    public function picOptions(string $query): array
    {
        return $this->mapPicByName($this->searchEmployees($query));
    }

    /**
     * Dipakai PIC BEATS (oase_beats_reports.pic_sid/pic_npk/pic_nama/
     * pic_jabatan) — value SID, supaya server bisa resolve identitas lengkap
     * server-side lewat findPicBySid(), sama pola dengan pelaporOptions().
     *
     * @return list<array{id: null, value: string, label: string}>
     */
    public function picIdentityOptions(string $query): array
    {
        return $this->mapPicBySid($this->searchEmployees($query));
    }

    /**
     * Resolve identitas PIC by SID — dipakai server-side saat simpan BEATS
     * (lihat OaseBeatsController::resolvePic()).
     *
     * @return array{sid:string,npk:?string,nama:?string,jabatan:?string}|null
     */
    public function findPicBySid(string $sid): ?array
    {
        $sid = trim($sid);
        if ($sid === '') {
            return null;
        }

        $rows = $this->searchEmployees($sid);
        foreach ($rows as $row) {
            if (strtoupper(trim((string) ($row['sid'] ?? ''))) === strtoupper($sid)) {
                return [
                    'sid' => strtoupper(trim((string) $row['sid'])),
                    'npk' => $this->nullableString($row['npk'] ?? null),
                    'nama' => $this->nullableString($row['nama'] ?? null),
                    'jabatan' => $this->nullableString($row['jabatan_struktural'] ?? $row['jabatan_fungsional'] ?? null),
                ];
            }
        }

        return null;
    }

    /**
     * Query mentah karyawan dari bcsid.m_safety_all_karyawan (fallback ke
     * bcsid.m_karyawan kalau nihil — lihat gotcha master-data-karyawan: tabel
     * pertama hilang ~150 AKTIF & 3.726 BARU) — sumber bersama buat PIC
     * (nama-based) dan PIC BEATS (SID-based).
     *
     * @return list<array<string, mixed>>
     */
    private function searchEmployees(string $query): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 2) {
            return [];
        }

        $q = RfidClickHouseClient::quote($query);

        try {
            $rows = $this->clickhouse->select(
                "SELECT kode_sid AS sid, nik AS npk, nama, jabatan_struktural, jabatan_fungsional,
                        nama_perusahaan AS perusahaan, status_karyawan AS status
                 FROM bcsid.m_safety_all_karyawan
                 WHERE kode_sid = {$q} OR positionCaseInsensitive(nama, {$q}) > 0
                 ORDER BY (kode_sid = {$q}) DESC, nama
                 LIMIT 20"
            );

            if (empty($rows)) {
                $rows = $this->clickhouse->select(
                    "SELECT k.kode_sid AS sid, k.nik AS npk, k.nama AS nama, j.nama AS jabatan_struktural,
                            p.nama AS perusahaan, s.nama AS status
                     FROM bcsid.m_karyawan AS k
                     LEFT JOIN bcsid.m_perusahaan AS p ON p.id = k.id_perusahaan
                     LEFT JOIN bcsid.m_jabatan AS j ON j.id = k.id_jabatan
                     LEFT JOIN bcsid.m_status AS s ON s.id = k.id_status
                     WHERE k.kode_sid = {$q} OR positionCaseInsensitive(k.nama, {$q}) > 0
                     ORDER BY (k.kode_sid = {$q}) DESC, k.nama
                     LIMIT 20"
                );
            }

            return $rows;
        } catch (Throwable $e) {
            Log::warning('OaseBeatsLookupService (pic): '.$e->getMessage());

            return [];
        }
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array{id: null, value: string, label: string}>
     */
    private function mapPicByName(array $rows): array
    {
        return collect($rows)
            ->map(function (array $row): ?array {
                $nama = trim((string) ($row['nama'] ?? ''));
                if ($nama === '') {
                    return null;
                }

                return [
                    'id' => null,
                    'value' => $nama,
                    'label' => $this->picLabel($row),
                ];
            })
            ->filter()
            ->unique('value')
            ->values()
            ->all();
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array{id: null, value: string, label: string}>
     */
    private function mapPicBySid(array $rows): array
    {
        return collect($rows)
            ->map(function (array $row): ?array {
                $sid = trim((string) ($row['sid'] ?? ''));
                if ($sid === '') {
                    return null;
                }

                // npk/nama/jabatan ikut dikirim supaya form BEATS bisa
                // menampilkan identitas PIC penerima seperti /isc/maps.
                return [
                    'id' => null,
                    'value' => strtoupper($sid),
                    'label' => $this->picLabel($row),
                    'npk' => trim((string) ($row['npk'] ?? '')),
                    'nama' => trim((string) ($row['nama'] ?? '')),
                    'jabatan' => trim((string) ($row['jabatan_struktural'] ?? $row['jabatan_fungsional'] ?? '')),
                ];
            })
            ->filter()
            ->unique('value')
            ->values()
            ->all();
    }

    /** @param  array<string, mixed>  $row */
    private function picLabel(array $row): string
    {
        $jabatan = trim((string) ($row['jabatan_struktural'] ?? $row['jabatan_fungsional'] ?? ''));
        $perusahaan = trim((string) ($row['perusahaan'] ?? ''));
        $status = trim((string) ($row['status'] ?? ''));
        $sid = trim((string) ($row['sid'] ?? ''));

        $labelParts = array_filter([
            trim((string) ($row['nama'] ?? '')) ?: null,
            $jabatan !== '' ? $jabatan : null,
            $perusahaan !== '' ? $perusahaan : null,
            $status !== '' ? "status: {$status}" : null,
        ]);

        return implode(' · ', $labelParts).($sid !== '' ? " ({$sid})" : '');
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
