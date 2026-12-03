<?php

declare(strict_types=1);

namespace Tests\Unit\Dms;

use App\Services\Dms\Roster\DmsRosterAksesPerusahaan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDO;
use Tests\TestCase;

/**
 * sidPerusahaan(): SID pada satu upload yang perusahaannya termasuk daftar
 * ejaan tertentu — dipakai untuk memecah roster campuran saat approve sebagian
 * (php -d extension=pdo_sqlite vendor/bin/phpunit tests/Unit/Dms).
 */
class DmsRosterAksesPerusahaanSidTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('pdo_sqlite tidak aktif.');
        }
        config([
            'database.connections.uji_akses' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
            'database.default' => 'uji_akses',
        ]);
        DB::purge('uji_akses');
        Schema::create('dms_roster_master_jadwal', static function (Blueprint $t): void {
            $t->id();
            $t->unsignedBigInteger('upload_id');
            $t->string('kode_sid', 20);
            $t->string('perusahaan', 255)->nullable();
        });
        DB::table('dms_roster_master_jadwal')->insert([
            ['upload_id' => 1, 'kode_sid' => 'A1', 'perusahaan' => 'PT Berau Coal'],
            ['upload_id' => 1, 'kode_sid' => 'A1', 'perusahaan' => 'PT Berau Coal'],
            ['upload_id' => 1, 'kode_sid' => 'A2', 'perusahaan' => ' PT Berau Coal '],
            ['upload_id' => 1, 'kode_sid' => 'B1', 'perusahaan' => 'PT Agung Buana Rezeki'],
            ['upload_id' => 2, 'kode_sid' => 'C1', 'perusahaan' => 'PT Berau Coal'],
        ]);
    }

    public function test_hanya_sid_perusahaan_yang_cocok_dari_upload_ini(): void
    {
        $sid = app(DmsRosterAksesPerusahaan::class)->sidPerusahaan(1, ['PT Berau Coal']);

        sort($sid);
        $this->assertSame(['A1', 'A2'], $sid);
    }

    public function test_ejaan_kosong_tidak_mengembalikan_apa_pun(): void
    {
        $this->assertSame([], app(DmsRosterAksesPerusahaan::class)->sidPerusahaan(1, []));
    }
}
