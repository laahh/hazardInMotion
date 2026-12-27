<?php

declare(strict_types=1);

namespace Tests\Unit\Ohs360;

use App\Services\Ohs360\Ohs360OrangMonitor as M;
use App\Services\Ohs360\Ohs360Shift;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

final class Ohs360OrangMonitorTest extends TestCase
{
    private const D = ['kode' => 'D2', 'kerja' => 1];

    private const N = ['kode' => 'N1', 'kerja' => 1];

    private const OFF = ['kode' => 'OFF', 'kerja' => 0];

    public function test_status_orang_terjadwal(): void
    {
        $this->assertSame('hadir', M::status('siang', self::D, ['n_siang' => 1], true));
        $this->assertSame('sap_tanpa_rfid', M::status('siang', self::D, ['sap' => 2], true));
        $this->assertSame('belum_masuk', M::status('siang', self::D, [], true));
        $this->assertSame('tanpa_jejak', M::status('siang', self::D, [], false));
        $this->assertSame('hadir', M::status('malam', self::N, ['n_malam' => '1'], true));
    }

    public function test_status_orang_tidak_terjadwal(): void
    {
        $this->assertSame('masuk_libur', M::status('siang', self::OFF, ['n_siang' => 1], true));
        $this->assertSame('tanpa_roster', M::status('siang', null, ['n_siang' => 1], true));
        $this->assertSame('beda_shift', M::status('malam', self::D, ['n_malam' => 1], true));
        $this->assertNull(M::status('siang', self::OFF, [], true));
        $this->assertNull(M::status('siang', self::N, [], true));
    }

    public function test_keluar_masuk_gate_di_shift_sendiri_bukan_beda_shift(): void
    {
        $this->assertNull(M::status('malam', self::D, ['n_siang' => 1, 'n_malam' => 1], true));
    }

    public function test_susun_menggabungkan_sumber_dan_menandai(): void
    {
        $kosong = '1970-01-01 00:00:00.000';
        $h = M::susun('siang',
            [['kunci' => '12345'] + self::D, ['kunci' => 'AAA'] + self::OFF, ['kunci' => 'BBB'] + self::D],
            [
                ['kunci' => '12345', 'n_siang' => 2, 'n_malam' => 0, 'masuk' => '2026-12-26 05:10:00.000', 'masuk_akhir' => '2026-12-26 13:00:00.000', 'keluar' => '2026-12-26 12:00:00.000', 'site_rfid' => 'PMO', 'gate' => 'G1', 'sap' => 0],
                ['kunci' => 'BBB', 'n_siang' => 0, 'n_malam' => 0, 'masuk' => $kosong, 'masuk_akhir' => $kosong, 'keluar' => $kosong, 'site_rfid' => '', 'gate' => '', 'sap' => 0],
            ],
            [['kunci' => '12345', 'nm' => 'Budi', 'pt' => 'PT X', 'site' => '', 'jabatan' => 'Foreman', 'permit' => 'PASSED']],
            [['kunci' => 'BBB']],
            [['kunci' => '12345', 'layer' => 'Layer 1 BC', 'banned' => 1, 'alasan' => 'BANNED SAP']],
            [['kunci' => '12345', 'n' => 1]],
        );

        $this->assertSame(1, $h['libur']);
        $this->assertSame('2026-12-26 13:00', $h['rfid_terakhir']);
        $this->assertSame(['belum_masuk', 'hadir'], array_column($h['orang'], 'status'));
        $budi = $h['orang'][1];
        $this->assertSame('12345', $budi['sid']);
        $this->assertSame('BMO 1', $budi['site']);
        $this->assertSame('2026-12-26 05:10', $budi['masuk']);
        $this->assertNull($budi['keluar'], 'tap keluar sebelum tap masuk terakhir berarti masih di dalam');
        $this->assertSame(['banned', 'fatigue', 'pengawas_tanpa_sap'], $budi['tanda']);
        $this->assertSame('BBB', $h['orang'][0]['nama'], 'tanpa master karyawan, SID jadi nama');

        $r = M::ringkas($h['orang']);
        $this->assertSame([2, 1, 50.0], [$r['terjadwal'], $r['tap'], $r['persen_hadir']]);
        $this->assertCount(1, M::saring($h['orang'], ['tanda' => 'banned']));
        $this->assertCount(1, M::saring($h['orang'], ['q' => 'budi', 'site' => 'BMO 1']));
        $this->assertNull(M::ringkas([])['persen_hadir']);
    }

    public function test_shift_berjalan_dan_input_tidak_valid(): void
    {
        $jam = static fn (string $t): CarbonImmutable => CarbonImmutable::parse($t, Ohs360Shift::ZONA);
        $this->assertSame('2026-12-26:malam', Ohs360Shift::sekarang($jam('2026-12-27 03:59'))->kunci());
        $this->assertSame('2026-12-27:siang', Ohs360Shift::sekarang($jam('2026-12-27 04:00'))->kunci());
        $this->assertSame('2026-12-27:malam', Ohs360Shift::sekarang($jam('2026-12-27 15:00'))->kunci());

        $kini = $jam('2026-12-27 10:00');
        $this->assertSame('2026-12-27:siang', Ohs360Shift::dari('2026-02-31', 'x', $kini)->kunci());
        $this->assertSame('2026-12-27:malam', Ohs360Shift::dari('2027-01-05', 'malam', $kini)->kunci());
        $this->assertTrue(Ohs360Shift::dari('2026-12-27', 'malam', $kini)->belumMulai($kini));
        $this->assertFalse(Ohs360Shift::dari('2026-12-26', 'siang', $kini)->berjalan($kini));
    }
}
