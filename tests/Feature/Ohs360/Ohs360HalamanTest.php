<?php

namespace Tests\Feature\Ohs360;

use App\Models\User;
use App\Services\Ohs360\Ohs360DataContoh;
use App\Services\Ohs360\Ohs360Katalog;
use App\Services\OhsScoreCard\ScoreCardParameterRegistry;
use Tests\TestCase;

class Ohs360HalamanTest extends TestCase
{
    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/ohs-360')->assertRedirect();
    }

    public function test_empat_sudut_pandang_terbuka_dan_diberi_label_data_contoh(): void
    {
        $this->actingAs($this->penggunaTanpaDatabase());

        foreach (['', '/manajemen', '/departemen', '/intervensi', '/evaluator'] as $jalur) {
            $this->get("/ohs-360$jalur")->assertOk()->assertSee('Data contoh');
        }
    }

    public function test_katalog_memuat_semua_parameter_aktif_score_card(): void
    {
        $dariKatalog = collect(app(Ohs360Katalog::class)->indikator())->where('asal', 'score_card')->pluck('nama')->sort()->values();
        $resmi = collect(ScoreCardParameterRegistry::parameter())->pluck('nama')->sort()->values();

        $this->assertSame($resmi->all(), $dariKatalog->all());
    }

    public function test_setiap_rujukan_indikator_ada_di_katalog(): void
    {
        $katalog = app(Ohs360Katalog::class);
        $kode = array_keys($katalog->indikator());

        foreach ($katalog->departemen() as $dept) {
            $rujukan = array_merge($dept['mendukung'], ...array_column($dept['program'], 'indikator'));
            $this->assertSame([], array_diff($rujukan, $kode), "Rujukan tidak dikenal di {$dept['kode']}");
        }
    }

    public function test_setiap_indikator_berada_di_tepat_satu_langkah(): void
    {
        $katalog = app(Ohs360Katalog::class);
        $langkah = $katalog->langkah();
        $dariLangkah = array_merge(...array_column($langkah, 'indikator'));

        $this->assertSame(['masuk', 'siap', 'alat', 'diawasi', 'temuan', 'insiden'], array_column($langkah, 'kode'));
        $this->assertEqualsCanonicalizing(array_keys($katalog->indikator()), $dariLangkah);
        foreach ($langkah as $l) {
            $this->assertTrue($l['utama'] === null || in_array($l['utama'], $l['indikator'], true), "Angka utama {$l['kode']} di luar langkahnya");
        }
    }

    public function test_data_contoh_selalu_sama_dan_delapan_periode(): void
    {
        $data = app(Ohs360DataContoh::class);
        $pertama = $data->muat();

        $this->assertSame($pertama, $data->muat());
        foreach ($pertama['indikator'] as $indikator) {
            foreach ($indikator['data'] as $seri) {
                $this->assertCount(Ohs360DataContoh::JUMLAH_PERIODE, $seri);
            }
        }
    }

    public function test_setiap_tindakan_menunjuk_indikator_dan_unit_yang_ada(): void
    {
        $data = app(Ohs360DataContoh::class)->muat();

        foreach ([...$data['tindakan'], ...$data['selesai']] as $t) {
            $this->assertArrayHasKey($t['unit'], $data['unit']);
            $this->assertArrayHasKey($t['indikator'], $data['indikator']);
        }
    }

    /** Pemeriksaan peran biasanya membaca MySQL bersama; tes ini tidak boleh bergantung padanya. */
    private function penggunaTanpaDatabase(): User
    {
        $pengguna = new class (['name' => 'Pengguna uji']) extends User {
            public function hasRole($role): bool
            {
                return true;
            }

            public function isAdmin(): bool
            {
                return true;
            }
        };
        $pengguna->id = 0;

        return $pengguna;
    }
}
