<?php

declare(strict_types=1);

namespace Tests\Feature\Keamanan;

use App\Models\User;
use App\Support\Akses\AksesModul;
use App\Support\Audit\Samarkan;
use Illuminate\Routing\Route as Rute;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/** Temuan 1, 2, 5, 7: siapa yang boleh masuk ke modul mana. */
class AksesModulTest extends KasusKeamanan
{
    public function test_semua_rute_modul_menolak_tamu(): void
    {
        $diuji = 0;
        foreach ($this->ruteModul() as [$rute, $modul]) {
            foreach (array_diff($rute->methods(), ['HEAD']) as $metode) {
                $respons = $this->call($metode, $this->url($rute));
                $this->assertTrue(
                    $respons->isRedirect(route('login')),
                    "{$metode} {$rute->uri()} ({$modul}) terbuka tanpa login: {$respons->getStatusCode()}"
                );
                $diuji++;
            }
        }
        $this->assertGreaterThan(100, $diuji);
    }

    public function test_user_tanpa_role_ditolak_di_semua_modul_berrole(): void
    {
        $this->actingAs($this->user());
        foreach ($this->ruteModul() as [$rute, $modul]) {
            if ($modul === 'login') {
                continue;
            }
            foreach (array_diff($rute->methods(), ['HEAD']) as $metode) {
                $this->assertSame(403, $this->call($metode, $this->url($rute))->getStatusCode(), "{$metode} {$rute->uri()}");
            }
        }
        $this->assertTrue($this->tercatat('akses.ditolak'));
    }

    public function test_semua_rute_hsecm_dijaga(): void
    {
        $hsecm = array_filter(iterator_to_array(Route::getRoutes()), static fn (Rute $r): bool => str_starts_with($r->uri(), 'hsecm'));
        $this->assertNotEmpty($hsecm);
        foreach ($hsecm as $rute) {
            $this->assertContains(AksesModul::modulUntuk($rute->uri(), $rute->methods()[0]), ['hsecm', 'login'], $rute->uri());
            $this->assertContains('web', $rute->gatherMiddleware(), $rute->uri());
        }
    }

    public function test_user_biasa_tidak_bisa_menaikkan_role_sendiri(): void
    {
        $user = $this->user();

        $this->actingAs($user)->put("/user-management/{$user->id}", [
            'name' => 'x', 'email' => $user->email, 'role' => 'administrator',
        ])->assertForbidden();

        $this->assertSame('user', $user->fresh()->role);
    }

    public function test_perubahan_role_oleh_admin_tercatat_tanpa_password(): void
    {
        $target = $this->user('SASARAN');
        $this->actingAs($this->user('ADMIN', 'admin'))->put("/user-management/{$target->id}", [
            'name' => 'Sasaran', 'email' => 'sasaran@contoh.test', 'role' => 'admin',
            'password' => 'kata-sandi-baru', 'password_confirmation' => 'kata-sandi-baru',
        ])->assertSessionHasNoErrors();

        $this->assertSame('admin', $target->fresh()->role);
        $this->assertTrue($this->tercatat('user.diubah'));
        $this->assertFalse($this->tercatat('kata-sandi-baru'));
    }

    public function test_pendaftaran_publik_tertutup(): void
    {
        $data = ['name' => 'x', 'email' => 'x@contoh.test', 'password' => 'rahasia-uji', 'password_confirmation' => 'rahasia-uji'];

        $this->assertContains($this->post('/register', $data)->getStatusCode(), [404, 405]);
        $this->get('/register')->assertRedirect(route('login'));
        $this->assertSame(0, User::query()->count());
    }

    public function test_halaman_tes_koneksi_besigma_sudah_tidak_ada(): void
    {
        $this->assertFalse(Route::has('besigma.connection-test'));
        $this->assertFalse(view()->exists('besigma.connection-test'));
        $this->actingAs($this->user('ADMIN', 'admin'));
        $this->assertContains($this->get('/besigma/connection-test')->getStatusCode(), [403, 404]);
    }

    public function test_role_terbatas_hanya_melihat_perusahaan_dan_sitenya(): void
    {
        $pama = $this->user('PAMA', 'user', 'control-room-pama', 'admin-hazard-motion');

        $this->assertTrue(AksesModul::dalamLingkup($pama, 'pt pamapersada nusantara ', ['bmo 2']));
        $this->assertFalse(AksesModul::dalamLingkup($pama, 'PT Pamapersada Nusantara', ['GMO']));
        $this->assertSame([], AksesModul::lingkup($this->user('TANPA')));
        $this->assertNull(AksesModul::lingkup($this->user('PENUH', 'user', 'admin-hazard-motion')));
        $this->assertFalse(AksesModul::boleh($pama, 'modul-yang-tidak-ada'));
    }

    public function test_kontak_disamarkan(): void
    {
        $this->assertStringNotContainsString('budi.santoso', Samarkan::email('budi.santoso@contoh.test'));
        $this->assertStringNotContainsString('81234567', Samarkan::telepon('6281234567890'));
        $this->assertSame('', (string) Samarkan::telepon(''));
    }

    public function test_daftar_user_untuk_pilihan_pic_tanpa_data_pribadi(): void
    {
        DB::table('vw_user')->insert([
            'id' => '1', 'username' => 'SID01', 'nama' => 'Budi', 'nik' => '6403000000000001',
            'email' => 'budi@contoh.test', 'selular' => '6281234567890', 'is_active' => 1,
        ]);

        $isi = $this->actingAs($this->user('CR', 'user', 'control-room-pama'))
            ->getJson('/cctv-data-control-room/users')->assertOk()->assertJsonPath('results.0.nama', 'Budi')->getContent();

        foreach (['6403000000000001', 'budi@contoh.test', '6281234567890'] as $rahasia) {
            $this->assertStringNotContainsString($rahasia, $isi);
        }
    }

    public function test_lookup_pelapor_isc_tidak_mengirim_kredensial(): void
    {
        $isi = $this->actingAs($this->user())->getJson('/isc/maps/hazard-sysuser?q=2E2AF')
            ->assertOk()->assertJsonPath('user.sid', '2E2AF')->getContent();

        $this->assertStringNotContainsString('password', $isi);
        $this->assertStringNotContainsString('username', $isi);
    }

    /** @return list<array{0: Rute, 1: string}> */
    private function ruteModul(): array
    {
        $hasil = [];
        foreach (Route::getRoutes() as $rute) {
            $modul = AksesModul::modulUntuk($rute->uri(), $rute->methods()[0]);
            if ($modul !== null) {
                $hasil[] = [$rute, $modul];
            }
        }

        return $hasil;
    }

    private function url(Rute $rute): string
    {
        return '/'.preg_replace_callback('/\{(\w+)\??\}/', static function (array $cocok) use ($rute): string {
            $syarat = $rute->wheres[$cocok[1]] ?? '';
            foreach (['1', str_repeat('a', 40), explode('|', $syarat)[0]] as $contoh) {
                if ($syarat === '' || preg_match('#^(?:'.$syarat.')$#', $contoh) === 1) {
                    return $contoh;
                }
            }
            self::fail("Tidak ada contoh nilai untuk {$rute->uri()} ({$syarat})");
        }, $rute->uri());
    }
}
