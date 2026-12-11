<?php

declare(strict_types=1);

namespace App\Services\OASe;

use App\Models\OASe\OaseEvent;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan 1 event dalam bentuk "Formulir Operasional Assessment & Spesific
 * Observation" — layout kolom, banner judul, dan legend Red/Yellow/Blue/Green
 * meniru template fisik yang dipakai di lapangan (dikirim user sebagai
 * contoh), BUKAN dari spesifikasi tertulis OASe_End_to_End_Workflow_2026.pdf
 * — gampang disesuaikan kalau template resminya ternyata beda.
 *
 * buildSpreadsheet() murni menerima array (tidak menyentuh Eloquent/DB) agar
 * bisa diuji tanpa DB; extractFromEvent() adalah lem yang membaca relasi
 * OaseEvent yang SUDAH di-eager-load oleh pemanggil.
 */
final class OaseExecutionReportExcelService
{
    private const LEGEND = [
        ['level' => 'Red', 'color' => 'FFFF0000', 'text' => 'STOP & Eskalasi ke PJO'],
        ['level' => 'Yellow', 'color' => 'FFFFFF00', 'text' => 'STOP dan Eskalasi ke Supt/Kabag'],
        ['level' => 'Blue', 'color' => 'FF00B0F0', 'text' => 'STOP Sementara hingga perbaikan selesai'],
        ['level' => 'Green', 'color' => 'FF92D050', 'text' => 'Jadwalkan tindakan perbaikan'],
    ];

    private const LEVEL_FILL = [
        'Red' => 'FFFF0000',
        'Yellow' => 'FFFFFF00',
        'Blue' => 'FF00B0F0',
        'Green' => 'FF92D050',
    ];

    private const FINDING_HEADERS = [
        'Finding ID', 'Site', 'Event Theme', 'Description', 'Critical?', 'PEEPO', 'Risk',
        'Kriteria', 'Detail Kriteria', 'Analisa', 'Pengendalian', 'CAPA PIC', 'Due Date', 'Status', 'Event',
    ];

    public function download(OaseEvent $event): StreamedResponse
    {
        $spreadsheet = $this->buildSpreadsheet($this->extractFromEvent($event));
        $filename = 'oase-formulir-' . $event->event_code . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @param  array{
     *     event_code: string, theme: string, company: string, site: string,
     *     assessor_name: string|null, actual_date: string|null,
     *     references: list<string>, checklist_name: string|null,
     *     checklist_rows: list<array{peepo_label: string, no: int, pertanyaan: string, level: string|null, hasil_1: float|null, hasil_2: float|null, risk: string|null, keterangan_gap: string|null}>,
     *     findings: list<array{finding_code: string, site: string, theme: string, description: string, critical_flag: bool, peepo: string|null, risk: string, criteria: string|null, criteria_detail: string|null, analysis: string|null, control: string|null, owner: string|null, due_date: string|null, status: string}>,
     * }  $data
     */
    public function buildSpreadsheet(array $data): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Formulir');

        $counts = $this->countLevels($data['checklist_rows']);
        $hasilPct = $this->hasilPercentage($data['checklist_rows']);

        $this->writeBanner($sheet);
        $this->writeLegend($sheet);
        $this->writeMetadata($sheet, $data, $counts, $hasilPct);

        $row = 10;
        $row = $this->writeChecklistSection($sheet, $data['checklist_rows'], $row);
        $row += 1;
        $this->writeFindingsSection($sheet, $data['findings'], $row);

        $this->applyColumnWidths($sheet);

        return $spreadsheet;
    }

    /**
     * @return array{Red: int, Yellow: int, Blue: int, Green: int}
     */
    private function countLevels(array $checklistRows): array
    {
        $counts = ['Red' => 0, 'Yellow' => 0, 'Blue' => 0, 'Green' => 0];
        foreach ($checklistRows as $row) {
            if (isset($counts[$row['level'] ?? ''])) {
                $counts[$row['level']]++;
            }
        }

        return $counts;
    }

