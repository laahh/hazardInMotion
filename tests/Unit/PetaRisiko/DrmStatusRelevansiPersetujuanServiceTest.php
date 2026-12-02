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

    public function test_setujui_tanggal_selesai_string_kosong_disimpan_null_dan_tetap_berlaku(): void
    {
        // Bentuk persis jalur Excel lama: sel "Tanggal Selesai" kosong terbaca '' (bukan null/tidak ada).
        $s = app(DrmStatusRelevansiPersetujuanService::class);
        $p = $s->ajukan('excel', 'berkas.xlsx', [], [$this->jadwal(['tanggal_mulai' => '2026-11-01', 'tanggal_selesai' => ''])], 7, 'Budi Editor');

        $s->setujui($p, 1, 'Admin');

        $baris = DB::table('drm_status_relevansi_jadwal')->first();
        $this->assertNull($baris->tanggal_selesai);
        $this->assertSame(1, DB::table('drm_status_relevansi_jadwal')->whereNull('tanggal_selesai')->count());
        // Rentang terbuka harus tetap berlaku untuk tanggal sesudah tanggal_mulai (tidak diam-diam terabaikan).
        $this->assertSame('tidak_relevan', $s->statusJadwalPadaTanggal('BMO 1', 'CV Hulu Putra Banua', 'Jalan Tambang', '2026-12-15'));
        $this->assertSame('tidak_relevan', $s->statusJadwalMassal('2026-12-15')[$s->kunciAktivitas('BMO 1', 'CV Hulu Putra Banua', 'Jalan Tambang')] ?? null);
    }

    public function test_pengecualian_baseline_menggabungkan_aktivitas_bahaya_dan_jadwal_hari_ini(): void
    {
        $s = app(DrmStatusRelevansiPersetujuanService::class);

        // status_aktivitas tidak_relevan: BMO 1 / CV Hulu Putra Banua / Jalan Tambang.
        $s->setujui($s->ajukan('manual', null, [$this->perubahan()], [], 7, 'Budi Editor'), 1, 'Admin');

        // status_bahaya tidak_relevan: ri=9, aktivitas lain, sama site/perusahaan.
        $bahaya = $this->perubahan([
            'ri' => 9, 'aktivitas' => 'Aktivitas Lain',
            'ubah' => ['status_bahaya' => ['label' => 'Status relevansi Bahaya Resiko per Aktivitas', 'dari' => 'relevan', 'ke' => 'tidak_relevan']],
        ]);
        $s->setujui($s->ajukan('manual', null, [$bahaya], [], 7, 'Budi Editor'), 1, 'Admin');

        // jadwal tidak_relevan sejak lampau, tanpa tanggal selesai (masih berlaku hari ini), aktivitas ketiga.
        $jadwal = $this->jadwal(['aktivitas' => 'Aktivitas Jadwal', 'tanggal_mulai' => '2020-01-01']);
        $s->setujui($s->ajukan('manual', null, [], [$jadwal], 7, 'Budi Editor'), 1, 'Admin');

        $pengecualian = $s->pengecualianBaseline();

        $this->assertArrayHasKey($s->kunciAktivitas('BMO 1', 'CV Hulu Putra Banua', 'Jalan Tambang'), $pengecualian['aktivitas']);
        $this->assertArrayHasKey($s->kunciAktivitas('BMO 1', 'CV Hulu Putra Banua', 'Aktivitas Jadwal'), $pengecualian['aktivitas']);
        $this->assertCount(2, $pengecualian['aktivitas']);
        $this->assertArrayHasKey('9|bmo 1|cv hulu putra banua', $pengecualian['bahaya']);
        $this->assertCount(1, $pengecualian['bahaya']);
        // Kombinasi yang tidak pernah ditandai tidak boleh ikut masuk.
        $this->assertArrayNotHasKey($s->kunciAktivitas('BMO 1', 'CV Hulu Putra Banua', 'Aktivitas Tidak Disentuh'), $pengecualian['aktivitas']);
    }

    public function test_pengecualian_rincian_pakai_kunci_teks_untuk_dicocokkan_di_js(): void
    {
        $s = app(DrmStatusRelevansiPersetujuanService::class);

        $s->setujui($s->ajukan('manual', null, [$this->perubahan()], [], 7, 'Budi Editor'), 1, 'Admin');
        $bahaya = $this->perubahan([
            'ri' => 9, 'aktivitas' => 'Aktivitas Lain',
            'ubah' => ['status_bahaya' => ['label' => 'Status relevansi Bahaya Resiko per Aktivitas', 'dari' => 'relevan', 'ke' => 'tidak_relevan']],
        ]);
        $s->setujui($s->ajukan('manual', null, [$bahaya], [], 7, 'Budi Editor'), 1, 'Admin');
        $jadwal = $this->jadwal(['aktivitas' => 'Aktivitas Jadwal', 'tanggal_mulai' => '2020-01-01']);
        $s->setujui($s->ajukan('manual', null, [], [$jadwal], 7, 'Budi Editor'), 1, 'Admin');

        $r = $s->pengecualianRincian();

        // Kunci teks ternormalisasi (site|perusahaan|aktivitas), bukan crc32 — ini yang dibaca JS dari rincian.json.
        $this->assertArrayHasKey('bmo 1|cv hulu putra banua|jalan tambang', $r['aktivitas']);
        $this->assertArrayHasKey('bmo 1|cv hulu putra banua|aktivitas jadwal', $r['aktivitas']);
        $this->assertCount(2, $r['aktivitas']);
        $this->assertArrayHasKey('9|bmo 1|cv hulu putra banua', $r['bahaya']);
        $this->assertCount(1, $r['bahaya']);
        // Beda spasi/huruf besar-kecil tetap cocok (sama normalisasi dengan sisi JS).
        $this->assertArrayHasKey(\App\Services\PetaRisiko\Drm\DrmMaster::norm('  BMO 1 ').'|'.\App\Services\PetaRisiko\Drm\DrmMaster::norm('CV HULU PUTRA BANUA').'|'.\App\Services\PetaRisiko\Drm\DrmMaster::norm(' Jalan   Tambang'), $r['aktivitas']);
    }

    public function test_perusahaan_menandai_tidak_relevan_dikelompokkan_per_ri_dan_aktivitas_tanpa_memandang_site(): void
    {
        $s = app(DrmStatusRelevansiPersetujuanService::class);

        // ri=1 ditandai tidak relevan oleh CV Hulu Putra Banua (status_bahaya, bukan status_aktivitas).
        $s->setujui($s->ajukan('manual', null, [$this->perubahan([
            'ubah' => ['status_bahaya' => ['label' => 'x', 'dari' => 'relevan', 'ke' => 'tidak_relevan']],
        ])], [], 7, 'Budi Editor'), 1, 'Admin');
        // Aktivitas "Jalan Tambang" (ri=5, site beda) ditandai tidak relevan oleh PT Lain (status_aktivitas) —
        // sengaja beda site dari baris di atas, untuk membuktikan fungsi ini longgar terhadap site.
        $s->setujui($s->ajukan('manual', null, [$this->perubahan([
            'ri' => 5, 'site' => 'BMO 2', 'perusahaan' => 'PT Lain',
            'ubah' => ['status_aktivitas' => ['label' => 'x', 'dari' => 'relevan', 'ke' => 'tidak_relevan']],
        ])], [], 7, 'Budi Editor'), 1, 'Admin');

        $r = $s->perusahaanMenandaiTidakRelevan();

        $this->assertSame(['CV Hulu Putra Banua'], $r['bahaya'][1] ?? null);
        $this->assertArrayNotHasKey(5, $r['bahaya']);
        $this->assertSame(['PT Lain'], $r['aktivitas']['jalan tambang'] ?? null);
    }

    public function test_status_jadwal_massal_sama_dengan_per_kunci_dan_memisahkan_kunci_lain(): void
    {
        $s = app(DrmStatusRelevansiPersetujuanService::class);
        $kunci = $s->kunciAktivitas('BMO 1', 'CV Hulu Putra Banua', 'Jalan Tambang');
        $kunciLain = $s->kunciAktivitas('LMO', 'PT Lain', 'Hauling');
        $kunciLuar = $s->kunciAktivitas('SMO', 'PT Luar', 'Drilling');
        $kini = now();
        $baris = fn (int $k, string $site, string $pt, string $akt, string $mulai, ?string $selesai, string $status) => [
            'kunci' => $k, 'site' => $site, 'perusahaan' => $pt, 'aktivitas' => $akt, 'tanggal_mulai' => $mulai,
            'tanggal_selesai' => $selesai, 'status' => $status, 'pengajuan_id' => $this->pengajuanDummy(), 'created_at' => $kini, 'updated_at' => $kini,
        ];
        DB::table('drm_status_relevansi_jadwal')->insert([
            $baris($kunci, 'BMO 1', 'CV Hulu Putra Banua', 'Jalan Tambang', '2026-11-01', null, 'relevan'),
            $baris($kunci, 'BMO 1', 'CV Hulu Putra Banua', 'Jalan Tambang', '2026-11-10', '2026-11-15', 'tidak_relevan'),
            $baris($kunci, 'BMO 1', 'CV Hulu Putra Banua', 'Jalan Tambang', '2026-11-05', '2026-11-20', 'relevan'),
            // kunci lain: hanya satu baris cocok, statusnya berlawanan dengan pemenang kunci pertama
            $baris($kunciLain, 'LMO', 'PT Lain', 'Hauling', '2026-11-01', null, 'relevan'),
            // kunci ketiga: rentangnya sudah lewat, tidak boleh muncul sama sekali
            $baris($kunciLuar, 'SMO', 'PT Luar', 'Drilling', '2026-10-01', '2026-10-31', 'tidak_relevan'),
        ]);

        $massal = $s->statusJadwalMassal('2026-11-12');

        $this->assertSame($s->statusJadwalPadaTanggal('BMO 1', 'CV Hulu Putra Banua', 'Jalan Tambang', '2026-11-12'), $massal[$kunci]);
        $this->assertSame('tidak_relevan', $massal[$kunci]); // baris mulai 11-10 (terbaru) menang atas 11-05 & 11-01
        $this->assertSame('relevan', $massal[$kunciLain]);
        $this->assertArrayNotHasKey($kunciLuar, $massal);
        $this->assertCount(2, $massal);

        // Seri tanggal_mulai: id terbesar menang, sama seperti statusJadwalPadaTanggal().
        DB::table('drm_status_relevansi_jadwal')->insert($baris($kunci, 'BMO 1', 'CV Hulu Putra Banua', 'Jalan Tambang', '2026-11-10', null, 'relevan'));
        $this->assertSame('relevan', $s->statusJadwalMassal('2026-11-12')[$kunci]);
        $this->assertSame('relevan', $s->statusJadwalPadaTanggal('BMO 1', 'CV Hulu Putra Banua', 'Jalan Tambang', '2026-11-12'));
    }

    public function test_ada_bentrok_tidak_menandai_baris_lain_yang_beda_kunci(): void
    {
        $s = app(DrmStatusRelevansiPersetujuanService::class);
        $s->ajukan('manual', null, [$this->perubahan()], [$this->jadwal()], 7, 'Budi Editor');

        $bentrok = $s->adaBentrok(
            [
                $this->perubahan(['site' => 'LMO']),
                $this->perubahan(['perusahaan' => 'PT Lain']),
                $this->perubahan(['aktivitas' => 'Hauling']),
                // field berbeda (status_bahaya, dikunci per ri) untuk lokasi yang sama juga bukan bentrok
                $this->perubahan(['ubah' => ['status_bahaya' => ['label' => '', 'dari' => 'relevan', 'ke' => 'tidak_relevan']]]),
            ],
            [
                $this->jadwal(['site' => 'LMO']),
                $this->jadwal(['perusahaan' => 'PT Lain']),
                $this->jadwal(['aktivitas' => 'Hauling']),
            ],
        );

        $this->assertSame([], $bentrok);
        // Kontrol: kunci yang sama memang masih terdeteksi (matcher tidak jadi terlalu sempit).
        $this->assertCount(2, $s->adaBentrok([$this->perubahan()], [$this->jadwal()]));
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
