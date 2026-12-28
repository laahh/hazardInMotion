<?php

declare(strict_types=1);

namespace App\Services\PetaRisiko\Drm;

use App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiLuar;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Aktivitas yang namanya sudah terdaftar di HIRA (hira_activity tingkat teratas) tetapi belum punya dokumen HIRA
 * (hira_master) di aktivitas itu maupun turunannya. Sumbernya database `hira` di ClickHouse, bukan salinan `obds`
 * yang tertinggal.
 */
final class DrmHiraTerdaftar
{
    private const KUNCI_CACHE = 'peta-risiko:hira-tanpa-dokumen:v1';

    private const CACHE_DETIK = 3600;

    /** Jeda sebelum mencoba lagi setelah ClickHouse gagal, supaya halaman tidak menunggu timeout setiap dibuka. */
    private const JEDA_GAGAL_DETIK = 60;

    private const BATAS_DETIK = 10;

    public function __construct(private readonly RfidClickHouseClient $ch)
    {
    }

    /** @return array<string, true>|null nama aktivitas (norm) tanpa dokumen; null bila data HIRA tidak terbaca */
    public function tanpaDokumen(): ?array
    {
        $simpanan = Cache::get(self::KUNCI_CACHE);
        if (is_array($simpanan)) {
            return $simpanan['nama'];
        }
        try {
            $nama = $this->hitung($this->ch->select('
SELECT id, name, parent_id,
       id IN (SELECT assumeNotNull(hira_activity_id) FROM hira.hira_master WHERE hira_activity_id IS NOT NULL) AS dok
FROM hira.hira_activity', self::BATAS_DETIK));
        } catch (Throwable $e) {
            report($e);
            $nama = null;
        }
        Cache::put(self::KUNCI_CACHE, ['nama' => $nama], $nama === null ? self::JEDA_GAGAL_DETIK : self::CACHE_DETIK);

        return $nama;
    }

    /**
     * Dokumen menempel di aktivitas spesifik, jadi ditelusuri ke atas sampai aktivitas teratasnya. Nama yang dipakai
     * beberapa aktivitas teratas dianggap berdokumen bila salah satunya berdokumen.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, true>
     */
    private function hitung(array $rows): array
    {
        $induk = [];
        foreach ($rows as $r) {
            $induk[(int) $r['id']] = (int) $r['parent_id'];
        }
        $berdokumen = [];
        foreach ($rows as $r) {
            $id = (int) $r['dok'] === 1 ? (int) $r['id'] : 0;
            while ($id !== 0 && ! isset($berdokumen[$id])) {
                $berdokumen[$id] = true;
                $id = $induk[$id] ?? 0;
            }
        }
        $tanpa = [];
        $ada = [];
        foreach ($rows as $r) {
            $nama = DrmStatusRelevansiLuar::norm((string) $r['name']);
            if ((int) $r['parent_id'] !== 0 || $nama === '') {
                continue;
            }
            if (isset($berdokumen[(int) $r['id']])) {
                $ada[$nama] = true;
            } else {
                $tanpa[$nama] = true;
            }
        }

        return array_diff_key($tanpa, $ada);
    }
}