    private function hasilPercentage(array $checklistRows): ?int
    {
        $sum = 0.0;
        $count = 0;
        foreach ($checklistRows as $row) {
            foreach (['hasil_1', 'hasil_2'] as $key) {
                if ($row[$key] !== null && $row[$key] !== '') {
                    $sum += (float) $row[$key];
                    $count++;
                }
            }
        }

        return $count > 0 ? (int) round($sum / $count * 100) : null;
    }

    private function writeBanner(Worksheet $sheet): void
    {
        $sheet->setCellValue('A1', 'FORMULIR OPERASIONAL ASSESSMENT & SPESIFIC OBSERVATION');
        $sheet->mergeCells('A1:H1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF000000']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(22);

        $sheet->setCellValue('A2', '(PILIH OPERASIONAL DENGAN KONSEKUENSI RESIKO MAJOR)');
        $sheet->mergeCells('A2:H2');
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF000000']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->setCellValue('A3', 'Tujuan : Menemukan GAP (bahaya, resiko, langkah kerja) dalam operasional & ditindaklanjuti dengan perbaikan yang memadai & tuntas');
        $sheet->mergeCells('A3:H3');
        $sheet->getStyle('A3')->applyFromArray([
            'font' => ['bold' => true, 'italic' => true, 'color' => ['argb' => 'FFBF8F00']],
        ]);
    }

