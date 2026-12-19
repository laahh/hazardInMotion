<?php

declare(strict_types=1);

namespace Tests\Unit\Dms;

use App\Services\Dms\Roster\DmsRosterSodMonitor;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

/**
 * Bagian murni Monitoring Daily Roster SOD: plan (shift + lokasi penugasan)
 * dibanding RFID/SAP aktual per hari. Bulan Februari 2027, hari ini 3 Feb.
 */
class DmsRosterSodMonitorTest extends TestCase
{
    private const PERSONIL = [
        ['sid' => 'aaa1', 'nama' => 'A', 'perusahaan' => 'PT', 'jabatan' => 'J', 'site' => 'BMO 1'],
        ['sid' => 'BBB2', 'nama' => 'B', 'perusahaan' => 'PT', 'jabatan' => 'J', 'site' => 'BMO 2'],
    ];

    private function susun(array $plan, array $aktual): array
    {
        return DmsRosterSodMonitor::susun(self::PERSONIL, $plan, $aktual, CarbonImmutable::create(2027, 2, 1), CarbonImmutable::create(2027, 2, 3));
    }

    public function test_status_harian_dan_coverage_lokasi(): void
    {
        $plan = [
            'AAA1' => [
                '2027-02-01' => ['kode' => 'D1', 'lokasi' => ['Pit A', 'Disposal']],
                '2027-02-02' => ['kode' => 'D2', 'lokasi' => ['Pit A']],
                '2027-02-03' => ['kode' => 'OFF', 'lokasi' => []],
                '2027-02-04' => ['kode' => 'D3', 'lokasi' => ['Pit A']],
            ],
            'BBB2' => [
                '2027-02-01' => ['kode' => 'OFF', 'lokasi' => []],
            ],
        ];
        $aktual = [
            'AAA1' => [
                // SAP di "pit a" (beda huruf besar) menutup Pit A; Disposal tidak ada SAP.
                '2027-02-01' => ['rfid' => 1, 'sap' => 3, 'lokasi' => ['pit a' => 2, 'jalan x' => 1]],
                '2027-02-03' => ['rfid' => 1, 'sap' => 0, 'lokasi' => []],
            ],
        ];

        $h = $this->susun($plan, $aktual);
        $a = $h['personil'][0]['hari'];

        $this->assertCount(28, $h['hari']);
        $this->assertSame('sesuai', $a['2027-02-01']['status']);
        $this->assertSame([['lokasi' => 'Pit A', 'sap' => 2], ['lokasi' => 'Disposal', 'sap' => 0]], $a['2027-02-01']['tugas']);
        $this->assertSame('tidak_hadir', $a['2027-02-02']['status']);
        $this->assertSame('masuk_off', $a['2027-02-03']['status']);
        $this->assertSame('rencana', $a['2027-02-04']['status']);
        $this->assertSame('sesuai_off', $h['personil'][1]['hari']['2027-02-01']['status']);
        $this->assertSame('tanpa_plan', $h['personil'][1]['hari']['2027-02-02']['status']);

        $r = $h['ringkasan'];
        $this->assertSame(2, $r['personil']);
        $this->assertSame(2, $r['kerja']);
        $this->assertSame(1, $r['hadir']);
        $this->assertSame(1, $r['tidak_hadir']);
        $this->assertSame(1, $r['masuk_off']);
        $this->assertSame(3, $r['tugas']);          // hari depan tidak dihitung
        $this->assertSame(1, $r['cover']);
        $this->assertSame(3, $r['sap']);
        $this->assertSame(2, $r['sap_tugas']);
        $this->assertSame(2, $r['tanpa_plan']);      // BBB2 tgl 2 & 3
        $this->assertSame(4, $r['dinilai']);
        $this->assertSame(2, $r['sesuai']);
        $this->assertSame(50.0, $r['persen_sesuai']);
        $this->assertSame(33.3, $r['persen_cover']);

        $this->assertSame(['kerja' => 1, 'hadir' => 1, 'tidak_hadir' => 0, 'masuk_off' => 0, 'tanpa_plan' => 0, 'tugas' => 2, 'cover' => 1, 'sap' => 3, 'sap_tugas' => 2], $h['harian']['2027-02-01']);
        $this->assertSame(['kerja' => 2, 'hadir' => 1, 'tugas' => 3, 'cover' => 1, 'sap' => 3], $h['personil'][0]['total']);
    }

    public function test_sap_tanpa_rfid_dianggap_hadir_dan_nama_lokasi_dinormalkan(): void
    {
        $plan = ['AAA1' => ['2027-02-01' => ['kode' => 'N1', 'lokasi' => ['Tunnel CV 14,15 & 49 BC']]]];
        $aktual = ['AAA1' => ['2027-02-01' => ['rfid' => 0, 'sap' => 1, 'lokasi' => [DmsRosterSodMonitor::normal('Tunnel CV 14/15 & 49 BC') => 1]]]];

        $sel = $this->susun($plan, $aktual)['personil'][0]['hari']['2027-02-01'];

        $this->assertSame('sesuai', $sel['status']);
        $this->assertSame(1, $sel['tugas'][0]['sap']);
    }

    public function test_hari_kerja(): void
    {
        $this->assertTrue(DmsRosterSodMonitor::hariKerja('D5'));
        $this->assertTrue(DmsRosterSodMonitor::hariKerja('N7'));
        $this->assertFalse(DmsRosterSodMonitor::hariKerja('OFF'));
        $this->assertFalse(DmsRosterSodMonitor::hariKerja('CT'));
    }
}
