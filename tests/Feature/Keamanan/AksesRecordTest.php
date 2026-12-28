<?php

declare(strict_types=1);

namespace Tests\Feature\Keamanan;

use App\Models\CctvData;
use App\Models\DailyOperationPlan;
use App\Models\IntervensiAreaKerja;
use App\Models\IntervensiControlRoom;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

/** Temuan 3, 4, 6: record siapa yang boleh dilihat atau diubah. */
class AksesRecordTest extends KasusKeamanan
{
    private const PAMA = 'PT Pamapersada Nusantara';

    /** @return array<string, array{0: class-string, 1: string, 2: string}> */
    public static function intervensi(): array
    {
        return [
            'control room' => [IntervensiControlRoom::class, 'PUT', '/cctv-data-control-room/intervensi/%d/status'],
            'area kerja' => [IntervensiAreaKerja::class, 'POST', '/intervensi-area-kerja/%d/status'],
        ];
    }

    #[DataProvider('intervensi')]
    public function test_pic_menutup_sekali_lalu_terkunci(string $kelas, string $metode, string $url): void
    {
        $id = $this->buatIntervensi($kelas);
        $this->actingAs($this->user('PIC01'));

        $this->json($metode, sprintf($url, $id), ['resolution' => 'sudah dipasang'])->assertOk();
        $this->assertSame('closed', $kelas::find($id)->status);
        $this->assertTrue($this->tercatat('intervensi.ditutup'));

        $this->json($metode, sprintf($url, $id), ['resolution' => 'ditimpa'])->assertStatus(409);
        $this->assertSame('sudah dipasang', $kelas::find($id)->resolution);
    }

    #[DataProvider('intervensi')]
    public function test_intervensi_tertutup_tidak_bisa_dibuka_lagi(string $kelas, string $metode, string $url): void
    {
        $id = $this->buatIntervensi($kelas, ['status' => 'closed', 'resolution' => 'asli']);
        $this->actingAs($this->user('ADMIN', 'admin'));

        $this->json($metode, sprintf($url, $id), ['status' => 'open'])->assertStatus(422);
        $this->assertSame('closed', $kelas::find($id)->status);
        $this->assertSame('asli', $kelas::find($id)->resolution);
    }

    #[DataProvider('intervensi')]
    public function test_orang_lain_tidak_bisa_melihat_atau_menutup(string $kelas, string $metode, string $url): void
    {
        $id = $this->buatIntervensi($kelas);
        $this->actingAs($this->user('ORANGLAIN'));

        $this->json($metode, sprintf($url, $id), ['resolution' => 'x'])->assertNotFound();
        $this->getJson(str_replace('/status', '/detail', sprintf($url, $id)))->assertNotFound();
        $this->assertSame('open', $kelas::find($id)->status);
    }

    public function test_operator_control_room_menutup_intervensi_di_kameranya_saja(): void
    {
        $milik = $this->buatIntervensi(IntervensiControlRoom::class, ['cctv_id' => $this->kamera('BMO 2')->id]);
        $lain = $this->buatIntervensi(IntervensiControlRoom::class, ['cctv_id' => $this->kamera('GMO')->id]);
        $this->actingAs($this->user('CR', 'user', 'control-room-pama'));

        $this->putJson("/cctv-data-control-room/intervensi/{$lain}/status", ['resolution' => 'x'])->assertNotFound();
        $this->putJson("/cctv-data-control-room/intervensi/{$milik}/status", ['resolution' => 'x'])->assertOk();
    }

    public function test_password_kamera_tidak_pernah_sampai_ke_browser(): void
    {
        $kamera = $this->kamera('BMO 2');
        $this->actingAs($this->user('IT', 'user', 'hazard-motion-it-pama'));

        $form = $this->get("/cctv-data/{$kamera->id}/edit")->assertOk();
        $form->assertDontSee('PwKamera#1')->assertSee('type="password"', false)->assertSee('autocomplete="new-password"', false);
        $this->get("/cctv-data/{$kamera->id}")->assertOk()->assertDontSee('PwKamera#1')->assertDontSee('akunkamera');
        $this->assertStringNotContainsString('PwKamera#1', $kamera->fresh()->toJson());
    }

