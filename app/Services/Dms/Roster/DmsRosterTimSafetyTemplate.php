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
 * Sama dengan template Master Roster (kolom identitas, baris 4 tanggal asli,
 * kode D1–N7/OFF/…), ditambah kolom "Isi" dan per orang 1 + 2×slot baris:
 *   Shift           kode roster per tanggal (dibaca seperti template biasa)
 *   Lokasi n        lokasi ke-n yang dikunjungi hari itu
 *   Yang dicek n    apa yang harus diperiksa di lokasi ke-n
 * (n = 1 … slot; satu hari bisa beberapa lokasi, masing-masing dropdown biasa.)
 * Kolom identitas digabung (merge) setinggi blok, jadi SID hanya ada di baris
 * Shift. Dropdown Lokasi / Yang dicek membaca sheet "Master" (boleh ditambah
 * user, dan sel tetap boleh diketik bebas). Pembacaan balik: DmsRosterPenugasan.
 */
final class DmsRosterTimSafetyTemplate
{
    public const JUDUL_ISI = 'Isi';

    public const BARIS_SHIFT = 'Shift';

    public const BARIS_LOKASI = 'Lokasi';

    public const BARIS_CEK = 'Yang dicek';

    /** Batas baris sheet Master yang dibaca dropdown. */
    private const MAKS_MASTER = 500;

    /** Slot lokasi per hari bila config dms_roster.tim_safety.slot_lokasi kosong. */
    public const SLOT_BAWAAN = 3;

