<?php

declare(strict_types=1);

namespace App\Services\Dms\Roster;

use Carbon\CarbonImmutable;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Template Excel "Roster & Penugasan Tim Safety".
 *
 * Sheet 1 "Roster": seperti template Master Roster (kolom identitas, baris 4
 * tanggal asli, kode D1–N7/OFF/…), ditambah kolom "Isi" dan TIGA baris per orang:
 *   Shift       kode roster per tanggal (dibaca seperti template biasa)
 *   Lokasi      lokasi (utama) yang ditugaskan hari itu
 *   Yang dicek  apa yang harus diperiksa di lokasi itu
 * Kolom identitas digabung tiga baris, jadi SID hanya ada di baris Shift.
 *
 * Sheet 2 "Lokasi Tambahan": bila sehari lebih dari satu lokasi, lokasi ke-2,
 * ke-3, … ditulis di sini, satu baris per lokasi (SID | Tanggal | Lokasi |
 * Yang dicek; Nama & Shift = rumus dari sheet Roster). Sel Lokasi di sheet
 * Roster berwarna biru bila orang itu punya lokasi tambahan pada tanggal itu.
 *
 * Sheet "Master" = daftar dropdown Lokasi / Yang dicek (boleh ditambah user).
 * Pembacaan balik: DmsRosterPenugasan.
 */
final class DmsRosterTimSafetyTemplate
{
    public const JUDUL_ISI = 'Isi';

    public const BARIS_SHIFT = 'Shift';

    public const BARIS_LOKASI = 'Lokasi';

    public const BARIS_CEK = 'Yang dicek';

    public const SHEET_TAMBAHAN = 'Lokasi Tambahan';

    /** Judul kolom sheet Lokasi Tambahan (dibaca balik lewat teks judul ini). */
    public const KOLOM_TAMBAHAN = ['No', 'SID', 'Nama Karyawan', 'Tanggal', 'Shift', 'Lokasi', 'Yang dicek'];

    /** Baris judul kolom sheet Lokasi Tambahan; data mulai baris sesudahnya. */
    public const BARIS_JUDUL_TAMBAHAN = 4;

    /** Baris berumus (No, Nama & Shift otomatis) yang disiapkan di sheet Lokasi Tambahan. */
    private const BARIS_TAMBAHAN = 2000;

    /** Batas baris sheet Master yang dibaca dropdown. */
    private const MAKS_MASTER = 500;

    /** Blok orang kosong di bawah daftar, untuk menambah personil manual. */
    private const BLOK_CADANGAN = 5;

    private const IDENTITAS = ['No', 'SID', 'Nama Karyawan', 'Perusahaan', 'Jabatan', 'Site', 'Jam Kerja Awal', 'Jam Kerja Akhir', 'Total Jam Kerja'];

    private const HARI = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    private const BULAN = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    private const NAVY = '1F3864';

    private const MERAH = 'C00000';

    /**
     * @param  list<array{sid:string,nama:string,perusahaan:string,jabatan:string,site:string}>  $karyawan
     * @param  list<string>  $lokasi  isi awal sheet Master kolom Lokasi
     * @param  list<string>  $cek  isi awal sheet Master kolom Yang dicek
     */
    public function buat(CarbonImmutable $dari, CarbonImmutable $sampai, array $karyawan, array $lokasi, array $cek): Spreadsheet
    {
        $awal = $dari->startOfMonth();
        $akhir = $sampai->endOfMonth()->startOfDay();
        if ($akhir->lt($awal)) {
            throw new \InvalidArgumentException('Bulan akhir harus sama dengan atau sesudah bulan awal.');
        }
        if ($awal->diffInMonths($akhir) >= DmsRosterMasterService::MAKS_BULAN) {
            throw new \InvalidArgumentException('Rentang template maksimal '.DmsRosterMasterService::MAKS_BULAN.' bulan.');
        }
        $jumlahHari = (int) $awal->diffInDays($akhir) + 1;

        $buku = new Spreadsheet();
        $buku->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);
        $sh = $buku->getActiveSheet()->setTitle('Roster');

