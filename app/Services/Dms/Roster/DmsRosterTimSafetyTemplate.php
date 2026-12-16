<?php

declare(strict_types=1);

namespace App\Services\Dms\Roster;

use Carbon\CarbonImmutable;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Template Excel "Roster & Penugasan Tim Safety" — dua sheet utama:
 *
 *   Roster     sama persis dengan template Master Roster biasa (satu baris per
 *              orang, kode shift per tanggal), sudah terisi personil Safety.
 *   Penugasan  satu baris per kunjungan: No* | SID | Nama* | Tanggal | Shift* |
 *              Lokasi | Yang dicek (* = rumus dari sheet Roster). Sehari
 *              beberapa lokasi = beberapa baris dengan SID & tanggal sama.
 *
 * Plus sheet Master (daftar dropdown Lokasi / Yang dicek, boleh ditambah user)
 * dan Petunjuk bawaan template roster. Pembacaan balik: DmsRosterPenugasan.
 */
final class DmsRosterTimSafetyTemplate
{
    public const SHEET_PENUGASAN = 'Penugasan';

    /** Judul kolom sheet Penugasan (dibaca balik lewat teks judul ini). */
    public const KOLOM = ['No', 'SID', 'Nama Karyawan', 'Tanggal', 'Shift', 'Lokasi', 'Yang dicek'];

    /** Baris judul kolom sheet Penugasan; data mulai baris sesudahnya. */
    public const BARIS_JUDUL = 4;

    /** Baris berumus (No, Nama & Shift otomatis) yang disiapkan. */
    private const BARIS_SIAP = 2000;

    /** Batas baris sheet Master / Roster yang dibaca dropdown & rumus. */
    private const MAKS_MASTER = 500;

    private const MAKS_ROSTER = 2000;

    /** Kolom hari pertama di sheet Roster template biasa (No…Total Jam Kerja = A–I). */
    private const KOLOM_HARI_ROSTER = 10;

    private const NAVY = '1F3864';

    public function __construct(private readonly DmsRosterMasterService $roster) {}

    /**
     * @param  list<array{sid:string,nama:string,perusahaan:string,jabatan:string,site:string}>  $karyawan
     * @param  list<string>  $lokasi  isi awal sheet Master kolom Lokasi
     * @param  list<string>  $cek  isi awal sheet Master kolom Yang dicek
     */
    public function buat(CarbonImmutable $dari, CarbonImmutable $sampai, array $karyawan, array $lokasi, array $cek): Spreadsheet
    {
        $buku = $this->roster->template($dari, $sampai, $karyawan);
        $buku->getSheetByName('Roster')?->setCellValue('A1', 'ROSTER KERJA TIM SAFETY OPERATIONS');

        $awal = $dari->startOfMonth();
        $akhir = $sampai->endOfMonth()->startOfDay();
        $this->sheetPenugasan($buku, $awal, $akhir);
        $this->sheetMaster($buku, $lokasi, $cek);
        $buku->setActiveSheetIndex(0);

        return $buku;
    }