    /** Batas atas slot (kolom urutan di DB = tinyint, dan blok tetap terbaca). */
    public const SLOT_MAKS = 10;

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
     * @param  int  $slot  jumlah pasangan Lokasi / Yang dicek per hari
     */
    public function buat(CarbonImmutable $dari, CarbonImmutable $sampai, array $karyawan, array $lokasi, array $cek, int $slot = self::SLOT_BAWAAN): Spreadsheet
    {
        $slot = max(1, min(self::SLOT_MAKS, $slot));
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
        $kolHariN = $kolHari1 + $jumlahHari - 1;
        $hari1 = $this->k($kolHari1);
        $hariN = $this->k($kolHariN);

        $this->kepala($sh, $awal, $akhir, $kolHari1);
        $this->judulKolom($sh, $awal, $jumlahHari, $kolIsi, $kolHari1);

        $blok = count($karyawan) + self::BLOK_CADANGAN;
        $tinggi = 1 + 2 * $slot;
        $barisAkhir = 6 + $blok * $tinggi;
        foreach (range(0, $blok - 1) as $i) {
            $this->blokOrang($sh, 7 + $i * $tinggi, $i, $karyawan[$i] ?? null, $slot, $kolIsi, $hari1, $hariN);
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

        // Warna kode shift (berlaku di seluruh area hari; teks lokasi/cek tidak sama dengan kode).
        $kondisi = [];
        foreach (DmsRosterMasterService::KODE as $kode => [, $warna]) {
            $c = new Conditional();
            $c->setConditionType(Conditional::CONDITION_CELLIS)->setOperatorType(Conditional::OPERATOR_EQUAL)->addCondition('"'.$kode.'"');
            $c->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getEndColor()->setRGB($warna);
            $kondisi[] = $c;
        }
        $sh->getStyle($hari1.'7:'.$hariN.$barisAkhir)->setConditionalStyles($kondisi);

        foreach (['A' => 5, 'B' => 10, 'C' => 24, 'D' => 16, 'E' => 22, 'F' => 8, 'G' => 9, 'H' => 9, 'I' => 9, 'J' => 10] as $kol => $lebar) {
            $sh->getColumnDimension($kol)->setWidth($lebar);
        }
        $sh->freezePane($hari1.'7');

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
            .' · per orang: Shift, lalu pasangan Lokasi n + Yang dicek n (satu hari bisa beberapa lokasi)');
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
     * Satu orang = 1 + 2×$slot baris mulai $r. $k null = blok kosong cadangan.
     *
     * @param  array{sid:string,nama:string,perusahaan:string,jabatan:string,site:string}|null  $k
     */
    private function blokOrang(Worksheet $sh, int $r, int $i, ?array $k, int $slot, int $kolIsi, string $hari1, string $hariN): void
    {
        $akhir = $r + 2 * $slot;
        if ($k !== null) {
            $sh->setCellValue('A'.$r, $i + 1);
            $sh->setCellValueExplicit('B'.$r, $k['sid'], DataType::TYPE_STRING);
            $sh->fromArray([$k['nama'], $k['perusahaan'], $k['jabatan'], $k['site']], null, 'C'.$r);
        }
        $sh->setCellValue('I'.$r, '=IF(OR(G'.$r.'="",H'.$r.'=""),"",ROUND(MOD(H'.$r.'-G'.$r.',1)*24,2))');
        foreach (range(1, count(self::IDENTITAS)) as $c) {
            $sh->mergeCells($this->k($c).$r.':'.$this->k($c).$akhir);
        }

        $isi = $this->k($kolIsi);
        $sh->setCellValue($isi.$r, self::BARIS_SHIFT);
        $sh->getStyle($isi.$r.':'.$isi.$akhir)->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => self::NAVY]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EEF2FF']],
        ]);

        // Baris Shift: kode tebal di tengah + dropdown kode (wajib dari daftar).
        $shift = $hari1.$r.':'.$hariN.$r;
        $sh->getStyle($shift)->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $v = new DataValidation();
        $v->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)
            ->setShowErrorMessage(true)->setErrorTitle('Kode tidak dikenal')
            ->setError('Pakai salah satu kode: '.implode(', ', array_keys(DmsRosterMasterService::KODE)))
            ->setFormula1('"'.implode(',', array_keys(DmsRosterMasterService::KODE)).'"');
        $sh->setDataValidation($shift, $v);

        // Pasangan Lokasi n / Yang dicek n: dropdown dari sheet Master, tetap boleh diketik bebas.
        for ($n = 1; $n <= $slot; $n++) {
            foreach ([[self::BARIS_LOKASI, 'A', 'FFFFFF'], [self::BARIS_CEK, 'B', 'F8FAFC']] as $j => [$nama, $kolMaster, $latar]) {
                $baris = $r + 2 * ($n - 1) + 1 + $j;
                $sh->setCellValue($isi.$baris, $nama.' '.$n);
                $area = $hari1.$baris.':'.$hariN.$baris;
                $sh->getStyle($area)->applyFromArray([
                    'font' => ['size' => 8, 'color' => ['rgb' => $j === 0 ? '0F172A' : '475569'], 'bold' => $j === 0],
                    'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_TOP],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $latar]],
                ]);
                $d = new DataValidation();
                $d->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)
                    ->setErrorStyle(DataValidation::STYLE_INFORMATION)->setShowErrorMessage(true)
                    ->setErrorTitle($nama.' di luar daftar')
                    ->setError('Isian ini tidak ada di sheet Master. Klik OK untuk tetap memakainya.')
                    ->setFormula1('Master!$'.$kolMaster.'$2:$'.$kolMaster.'$'.self::MAKS_MASTER);
                $sh->setDataValidation($area, $d);
                $sh->getRowDimension($baris)->setRowHeight(24);
            }
        }
        // Garis tebal pemisah antar orang.
        $sh->getStyle('A'.$akhir.':'.$hariN.$akhir)->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB('94A3B8');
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
        $m->setCellValue('D3', 'Dropdown di sheet Roster membaca baris 2–'.self::MAKS_MASTER.'. Isian di luar daftar tetap boleh diketik.');
        $m->setCellValue('D4', 'Jangan pakai koma atau titik koma di dalam satu nama: keduanya dibaca sebagai pemisah antar-item.');
        $m->setCellValue('D5', 'Satu hari banyak lokasi: pakai baris Lokasi 1, Lokasi 2, Lokasi 3 … di sheet Roster (masing-masing dengan Yang dicek-nya).');
        $m->getStyle('A1:B1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::NAVY]],
        ]);
        $m->getStyle('D1')->getFont()->setBold(true);
        $m->getStyle('D2:D5')->getFont()->setItalic(true)->getColor()->setRGB('595959');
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
            ['1. Setiap orang punya satu baris "Shift" lalu beberapa pasangan baris "Lokasi n" + "Yang dicek n". Baris Shift diisi kode roster (D1–D13, N1–N7, OFF, CT, S, I, KG) seperti template roster biasa.'],
            ['2. SATU HARI BISA BANYAK LOKASI: di kolom tanggal yang sama, isi Lokasi 1 untuk lokasi pertama, Lokasi 2 untuk lokasi kedua, dan seterusnya.'],
            ['   Di bawah tiap lokasi, "Yang dicek n" = apa yang harus diperiksa di lokasi itu. Contoh tanggal 05: Lokasi 1 = Pit / front loading, Yang dicek 1 = Pemeriksaan APD;'],
            ['   Lokasi 2 = Workshop, Yang dicek 2 = Housekeeping. Slot yang tidak dipakai biarkan kosong.'],
            ['   Pilih dari dropdown (daftar di sheet Master) atau ketik sendiri. Bila satu lokasi perlu beberapa hal dicek, tulis dalam satu sel dipisah titik koma,'],
            ['   mis. "Pemeriksaan APD; Housekeeping" (maks '.DmsRosterPenugasan::MAKS_JUMLAH_ITEM.' item per sel, '.DmsRosterPenugasan::MAKS_ITEM.' karakter per item). "Yang dicek n" tanpa "Lokasi n" (n ≥ 2) ditolak.'],
            ['3. Lokasi / Yang dicek hanya boleh diisi pada hari kerja (D1–D13, N1–N7, KG). Isian pada hari OFF/CT/S/I atau shift kosong ditolak saat upload.'],
            ['4. Jangan ubah judul kolom, label kolom "Isi", dan jangan pisahkan sel identitas yang digabung. Menambah orang: pakai blok kosong di bawah, isi SID di baris Shift.'],
            ['5. Jam Kerja Awal / Akhir boleh kosong = ikut jam bawaan kode. Total Jam Kerja otomatis.'],
            ['6. Upload lewat kartu "Upload roster" seperti biasa. Roster masuk approval; penugasan ikut tersimpan bersama roster itu.'],
            ['7. File dengan satu kesalahan saja ditolak utuh beserta daftar kesalahannya.'],
        ]);
        $p->getStyle('A1')->getFont()->setBold(true)->setSize(12);
    }

    private function k(int $kolom1): string
    {
        return Coordinate::stringFromColumnIndex($kolom1);
    }
}