        $kolIsi = count(self::IDENTITAS) + 1;            // 1-based: J
        $kolHari1 = $kolIsi + 1;                         // K
        $hari1 = $this->k($kolHari1);
        $hariN = $this->k($kolHari1 + $jumlahHari - 1);

        $this->kepala($sh, $awal, $akhir, $kolHari1);
        $this->judulKolom($sh, $awal, $jumlahHari, $kolIsi, $kolHari1);

        $blok = count($karyawan) + self::BLOK_CADANGAN;
        $barisAkhir = 6 + $blok * 3;
        foreach (range(0, $blok - 1) as $i) {
            $this->blokOrang($sh, 7 + $i * 3, $i, $karyawan[$i] ?? null, $kolIsi, $hari1, $hariN);
        }

        // Area identitas & kolom Isi.
        $abu = ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'BFBFBF']];
        $sh->getStyle('A7:I'.$barisAkhir)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFF2CC');
        $sh->getStyle('A7:I'.$barisAkhir)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $sh->getStyle('A7:B'.$barisAkhir)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sh->getStyle('B7:B'.$barisAkhir)->getNumberFormat()->setFormatCode('@');
        $sh->getStyle('G7:H'.$barisAkhir)->getNumberFormat()->setFormatCode('hh:mm');
        $sh->getStyle('G7:I'.$barisAkhir)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sh->getStyle('I7:I'.$barisAkhir)->getNumberFormat()->setFormatCode('0.##');
        $sh->getStyle('A4:'.$hariN.$barisAkhir)->getBorders()->applyFromArray(['allBorders' => $abu]);

        foreach (['A' => 5, 'B' => 10, 'C' => 24, 'D' => 16, 'E' => 22, 'F' => 8, 'G' => 9, 'H' => 9, 'I' => 9, 'J' => 10] as $kol => $lebar) {
            $sh->getColumnDimension($kol)->setWidth($lebar);
        }
        $sh->freezePane($hari1.'7');

        $this->sheetTambahan($buku, $awal, $akhir, $hari1, $hariN, $barisAkhir);
        $this->sorotLokasiTambahan($sh, $blok, $hari1, $hariN);
        $this->sheetMaster($buku, $lokasi, $cek);
        $this->sheetPetunjuk($buku);
        $buku->setActiveSheetIndex(0);

        return $buku;
    }

    private function kepala(Worksheet $sh, CarbonImmutable $awal, CarbonImmutable $akhir, int $kolHari1): void
    {
        $sh->setCellValue('A1', 'ROSTER & PENUGASAN TIM SAFETY OPERATIONS');
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB(self::NAVY);
        $sh->setCellValue('A2', 'Periode: '.$awal->format('d/m/Y').' s/d '.$akhir->format('d/m/Y')
            .' · per orang: Shift, Lokasi, Yang dicek. Lokasi ke-2 dst. di sheet "'.self::SHEET_TAMBAHAN.'" (sel Lokasi jadi biru).');
        $sh->mergeCells('A1:J1');
        $sh->mergeCells('A2:J2');
        $sh->getStyle('A2')->getFont()->setItalic(true)->getColor()->setRGB('595959');

        // Legenda kode di baris 2–3, mulai kolom hari pertama.
        $sh->setCellValue('J3', 'Jam:');
        $sh->getStyle('J3')->getFont()->setBold(true);
        $c = $kolHari1;
        foreach (DmsRosterMasterService::legenda() as [$kode, $ket, $warna, $masuk, $keluar]) {
            $sel = $this->k($c).'2';
            $sh->setCellValue($sel, $kode);
            $sh->getStyle($sel)->getFont()->setBold(true);
            $sh->getStyle($sel)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sh->getStyle($sel)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($warna);
            $sh->getComment($sel)->getText()->createText($kode.' = '.$ket.($masuk ? ' ('.$masuk.'–'.$keluar.')' : ''));
            $sh->setCellValue($this->k($c).'3', $masuk ? $masuk.'–'.$keluar : '-');
            $sh->getStyle($this->k($c).'3')->getFont()->setSize(8)->getColor()->setRGB('595959');
            $c++;
        }
    }

    private function judulKolom(Worksheet $sh, CarbonImmutable $awal, int $jumlahHari, int $kolIsi, int $kolHari1): void
    {
        foreach ([...self::IDENTITAS, self::JUDUL_ISI] as $i => $nama) {
            $kol = $this->k($i + 1);
            $sh->setCellValue($kol.'4', $nama);
            $sh->mergeCells($kol.'4:'.$kol.'6');
        }
        $sh->getStyle('A4:'.$this->k($kolIsi).'6')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::NAVY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);

        // Baris 4 tanggal Excel asli (format "dd"), baris 5–6 nama hari & bulan lewat rumus.
        $hariRumus = '"'.implode('","', self::HARI).'"';
        $bulanRumus = '"'.implode('","', self::BULAN).'"';
        for ($i = 0; $i < $jumlahHari; $i++) {
            $kol = $this->k($kolHari1 + $i);
            $sh->setCellValue($kol.'4', $i === 0
                ? ExcelDate::PHPToExcel($awal->toDateTime())
                : '='.$this->k($kolHari1 + $i - 1).'4+1');
            $sh->setCellValue($kol.'5', '=CHOOSE(WEEKDAY('.$kol.'4),'.$hariRumus.')');
            $sh->setCellValue($kol.'6', '=CHOOSE(MONTH('.$kol.'4),'.$bulanRumus.')');
            $sh->getColumnDimension($kol)->setWidth(13);
            if ($i > 0 && $awal->addDays($i)->day === 1) {
                $sh->getStyle($kol.'4:'.$kol.'6')->getBorders()->getLeft()
                    ->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB(self::NAVY);
            }
        }
        $hari1 = $this->k($kolHari1);
        $hariN = $this->k($kolHari1 + $jumlahHari - 1);
        $sh->getStyle($hari1.'4:'.$hariN.'4')->getNumberFormat()->setFormatCode('dd');
        $sh->getStyle($hari1.'4:'.$hariN.'4')->getFont()->setBold(true)->getColor()->setRGB(self::MERAH);
        $sh->getStyle($hari1.'5:'.$hariN.'6')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => self::NAVY]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9E1F2']],
        ]);
        $sh->getStyle($hari1.'4:'.$hariN.'6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $minggu = new Conditional();
        $minggu->setConditionType(Conditional::CONDITION_EXPRESSION)->addCondition('WEEKDAY('.$hari1.'$4)=1');
        $minggu->getStyle()->getFont()->getColor()->setRGB('FFFFFF');
        $minggu->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getEndColor()->setRGB(self::MERAH);
        $sh->getStyle($hari1.'4:'.$hariN.'6')->setConditionalStyles([$minggu]);
    }

    /**
     * Satu orang = 3 baris mulai $r. $k null = blok kosong cadangan.
     *
     * @param  array{sid:string,nama:string,perusahaan:string,jabatan:string,site:string}|null  $k
     */
    private function blokOrang(Worksheet $sh, int $r, int $i, ?array $k, int $kolIsi, string $hari1, string $hariN): void
    {
        if ($k !== null) {
            $sh->setCellValue('A'.$r, $i + 1);
            $sh->setCellValueExplicit('B'.$r, $k['sid'], DataType::TYPE_STRING);
            $sh->fromArray([$k['nama'], $k['perusahaan'], $k['jabatan'], $k['site']], null, 'C'.$r);
        }
        $sh->setCellValue('I'.$r, '=IF(OR(G'.$r.'="",H'.$r.'=""),"",ROUND(MOD(H'.$r.'-G'.$r.',1)*24,2))');
        foreach (range(1, count(self::IDENTITAS)) as $c) {
            $sh->mergeCells($this->k($c).$r.':'.$this->k($c).($r + 2));
        }

        $isi = $this->k($kolIsi);
        foreach ([self::BARIS_SHIFT, self::BARIS_LOKASI, self::BARIS_CEK] as $j => $label) {
            $sh->setCellValue($isi.($r + $j), $label);
        }
        $sh->getStyle($isi.$r.':'.$isi.($r + 2))->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => self::NAVY]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EEF2FF']],
        ]);

        // Baris Shift: kode tebal di tengah, warna per kode + dropdown kode (wajib dari daftar).
        $shift = $hari1.$r.':'.$hariN.$r;
        $sh->getStyle($shift)->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $kondisi = [];
        foreach (DmsRosterMasterService::KODE as $kode => [, $warna]) {
            $c = new Conditional();
            $c->setConditionType(Conditional::CONDITION_CELLIS)->setOperatorType(Conditional::OPERATOR_EQUAL)->addCondition('"'.$kode.'"');
            $c->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getEndColor()->setRGB($warna);
            $kondisi[] = $c;
        }
        $sh->getStyle($shift)->setConditionalStyles($kondisi);
        $v = new DataValidation();
        $v->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)
            ->setShowErrorMessage(true)->setErrorTitle('Kode tidak dikenal')
            ->setError('Pakai salah satu kode: '.implode(', ', array_keys(DmsRosterMasterService::KODE)))
            ->setFormula1('"'.implode(',', array_keys(DmsRosterMasterService::KODE)).'"');
        $sh->setDataValidation($shift, $v);

        // Baris Lokasi & Yang dicek: dropdown dari sheet Master, tetap boleh diketik bebas.
        foreach ([1 => ['A', 'Lokasi'], 2 => ['B', 'Yang dicek']] as $j => [$kolMaster, $nama]) {
            $area = $hari1.($r + $j).':'.$hariN.($r + $j);
            $sh->getStyle($area)->applyFromArray([
                'font' => ['size' => 8, 'color' => ['rgb' => '334155'], 'bold' => $j === 1],
                'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_TOP],
            ]);
            $this->validasiDaftar($sh, $area, $nama, 'Master!$'.$kolMaster.'$2:$'.$kolMaster.'$'.self::MAKS_MASTER,
                'Isian ini tidak ada di sheet Master. Klik OK untuk tetap memakainya.');
        }
        $sh->getRowDimension($r + 1)->setRowHeight(24);
        $sh->getRowDimension($r + 2)->setRowHeight(24);
        // Garis tebal pemisah antar orang.
        $sh->getStyle('A'.($r + 2).':'.$hariN.($r + 2))->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB('94A3B8');
    }

    /**
     * Sel Lokasi di sheet Roster jadi biru bila orang itu punya baris di sheet
     * Lokasi Tambahan pada tanggal yang sama (conditional formatting lintas sheet).
     */
    private function sorotLokasiTambahan(Worksheet $sh, int $blok, string $hari1, string $hariN): void
    {
        $d1 = self::BARIS_JUDUL_TAMBAHAN + 1;
        $dN = self::BARIS_JUDUL_TAMBAHAN + self::BARIS_TAMBAHAN;
        $t = "'".self::SHEET_TAMBAHAN."'!";
        for ($i = 0; $i < $blok; $i++) {
            $r = 7 + $i * 3;
            $biru = new Conditional();
            $biru->setConditionType(Conditional::CONDITION_EXPRESSION)
                ->addCondition('AND($B$'.$r.'<>"",COUNTIFS('.$t.'$B$'.$d1.':$B$'.$dN.',$B$'.$r.','.$t.'$D$'.$d1.':$D$'.$dN.','.$hari1.'$4)>0)');
            $biru->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getEndColor()->setRGB('BDD7EE');
            $biru->getStyle()->getFont()->getColor()->setRGB('1F3864');
            $sh->getStyle($hari1.($r + 1).':'.$hariN.($r + 1))->setConditionalStyles([$biru]);
        }
    }

    private function sheetTambahan(Spreadsheet $buku, CarbonImmutable $awal, CarbonImmutable $akhir, string $hari1, string $hariN, int $barisAkhirRoster): void
    {
        $sh = new Worksheet($buku, self::SHEET_TAMBAHAN);
        $buku->addSheet($sh, 1);

        $j = self::BARIS_JUDUL_TAMBAHAN;
        $d1 = $j + 1;
        $dN = $j + self::BARIS_TAMBAHAN;
        $sh->setCellValue('A1', 'LOKASI TAMBAHAN — bila sehari lebih dari satu lokasi');
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB(self::NAVY);
        $sh->setCellValue('A2', 'Lokasi pertama diisi di sheet Roster (baris Lokasi). Lokasi ke-2, ke-3, … tulis di sini: satu baris per lokasi, SID & tanggal sama. '
            .'Nama & Shift otomatis.');
        $sh->setCellValue('A3', 'Periode '.$awal->format('d/m/Y').' s/d '.$akhir->format('d/m/Y')
            .'. Hanya hari kerja (D1–D13, N1–N7, KG); baris merah = shift hari itu bukan hari kerja.');
        $sh->getStyle('A2:A3')->getFont()->setItalic(true)->getColor()->setRGB('595959');

        $sh->fromArray(self::KOLOM_TAMBAHAN, null, 'A'.$j);
        $sh->getStyle('A'.$j.':G'.$j)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::NAVY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sh->getComment('C'.$j)->getText()->createText('Otomatis dari sheet Roster (jangan diisi).');
        $sh->getComment('E'.$j)->getText()->createText('Otomatis: kode shift orang ini pada tanggal itu di sheet Roster.');

        // Rumus Nama & Shift: SID hanya ada di baris Shift tiap blok, jadi MATCH
        // kolom B langsung menunjuk baris Shift; kolom hari = tanggal − Roster baris 4.
        $sidRoster = 'Roster!$B$7:$B$'.$barisAkhirRoster;
        $gridRoster = 'Roster!$'.$hari1.'$7:$'.$hariN.'$'.$barisAkhirRoster;
        for ($r = $d1; $r <= $dN; $r++) {
            $sh->setCellValue('A'.$r, '=IF(B'.$r.'="","",ROW()-'.$j.')');
            $sh->setCellValue('C'.$r, '=IF(B'.$r.'="","",IFERROR(INDEX(Roster!$C$7:$C$'.$barisAkhirRoster.',MATCH(B'.$r.','.$sidRoster.',0)),"SID tidak ada di Roster"))');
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

        // Baris merah: tanggal diisi tetapi shift hari itu kosong / bukan hari kerja / tak ketemu.
        $libur = implode(',', array_map(static fn (string $k): string => '$E'.$d1.'="'.$k.'"', $this->kodeLibur()));
        $merah = new Conditional();
        $merah->setConditionType(Conditional::CONDITION_EXPRESSION)
            ->addCondition('AND($B'.$d1.'<>"",$D'.$d1.'<>"",OR($E'.$d1.'="",$E'.$d1.'="?",'.$libur.'))');
        $merah->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getEndColor()->setRGB('FFC7CE');
        $merah->getStyle()->getFont()->getColor()->setRGB('9C0006');
        $sh->getStyle('A'.$d1.':G'.$dN)->setConditionalStyles([$merah]);

        $sid = new DataValidation();
        $sid->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)
            ->setShowErrorMessage(true)->setErrorTitle('SID di luar daftar')->setError('Pilih SID yang ada di sheet Roster.')
            ->setFormula1($sidRoster);
        $sh->setDataValidation($area('B'), $sid);
        $tgl = new DataValidation();
        $tgl->setType(DataValidation::TYPE_DATE)->setOperator(DataValidation::OPERATOR_BETWEEN)->setAllowBlank(true)
            ->setShowErrorMessage(true)->setErrorTitle('Tanggal di luar periode')
            ->setError('Isi tanggal antara '.$awal->format('d/m/Y').' dan '.$akhir->format('d/m/Y').' (format DD/MM/YYYY).')
            ->setFormula1((string) ExcelDate::PHPToExcel($awal->toDateTime()))
            ->setFormula2((string) ExcelDate::PHPToExcel($akhir->toDateTime()));
        $sh->setDataValidation($area('D'), $tgl);
        $this->validasiDaftar($sh, $area('F'), 'Lokasi', 'Master!$A$2:$A$'.self::MAKS_MASTER,
            'Lokasi ini tidak ada di sheet Master. Klik OK untuk tetap memakainya.');
        $this->validasiDaftar($sh, $area('G'), 'Yang dicek', 'Master!$B$2:$B$'.self::MAKS_MASTER,
            'Tidak ada di sheet Master. Beberapa hal boleh dipisah titik koma. Klik OK untuk tetap memakainya.');

        foreach (['A' => 6, 'B' => 11, 'C' => 30, 'D' => 12, 'E' => 8, 'F' => 30, 'G' => 42] as $kol => $lebar) {
            $sh->getColumnDimension($kol)->setWidth($lebar);
        }
        $sh->freezePane('C'.$d1);
        $sh->setAutoFilter('A'.$j.':G'.$dN);
    }

    /** Dropdown daftar yang tetap menerima ketikan bebas (pesan informasi, bukan larangan). */
    private function validasiDaftar(Worksheet $sh, string $area, string $nama, string $sumber, string $pesan): void
    {
        $v = new DataValidation();
        $v->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)
            ->setErrorStyle(DataValidation::STYLE_INFORMATION)->setShowErrorMessage(true)
            ->setErrorTitle($nama.' di luar daftar')->setError($pesan)
            ->setFormula1($sumber);
        $sh->setDataValidation($area, $v);
    }

    /**
     * @param  list<string>  $lokasi
     * @param  list<string>  $cek
     */
    private function sheetMaster(Spreadsheet $buku, array $lokasi, array $cek): void
    {
        $m = $buku->createSheet()->setTitle('Master');
        $m->fromArray([self::BARIS_LOKASI, self::BARIS_CEK, '', 'Catatan'], null, 'A1');
        foreach (array_values($lokasi) as $i => $l) {
            $m->setCellValue('A'.($i + 2), $l);
        }
        foreach (array_values($cek) as $i => $c) {
            $m->setCellValue('B'.($i + 2), $c);
        }
        $m->setCellValue('D2', 'Tambah / ubah daftar di kolom A (Lokasi) dan B (Yang dicek), mulai baris 2 tanpa baris kosong di tengah.');
        $m->setCellValue('D3', 'Dropdown di sheet Roster & Lokasi Tambahan membaca baris 2–'.self::MAKS_MASTER.'. Isian di luar daftar tetap boleh diketik.');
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

    private function sheetPetunjuk(Spreadsheet $buku): void
    {
        $p = $buku->createSheet()->setTitle('Petunjuk');
        $p->fromArray([
            ['Petunjuk pengisian Roster & Penugasan Tim Safety'],
            ['1. Sheet Roster: setiap orang 3 baris. "Shift" = kode roster (D1–D13, N1–N7, OFF, CT, S, I, KG); "Lokasi" = lokasi yang ditugaskan; "Yang dicek" = apa yang diperiksa di lokasi itu.'],
            ['   Pilih dari dropdown (daftar di sheet Master) atau ketik sendiri. Beberapa hal yang dicek boleh dipisah titik koma, mis. "Pemeriksaan APD; Housekeeping".'],
            ['2. Sehari lebih dari satu lokasi? Lokasi pertama tetap di sheet Roster. Lokasi ke-2, ke-3, … tulis di sheet "'.self::SHEET_TAMBAHAN.'":'],
            ['   satu baris per lokasi — pilih SID, isi Tanggal (DD/MM/YYYY), Lokasi, Yang dicek. Nama & Shift terisi otomatis.'],
            ['   Sel Lokasi di sheet Roster berubah biru bila orang itu punya lokasi tambahan di tanggal tersebut.'],
            ['3. Lokasi / Yang dicek hanya boleh pada hari kerja (D1–D13, N1–N7, KG). Isian pada hari OFF/CT/S/I atau shift kosong ditolak saat upload.'],
            ['4. Jangan ubah judul kolom, label kolom "Isi", nama sheet, dan jangan pisahkan sel identitas yang digabung. Menambah orang: pakai blok kosong di bawah, isi SID di baris Shift.'],
            ['5. Jam Kerja Awal / Akhir boleh kosong = ikut jam bawaan kode. Total Jam Kerja otomatis.'],
            ['6. Upload lewat kartu "Upload roster" seperti biasa. Roster masuk approval; lokasi dari kedua sheet ikut tersimpan bersama roster itu.'],
            ['7. File dengan satu kesalahan saja ditolak utuh beserta daftar kesalahannya.'],
        ]);
        $p->getStyle('A1')->getFont()->setBold(true)->setSize(12);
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

    private function k(int $kolom1): string
    {
        return Coordinate::stringFromColumnIndex($kolom1);
    }
}
