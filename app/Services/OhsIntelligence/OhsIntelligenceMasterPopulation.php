<?php

namespace App\Services\OhsIntelligence;

class OhsIntelligenceMasterPopulation
{
    public const OVERRIDES = [
        '4FRDF' => ['site_evaluasi' => 'MARINE', 'gate' => 'any', 'reason' => 'Heru Prasetya — override HO→MARINE, semua RFID valid'],
        'O7IYG' => ['site_evaluasi' => 'MARINE', 'gate' => 'any', 'reason' => 'Ferry Eddyantha Ginting — override HO→MARINE, semua RFID valid'],
        'QQURV' => ['site_evaluasi' => 'MARINE', 'gate' => 'any', 'reason' => 'Hasdiman Aludin — override HO→MARINE, semua RFID valid'],
    ];

    public function load(): array
    {
        $decoded = json_decode(file_get_contents(base_path('docs/master_ohs_div.json')), true);

        $rows = [];
        foreach ($decoded['Data Karyawan'] as $raw) {
            if ($raw['Status Karyawan'] !== 'AKTIF') {
                continue;
            }

            $sid = $raw['Kode SID'];
            $siteFinal = OhsIntelligenceSiteNames::normalize($raw['Site Final']);
            $override = self::OVERRIDES[$sid] ?? null;

            $rows[] = [
                'sid' => $sid,
                'nama' => $raw['Nama'],
                'nik' => $raw['NIK'],
                'site_final' => $siteFinal,
                'site_evaluasi' => $override['site_evaluasi'] ?? $siteFinal,
                'override_reason' => $override['reason'] ?? null,
                'status_karyawan' => $raw['Status Karyawan'],
            ];
        }

        return $rows;
    }
}