    private function sheetPenugasan(Spreadsheet $buku, CarbonImmutable $awal, CarbonImmutable $akhir): void
    {
        $sh = new Worksheet($buku, self::SHEET_PENUGASAN);
        $buku->addSheet($sh, 1);

        $j = self::BARIS_JUDUL;
        $d1 = $j + 1;
        $dN = $j + self::BARIS_SIAP;
        $sh->setCellValue('A1', 'PENUGASAN TIM SAFETY — lokasi & yang dicek per hari');
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB(self::NAVY);
        $sh->setCellValue('A2', 'Satu baris = satu lokasi. Sehari ke beberapa lokasi? Tambah baris dengan SID & tanggal yang sama. '
            .'Nama & Shift terisi otomatis dari sheet Roster.');
        $sh->setCellValue('A3', 'Periode '.$awal->format('d/m/Y').' s/d '.$akhir->format('d/m/Y')
            .'. Hanya hari kerja (D1–D13, N1–N7, KG); baris merah = shift hari itu bukan hari kerja.');
        $sh->getStyle('A2:A3')->getFont()->setItalic(true)->getColor()->setRGB('595959');

        $sh->fromArray(self::KOLOM, null, 'A'.$j);
        $sh->getStyle('A'.$j.':G'.$j)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::NAVY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sh->getComment('C'.$j)->getText()->createText('Otomatis dari sheet Roster (jangan diisi).');
        $sh->getComment('E'.$j)->getText()->createText('Otomatis: kode shift orang ini pada tanggal itu di sheet Roster.');

        // Rumus Nama & Shift: cari SID di Roster kolom B; kolom hari = tanggal − tanggal pertama (Roster baris 4).
        $hari1 = Coordinate::stringFromColumnIndex(self::KOLOM_HARI_ROSTER);
        $hariN = Coordinate::stringFromColumnIndex(self::KOLOM_HARI_ROSTER + (int) $awal->diffInDays($akhir));
        $sidRoster = 'Roster!$B$7:$B$'.self::MAKS_ROSTER;
        $gridRoster = 'Roster!$'.$hari1.'$7:$'.$hariN.'$'.self::MAKS_ROSTER;
        for ($r = $d1; $r <= $dN; $r++) {
            $sh->setCellValue('A'.$r, '=IF(B'.$r.'="","",ROW()-'.$j.')');
            $sh->setCellValue('C'.$r, '=IF(B'.$r.'="","",IFERROR(INDEX(Roster!$C$7:$C$'.self::MAKS_ROSTER.',MATCH(B'.$r.','.$sidRoster.',0)),"SID tidak ada di Roster"))');
            $sh->setCellValue('E'.$r, '=IF(OR(B'.$r.'="",D'.$r.'=""),"",IFERROR(INDEX('.$gridRoster.',MATCH(B'.$r.','.$sidRoster.',0),D'.$r.'-Roster!$'.$hari1.'$4+1)&"","?"))');
        }

        $area = static fn (string $kol): string => $kol.$d1.':'.$kol.$dN;
        $sh->getStyle($area('B'))->getNumberFormat()->setFormatCode('@');
        $sh->getStyle($area('D'))->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $sh->getStyle('A'.$d1.':E'.$dN)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sh->getStyle($area('C'))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sh->getStyle($area('C'))->getFont()->getColor()->setRGB('475569');
        $sh->getStyle($area('E'))->getFont()->setBold(true);
        foreach (['B', 'D', 'F', 'G'] as $kol) {
            $sh->getStyle($area($kol))->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFF2CC');
        }
        $sh->getStyle('A'.$j.':G'.$dN)->getBorders()->applyFromArray(['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D9D9D9']]]);

        // Baris merah: tanggal diisi tetapi shift hari itu kosong / bukan hari kerja / SID-tanggal tak ketemu.
        $libur = implode(',', array_map(static fn (string $k): string => '$E'.$d1.'="'.$k.'"', $this->kodeLibur()));
        $merah = new Conditional();
        $merah->setConditionType(Conditional::CONDITION_EXPRESSION)
            ->addCondition('AND($B'.$d1.'<>"",$D'.$d1.'<>"",OR($E'.$d1.'="",$E'.$d1.'="?",'.$libur.'))');
        $merah->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getEndColor()->setRGB('FFC7CE');
        $merah->getStyle()->getFont()->getColor()->setRGB('9C0006');
        $sh->getStyle('A'.$d1.':G'.$dN)->setConditionalStyles([$merah]);

        $this->validasi($sh, $area('B'), 'SID', $sidRoster, false, 'Pilih SID yang ada di sheet Roster.');
        $tgl = new DataValidation();
        $tgl->setType(DataValidation::TYPE_DATE)->setOperator(DataValidation::OPERATOR_BETWEEN)->setAllowBlank(true)
            ->setShowErrorMessage(true)->setErrorTitle('Tanggal di luar periode')
            ->setError('Isi tanggal antara '.$awal->format('d/m/Y').' dan '.$akhir->format('d/m/Y').' (format DD/MM/YYYY).')
            ->setFormula1((string) ExcelDate::PHPToExcel($awal->toDateTime()))
            ->setFormula2((string) ExcelDate::PHPToExcel($akhir->toDateTime()));
        $sh->setDataValidation($area('D'), $tgl);
        $this->validasi($sh, $area('F'), 'Lokasi', 'Master!$A$2:$A$'.self::MAKS_MASTER, true,
            'Lokasi ini tidak ada di sheet Master. Klik OK untuk tetap memakainya.');
        $this->validasi($sh, $area('G'), 'Yang dicek', 'Master!$B$2:$B$'.self::MAKS_MASTER, true,
            'Tidak ada di sheet Master. Beberapa hal boleh dipisah titik koma. Klik OK untuk tetap memakainya.');

        foreach (['A' => 6, 'B' => 11, 'C' => 30, 'D' => 12, 'E' => 8, 'F' => 30, 'G' => 42] as $kol => $lebar) {
            $sh->getColumnDimension($kol)->setWidth($lebar);
        }
        $sh->freezePane('C'.$d1);
        $sh->setAutoFilter('A'.$j.':G'.$dN);
    }

    private function validasi(Worksheet $sh, string $area, string $nama, string $sumber, bool $bebas, string $pesan): void
    {
        $v = new DataValidation();
        $v->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)
            ->setShowErrorMessage(true)->setErrorTitle($nama.' di luar daftar')->setError($pesan)
            ->setFormula1($sumber);
        if ($bebas) {
            $v->setErrorStyle(DataValidation::STYLE_INFORMATION);
        }
        $sh->setDataValidation($area, $v);
    }

    /**
     * @param  list<string>  $lokasi
     * @param  list<string>  $cek
     */
    private function sheetMaster(Spreadsheet $buku, array $lokasi, array $cek): void
    {
        $m = new Worksheet($buku, 'Master');
        $buku->addSheet($m, 2);
        $m->fromArray(['Lokasi', 'Yang dicek', '', 'Catatan'], null, 'A1');
        foreach (array_values($lokasi) as $i => $l) {
            $m->setCellValue('A'.($i + 2), $l);
        }
        foreach (array_values($cek) as $i => $c) {
            $m->setCellValue('B'.($i + 2), $c);
        }
        $m->setCellValue('D2', 'Tambah / ubah daftar di kolom A (Lokasi) dan B (Yang dicek), mulai baris 2 tanpa baris kosong di tengah.');
        $m->setCellValue('D3', 'Dropdown di sheet Penugasan membaca baris 2–'.self::MAKS_MASTER.'. Isian di luar daftar tetap boleh diketik.');
        $m->getStyle('A1:B1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::NAVY]],
        ]);
        $m->getStyle('D1')->getFont()->setBold(true);
        $m->getStyle('D2:D3')->getFont()->setItalic(true)->getColor()->setRGB('595959');
        $m->getColumnDimension('A')->setWidth(28);
        $m->getColumnDimension('B')->setWidth(38);
        $m->getColumnDimension('C')->setWidth(3);
        $m->freezePane('A2');
    }

    /** Kode roster yang bukan hari kerja (tanpa jam & bukan KG). @return list<string> */
    private function kodeLibur(): array
    {
        $hasil = [];
        foreach (DmsRosterMasterService::KODE as $kode => [, , $masuk]) {
            if ($masuk === null && $kode !== DmsRosterMasterService::KODE_KEGIATAN) {
                $hasil[] = (string) $kode;
            }
        }

        return $hasil;
    }
}
