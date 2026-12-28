<?php

declare(strict_types=1);

namespace Tests\Unit\OASe;

use App\Http\Controllers\OASe\OaseExecutionController;
use App\Models\OASe\OaseEvent;
use App\Models\User;
use App\Services\OASe\OaseLaporanPdfIsi;
use App\Support\EmergencyResponse\PrintableExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/** Hak akses & jalur cadangan unduhan PDF; tanpa DB dan tanpa menjalankan Chrome. */
class OaseUnduhLaporanPdfTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // OaseRencanaEvent::skemaBaru() mengecek kolom; jangan sampai menyentuh DB.
        Schema::shouldReceive('hasColumn')->andReturn(true);
    }

    private function unduh(array $kolom, PrintableExporter $exporter, int $userId = 7): mixed
    {
        $user = new class extends User
        {
            public function hasPermission($permission): bool
            {
                return $permission === 'oase.sites.all';
            }
        };
        $user->setAttribute('id', $userId);
        $request = Request::create('/');
        $request->setUserResolver(fn () => $user);

        $event = new class extends OaseEvent
        {
            public function load($relations)
            {
                return $this;
            }
        };
        $event->forceFill($kolom + [
            'event_code' => 'OASE-1', 'site' => 'BMO1', 'assessor_user_id' => 7, 'actual_date' => '2026-12-16',
            'critical_controls' => ['LOTO'],
        ])->setRelation('checklist', null)->setRelation('checklistAnswers', collect())->setRelation('findings', collect());

        return (new OaseExecutionController())->unduhLaporanPdf($request, $event, new OaseLaporanPdfIsi(), $exporter);
    }

    private function exporterGagal(): PrintableExporter
    {
        return new class extends PrintableExporter
        {
            public function streamPdf(string $view, array $data, string $filename, ?callable $atur = null): StreamedResponse
            {
                throw new \RuntimeException('Chrome tidak ada');
            }
        };
    }

    public function test_gagal_membuat_pdf_menampilkan_halaman_cetak(): void
    {
        $respons = $this->unduh([], $this->exporterGagal());

        $this->assertSame(200, $respons->getStatusCode());
        $this->assertStringContainsString('Cetak / Simpan PDF', $respons->getContent());
        $this->assertStringNotContainsString('Chrome tidak ada', $respons->getContent());
    }

    public function test_bukan_assessor_event_ditolak(): void
    {
        try {
            $this->unduh([], $this->exporterGagal(), 8);
            $this->fail('Seharusnya 403.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_event_belum_diaktualisasi_dikembalikan_ke_daftar(): void
    {
        $respons = $this->unduh(['actual_date' => null], $this->exporterGagal());

        $this->assertInstanceOf(RedirectResponse::class, $respons);
        $this->assertSame(route('oase.execution.index'), $respons->getTargetUrl());
    }
}
