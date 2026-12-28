<?php

declare(strict_types=1);

namespace Tests\Feature\Keamanan;

use App\Services\Hsecm\HsecmDatabaseRepository;
use App\Services\Hsecm\HsecmWaRecipientRepository;
use App\Support\Audit\Samarkan;
use Mockery\MockInterface;

/** Temuan 5: kontak dan data kesehatan di HSECM. */
class HsecmPrivasiTest extends KasusKeamanan
{
    public function test_kontak_penerima_hanya_lewat_aksi_yang_dicatat(): void
    {
        $this->mock(HsecmWaRecipientRepository::class, function (MockInterface $m): void {
            $m->shouldReceive('findById')->with('r1')->andReturn(['id' => 'r1', 'email' => 'budi@contoh.test', 'no' => '6281234567890']);
            $m->shouldReceive('findById')->andReturnNull();
        });
        $url = '/hsecm/wa-notify/recipients/';

        $this->getJson($url.'r1')->assertUnauthorized();
        $this->actingAs($this->user())->getJson($url.'r1')->assertForbidden();

        $this->actingAs($this->user('HSE', 'user', 'hsecm'))->getJson($url.'r1')
            ->assertOk()->assertJson(['email' => 'budi@contoh.test', 'no' => '6281234567890'])
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertTrue($this->tercatat('hsecm.kontak_dibuka'));
        $this->getJson($url.'tidakada')->assertNotFound();
    }

    public function test_halaman_wa_notify_tidak_memuat_kontak_utuh(): void
    {
        $kontak = collect(app(HsecmWaRecipientRepository::class)->all())
            ->flatMap(static fn (array $p): array => [(string) ($p['email'] ?? ''), (string) ($p['no'] ?? '')])
            ->filter(static fn (string $nilai): bool => strlen($nilai) > 5)->unique();
        $this->assertNotEmpty($kontak);

        $this->siapkanFatigue();
        $isi = $this->actingAs($this->user('HSE', 'user', 'hsecm'))->get('/hsecm/wa-notify')->assertOk()->getContent();

        // Jumlahnya saja yang dilaporkan supaya kontak asli tidak tercetak di keluaran tes.
        $this->assertSame(0, $kontak->filter(static fn (string $nilai): bool => str_contains($isi, $nilai))->count());
    }

    public function test_data_kesehatan_disembunyikan_sampai_diminta(): void
    {
        $this->siapkanFatigue();
        $this->actingAs($this->user('HSE', 'user', 'hsecm'));

        $this->get('/hsecm/datasets/fatigue')->assertOk()
            ->assertDontSee('Hipertensi berat')->assertSee(Samarkan::TERSEMBUNYI)->assertSee('Budi Uji')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertFalse($this->tercatat('hsecm.data_medis_dibuka'));

        $this->get('/hsecm/datasets/fatigue?tampilkan_medis=1')->assertOk()->assertSee('Hipertensi berat');
        $this->assertTrue($this->tercatat('hsecm.data_medis_dibuka'));
    }

    public function test_data_kesehatan_tidak_bisa_ditebak_lewat_pencarian(): void
    {
        $this->siapkanFatigue();
        $this->actingAs($this->user('HSE', 'user', 'hsecm'));

        $this->get('/hsecm/datasets/fatigue?q=hipertensi')->assertOk()->assertDontSee('Budi Uji');
        $this->get('/hsecm/datasets/fatigue?q=hipertensi&tampilkan_medis=1')->assertOk()->assertSee('Budi Uji');
    }

    private function siapkanFatigue(): void
    {
        $this->mock(HsecmDatabaseRepository::class, function (MockInterface $m): void {
            $m->shouldIgnoreMissing();
            $m->shouldReceive('hasGapCountSupport', 'hasBatchSlotSupport', 'hasBusinessKeySupport')->andReturnFalse();
            $m->shouldReceive('distinctColumnValues', 'listDistinctBatchSlotDates')->andReturn([]);
            $m->shouldReceive('rows')->andReturn([[
                '_row_id' => 1, 'Nama' => 'Budi Uji', 'Kode_Sid' => 'SID01', 'Penyakit_Terkonfirmasi' => 'Hipertensi berat',
            ]]);
        });
    }
}
