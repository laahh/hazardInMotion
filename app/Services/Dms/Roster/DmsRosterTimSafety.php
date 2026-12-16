<?php

declare(strict_types=1);

namespace App\Services\Dms\Roster;

/**
 * Personil Tim Safety untuk tab "Tim Safety" di Upload Roster: karyawan
 * AKTIF yang departemennya mengandung config dms_roster.tim_safety.departemen,
 * dibaca dari file JSON personil OHS (config dms_roster.tim_safety.sumber).
 */
final class DmsRosterTimSafety
{
    private ?string $galat = null;

    /**
     * @return list<array{sid:string,nama:string,perusahaan:string,jabatan:string,site:string}>|null
     *         null = file tidak ada / tidak bisa dibaca (alasan di galatTerakhir()).
     */
    public function karyawan(string $site = ''): ?array
    {
        $semua = $this->semua();
        if ($semua === null || $site === '') {
            return $semua;
        }

        return array_values(array_filter($semua, static fn (array $k): bool => $k['site'] === $site));
    }

    /**
     * Jumlah personil per site, urut config dms_roster.site_order lalu abjad.
     *
     * @return array<string, int>|null
     */
    public function perSite(): ?array
    {
        $semua = $this->semua();
        if ($semua === null) {
            return null;
        }
        $hasil = [];
        foreach ($semua as $k) {
            $hasil[$k['site']] = ($hasil[$k['site']] ?? 0) + 1;
        }
        uksort($hasil, fn (string $a, string $b): int => [$this->urutSite($a), $a] <=> [$this->urutSite($b), $b]);

        return $hasil;
    }

    public function galatTerakhir(): ?string
    {
        return $this->galat;
    }

    /**
     * @return list<array{sid:string,nama:string,perusahaan:string,jabatan:string,site:string}>|null
     */
    private function semua(): ?array
    {
        $path = (string) config('dms_roster.tim_safety.sumber');
        if ($path === '' || ! is_file($path)) {
            $this->galat = 'File personil tidak ditemukan ('.basename($path).').';

            return null;
        }
        $data = json_decode((string) file_get_contents($path), true);
        if (! is_array($data) || ! is_array($data['Data Karyawan'] ?? null)) {
            $this->galat = 'File personil bukan JSON dengan kunci "Data Karyawan".';

            return null;
        }

        $departemen = mb_strtoupper((string) config('dms_roster.tim_safety.departemen', 'SAFETY OPERATIONS'));
        $teks = static fn (array $r, string $k): string => trim((string) ($r[$k] ?? ''));
        $hasil = [];
        $sidAda = [];
        foreach ($data['Data Karyawan'] as $r) {
            if (! is_array($r)
                || ! str_contains(mb_strtoupper($teks($r, 'Departemen')), $departemen)
                || mb_strtoupper($teks($r, 'Status Karyawan')) !== 'AKTIF') {
                continue;
            }
            $sid = mb_strtoupper($teks($r, 'Kode SID'));
            if (preg_match('/^[A-Z0-9]{1,20}$/', $sid) !== 1 || isset($sidAda[$sid])) {
                continue;
            }
            $sidAda[$sid] = true;
            $hasil[] = [
                'sid' => $sid,
                'nama' => $teks($r, 'Nama'),
                'perusahaan' => $teks($r, 'Perusahaan'),
                'jabatan' => $teks($r, 'Jabatan Struktural') ?: $teks($r, 'Jabatan Fungsional'),
                'site' => $teks($r, 'Site Final') ?: ($teks($r, 'Site Dedicated') ?: '-'),
            ];
        }
        usort($hasil, fn (array $a, array $b): int => [$this->urutSite($a['site']), $a['site'], $a['nama']]
            <=> [$this->urutSite($b['site']), $b['site'], $b['nama']]);
        $this->galat = null;

        return $hasil;
    }

    private function urutSite(string $site): int
    {
        $i = array_search($site, (array) config('dms_roster.site_order', []), true);

        return $i === false ? PHP_INT_MAX : (int) $i;
    }
}
