<?php

namespace Tests\Unit\PetaRisiko;

use App\Models\DrmStatusRelevansiPengajuan;
use App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiPersetujuanService;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

/**
 * Ajukan → setujui/tolak untuk /peta-risiko-pja/master/relevansi (lihat
 * docs/superpowers/plans/2026-12-02-status-relevansi-pengajuan.md, Task 2). SELALU SQLite memori di koneksi
 * tersendiri (bukan database bersama) — lihat memory jangan-jalankan-migrate.
 */
class DrmStatusRelevansiPersetujuanServiceTest extends TestCase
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
            '2026_12_01_120000_create_drm_status_relevansi_tables',
            '2026_12_02_100000_create_drm_status_relevansi_pengajuan_dan_jadwal_tables',
        ] as $m) {
            (require base_path("database/migrations/{$m}.php"))->up();
        }
        Auth::setUser(new GenericUser(['id' => 7, 'name' => 'Budi Editor']));
    }

    protected function tearDown(): void
    {
        DB::purge('uji_drm');
        DB::setDefaultConnection($this->koneksiAsal);
        parent::tearDown();
    }

    public function test_ajukan_menyimpan_pending_dengan_ringkasan(): void
    {
        $s = app(DrmStatusRelevansiPersetujuanService::class);

        $p = $s->ajukan('manual', null, [$this->perubahan()], [$this->jadwal()], 7, 'Budi Editor');

        $this->assertSame('1 perubahan relevansi, 1 jadwal baru', $p->ringkasan);
        $this->assertSame(DrmStatusRelevansiPengajuan::STATUS_PENDING, $p->status);
        $this->assertTrue($p->isPending());
        $this->assertSame(7, $p->diajukan_oleh_id);
    }

    public function test_ajukan_menolak_kalau_sudah_ada_pending_untuk_baris_sama(): void
    {
        $s = app(DrmStatusRelevansiPersetujuanService::class);
        $s->ajukan('manual', null, [], [$this->jadwal(['aktivitas' => 'Jalan Tambang'])], 7, 'Budi Editor');

        $this->expectException(RuntimeException::class);
        $s->ajukan('manual', null, [], [$this->jadwal(['aktivitas' => 'Jalan Tambang'])], 7, 'Budi Editor');
    }

    public function test_ajukan_mendeteksi_bentrok_walau_beda_spasi_dan_huruf_besar_kecil(): void
    {
        $s = app(DrmStatusRelevansiPersetujuanService::class);
        $s->ajukan('manual', null, [], [$this->jadwal(['aktivitas' => 'Jalan Tambang'])], 7, 'Budi Editor');

        $this->expectException(RuntimeException::class);
        $s->ajukan('manual', null, [], [$this->jadwal(['aktivitas' => ' jalan tambang '])], 7, 'Budi Editor');
    }

    public function test_setujui_menulis_ke_tabel_efektif_dan_mencatat_log(): void
    {
        $s = app(DrmStatusRelevansiPersetujuanService::class);
        $p = $s->ajukan('manual', 'berkas.xlsx', [$this->perubahan()], [$this->jadwal()], 7, 'Budi Editor');

        $s->setujui($p, 1, 'Admin');

        $aktivitas = DB::table('drm_status_relevansi_aktivitas')->first();
        $this->assertSame('tidak_relevan', $aktivitas->status);
        $this->assertSame('BMO 1', $aktivitas->site);

        $jadwal = DB::table('drm_status_relevansi_jadwal')->get();
        $this->assertCount(1, $jadwal);
        $this->assertSame($p->id, $jadwal[0]->pengajuan_id);

        $log = DB::table('drm_master_log')->pluck('tabel')->all();
        $this->assertContains('drm_status_relevansi_aktivitas', $log);
        $this->assertContains('drm_status_relevansi_jadwal', $log);

        $p->refresh();
        $this->assertSame(DrmStatusRelevansiPengajuan::STATUS_APPROVED, $p->status);
        $this->assertSame(1, $p->direview_oleh_id);
    }

    public function test_setujui_oleh_pengaju_sendiri_tetap_berhasil(): void
    {
        $s = app(DrmStatusRelevansiPersetujuanService::class);
        $p = $s->ajukan('manual', null, [$this->perubahan()], [], 7, 'Budi Editor');

        $s->setujui($p, 7, 'Budi Editor');

        $p->refresh();
        $this->assertSame(DrmStatusRelevansiPengajuan::STATUS_APPROVED, $p->status);
    }

    public function test_tolak_tidak_mengubah_tabel_efektif(): void
    {
        $s = app(DrmStatusRelevansiPersetujuanService::class);
        $p = $s->ajukan('manual', null, [$this->perubahan()], [$this->jadwal()], 7, 'Budi Editor');

        $s->tolak($p, 1, 'Admin', 'Tidak sesuai');

        $this->assertSame(0, DB::table('drm_status_relevansi_aktivitas')->count());
        $this->assertSame(0, DB::table('drm_status_relevansi_bahaya')->count());
        $this->assertSame(0, DB::table('drm_status_relevansi_jadwal')->count());
        $p->refresh();
        $this->assertSame(DrmStatusRelevansiPengajuan::STATUS_REJECTED, $p->status);
        $this->assertSame('Tidak sesuai', $p->catatan_review);
    }

    public function test_status_jadwal_pada_tanggal_memilih_tanggal_mulai_terbaru(): void
    {
        $s = app(DrmStatusRelevansiPersetujuanService::class);
        $kunci = $s->kunciAktivitas('BMO 1', 'CV Hulu Putra Banua', 'Jalan Tambang');
        $kini = now();
        DB::table('drm_status_relevansi_jadwal')->insert([
            ['kunci' => $kunci, 'site' => 'BMO 1', 'perusahaan' => 'CV Hulu Putra Banua', 'aktivitas' => 'Jalan Tambang',
                'tanggal_mulai' => '2026-11-01', 'tanggal_selesai' => null, 'status' => 'relevan', 'pengajuan_id' => $this->pengajuanDummy(), 'created_at' => $kini, 'updated_at' => $kini],
            ['kunci' => $kunci, 'site' => 'BMO 1', 'perusahaan' => 'CV Hulu Putra Banua', 'aktivitas' => 'Jalan Tambang',
                'tanggal_mulai' => '2026-11-10', 'tanggal_selesai' => '2026-11-15', 'status' => 'tidak_relevan', 'pengajuan_id' => $this->pengajuanDummy(), 'created_at' => $kini, 'updated_at' => $kini],
            ['kunci' => $kunci, 'site' => 'BMO 1', 'perusahaan' => 'CV Hulu Putra Banua', 'aktivitas' => 'Jalan Tambang',
                'tanggal_mulai' => '2026-11-05', 'tanggal_selesai' => '2026-11-20', 'status' => 'tidak_relevan', 'pengajuan_id' => $this->pengajuanDummy(), 'created_at' => $kini, 'updated_at' => $kini],
        ]);

        $status = $s->statusJadwalPadaTanggal('BMO 1', 'CV Hulu Putra Banua', 'Jalan Tambang', '2026-11-12');

        $this->assertSame('tidak_relevan', $status);
        // Pastikan memang baris mulai 11-10 yang dipilih (bukan sekadar kebetulan sama nilainya dengan 11-05):
        // ganti baris 11-10 jadi 'relevan' dan baris 11-05 tetap 'tidak_relevan' -> hasil harus ikut baris 11-10.
        DB::table('drm_status_relevansi_jadwal')->where('tanggal_mulai', '2026-11-10')->update(['status' => 'relevan']);
        $this->assertSame('relevan', $s->statusJadwalPadaTanggal('BMO 1', 'CV Hulu Putra Banua', 'Jalan Tambang', '2026-11-12'));
    }

    public function test_tanggal_mulai_boleh_tanggal_lampau(): void
    {
        $s = app(DrmStatusRelevansiPersetujuanService::class);
        $p = $s->ajukan('manual', null, [], [$this->jadwal(['tanggal_mulai' => '2020-01-01'])], 7, 'Budi Editor');

        $s->setujui($p, 1, 'Admin');

        $p->refresh();
        $this->assertSame(DrmStatusRelevansiPengajuan::STATUS_APPROVED, $p->status);
        $this->assertSame('2020-01-01', DB::table('drm_status_relevansi_jadwal')->value('tanggal_mulai'));
    }

    /** @return array<string, mixed> */
    private function perubahan(array $override = []): array
    {
        return array_merge([
            'baris' => 1, 'ri' => 1, 'site' => 'BMO 1', 'perusahaan' => 'CV Hulu Putra Banua',
            'aktivitas' => 'Jalan Tambang', 'sub' => 'Pengangkutan', 'bahaya' => 'Tertabrak',
            'ubah' => ['status_aktivitas' => ['label' => 'Status relevansi Aktivitas', 'dari' => 'relevan', 'ke' => 'tidak_relevan']],
            'versiDb' => 'x',
        ], $override);
    }

    /** @return array<string, mixed> */
    private function jadwal(array $override = []): array
    {
        return array_merge([
            'site' => 'BMO 1', 'perusahaan' => 'CV Hulu Putra Banua', 'aktivitas' => 'Jalan Tambang',
            'tanggal_mulai' => '2026-12-01', 'tanggal_selesai' => null, 'status' => 'tidak_relevan',
        ], $override);
    }

    /** Buat satu baris drm_status_relevansi_pengajuan dummy (untuk FK pengajuan_id) dan kembalikan id-nya. */
    private function pengajuanDummy(): int
    {
        return (int) DrmStatusRelevansiPengajuan::create([
            'sumber' => 'manual', 'status' => DrmStatusRelevansiPengajuan::STATUS_APPROVED, 'ringkasan' => 'dummy',
        ])->getKey();
    }
}
