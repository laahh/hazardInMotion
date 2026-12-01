<?php

namespace Tests\Unit\PetaRisiko;

use App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiExcel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Berkas Excel dua sheet: "Status Relevansi" (tanpa kolom harian, dua kolom status) dan "Jadwal Aktivitas"
 * (baris jadwal rentang tanggal baru, divalidasi saat dibaca kembali).
 */
class DrmStatusRelevansiExcelTest extends TestCase
{
    private array $berkas = [];

    protected function tearDown(): void
    {
        foreach ($this->berkas as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    public function test_sheet_status_relevansi_tidak_lagi_punya_kolom_harian(): void
    {
        $path = $this->berkas[] = (new DrmStatusRelevansiExcel())->tulis([
            ['ri' => 1, 'site' => 'Site A', 'perusahaan' => 'PT A', 'aktivitas' => 'Aktivitas 1', 'sub' => 'Sub 1',
                'bahaya' => 'Bahaya 1', 'status_aktivitas' => 'relevan', 'status_bahaya' => 'relevan'],
        ]);
        $b = IOFactory::load($path);
        $s = $b->getSheetByName(DrmStatusRelevansiExcel::SHEET);
        $judul = $s->rangeToArray('A1:'.$s->getHighestColumn().'1')[0];
        $this->assertNotContains('Status aktivitas (daily)', $judul);
    }

    public function test_sheet_jadwal_aktivitas_ada_dengan_dropdown_aktif_non_aktif(): void
    {
        $path = $this->berkas[] = (new DrmStatusRelevansiExcel())->tulis([]);
        $b = IOFactory::load($path);
        $this->assertNotNull($b->getSheetByName(DrmStatusRelevansiExcel::SHEET_JADWAL));
        $s = $b->getSheetByName(DrmStatusRelevansiExcel::SHEET_JADWAL);
        $dv = $s->getDataValidation('F2'); // kolom status
        $this->assertSame(['list', '"Aktif,Non Aktif"'], [$dv->getType(), $dv->getFormula1()]);
    }

    public function test_baca_jadwal_round_trip_dan_validasi(): void
    {
        $excel = new DrmStatusRelevansiExcel();
        $path = $this->berkas[] = $excel->tulis([]);

        // tulis manual ke sheet Jadwal Aktivitas: baris 1 valid (Aktif, tanpa tanggal selesai),
        // baris 2 tanpa tanggal_mulai, baris 3 selesai < mulai
        $x = IOFactory::load($path);
        $s = $x->getSheetByName(DrmStatusRelevansiExcel::SHEET_JADWAL);
        $s->fromArray([
            ['Site A', 'PT A', 'Aktivitas 1', '2026-01-01', '', 'Aktif'],
            ['Site A', 'PT A', 'Aktivitas 1', '', '', 'Aktif'],
            ['Site A', 'PT A', 'Aktivitas 1', '2026-01-10', '2026-01-05', 'Aktif'],
        ], null, 'A2', true);
        (new Xlsx($x))->save($path);

        $rows = $excel->bacaJadwal($path);
        // NB: baris brief aslinya menulis ['relevan', null, null], tapi itu kontradiktif dengan assertion
        // berikutnya yang mengharapkan $rows[1]['galat'] berisi pesan non-null ("Tanggal Mulai"); dikoreksi
        // ke 'ada' agar konsisten (baris 2 memang wajib punya galat karena tanpa tanggal_mulai).
        $this->assertSame(['relevan', null, 'ada'], [$rows[0]['status'], $rows[0]['galat'], $rows[1]['galat'] === null ? null : 'ada']);
        $this->assertStringContainsString('Tanggal Mulai', $rows[1]['galat']);
        $this->assertStringContainsString('selesai', mb_strtolower($rows[2]['galat']));
    }
}
