<?php

declare(strict_types=1);

namespace Tests\Unit\Dms;

use App\Services\Dms\Roster\DmsRosterDelegasiService as Delegasi;
use PHPUnit\Framework\TestCase;

/** Aturan delegasi tugas roster (tanpa DB). */
class DmsRosterDelegasiTest extends TestCase
{
    public function test_pengganti_libur_memakai_shift_yang_didelegasikan(): void
    {
        $r = $this->rencana('D1', 'OFF');

        $this->assertSame([], $r['galat']);
        $this->assertSame(['tanggal' => '2026-12-26', 'lama' => 'D1', 'baru' => 'I', 'delegasi' => ['sid' => 'B', 'nama' => 'Budi', 'lama' => 'OFF', 'baru' => 'D1']], $r['perubahan'][0]);
    }

    public function test_pengganti_yang_sudah_bekerja_tetap_dengan_kodenya(): void
    {
        $this->assertSame('D3', $this->rencana('D1', 'D3')['perubahan'][0]['delegasi']['baru']);
    }

    public function test_ditolak_bila_pengganti_cuti_atau_beda_shift(): void
    {
        foreach (['CT', 'S', 'I', 'N2'] as $kode) {
            $this->assertNotSame([], $this->rencana('D1', $kode)['galat'], $kode);
        }
    }

    public function test_ditolak_bila_tidak_ada_tugas_lewat_atau_menunggu(): void
    {
        $this->assertNotSame([], $this->rencana('OFF', 'OFF')['galat']);
        $this->assertNotSame([], $this->rencana('D1', 'OFF', hariIni: '2026-12-27')['galat']);
        $this->assertNotSame([], $this->rencana('D1', 'OFF', menunggu: ['2026-12-26' => 'CT'])['galat']);
        $this->assertNotSame([], $this->rencana('D1', 'OFF', alasan: 'D1')['galat']);
    }

    /**
     * @param  array<string, string>  $menunggu
     * @return array{galat: list<string>, perubahan: list<array<string, mixed>>}
     */
    private function rencana(string $kodeAsal, string $kodePengganti, string $hariIni = '2026-12-25', array $menunggu = [], string $alasan = 'I'): array
    {
        $hari = static fn (string $kode): array => [['tanggal' => '2026-12-26', 'kode' => $kode, 'boleh' => true]];

        return Delegasi::rencana($hari($kodeAsal), $hari($kodePengganti), 'B', 'Budi', ['2026-12-26'], $alasan, $menunggu, [], $hariIni);
    }
}
