<?php

namespace Tests\Unit\PetaRisiko;

use App\Services\PetaRisiko\Drm\Master\DrmMasterBarisManual;
use App\Services\PetaRisiko\Drm\Master\DrmMasterDb;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Tambah baris HIRA manual (M01 tab "Input Manual") — ri/aid dialokasikan otomatis di rentang khusus (AWAL_RI/
 * AWAL_AID), tidak pernah diketik manual. SQLite memori di koneksi tersendiri (bukan database .env).
 */
class DrmMasterBarisManualTest extends TestCase
{
    private string $koneksiAsal;

    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia.');
        }
        $this->koneksiAsal = (string) config('database.default');
        config(['database.connections.uji_drm' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::setDefaultConnection('uji_drm');
        (require base_path('database/migrations/2026_11_17_100000_create_drm_master_tables.php'))->up();
        (require base_path('database/migrations/2026_12_02_150000_add_sumber_to_drm_master_baris_table.php'))->up();
    }

    protected function tearDown(): void
    {
        DB::purge('uji_drm');
        DB::setDefaultConnection($this->koneksiAsal);
        parent::tearDown();
    }

    private function data(array $override = []): array
    {
        return array_merge([
            'aktivitas' => 'Perbaikan Genset Darurat', 'sub' => 'Servis rutin', 'bahaya' => 'Tersengat listrik',
            'kb' => 'High', 'umum' => false, 'aktif' => true, 'catatan' => '',
        ], $override);
    }

    public function test_tambah_mengalokasikan_ri_dan_aid_di_rentang_khusus_dan_menandai_sumber_manual(): void
    {
        $svc = app(DrmMasterBarisManual::class);

        $ri = $svc->tambah($this->data(), 7);

        $this->assertGreaterThanOrEqual(9000000, $ri);
        $baris = DB::table('drm_master_baris')->where('ri', $ri)->first();
        $this->assertNotNull($baris);
        $this->assertSame('manual', $baris->sumber);
        $this->assertSame('Perbaikan Genset Darurat', $baris->aktivitas);
        $this->assertGreaterThanOrEqual(900000, $baris->aid);
        $aktivitas = DB::table('drm_master_aktivitas')->where('aid', $baris->aid)->first();
        $this->assertNotNull($aktivitas);
        $this->assertSame('K0', $aktivitas->kelompok);
        $this->assertSame(1, DB::table('drm_master_log')->where('tabel', 'drm_master_baris')->count());
        $this->assertSame(1, DB::table('drm_master_log')->where('tabel', 'drm_master_aktivitas')->count());
    }

    public function test_tambah_kedua_kali_mengalokasikan_ri_berikutnya_tanpa_bentrok(): void
    {
        $svc = app(DrmMasterBarisManual::class);

        $ri1 = $svc->tambah($this->data(['aktivitas' => 'Aktivitas Satu']), 7);
        $ri2 = $svc->tambah($this->data(['aktivitas' => 'Aktivitas Dua']), 7);

        $this->assertSame($ri1 + 1, $ri2);
    }

    public function test_tambah_dengan_aktivitas_yang_sudah_ada_menyambung_ke_aid_lama_bukan_bikin_baru(): void
    {
        DB::table('drm_master_aktivitas')->insert(['aid' => 1, 'aktivitas' => 'Perawatan Unit', 'kelompok' => 'K10', 'created_at' => now(), 'updated_at' => now()]);
        $svc = app(DrmMasterBarisManual::class);

        // Beda spasi/huruf besar-kecil tetap dianggap aktivitas yang sama.
        $ri = $svc->tambah($this->data(['aktivitas' => '  perawatan unit  ']), 7);

        $baris = DB::table('drm_master_baris')->where('ri', $ri)->first();
        $this->assertSame(1, $baris->aid);
        $this->assertSame(1, DB::table('drm_master_aktivitas')->count());
    }
}
