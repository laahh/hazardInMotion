<?php

namespace Tests\Unit\PetaRisiko;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Skema pengajuan + jadwal status relevansi, dan drop aman tabel harian lama.
 * SELALU SQLite memori di koneksi tersendiri (bukan database bersama).
 */
class DrmStatusRelevansiSchemaTest extends TestCase
{
    private const MIGRASI_LAMA = '2026_12_01_120000_create_drm_status_relevansi_tables';

    private const MIGRASI_BARU = '2026_12_02_100000_create_drm_status_relevansi_pengajuan_dan_jadwal_tables';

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
    }

    protected function tearDown(): void
    {
        DB::purge('uji_drm');
        DB::setDefaultConnection($this->koneksiAsal);
        parent::tearDown();
    }

    public function test_migrasi_membuat_tabel_pengajuan_dan_jadwal(): void
    {
        $this->jalankanMigrasi(self::MIGRASI_BARU);

        $this->assertTrue(Schema::hasTable('drm_status_relevansi_pengajuan'));
        $this->assertTrue(Schema::hasColumns('drm_status_relevansi_pengajuan', ['sumber', 'status', 'perubahan_relevansi', 'jadwal_baru', 'diajukan_oleh_id', 'direview_oleh_id']));
        $this->assertTrue(Schema::hasTable('drm_status_relevansi_jadwal'));
        $this->assertTrue(Schema::hasColumns('drm_status_relevansi_jadwal', ['kunci', 'site', 'perusahaan', 'aktivitas', 'tanggal_mulai', 'tanggal_selesai', 'status', 'pengajuan_id']));
    }

    public function test_tabel_harian_lama_di_drop_kalau_kosong(): void
    {
        $this->jalankanMigrasi(self::MIGRASI_LAMA);
        $this->jalankanMigrasi(self::MIGRASI_BARU);

        $this->assertFalse(Schema::hasTable('drm_status_aktivitas_harian'));
    }

    public function test_tabel_harian_lama_tidak_di_drop_kalau_ada_isinya(): void
    {
        $this->jalankanMigrasi(self::MIGRASI_LAMA);
        DB::table('drm_status_aktivitas_harian')->insert([
            'kunci' => 1, 'site' => 'LMO', 'perusahaan' => 'BC', 'aktivitas' => 'Barging Batubara',
            'tanggal' => '2026-12-01', 'status' => 'relevan', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->jalankanMigrasi(self::MIGRASI_BARU);

        $this->assertTrue(Schema::hasTable('drm_status_aktivitas_harian'));
        $this->assertSame(1, DB::table('drm_status_aktivitas_harian')->count());
    }

    /** Muat migrasi anonim dari berkas, lalu jalankan up() di koneksi uji. */
    private function jalankanMigrasi(string $nama): void
    {
        (require base_path("database/migrations/{$nama}.php"))->up();
    }
}
