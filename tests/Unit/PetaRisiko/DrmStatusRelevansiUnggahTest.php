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

    public function test_pratinjau_tanggal_selesai_kosong_jadi_null_sampai_ke_tabel_jadwal(): void
    {
        $u = app(DrmStatusRelevansiUnggah::class);
        $persetujuan = app(DrmStatusRelevansiPersetujuanService::class);
        $mulai = now()->subDays(3)->toDateString();

        $p = $u->pratinjau([], [$this->barisJadwal(2, ['tanggal_mulai' => $mulai, 'tanggal_selesai' => ''])]);

        $this->assertNull($p['jadwal'][0]['tanggal_selesai']);
        $pengajuan = $persetujuan->ajukan('excel', 'berkas.xlsx', $p['ubah'], $p['jadwal'], 7, 'Budi Editor');
        $this->assertNull($pengajuan->fresh()->jadwal_baru[0]['tanggal_selesai']);
        $persetujuan->setujui($pengajuan, 1, 'Admin');

        $this->assertNull(DB::table('drm_status_relevansi_jadwal')->value('tanggal_selesai'));
        $this->assertSame('tidak_relevan', $u->ekspor(['site' => 'BMO 1'])[0]['status_harian']);
    }

    public function test_pratinjau_jadwal_aktivitas_tidak_dikenal_masuk_galat(): void
    {
        $u = app(DrmStatusRelevansiUnggah::class);

        $p = $u->pratinjau([], [
            $this->barisJadwal(2),
            $this->barisJadwal(3, ['aktivitas' => 'Aktifitas Kantorr']), // salah ketik
            $this->barisJadwal(4, ['site' => 'LMO']),
            $this->barisJadwal(5, ['perusahaan' => 'PT Tidak Ada']),
        ]);

        $this->assertCount(1, $p['jadwal']);
        $this->assertSame('Aktifitas Kantor', $p['jadwal'][0]['aktivitas']);
        $this->assertSame([3, 4, 5], array_column($p['galat'], 'baris'));
        $this->assertStringContainsString('tidak ditemukan di data master', $p['galat'][0]['pesan']);
    }

    public function test_pratinjau_jadwal_cocok_walau_beda_huruf_besar_kecil_dan_spasi(): void
    {
        $u = app(DrmStatusRelevansiUnggah::class);

        $p = $u->pratinjau([], [$this->barisJadwal(2, ['aktivitas' => ' aktifitas  KANTOR '])]);

        $this->assertCount(1, $p['jadwal']);
        $this->assertSame([], $p['galat']);
    }

    public function test_pratinjau_jadwal_duplikat_dalam_satu_berkas_baris_kedua_masuk_galat(): void
    {
        $u = app(DrmStatusRelevansiUnggah::class);

        $p = $u->pratinjau([], [
            $this->barisJadwal(2, ['tanggal_mulai' => '2026-12-01', 'status' => 'tidak_relevan']),
            $this->barisJadwal(3, ['aktivitas' => 'aktifitas kantor', 'tanggal_mulai' => '2026-12-10', 'status' => 'relevan']),
        ]);

        $this->assertCount(1, $p['jadwal']);
        $this->assertSame('2026-12-01', $p['jadwal'][0]['tanggal_mulai']);
        $this->assertCount(1, $p['galat']);
        $this->assertSame(3, $p['galat'][0]['baris']);
        $this->assertStringContainsString('lebih dari sekali', $p['galat'][0]['pesan']);
    }

    public function test_ekspor_tidak_query_jadwal_per_baris(): void
    {
        // Tambah 4 baris HIRA lagi di aktivitas yang sama → 5 baris ekspor; jumlah query ke tabel jadwal harus 1.
        foreach ([2, 3, 4, 5] as $ri) {
            DB::table('drm_master_baris')->insert(['ri' => $ri, 'aid' => 1, 'aktivitas' => 'Aktifitas Kantor', 'sub' => '', 'bahaya' => 'Bahaya '.$ri, 'kb' => 'Low']);
            DB::table('drm_master_grup_baris')->insert(['gid' => 1, 'ri' => $ri]);
        }
        $u = app(DrmStatusRelevansiUnggah::class);
        $queryJadwal = 0;
        DB::listen(function ($q) use (&$queryJadwal) {
            if (str_contains($q->sql, 'drm_status_relevansi_jadwal')) {
                $queryJadwal++;
            }
        });

        $rows = $u->ekspor(['site' => 'BMO 1']);

        $this->assertCount(5, $rows);
        $this->assertSame(1, $queryJadwal);
    }

    /** @return array<string, mixed> satu baris hasil DrmStatusRelevansiExcel::bacaJadwal() yang valid untuk fixture */
    private function barisJadwal(int $baris, array $override = []): array
    {
        return array_merge([
            'baris' => $baris, 'site' => 'BMO 1', 'perusahaan' => 'CV Hulu Putra Banua', 'aktivitas' => 'Aktifitas Kantor',
            'tanggal_mulai' => '2026-12-01', 'tanggal_selesai' => '', 'status' => 'tidak_relevan', 'galat' => null,
        ], $override);
    }
}
