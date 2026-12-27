<?php

declare(strict_types=1);

namespace App\Services\Ohs360;

use App\Services\OhsScoreCard\ScoreCardParameterRegistry;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Menyatukan katalog config/ohs360.php dengan ambang resmi Score Card menjadi
 * daftar indikator yang seragam untuk semua sudut pandang.
 */
final class Ohs360Katalog
{
    /** @return array<int, array{kode: string, nama: string, program: array<int, array{nama: string, indikator: array<int, string>}>, mendukung: array<int, string>}> */
    public function departemen(): array
    {
        $hasil = [];

        foreach (config('ohs360.departemen') as $kode => $dept) {
            $program = [];
            foreach ($dept['program'] as $nama => $indikator) {
                $program[] = ['nama' => $nama, 'indikator' => array_map(fn (array $i): string => $this->kode($i), $indikator)];
            }

            $hasil[] = [
                'kode' => $kode,
                'nama' => $dept['nama'],
                'program' => $program,
                'mendukung' => array_map(fn (string $n): string => $this->kodeRujukan($n), $dept['mendukung']),
            ];
        }

        return $hasil;
    }

    /** @return array<int, array{kode: string, nama: string, tanya: string, utama: ?string, ket: string, indikator: array<int, string>}> */
    public function langkah(): array
    {
        $hasil = [];
        foreach (config('ohs360.langkah') as $kode => $l) {
            $hasil[] = [
                'kode' => $kode,
                'nama' => $l['nama'],
                'tanya' => $l['tanya'],
                'utama' => $l['utama'] === null ? null : $this->kodeRujukan($l['utama']),
                'ket' => $l['ket'],
                'indikator' => array_map(fn (string $n): string => $this->kodeRujukan($n), $l['indikator']),
            ];
        }

        return $hasil;
    }

    /** @return array<string, array<string, mixed>> indikator per kode */
    public function indikator(): array
    {
        $registry = array_column(ScoreCardParameterRegistry::parameter(), null, 'nama');
        $hasil = [];

        foreach (config('ohs360.departemen') as $kodeDept => $dept) {
            foreach ($dept['program'] as $program => $daftar) {
                foreach ($daftar as $i) {
                    $detail = isset($i['sc']) ? $this->dariScoreCard($i, $registry) : $this->tambahan($i);
                    $hasil[$this->kode($i)] = $detail + [
                        'kode' => $this->kode($i),
                        'dept' => $kodeDept,
                        'program' => $program,
                        'jenis' => $i['jenis'] ?? 'leading',
                    ];
                }
            }
        }

        return $hasil;
    }

    /** @param array<string, array<string, mixed>> $registry */
    private function dariScoreCard(array $i, array $registry): array
    {
        $p = $registry[$i['sc']] ?? throw new InvalidArgumentException("Parameter Score Card tidak dikenal: {$i['sc']}");

        return [
            'nama' => $p['nama'],
            'asal' => 'score_card',
            'periode' => 'bulan',
            'satuan' => $p['band'] === ScoreCardParameterRegistry::BAND_CACAH ? 'temuan' : '%',
            'band' => $p['band'],
            'ambang' => $p['ambang'],
            // Tanpa band, arahnya tidak bisa ditebak dari registry; katalog boleh menimpanya.
            'arah' => $i['arah'] ?? (in_array($p['band'], [ScoreCardParameterRegistry::BAND_TURUN, ScoreCardParameterRegistry::BAND_CACAH, null], true) ? 'turun' : 'naik'),
            'siap' => 'A',
        ];
    }

    private function tambahan(array $i): array
    {
        return [
            'nama' => $i['nama'],
            'asal' => 'program',
            'periode' => 'minggu',
            'satuan' => $i['satuan'],
            'band' => $i['target'] === null ? null : 'target_' . $i['arah'],
            'ambang' => $i['target'] === null ? [] : [$i['target']],
            'arah' => $i['arah'],
            'siap' => $i['siap'],
        ];
    }

    private function kode(array $i): string
    {
        return isset($i['sc']) ? $this->kodeScoreCard($i['sc']) : $i['kode'];
    }

    private function kodeRujukan(string $rujukan): string
    {
        return preg_match('/^[a-z0-9_]+$/', $rujukan) === 1 ? $rujukan : $this->kodeScoreCard($rujukan);
    }

    private function kodeScoreCard(string $nama): string
    {
        return 'sc_' . Str::slug($nama, '_');
    }
}