    public function test_password_kosong_tidak_menghapus_password_lama(): void
    {
        $kamera = $this->kamera('BMO 2');
        $isi = ['site' => 'BMO 2', 'perusahaan' => self::PAMA, 'no_cctv' => $kamera->no_cctv, 'nama_cctv' => 'Baru'];
        $this->actingAs($this->user('IT', 'user', 'hazard-motion-it-pama'));

        $this->put("/cctv-data/{$kamera->id}", $isi + ['password' => ''])->assertSessionHasNoErrors();
        $this->assertSame(['Baru', 'PwKamera#1'], [$kamera->fresh()->nama_cctv, $kamera->fresh()->password]);

        $this->put("/cctv-data/{$kamera->id}", $isi + ['password' => 'PwBaru#2']);
        $this->assertSame('PwBaru#2', $kamera->fresh()->password);
    }

    /** Terpisah: destroy() memuat alias \Log, dan rute master peta risiko ber-action 'log' gagal di boot berikutnya. */
    #[RunInSeparateProcess]
    public function test_kamera_perusahaan_lain_tidak_bisa_dibuka(): void
    {
        $lain = $this->kamera('GMO');
        $this->actingAs($this->user('IT', 'user', 'hazard-motion-it-pama'));

        $this->get("/cctv-data/{$lain->id}/edit")->assertNotFound();
        $this->put("/cctv-data/{$lain->id}", ['site' => 'BMO 2'])->assertNotFound();
        $this->deleteJson("/cctv-data/{$lain->id}")->assertNotFound();
        $this->get("/cctv-proxy/rtsp?cctv_id={$lain->id}")->assertNotFound();
        $this->assertNotNull($lain->fresh());
    }

    public function test_proxy_menolak_alamat_selain_rtsp(): void
    {
        $this->actingAs($this->user('CR', 'user', 'control-room-pama'));
        foreach (['file:///etc/passwd', 'http://169.254.169.254/', '/etc/passwd', 'concat:rtsp://x'] as $alamat) {
            $this->getJson('/cctv-proxy/rtsp?rtsp='.urlencode($alamat))->assertStatus(422);
        }
    }

    public function test_dop_perusahaan_lain_tidak_bisa_dibuka_atau_dihapus(): void
    {
        $dop = DailyOperationPlan::query()->forceCreate($this->isiDop('PT Lain', 'GMO'));
        $this->actingAs($this->user('CR', 'user', 'control-room-pama'));

        foreach (['/sistem-roster/dop', '/daily-operation-plan'] as $awal) {
            $this->get("{$awal}/{$dop->id}")->assertNotFound();
            $this->delete("{$awal}/{$dop->id}")->assertNotFound();
        }
        $this->assertNotNull($dop->fresh());
    }

    /** @param array<string, mixed> $isi */
    private function buatIntervensi(string $kelas, array $isi = []): int
    {
        return (int) $kelas::query()->forceCreate($isi + [
            'issue' => 'uji', 'status' => 'open', 'pic_username' => 'PIC01', 'created_by_email' => 'PEMBUAT',
        ])->id;
    }

    private function kamera(string $site): CctvData
    {
        return CctvData::query()->forceCreate([
            'site' => $site, 'perusahaan' => self::PAMA, 'no_cctv' => 'C-'.$site, 'nama_cctv' => 'Kamera',
            'link_akses' => 'http://10.0.0.9', 'user_name' => 'akunkamera', 'password' => 'PwKamera#1',
        ]);
    }

    /** @return array<string, string> */
    private function isiDop(string $perusahaan, string $site): array
    {
        $kolom = array_intersect((new DailyOperationPlan)->getFillable(), ['perusahaan', 'mitra_kerja', 'unit_id', 'site']);

        return array_map(static fn (string $k): string => in_array($k, ['unit_id', 'site'], true) ? $site : $perusahaan, array_combine($kolom, $kolom));
    }
}