    private function writeLegend(Worksheet $sheet): void
    {
        $row = 1;
        foreach (self::LEGEND as $entry) {
            $sheet->setCellValue('J' . $row, $entry['level']);
            $sheet->getStyle('J' . $row)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $entry['color']]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);
            $sheet->setCellValue('K' . $row, $entry['text']);
            $sheet->getStyle('K' . $row)->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);
            $row++;
        }
    }

    private function writeMetadata(Worksheet $sheet, array $data, array $counts, ?int $hasilPct): void
    {
        $label = fn (string $cell, string $text) => $sheet->getStyle($cell)->applyFromArray(['font' => ['bold' => true]]) && $sheet->setCellValue($cell, $text);

        $sheet->setCellValue('A5', 'Assessor');
        $sheet->setCellValue('B5', ':');
        $sheet->setCellValue('C5', $data['assessor_name'] ?: '-');
        $sheet->setCellValue('E5', 'Tanggal');
        $sheet->setCellValue('F5', ':');
        $sheet->setCellValue('G5', $data['actual_date'] ?: '-');

        $sheet->setCellValue('A6', 'Objek Assessment');
        $sheet->setCellValue('B6', ':');
        $sheet->setCellValue('C6', $data['theme'] ?: '-');
        $sheet->setCellValue('E6', 'Hasil');
        $sheet->setCellValue('F6', ':');
        $sheet->setCellValue('G6', $hasilPct === null ? '-' : $hasilPct . '%');

        $sheet->setCellValue('A7', 'Dokumen Rujukan');
        $sheet->setCellValue('B7', ':');
        $sheet->setCellValue('C7', $data['references'] === [] ? '-' : implode(', ', $data['references']));

        foreach (['E' => 'Red', 'F' => 'Yellow', 'G' => 'Blue', 'H' => 'Green'] as $col => $level) {
            $sheet->setCellValue($col . '7', $level);
            $sheet->getStyle($col . '7')->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::LEVEL_FILL[$level]]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $sheet->setCellValue($col . '8', $counts[$level]);
            $sheet->getStyle($col . '8')->applyFromArray(['alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);
        }

        $sheet->setCellValue('A8', 'Lokasi');
        $sheet->setCellValue('B8', ':');
        $sheet->setCellValue('C8', trim(($data['site'] ?: '-') . ' - ' . ($data['company'] ?: '')));

        foreach (['A5', 'E5', 'A6', 'E6', 'A7', 'A8'] as $cell) {
            $sheet->getStyle($cell)->applyFromArray(['font' => ['bold' => true]]);
        }
    }

    /**
     * @return int baris berikutnya yang masih kosong setelah seksi ini.
     */
    private function writeChecklistSection(Worksheet $sheet, array $checklistRows, int $startRow): int
    {
        $row = $startRow;
        $sheet->setCellValue('A' . $row, '1. PROSES ASSESSMENT - Lakukan Pemeriksaan Dokumen, Observasi, Simulasi dan Wawancara');
        $sheet->mergeCells('A' . $row . ':H' . $row);
        $sheet->getStyle('A' . $row)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF2F2F2']],
        ]);
        $row++;

        if ($checklistRows === []) {
            $sheet->setCellValue('A' . $row, 'Tidak ada data checklist untuk event ini.');
            $sheet->mergeCells('A' . $row . ':H' . $row);
            $sheet->getStyle('A' . $row)->applyFromArray(['font' => ['italic' => true, 'color' => ['argb' => 'FF888888']]]);

            return $row + 1;
        }

        $headerRow = $row;
        $sheet->setCellValue('A' . $headerRow, 'PEEPO');
        $sheet->setCellValue('B' . $headerRow, 'No');
        $sheet->setCellValue('C' . $headerRow, 'Pertanyaan');
        $sheet->setCellValue('D' . $headerRow, 'Level');
        $sheet->setCellValue('E' . $headerRow, 'HASIL');
        $sheet->mergeCells('E' . $headerRow . ':F' . $headerRow);
        $sheet->setCellValue('G' . $headerRow, 'Risk');
        $sheet->setCellValue('H' . $headerRow, 'Keterangan/Gap');
        $sheet->getStyle('A' . $headerRow . ':H' . $headerRow)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE7E6E6']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $row++;

        $groupStartRow = $row;
        $groupLabel = null;
        foreach (array_values($checklistRows) as $i => $item) {
            if ($groupLabel !== null && $item['peepo_label'] !== $groupLabel) {
                $this->closeChecklistGroup($sheet, $groupLabel, $groupStartRow, $row - 1);
                $groupStartRow = $row;
            }
            $groupLabel = $item['peepo_label'];

            $sheet->setCellValue('B' . $row, $item['no']);
            $sheet->setCellValue('C' . $row, $item['pertanyaan']);
            $sheet->setCellValue('D' . $row, $item['level'] ?? '-');
            if (($item['level'] ?? null) !== null && isset(self::LEVEL_FILL[$item['level']])) {
                $sheet->getStyle('D' . $row)->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => self::LEVEL_FILL[$item['level']]]],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
            }
            $sheet->setCellValue('E' . $row, $item['hasil_1'] ?? '');
            $sheet->setCellValue('F' . $row, $item['hasil_2'] ?? '');
            $sheet->setCellValue('G' . $row, $item['risk'] ?: '-');
            $sheet->setCellValue('H' . $row, $item['keterangan_gap'] ?: '');
            $sheet->getStyle('B' . $row . ':H' . $row)->applyFromArray([
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);
            $row++;
        }
        $this->closeChecklistGroup($sheet, $groupLabel, $groupStartRow, $row - 1);

        return $row;
    }

    private function closeChecklistGroup(Worksheet $sheet, ?string $label, int $fromRow, int $toRow): void
    {
        if ($label === null) {
            return;
        }

        $sheet->setCellValue('A' . $fromRow, $label);
        if ($toRow > $fromRow) {
            $sheet->mergeCells('A' . $fromRow . ':A' . $toRow);
        }
        $sheet->getStyle('A' . $fromRow)->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
    }

    private function writeFindingsSection(Worksheet $sheet, array $findings, int $startRow): void
    {
        $lastCol = chr(ord('A') + count(self::FINDING_HEADERS) - 1);

        $row = $startRow;
        $sheet->setCellValue('A' . $row, '2. DAFTAR FINDING');
        $sheet->mergeCells('A' . $row . ':' . $lastCol . $row);
        $sheet->getStyle('A' . $row)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF2F2F2']],
        ]);
        $row++;

        if ($findings === []) {
            $sheet->setCellValue('A' . $row, 'Tidak ada finding tercatat untuk event ini.');
            $sheet->mergeCells('A' . $row . ':' . $lastCol . $row);
            $sheet->getStyle('A' . $row)->applyFromArray(['font' => ['italic' => true, 'color' => ['argb' => 'FF888888']]]);

            return;
        }

        $sheet->fromArray(self::FINDING_HEADERS, null, 'A' . $row);
        $sheet->getStyle('A' . $row . ':' . $lastCol . $row)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFE7E6E6']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $row++;

        foreach ($findings as $finding) {
            $sheet->fromArray([
                $finding['finding_code'],
                $finding['site'],
                $finding['theme'],
                $finding['description'],
                $finding['critical_flag'] ? 'CRITICAL' : '-',
                $finding['peepo'] ?: '-',
                $finding['risk'],
                $finding['criteria'] ?: '-',
                $finding['criteria_detail'] ?: '-',
                $finding['analysis'] ?: '-',
                $finding['control'] ?: '-',
                $finding['owner'] ?: '-',
                $finding['due_date'] ?: '-',
                $finding['status'],
                $finding['finding_code'],
            ], null, 'A' . $row);
            $sheet->getStyle('A' . $row . ':' . $lastCol . $row)->applyFromArray([
                'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_TOP],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);
            $row++;
        }
    }

    private function applyColumnWidths(Worksheet $sheet): void
    {
        $widths = ['A' => 16, 'B' => 6, 'C' => 42, 'D' => 10, 'E' => 9, 'F' => 9, 'G' => 10, 'H' => 28,
            'I' => 2, 'J' => 10, 'K' => 40];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }
        foreach (['L', 'M', 'N', 'O'] as $col) {
            $sheet->getColumnDimension($col)->setWidth(18);
        }
    }

    /**
     * @return array<string, mixed> bentuk yang diterima buildSpreadsheet().
     */
    public function extractFromEvent(OaseEvent $event): array
    {
        $checklistItemsById = $event->checklist
            ? $event->checklist->items->keyBy('id')
            : collect();

        $checklistRows = $event->checklistAnswers
            ->map(function ($answer) use ($checklistItemsById) {
                $item = $checklistItemsById->get($answer->master_checklist_item_id);

                return [
                    'peepo_label' => $item?->peepoEnum()->label() ?? '-',
                    'sort_order' => $item?->sort_order ?? 0,
                    'no' => 0,
                    'pertanyaan' => $item?->pertanyaan ?? '-',
                    'level' => $answer->level,
                    'hasil_1' => $answer->hasil_1,
                    'hasil_2' => $answer->hasil_2,
                    'risk' => $answer->risk,
                    'keterangan_gap' => $answer->keterangan_gap,
                ];
            })
            ->sortBy([['peepo_label', 'asc'], ['sort_order', 'asc']])
            ->values()
            ->groupBy('peepo_label')
            ->flatMap(function ($rows) {
                return $rows->values()->map(function ($row, $i) {
                    $row['no'] = $i + 1;

                    return $row;
                });
            })
            ->values()
            ->all();

        $findings = $event->findings->map(fn ($f) => [
            'finding_code' => $f->finding_code,
            'site' => $f->site,
            'theme' => $f->theme,
            'description' => $f->description,
            'critical_flag' => (bool) $f->critical_flag,
            'peepo' => $f->peepo,
            'risk' => $f->risk,
            'criteria' => $f->criteria,
            'criteria_detail' => $f->criteria_detail,
            'analysis' => $f->analysis,
            'control' => $f->control,
            'owner' => $f->owner,
            'due_date' => optional($f->due_date)->format('d M Y'),
            'status' => $f->statusEnum()->label(),
        ])->values()->all();

        return [
            'event_code' => $event->event_code,
            'theme' => $event->theme,
            'company' => $event->company,
            'site' => $event->site,
            'assessor_name' => $event->assessor_name,
            'actual_date' => optional($event->actual_date)->format('d/m/Y'),
            'references' => collect($event->references ?? [])->filter()->values()->all(),
            'checklist_name' => $event->checklist?->name,
            'checklist_rows' => $checklistRows,
            'findings' => $findings,
        ];
    }
}
