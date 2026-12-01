<?php

namespace Tests\Unit\PetaRisiko;

use App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiPersetujuanService;
use App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiUnggah;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * DrmStatusRelevansiUnggah::ekspor() kini membaca status harian dari drm_status_relevansi_jadwal (lewat
 * DrmStatusRelevansiPersetujuanService::statusJadwalPadaTanggal()), bukan drm_status_aktivitas_harian langsung
 * (Task 4, lihat docs/superpowers/plans/2026-12-02-status-relevansi-pengajuan.md). pratinjau() juga memvalidasi
 * baris jadwal mentah dari DrmStatusRelevansiExcel::bacaJadwal(). SELALU SQLite memori di koneksi tersendiri
 * (bukan database bersama) — lihat memory jangan-jalankan-migrate.
 */
class DrmStatusRelevansiUnggahTest extends TestCase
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
        foreach ([
            '2026_11_17_100000_create_drm_master_tables',
            '2026_11_24_100000_add_perusahaan_to_drm_master_lokasi_pja_table',
            '2026_11_26_110000_create_drm_master_lokasi_pic_table',
            '2026_11_27_100000_add_detail_to_drm_master_lokasi_pic_table',
            '2026_12_01_120000_create_drm_status_relevansi_tables',
            '2026_12_02_100000_create_drm_status_relevansi_pengajuan_dan_jadwal_tables',
        ] as $m) {
            (require base_path("database/migrations/{$m}.php"))->up();
        }

        // Satu baris HIRA minimal, digrupkan ke satu lokasi dengan PIC perusahaan "CV Hulu Putra Banua" di
        // site "BMO 1" — supaya DrmMasterGrup::eksporBarisLazy(pakaiPic: true) menghasilkan satu baris ekspor.
        DB::table('drm_master_kelompok')->insert(['kode' => 'K1', 'nama' => 'Umum', 'regex' => '', 'urutan' => 1]);
        DB::table('drm_master_aktivitas')->insert(['aid' => 1, 'aktivitas' => 'Aktifitas Kantor', 'kelompok' => 'K1']);
        DB::table('drm_master_baris')->insert(['ri' => 1, 'aid' => 1, 'aktivitas' => 'Aktifitas Kantor', 'sub' => '', 'bahaya' => 'Tersandung', 'kb' => 'Low']);
        DB::table('drm_master_grup')->insert(['gid' => 1, 'nama' => 'Grup 1', 'aktif' => true]);
        DB::table('drm_master_grup_baris')->insert(['gid' => 1, 'ri' => 1]);
        DB::table('drm_master_dl')->insert(['site' => 'BMO 1', 'lokasi' => 'Kantor', 'detail' => 'Lantai 1', 'gid' => 1, 'aktif' => true]);
        DB::table('drm_master_lokasi_pic')->insert(['site' => 'BMO 1', 'lokasi' => 'Kantor', 'detail' => 'Lantai 1', 'pic_perusahaan' => 'CV Hulu Putra Banua', 'aktif' => true]);

        Auth::setUser(new GenericUser(['id' => 7, 'name' => 'Budi Editor']));
    }

    protected function tearDown(): void
    {
        DB::purge('uji_drm');
        DB::setDefaultConnection($this->koneksiAsal);
        parent::tearDown();
    }

    public function test_ekspor_membaca_status_harian_dari_tabel_jadwal(): void
    {
        $persetujuan = app(DrmStatusRelevansiPersetujuanService::class);
        $jadwal = [
            'site' => 'BMO 1', 'perusahaan' => 'CV Hulu Putra Banua', 'aktivitas' => 'Aktifitas Kantor',
            'tanggal_mulai' => now()->subDay()->toDateString(), 'tanggal_selesai' => null, 'status' => 'tidak_relevan',
        ];
        $p = $persetujuan->ajukan('manual', null, [], [$jadwal], 7, 'Budi Editor');
        $persetujuan->setujui($p, 1, 'Admin');

        $u = app(DrmStatusRelevansiUnggah::class);
        $rows = $u->ekspor(['site' => 'BMO 1']);

        $this->assertSame('tidak_relevan', $rows[0]['status_harian']);
    }

    public function test_ekspor_default_relevan_kalau_tidak_ada_jadwal(): void
    {
        $u = app(DrmStatusRelevansiUnggah::class);

        $rows = $u->ekspor(['site' => 'BMO 1']);

        $this->assertSame('relevan', $rows[0]['status_harian']);
    }

    public function test_pratinjau_mengembalikan_jadwal_valid_dan_galat_terpisah(): void
    {
        $u = app(DrmStatusRelevansiUnggah::class);
        $jadwalRows = [
            ['baris' => 2, 'site' => 'BMO 1', 'perusahaan' => 'CV Hulu Putra Banua', 'aktivitas' => 'Aktifitas Kantor', 'tanggal_mulai' => '2026-12-01', 'tanggal_selesai' => '', 'status' => 'tidak_relevan', 'galat' => null],
            ['baris' => 3, 'site' => '', 'perusahaan' => '', 'aktivitas' => '', 'tanggal_mulai' => '', 'tanggal_selesai' => '', 'status' => '', 'galat' => 'Site, Perusahaan, Aktivitas, dan Tanggal Mulai wajib diisi.'],
        ];

        $p = $u->pratinjau([], $jadwalRows);

        $this->assertCount(1, $p['jadwal']);
        $this->assertCount(1, $p['galat']);
    }
}
