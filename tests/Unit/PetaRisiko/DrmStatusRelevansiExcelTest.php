<?php

namespace Tests\Unit\PetaRisiko;

use App\Services\PetaRisiko\Drm\Master\DrmStatusRelevansiExcel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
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

    public function test_baca_jadwal_membaca_sel_tanggal_excel_asli_serial_angka(): void
    {
        $excel = new DrmStatusRelevansiExcel();
        $path = $this->berkas[] = $excel->tulis([]);

        // Sel tanggal ASLI seperti yang dihasilkan Excel saat user mengetik tanggal: nilai serial angka + format
        // tanggal (bukan teks "2026-12-05"). Format sel diganti dari TEXT bawaan tulis() ke format tanggal,
        // persis seperti kalau user mengubah format sel / menempel dari berkas lain.
        $x = IOFactory::load($path);
        $s = $x->getSheetByName(DrmStatusRelevansiExcel::SHEET_JADWAL);
        $s->fromArray([['Site A', 'PT A', 'Aktivitas 1'], ['Site A', 'PT A', 'Aktivitas 2']], null, 'A2');
        $s->setCellValue('D2', Date::PHPToExcel(new \DateTime('2026-12-05')));
        $s->setCellValue('E2', Date::PHPToExcel(new \DateTime('2026-12-31')));
        $s->setCellValue('F2', 'Non Aktif');
        $s->setCellValue('D3', Date::PHPToExcel(new \DateTime('2026-12-05')));
        $s->setCellValue('F3', 'Aktif');
        $s->getStyle('D2:E3')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_DATE_YYYYMMDD);
        (new Xlsx($x))->save($path);

        // Pastikan test ini benar-benar melewati jalur serial angka: dibaca mentah dengan cara yang sama seperti
        // bacaJadwal() (readDataOnly + toArray formatData=false), sel D2 harus angka, bukan teks tanggal.
        $mentah = IOFactory::createReader('Xlsx')->setReadDataOnly(true)->load($path)
            ->getSheetByName(DrmStatusRelevansiExcel::SHEET_JADWAL)->toArray(null, false, false, false);
        $this->assertTrue(is_numeric($mentah[1][3]), 'D2 seharusnya terbaca sebagai serial angka, didapat: '.var_export($mentah[1][3], true));
        $this->assertSame(46361, (int) $mentah[1][3]);

        $rows = $excel->bacaJadwal($path);

        $this->assertSame('2026-12-05', $rows[0]['tanggal_mulai']);
        $this->assertSame('2026-12-31', $rows[0]['tanggal_selesai']);
        $this->assertSame('tidak_relevan', $rows[0]['status']);
        $this->assertNull($rows[0]['galat']);
        $this->assertSame('2026-12-05', $rows[1]['tanggal_mulai']);
        $this->assertSame('', $rows[1]['tanggal_selesai']);
        $this->assertNull($rows[1]['galat']);
    }

    public function test_kolom_tanggal_sheet_jadwal_diformat_teks(): void
    {
        $path = $this->berkas[] = (new DrmStatusRelevansiExcel())->tulis([]);
        $s = IOFactory::load($path)->getSheetByName(DrmStatusRelevansiExcel::SHEET_JADWAL);

        foreach (['D2', 'E2', 'D201', 'E201'] as $sel) {
            $this->assertSame(NumberFormat::FORMAT_TEXT, $s->getStyle($sel)->getNumberFormat()->getFormatCode(), $sel);
        }
        $this->assertNotSame(NumberFormat::FORMAT_TEXT, $s->getStyle('F2')->getNumberFormat()->getFormatCode());
    }
}
