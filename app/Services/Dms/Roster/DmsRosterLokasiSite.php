<?php

declare(strict_types=1);

namespace App\Services\Dms\Roster;

use App\Services\SportEvaluation\RfidClickHouseClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Detail lokasi aktif per site untuk dropdown "Lokasi" di template Tim Safety.
 *
 * Sumber: snapshot terakhir ClickHouse obds.lokasi_histori (status_detil_lokasi
 * = '1'), sama dengan Coverage Area di OHS Intelligence Center. Koma / titik
 * koma di nama diganti "/" karena koma dipakai sebagai pemisah multi-pilih.
 */
final class DmsRosterLokasiSite
{
    private const CACHE_KEY = 'dms_roster:tim_safety:lokasi_site:v1';

    private const CACHE_DETIK = 3600;

    private const TIMEOUT_DETIK = 30;

    /** Site yang tidak dipakai di lapangan (huruf besar). */
    private const SITE_DISEMBUNYIKAN = ['JAKARTA'];

    public function __construct(private readonly RfidClickHouseClient $ch)
    {
    }

    /**
     * @return array<string, list<string>>|null  site => detail lokasi (urut abjad);
     *                                           null = ClickHouse gagal dibaca.
     */
    public function perSite(): ?array
    {
        $ada = Cache::get(self::CACHE_KEY);
        if (is_array($ada)) {
            return $ada;
        }

        try {
            $hasil = self::kelompokkan($this->ch->select($this->sql(), self::TIMEOUT_DETIK));
        } catch (\Throwable $e) {
            Log::warning('DmsRosterLokasiSite: gagal membaca obds.lokasi_histori', ['error' => $e->getMessage()]);

            return null;
        }
        if ($hasil !== []) {
            Cache::put(self::CACHE_KEY, $hasil, self::CACHE_DETIK);
        }

        return $hasil;
    }

    /**
     * Nama site dinormalkan untuk mencocokkan site personil dengan site DB.
     */
    public static function kunciSite(string $site): string
    {
        return mb_strtoupper((string) preg_replace('/\s+/u', ' ', trim($site)));
    }

    /**
     * @param  list<array<string, mixed>>  $baris  [{site, lokasi}]
     * @return array<string, list<string>>
     */
    public static function kelompokkan(array $baris): array
    {
        $hasil = [];
        foreach ($baris as $b) {
            $site = trim((string) preg_replace('/\s+/u', ' ', (string) ($b['site'] ?? '')));
            $lokasi = self::bersihkan((string) ($b['lokasi'] ?? ''));
            if ($site === '' || $lokasi === '' || in_array(self::kunciSite($site), self::SITE_DISEMBUNYIKAN, true)) {
                continue;
            }
            $hasil[$site][mb_strtolower($lokasi)] ??= $lokasi;
        }
        ksort($hasil, SORT_NATURAL | SORT_FLAG_CASE);

        return array_map(static function (array $daftar): array {
            $daftar = array_values($daftar);
            natcasesort($daftar);

            return array_values($daftar);
        }, $hasil);
    }

    /** Satu nama lokasi aman dipakai sebagai item dropdown multi-pilih. */
    public static function bersihkan(string $lokasi): string
    {
        $teks = str_replace("\u{00A0}", ' ', $lokasi);
        // "KM 7,5" = desimal → "7.5"; selain itu ("CV 14,15", "Oli, Aki") → "/".
        $teks = (string) preg_replace('/(\d),(\d)(?!\d)/u', '$1.$2', $teks);
        $teks = (string) preg_replace('/\s*[,;]\s*/u', '/', $teks);
        $teks = trim((string) preg_replace('/\s+/u', ' ', $teks));
        // Hindari isian yang dibaca Excel sebagai rumus.
        $teks = ltrim($teks, '=+-@');

        return mb_substr(trim($teks), 0, DmsRosterPenugasan::MAKS_ITEM);
    }

    private function sql(): string
    {
        return <<<'SQL'
            SELECT trimBoth(ifNull(Site, '')) AS site,
                   trimBoth(ifNull(`Detil Lokasi`, '')) AS lokasi
            FROM obds.lokasi_histori
            WHERE Date = (SELECT max(Date) FROM obds.lokasi_histori)
              AND status_detil_lokasi = '1'
              AND `Id Detil Lokasi` > 0
            GROUP BY site, lokasi
            SQL;
    }
}
