<?php

declare(strict_types=1);

namespace Tests\Unit\OASe;

use App\Services\OASe\OaseExecutionReportExcelService;
use PHPUnit\Framework\TestCase;

/**
 * Laporan Excel "Formulir Operasional Assessment & Spesific Observation"
 * (template fisik yang dikirim user, bukan spesifikasi tertulis): banner
 * judul, legend Red/Yellow/Blue/Green statis, metadata event, tabel
 * checklist dikelompokkan per PEEPO (kolom pertama di-merge per kelompok),
 * lalu tabel daftar finding. buildSpreadsheet() murni menerima array supaya
 * bisa diuji tanpa DB (lihat OaseCapaStatusServiceTest utk pola yang sama).
 */
class OaseExecutionReportExcelServiceTest extends TestCase
{
    private OaseExecutionReportExcelService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new OaseExecutionReportExcelService();
    }

    private function baseData(array $overrides = []): array
    {
        return array_replace([
            'event_code' => 'OASE-0001',
            'theme' => 'Tambang Terbuka',
            'company' => 'PT Berau Coal',
            'site' => 'BMO 1',
            'assessor_name' => 'Budi',
            'actual_date' => '10/12/2026',
            'references' => ['SOP-01', 'SOP-02'],
            'checklist_name' => 'Checklist A',
            'checklist_rows' => [
                ['peepo_label' => 'A. People', 'no' => 1, 'pertanyaan' => 'Apakah pekerja kompeten?', 'level' => 'Red', 'hasil_1' => 1.0, 'hasil_2' => 1.0, 'risk' => '-', 'keterangan_gap' => ''],
                ['peepo_label' => 'A. People', 'no' => 2, 'pertanyaan' => 'Apakah pekerja paham Critical Control?', 'level' => 'Yellow', 'hasil_1' => 1.0, 'hasil_2' => 1.0, 'risk' => '-', 'keterangan_gap' => ''],
                ['peepo_label' => 'B. Equipment', 'no' => 1, 'pertanyaan' => 'Apakah peralatan sesuai kapasitas?', 'level' => 'Red', 'hasil_1' => 1.0, 'hasil_2' => null, 'risk' => null, 'keterangan_gap' => null],
            ],
            'findings' => [
                [
                    'finding_code' => 'FND-0001',
                    'site' => 'BMO 1',
                    'theme' => 'Tambang Terbuka',
                    'description' => 'tess',
                    'critical_flag' => false,
                    'peepo' => 'Equipment',
                    'risk' => 'Blue',
                    'criteria' => 'Peralatan',
                    'criteria_detail' => 'Bersifat administratif',
                    'analysis' => 'People - Understanding',
                    'control' => 'Alat Pelindung Diri',
                    'owner' => 'asas',
                    'due_date' => '09 Dec 2026',
                    'status' => 'Open',
                ],
            ],
        ], $overrides);
    }

    public function test_title_banner_and_metadata_are_written(): void
    {
        $sheet = $this->service->buildSpreadsheet($this->baseData())->getActiveSheet();

        $values = [];
        foreach ($sheet->getRowIterator(1, 8) as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $v = $cell->getValue();
                if ($v !== null && $v !== '') {
                    $values[] = (string) $v;
                }
            }
        }

        $this->assertContains('FORMULIR OPERASIONAL ASSESSMENT & SPESIFIC OBSERVATION', $values);
        $this->assertContains('Assessor', $values);
        $this->assertContains('Budi', $values);
        $this->assertContains('Tambang Terbuka', $values);
        $this->assertContains('BMO 1 - PT Berau Coal', $values);
        $this->assertContains('SOP-01, SOP-02', $values);
    }

    public function test_legend_rows_list_all_four_levels_with_fixed_action_text(): void
    {
        $sheet = $this->service->buildSpreadsheet($this->baseData())->getActiveSheet();

        $values = [];
        foreach ($sheet->getRowIterator(1, 6) as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $v = $cell->getValue();
                if ($v !== null && $v !== '') {
                    $values[] = (string) $v;
                }
            }
        }

        $this->assertContains('Red', $values);
        $this->assertContains('STOP & Eskalasi ke PJO', $values);
        $this->assertContains('Yellow', $values);
        $this->assertContains('STOP dan Eskalasi ke Supt/Kabag', $values);
        $this->assertContains('Blue', $values);
        $this->assertContains('STOP Sementara hingga perbaikan selesai', $values);
        $this->assertContains('Green', $values);
        $this->assertContains('Jadwalkan tindakan perbaikan', $values);
    }

    public function test_level_counts_and_hasil_percentage_match_checklist_rows(): void
    {
        $sheet = $this->service->buildSpreadsheet($this->baseData())->getActiveSheet();

        // 2 Red, 1 Yellow, 0 Blue, 0 Green dari fixture; hasil 5/5 nilai terisi = 100%.
        $this->assertSame(2, $sheet->getCell('E8')->getValue());
        $this->assertSame(1, $sheet->getCell('F8')->getValue());
        $this->assertSame(0, $sheet->getCell('G8')->getValue());
        $this->assertSame(0, $sheet->getCell('H8')->getValue());
        $this->assertSame('100%', $sheet->getCell('G6')->getValue());
    }

    public function test_checklist_table_groups_rows_by_peepo_with_merged_first_column(): void
    {
        $sheet = $this->service->buildSpreadsheet($this->baseData())->getActiveSheet();

        $allText = [];
        foreach ($sheet->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $v = $cell->getValue();
                if ($v !== null && $v !== '') {
                    $allText[] = (string) $v;
                }
            }
        }

        $this->assertContains('PEEPO', $allText);
        $this->assertContains('Pertanyaan', $allText);
        $this->assertContains('HASIL', $allText);
        $this->assertContains('A. People', $allText);
        $this->assertContains('B. Equipment', $allText);
        $this->assertContains('Apakah pekerja kompeten?', $allText);
        $this->assertContains('Apakah peralatan sesuai kapasitas?', $allText);

        // "A. People" punya 2 baris -> kolom pertama harus merge 2 baris.
        $mergeRanges = array_keys(iterator_to_array($sheet->getMergeCells()));
        $hasTwoRowMerge = false;
        foreach ($mergeRanges as $range) {
            [$start, $end] = array_pad(explode(':', $range), 2, null);
            if ($start !== null && $end !== null && preg_match('/^A(\d+)$/', $start, $m1) && preg_match('/^A(\d+)$/', $end, $m2)) {
                if ((int) $m2[1] - (int) $m1[1] === 1) {
                    $hasTwoRowMerge = true;
                }
            }
        }
        $this->assertTrue($hasTwoRowMerge, 'Expected a 2-row merge in column A for the "A. People" group');
    }

    public function test_findings_section_lists_each_finding_with_expected_fields(): void
    {
        $sheet = $this->service->buildSpreadsheet($this->baseData())->getActiveSheet();

        $allText = [];
        foreach ($sheet->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $v = $cell->getValue();
                if ($v !== null && $v !== '') {
                    $allText[] = (string) $v;
                }
            }
        }

        $this->assertContains('FND-0001', $allText);
        $this->assertContains('tess', $allText);
        $this->assertContains('Bersifat administratif', $allText);
        $this->assertContains('People - Understanding', $allText);
        $this->assertContains('Alat Pelindung Diri', $allText);
        $this->assertContains('asas', $allText);
        $this->assertContains('09 Dec 2026', $allText);
        $this->assertContains('Open', $allText);
    }

    public function test_empty_checklist_and_findings_render_placeholder_messages_without_error(): void
    {
        $data = $this->baseData(['checklist_rows' => [], 'findings' => []]);

        $sheet = $this->service->buildSpreadsheet($data)->getActiveSheet();

        $allText = [];
        foreach ($sheet->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $v = $cell->getValue();
                if ($v !== null && $v !== '') {
                    $allText[] = (string) $v;
                }
            }
        }

        $this->assertNotEmpty(array_filter($allText, fn ($v) => str_contains((string) $v, 'Tidak ada')));
    }
}
