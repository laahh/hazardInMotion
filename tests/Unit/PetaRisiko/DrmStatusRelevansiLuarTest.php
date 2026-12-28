<?php

namespace Tests\Unit\PetaRisiko;

use App\Models\DrmMasterBarisManualPengajuan;
use App\Http\Middleware\SportEvaluationMitraOnlyAccess;
use App\Models\User;
use App\Services\PetaRisiko\Drm\Master\DrmMasterBarisManual;
use App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiExcel;
use App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiLuar;
use App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiUnggah;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use Tests\TestCase;

/**
 * Aktivitas di luar daftar Excel Status Relevansi: ditangkap di pratinjau(), disimpan, dilabeli terhadap master
 * HIRA, dan diajukan ke master lewat Input Manual. SQLite memori di koneksi tersendiri (bukan database .env).
 */
class DrmStatusRelevansiLuarTest extends TestCase
{
    private const PT = 'CV Hulu Putra Banua';

    private string $koneksiAsal;

    /** Baris hira_activity tiruan dari ClickHouse; null = ClickHouse gagal dihubungi. */
    private ?array $aktivitasClickHouse = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia.');
        }
        config(['cache.default' => 'array', 'database.connections.clickhouse_obds.host' => 'clickhouse.test', 'database.connections.clickhouse_obds.port' => '8123']);
        Cache::flush();
        Http::preventStrayRequests();
        Http::fake(['clickhouse.test*' => fn () => $this->aktivitasClickHouse === null
            ? Http::response('mati', 500)
            : Http::response(implode("\n", array_map('json_encode', $this->aktivitasClickHouse)))]);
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
            '2026_12_02_150000_add_sumber_to_drm_master_baris_table',
            '2026_12_02_160000_create_drm_master_baris_manual_pengajuan_table',
            '2026_12_27_100000_create_drm_status_relevansi_luar_table',
        ] as $m) {
            (require base_path("database/migrations/{$m}.php"))->up();
        }

        // Aktivitas 1 terpetakan ke BMO 1 + PT; aktivitas 2 ada di HIRA tetapi tanpa grup lokasi.
        DB::table('drm_master_kelompok')->insert(['kode' => 'K1', 'nama' => 'Umum', 'regex' => '', 'urutan' => 1]);
        DB::table('drm_master_aktivitas')->insert([
            ['aid' => 1, 'aktivitas' => 'Aktifitas Kantor', 'kelompok' => 'K1'],
            ['aid' => 2, 'aktivitas' => 'Pengelasan Vessel', 'kelompok' => 'K1'],
        ]);
        DB::table('drm_master_baris')->insert([
            ['ri' => 1, 'aid' => 1, 'aktivitas' => 'Aktifitas Kantor', 'sub' => 'Mengetik', 'bahaya' => 'Tersandung', 'kb' => 'Low'],
            ['ri' => 2, 'aid' => 2, 'aktivitas' => 'Pengelasan Vessel', 'sub' => '', 'bahaya' => 'Terbakar', 'kb' => 'High'],
        ]);
        DB::table('drm_master_grup')->insert(['gid' => 1, 'nama' => 'Grup 1', 'aktif' => true]);
        DB::table('drm_master_grup_baris')->insert(['gid' => 1, 'ri' => 1]);
        DB::table('drm_master_dl')->insert(['site' => 'BMO 1', 'lokasi' => 'Kantor', 'detail' => 'Lantai 1', 'gid' => 1, 'aktif' => true]);
        DB::table('drm_master_lokasi_pic')->insert(['site' => 'BMO 1', 'lokasi' => 'Kantor', 'detail' => 'Lantai 1', 'pic_perusahaan' => self::PT, 'aktif' => true]);
    }

    protected function tearDown(): void
    {
        DB::purge('uji_drm');
        DB::setDefaultConnection($this->koneksiAsal);
        parent::tearDown();
    }

    /** @return array<string, mixed> satu baris berbentuk hasil DrmStatusRelevansiExcel::baca() */
    private function baris(int $n, array $ubah = []): array
    {
        return array_merge([
            'baris' => $n, 'ri' => 0, 'site' => 'BMO 1', 'perusahaan' => self::PT, 'aktivitas' => 'Perbaikan Genset',
            'sub' => '', 'bahaya' => 'Tersengat listrik', 'versi' => '',
            'status_aktivitas' => 'relevan', 'status_aktivitas_raw' => '', 'status_bahaya' => 'relevan', 'status_bahaya_raw' => '',
        ], $ubah);
    }

    private function asli(int $n, array $ubah = []): array
    {
        return $this->baris($n, array_merge(['ri' => 1, 'aktivitas' => 'Aktifitas Kantor', 'sub' => 'Mengetik', 'bahaya' => 'Tersandung'], $ubah));
    }

    private function pratinjau(array ...$baris): array
    {
        return app(DrmStatusRelevansiUnggah::class)->pratinjau($baris);
    }

    private function simpan(array ...$baris): int
    {
        return app(DrmStatusRelevansiLuar::class)->simpan($baris, 'uji.xlsx', 7, 'Budi');
    }

    public function test_baris_tanpa_id_ditangkap_dan_dilabeli_belum_ada(): void
    {
        $p = $this->pratinjau($this->baris(5));

        $this->assertSame([], $p['galat']);
        $this->assertCount(1, $p['luar']);
        $this->assertSame('Perbaikan Genset', $p['luar'][0]['aktivitas']);
        $this->assertSame(DrmStatusRelevansiLuar::BELUM_ADA, $p['luar'][0]['label']);
    }

    public function test_label_membedakan_belum_dipetakan_dan_rincian_baru(): void
    {
        $p = $this->pratinjau(
            $this->baris(5, ['aktivitas' => 'pengelasan  VESSEL']),
            $this->baris(6, ['aktivitas' => 'Aktifitas Kantor', 'bahaya' => 'Kebakaran']),
            $this->baris(7, ['aktivitas' => 'Aktifitas Kantor', 'site' => 'LMO', 'bahaya' => 'Kebakaran']),
        );

        $this->assertSame([
            DrmStatusRelevansiLuar::BELUM_DIPETAKAN, DrmStatusRelevansiLuar::RINCIAN_BARU, DrmStatusRelevansiLuar::BELUM_DIPETAKAN,
        ], array_column($p['luar'], 'label'));
    }

    /** Perbaikan Genset terdaftar; dokumennya (kalau ada) menempel di aktivitas spesifik, dua tingkat di bawahnya. */
    private function daftarkanGenset(bool $berdokumen): void
    {
        $this->aktivitasClickHouse = [
            ['id' => '10', 'name' => 'Perbaikan  GENSET', 'parent_id' => null, 'dok' => 0],
            ['id' => '11', 'name' => 'Servis', 'parent_id' => '10', 'dok' => 0],
            ['id' => '12', 'name' => 'Ganti oli genset', 'parent_id' => '11', 'dok' => (int) $berdokumen],
        ];
    }

    public function test_aktivitas_terdaftar_tanpa_dokumen_punya_label_sendiri(): void
    {
        $this->daftarkanGenset(berdokumen: false);

        $p = $this->pratinjau($this->baris(5), $this->baris(6, ['aktivitas' => 'Servis']));
        $this->assertSame([DrmStatusRelevansiLuar::TANPA_DOKUMEN, DrmStatusRelevansiLuar::BELUM_ADA], array_column($p['luar'], 'label'));

        $this->simpan($this->baris(5));
        $b = app(DrmStatusRelevansiLuar::class)->daftar()[0];
        $this->assertSame(DrmStatusRelevansiLuar::TANPA_DOKUMEN, $b['label']);
        $this->assertSame('', $b['mirip']);
    }

    public function test_aktivitas_yang_dokumennya_ada_tidak_dilabeli_tanpa_dokumen(): void
    {
        $this->daftarkanGenset(berdokumen: true);

        $this->assertSame(DrmStatusRelevansiLuar::BELUM_ADA, $this->pratinjau($this->baris(5))['luar'][0]['label']);
    }

    public function test_nama_kembar_dianggap_berdokumen_bila_salah_satunya_berdokumen(): void
    {
        $this->daftarkanGenset(berdokumen: true);
        $this->aktivitasClickHouse[] = ['id' => '20', 'name' => 'perbaikan genset', 'parent_id' => null, 'dok' => 0];

        $this->assertSame(DrmStatusRelevansiLuar::BELUM_ADA, $this->pratinjau($this->baris(5))['luar'][0]['label']);
    }

    public function test_clickhouse_mati_halaman_tetap_terbuka_dengan_keterangan_dan_tidak_dicoba_berulang(): void
    {
        $this->aktivitasClickHouse = null;
        $this->simpan($this->baris(5));
        $this->masuk();

        $this->get(route('peta-risiko-pja.master.relevansi.luar.index'))->assertOk()
            ->assertSee('Belum ada di HIRA (1)')->assertSee('sedang tidak terbaca');
        app(DrmStatusRelevansiLuar::class)->daftar();
        Http::assertSentCount(1);
    }

    public function test_label_tanpa_dokumen_bisa_disaring_dan_diajukan_ke_master(): void
    {
        $this->daftarkanGenset(berdokumen: false);
        $this->simpan($this->baris(5));
        $this->masuk();
        config(['peta_risiko_drm.master.editor' => []]);

        $this->get(route('peta-risiko-pja.master.relevansi.luar.index', ['label' => 'tanpa_dokumen']))->assertOk()
            ->assertSee('Terdaftar di HIRA, dokumen belum ada (1)')->assertSee('Ajukan ke master')->assertDontSee('sedang tidak terbaca');

        $svc = app(DrmStatusRelevansiLuar::class);
        $p = $svc->ajukanKeMaster((int) DB::table('drm_status_relevansi_luar')->value('id'), ['sub' => '', 'bahaya' => 'Tersengat listrik', 'kb' => ''], 7, 'Budi');
        app(DrmMasterBarisManual::class)->setujui($p, 1, 'Admin');
        $this->assertSame(['perbaikan genset' => 'Terdaftar di HIRA, dokumen belum ada'], $svc->aktivitasHanyaManual());
    }

    public function test_baris_tanpa_id_yang_sudah_ada_di_daftar_tetap_galat(): void
    {
        $p = $this->pratinjau($this->asli(5, ['ri' => 0]), $this->baris(6, ['aktivitas' => 'Aktifitas Kantor', 'bahaya' => '']));

        $this->assertSame([], $p['luar']);
        $this->assertCount(2, $p['galat']);
    }

    public function test_baris_salinan_dengan_aktivitas_diganti_tidak_mengubah_status_baris_asli(): void
    {
        $p = $this->pratinjau(
            $this->asli(2, ['aktivitas' => 'Perbaikan Genset', 'status_aktivitas' => 'tidak_relevan']),
            $this->asli(3),
        );

        $this->assertSame([], $p['ubah']);
        $this->assertSame([], $p['galat']);
        $this->assertSame(1, $p['tetap']);
        $this->assertSame(['Perbaikan Genset'], array_column($p['luar'], 'aktivitas'));
    }

    public function test_baris_salinan_dengan_bahaya_diganti_ditangkap_walau_di_atas_baris_asli(): void
    {
        $p = $this->pratinjau($this->asli(2, ['bahaya' => 'Kebakaran']), $this->asli(3));

        $this->assertSame([], $p['galat']);
        $this->assertSame(1, $p['tetap']);
        $this->assertSame(['Kebakaran'], array_column($p['luar'], 'bahaya'));
    }

    public function test_baris_asli_tunggal_yang_teks_bahayanya_berubah_tetap_dibaca_sebagai_status(): void
    {
        $p = $this->pratinjau($this->asli(2, ['bahaya' => 'Tersandung kabel', 'status_bahaya' => 'tidak_relevan']));

        $this->assertSame([], $p['luar']);
        $this->assertCount(1, $p['ubah']);
    }

    public function test_id_dikenal_di_luar_pemetaannya_tetap_galat(): void
    {
        $p = $this->pratinjau($this->asli(2, ['site' => 'LMO']));

        $this->assertSame([], $p['luar']);
        $this->assertStringContainsString('tidak ditemukan', $p['galat'][0]['pesan']);
    }

    public function test_isian_wajib_kosong_kembar_dan_terlalu_panjang_masuk_galat(): void
    {
        $p = $this->pratinjau(
            $this->baris(2, ['aktivitas' => '']),
            $this->baris(3),
            $this->baris(4, ['aktivitas' => 'PERBAIKAN genset']),
            $this->baris(5, ['aktivitas' => str_repeat('a', 501)]),
        );

        $this->assertSame([3], array_column($p['luar'], 'baris'));
        $this->assertSame([2, 4, 5], array_column($p['galat'], 'baris'));
    }

    public function test_simpan_tidak_menggandakan_unggahan_ulang(): void
    {
        $this->assertSame(1, $this->simpan($this->baris(2)));
        $this->assertSame(0, $this->simpan($this->baris(9, ['aktivitas' => ' perbaikan GENSET'])));
        $this->assertSame(1, DB::table('drm_status_relevansi_luar')->count());
    }

    public function test_daftar_berisi_label_petunjuk_mirip_dan_mengikuti_master_terbaru(): void
    {
        $this->simpan($this->baris(2, ['aktivitas' => 'Aktivitas Kantor']));
        $svc = app(DrmStatusRelevansiLuar::class);

        $b = $svc->daftar()[0];
        $this->assertSame(DrmStatusRelevansiLuar::BELUM_ADA, $b['label']);
        $this->assertSame('Aktifitas Kantor', $b['mirip']);

        DB::table('drm_master_baris')->insert(['ri' => 3, 'aid' => 1, 'aktivitas' => 'Aktivitas Kantor', 'bahaya' => 'X']);
        $this->assertSame(DrmStatusRelevansiLuar::BELUM_DIPETAKAN, $svc->daftar()[0]['label']);
    }

    public function test_daftar_bisa_disaring(): void
    {
        $this->simpan($this->baris(2), $this->baris(3, ['site' => 'LMO', 'aktivitas' => 'Pengelasan Vessel']));
        $svc = app(DrmStatusRelevansiLuar::class);

        $this->assertSame(['LMO'], array_column($svc->daftar(['site' => 'LMO']), 'site'));
        $this->assertSame(['Perbaikan Genset'], array_column($svc->daftar(['q' => 'genset']), 'aktivitas'));
        $this->assertCount(2, $svc->daftar());
    }

    public function test_ajukan_ke_master_lalu_disetujui_label_tetap_belum_ada_di_hira(): void
    {
        $this->simpan($this->baris(2));
        $svc = app(DrmStatusRelevansiLuar::class);
        $id = (int) DB::table('drm_status_relevansi_luar')->value('id');

        $p = $svc->ajukanKeMaster($id, ['sub' => 'Servis', 'bahaya' => 'Tersengat listrik', 'kb' => 'High'], 7, 'Budi');
        $this->assertSame(DrmMasterBarisManualPengajuan::STATUS_PENDING, $svc->daftar()[0]['status_master']);
        $this->assertStringContainsString('BMO 1', $p->data['catatan']);

        $ri = app(DrmMasterBarisManual::class)->setujui($p, 1, 'Admin');
        $this->assertSame('manual', DB::table('drm_master_baris')->where('ri', $ri)->value('sumber'));
        $b = $svc->daftar()[0];
        $this->assertSame(DrmMasterBarisManualPengajuan::STATUS_APPROVED, $b['status_master']);
        $this->assertSame(DrmStatusRelevansiLuar::BELUM_ADA, $b['label']);
        $this->assertArrayHasKey('perbaikan genset', $svc->aktivitasHanyaManual());
    }

    public function test_ajukan_ulang_ditolak_kecuali_pengajuan_sebelumnya_ditolak(): void
    {
        $this->simpan($this->baris(2));
        $svc = app(DrmStatusRelevansiLuar::class);
        $id = (int) DB::table('drm_status_relevansi_luar')->value('id');
        $isi = ['sub' => '', 'bahaya' => 'Tersengat listrik', 'kb' => ''];
        $p = $svc->ajukanKeMaster($id, $isi, 7, 'Budi');

        try {
            $svc->ajukanKeMaster($id, $isi, 7, 'Budi');
            $this->fail('Seharusnya ditolak.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('sudah diajukan', $e->getMessage());
        }

        app(DrmMasterBarisManual::class)->tolak($p, 1, 'Admin', 'Kurang jelas');
        $this->assertNotSame($p->id, $svc->ajukanKeMaster($id, $isi, 7, 'Budi')->id);
    }

    public function test_isi_sama_dari_perusahaan_lain_memakai_pengajuan_yang_sama(): void
    {
        $this->simpan($this->baris(2), $this->baris(3, ['perusahaan' => 'PT Lain']));
        $svc = app(DrmStatusRelevansiLuar::class);
        [$a, $b] = DB::table('drm_status_relevansi_luar')->orderBy('id')->pluck('id')->all();
        $isi = ['sub' => '', 'bahaya' => 'Tersengat listrik', 'kb' => ''];

        $this->assertSame($svc->ajukanKeMaster((int) $a, $isi, 7, 'Budi')->id, $svc->ajukanKeMaster((int) $b, $isi, 7, 'Budi')->id);
        $this->assertSame(1, DrmMasterBarisManualPengajuan::count());
    }

    public function test_yang_belum_dipetakan_tidak_bisa_diajukan_sebagai_baris_baru(): void
    {
        $this->simpan($this->baris(2, ['aktivitas' => 'Pengelasan Vessel']));

        $this->expectException(RuntimeException::class);
        app(DrmStatusRelevansiLuar::class)->ajukanKeMaster((int) DB::table('drm_status_relevansi_luar')->value('id'), ['sub' => '', 'bahaya' => 'X', 'kb' => ''], 7, 'Budi');
    }

    public function test_tanpa_tabel_pratinjau_tetap_jalan(): void
    {
        Schema::drop('drm_status_relevansi_luar');

        $this->assertFalse(DrmStatusRelevansiLuar::siap());
        $this->assertCount(1, $this->pratinjau($this->baris(2))['luar']);
    }

    public function test_excel_unduhan_yang_ditambah_baris_terbaca_dan_daftar_bisa_diunduh(): void
    {
        $excel = app(DrmStatusRelevansiExcel::class);
        $path = $excel->tulis(app(DrmStatusRelevansiUnggah::class)->ekspor(['site' => 'BMO 1']));
        $x = IOFactory::load($path);
        $x->getSheetByName(DrmStatusRelevansiExcel::SHEET)->fromArray([null, 'BMO 1', self::PT, 'Perbaikan Genset', 'Servis', 'Tersengat listrik'], null, 'A3');
        IOFactory::createWriter($x, 'Xlsx')->save($path);

        $p = $this->pratinjau(...$excel->baca($path));
        unlink($path);
        $this->assertSame(1, $p['tetap']);
        $this->assertSame(['Servis'], array_column($p['luar'], 'sub'));

        $this->simpan(...$p['luar']);
        $svc = app(DrmStatusRelevansiLuar::class);
        $unduh = $excel->tulisLuar($svc->daftar());
        $isi = IOFactory::load($unduh)->getActiveSheet()->toArray();
        unlink($unduh);
        $this->assertContains('Perbaikan Genset', $isi[1]);
        $this->assertContains('Belum ada di HIRA', $isi[1]);
    }

    public function test_alur_halaman_unggah_catat_lihat_unduh_dan_ajukan(): void
    {
        config(['peta_risiko_drm.master.editor' => []]);
        $this->masuk();
        $excel = app(DrmStatusRelevansiExcel::class);
        $path = $excel->tulis(app(DrmStatusRelevansiUnggah::class)->ekspor(['site' => 'BMO 1']));
        $x = IOFactory::load($path);
        $x->getSheetByName(DrmStatusRelevansiExcel::SHEET)->fromArray([null, 'BMO 1', self::PT, 'Perbaikan Genset'], null, 'A3');
        IOFactory::createWriter($x, 'Xlsx')->save($path);

        $pratinjau = $this->post(route('peta-risiko-pja.master.relevansi.unggah'), ['berkas' => new UploadedFile($path, 'uji.xlsx', null, null, true)]);
        $pratinjau->assertRedirect()->assertSessionHasNoErrors();
        $url = $pratinjau->headers->get('Location');
        $this->get($url)->assertOk()->assertSee('Perbaikan Genset')->assertSee('Catat 1 aktivitas di luar daftar');

        $this->post($url.'/terapkan')->assertRedirect(route('peta-risiko-pja.master.relevansi.luar.index'));
        $this->assertSame(0, DB::table('drm_status_relevansi_pengajuan')->count());
        $this->get(route('peta-risiko-pja.master.relevansi.luar.index', ['label' => 'belum_ada']))->assertOk()
            ->assertSee('Perbaikan Genset')->assertSee('Belum ada di HIRA (1)')->assertSee('Ajukan ke master');
        $this->get(route('peta-risiko-pja.master.relevansi.luar.unduh'))->assertOk()->assertDownload();
        $this->get(route('peta-risiko-pja.master.relevansi.index', ['site' => 'BMO 1']))->assertOk()->assertSee('Di luar daftar (1)');

        $ajukan = route('peta-risiko-pja.master.relevansi.luar.ajukan', DB::table('drm_status_relevansi_luar')->value('id'));
        $this->post($ajukan, ['bahaya' => ''])->assertSessionHasErrors('bahaya');
        $this->post($ajukan, ['bahaya' => 'Tersengat listrik'])->assertSessionHasNoErrors();
        $this->get(route('peta-risiko-pja.master.relevansi.luar.index'))->assertOk()->assertSee('Menunggu persetujuan')->assertDontSee('data-url="', false);

        app(DrmMasterBarisManual::class)->setujui(DrmMasterBarisManualPengajuan::firstOrFail(), 1, 'Admin');
        DB::table('drm_master_grup_baris')->insert(['gid' => 1, 'ri' => DB::table('drm_master_baris')->where('sumber', 'manual')->value('ri')]);
        $this->get(route('peta-risiko-pja.master.relevansi.index', ['site' => 'BMO 1']))->assertOk()
            ->assertSee('Perbaikan Genset')->assertSee('Belum ada di HIRA');
    }

    public function test_navigasi_halaman_tidak_memakai_ikon_bawaan_dan_menjaga_filter(): void
    {
        $this->simpan(...array_map(fn ($i) => $this->baris($i, ['aktivitas' => 'Perbaikan Genset '.$i]), range(1, 60)));
        $this->masuk();
        $url = route('peta-risiko-pja.master.relevansi.luar.index', ['site' => 'BMO 1']);

        $html = $this->get($url)->assertOk()->assertSee('1–50 dari 60')->assertSee('Halaman 1 dari 2')->getContent();
        if (getenv('SIMPAN_HTML')) {
            file_put_contents(getenv('SIMPAN_HTML'), $html);
        }
        $this->assertStringNotContainsString('<svg class="w-5 h-5"', $html);
        $this->assertMatchesRegularExpression('/href="[^"]*site=BMO[^"]*page=2"/', $html);
        $this->get($url.'&page=2')->assertOk()->assertSee('51–60 dari 60');
    }

    public function test_halaman_tetap_terbuka_sebelum_migrasi_dijalankan(): void
    {
        Schema::drop('drm_status_relevansi_luar');
        $this->masuk();

        $this->get(route('peta-risiko-pja.master.relevansi.index', ['site' => 'BMO 1']))->assertOk()->assertSee('Aktifitas Kantor');
        $this->get(route('peta-risiko-pja.master.relevansi.luar.index'))->assertOk()->assertSee('belum dibuat');
    }

    /** Pengguna tiruan tanpa baris di database; pembatas modul lain (Sport Evaluation) tidak diuji di sini. */
    private function masuk(): void
    {
        $this->withoutMiddleware(SportEvaluationMitraOnlyAccess::class);
        $this->be((new User())->forceFill(['id' => 7, 'name' => 'Budi', 'email' => 'budi@example.test']));
    }
}
