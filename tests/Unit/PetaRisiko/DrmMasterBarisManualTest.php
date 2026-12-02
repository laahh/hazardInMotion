<?php

namespace Tests\Unit\PetaRisiko;

use App\Models\DrmMasterBarisManualPengajuan;
use App\Services\PetaRisiko\Drm\Master\DrmMasterBarisManual;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

/**
 * Pengajuan → persetujuan baris HIRA manual (M01 tab "Input Manual", keputusan user 2 Des 2026): ajukan() cuma
 * menyimpan PENDING, setujui() baru benar-benar menulis ke drm_master_baris dengan ri/aid dialokasikan otomatis
 * di rentang khusus (AWAL_RI/AWAL_AID). SQLite memori di koneksi tersendiri (bukan database .env).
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
        (require base_path('database/migrations/2026_12_02_160000_create_drm_master_baris_manual_pengajuan_table.php'))->up();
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

    public function test_ajukan_belum_menulis_apa_pun_ke_tabel_efektif(): void
    {
        $svc = app(DrmMasterBarisManual::class);

        $p = $svc->ajukan($this->data(), 7, 'Budi Editor');

        $this->assertSame(DrmMasterBarisManualPengajuan::STATUS_PENDING, $p->status);
        $this->assertSame(0, DB::table('drm_master_baris')->count());
        $this->assertSame(0, DB::table('drm_master_aktivitas')->count());
    }

    public function test_setujui_mengalokasikan_ri_dan_aid_di_rentang_khusus_dan_menandai_sumber_manual(): void
    {
        $svc = app(DrmMasterBarisManual::class);
        $p = $svc->ajukan($this->data(), 7, 'Budi Editor');

        $ri = $svc->setujui($p, 1, 'Admin');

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

        $p->refresh();
        $this->assertSame(DrmMasterBarisManualPengajuan::STATUS_APPROVED, $p->status);
        $this->assertSame($ri, $p->ri_hasil);
        $this->assertSame(1, $p->direview_oleh_id);
    }

    public function test_setujui_oleh_pengaju_sendiri_tetap_berhasil(): void
    {
        $svc = app(DrmMasterBarisManual::class);
        $p = $svc->ajukan($this->data(), 7, 'Budi Editor');

        $svc->setujui($p, 7, 'Budi Editor');

        $p->refresh();
        $this->assertSame(DrmMasterBarisManualPengajuan::STATUS_APPROVED, $p->status);
    }

    public function test_tolak_tidak_menulis_apa_pun_ke_tabel_efektif(): void
    {
        $svc = app(DrmMasterBarisManual::class);
        $p = $svc->ajukan($this->data(), 7, 'Budi Editor');

        $svc->tolak($p, 1, 'Admin', 'Tidak sesuai');

        $this->assertSame(0, DB::table('drm_master_baris')->count());
        $p->refresh();
        $this->assertSame(DrmMasterBarisManualPengajuan::STATUS_REJECTED, $p->status);
        $this->assertSame('Tidak sesuai', $p->catatan_review);
    }

    public function test_setujui_pengajuan_yang_sudah_diproses_melempar_exception(): void
    {
        $svc = app(DrmMasterBarisManual::class);
        $p = $svc->ajukan($this->data(), 7, 'Budi Editor');
        $svc->tolak($p, 1, 'Admin', 'Tidak sesuai');

        $this->expectException(RuntimeException::class);
        $svc->setujui($p, 1, 'Admin');
    }

    public function test_setujui_kedua_kali_mengalokasikan_ri_berikutnya_tanpa_bentrok(): void
    {
        $svc = app(DrmMasterBarisManual::class);

        $ri1 = $svc->setujui($svc->ajukan($this->data(['aktivitas' => 'Aktivitas Satu']), 7, 'Budi'), 1, 'Admin');
        $ri2 = $svc->setujui($svc->ajukan($this->data(['aktivitas' => 'Aktivitas Dua']), 7, 'Budi'), 1, 'Admin');

        $this->assertSame($ri1 + 1, $ri2);
    }

    public function test_setujui_dengan_aktivitas_yang_sudah_ada_menyambung_ke_aid_lama_bukan_bikin_baru(): void
    {
        DB::table('drm_master_aktivitas')->insert(['aid' => 1, 'aktivitas' => 'Perawatan Unit', 'kelompok' => 'K10', 'created_at' => now(), 'updated_at' => now()]);
        $svc = app(DrmMasterBarisManual::class);

        // Beda spasi/huruf besar-kecil tetap dianggap aktivitas yang sama.
        $ri = $svc->setujui($svc->ajukan($this->data(['aktivitas' => '  perawatan unit  ']), 7, 'Budi'), 1, 'Admin');

        $baris = DB::table('drm_master_baris')->where('ri', $ri)->first();
        $this->assertSame(1, $baris->aid);
        $this->assertSame(1, DB::table('drm_master_aktivitas')->count());
    }
}
