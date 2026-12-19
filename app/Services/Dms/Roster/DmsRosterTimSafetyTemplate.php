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
 * Sehari beberapa lokasi = beberapa item dalam satu sel dipisah koma
 * ("Disposal, BMO 1"); saat upload tiap lokasi jadi baris sendiri.
 *
 * Sheet "Master" = daftar dropdown Lokasi / Yang dicek (boleh ditambah user).
 * Kolom A = semua lokasi (dibaca makro), kolom F dst. = detail lokasi per site
 * dari DB (DmsRosterLokasiSite); dropdown Lokasi tiap orang = kolom site-nya.
 *
 * Multi-pilih: bila resources/excel/tim-safety-vbaProject.bin ada, makro
 * (sumber: tim-safety-multi-pilih.bas) disisipkan dan file jadi .xlsm —
 * setiap pilihan dropdown di baris Lokasi / Yang dicek ditambahkan dengan
 * koma. Tanpa file itu template tetap .xlsx dan koma diketik manual.
 * Pembacaan balik: DmsRosterPenugasan.
 */
final class DmsRosterTimSafetyTemplate
{
    public const JUDUL_ISI = 'Isi';

    public const BARIS_SHIFT = 'Shift';

    public const BARIS_LOKASI = 'Lokasi';

    public const BARIS_CEK = 'Yang dicek';

    /** Makro multi-pilih (vbaProject.bin hasil scripts/excel/bangun-vba-tim-safety.ps1). */
    public const FILE_MAKRO = 'excel/tim-safety-vbaProject.bin';

    /** Codename sheet harus sama dengan modul dokumen di vbaProject.bin (Sheet1..Sheet3). */
    private const CODENAME = ['Roster' => 'Sheet1', 'Master' => 'Sheet2', 'Petunjuk' => 'Sheet3'];

    /** Batas baris sheet Master yang dibaca dropdown. */
    private const MAKS_MASTER = 500;

    /** Kolom pertama (1-based) daftar lokasi per site di sheet Master: F. */
    private const KOLOM_SITE_PERTAMA = 6;

    private const KOLOM_SITE_HURUF = 'F';

    /** Blok orang kosong di bawah daftar, untuk menambah personil manual. */
    private const BLOK_CADANGAN = 5;

    private const IDENTITAS = ['No', 'SID', 'Nama Karyawan', 'Perusahaan', 'Jabatan', 'Site', 'Jam Kerja Awal', 'Jam Kerja Akhir', 'Total Jam Kerja'];

    private const HARI = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    private const BULAN = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    private const NAVY = '1F3864';

    private const MERAH = 'C00000';

    /**
     * @param  list<array{sid:string,nama:string,perusahaan:string,jabatan:string,site:string}>  $karyawan
     * @param  list<string>  $lokasi  isi awal sheet Master kolom Lokasi (dipakai bila $lokasiPerSite kosong)
     * @param  list<string>  $cek  isi awal sheet Master kolom Yang dicek
     * @param  array<string, list<string>>  $lokasiPerSite  detail lokasi per site dari DB (DmsRosterLokasiSite)
     */
    public function buat(CarbonImmutable $dari, CarbonImmutable $sampai, array $karyawan, array $lokasi, array $cek, array $lokasiPerSite = []): Spreadsheet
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

        $master = $this->rencanaMaster($lokasi, $lokasiPerSite);
        $blok = count($karyawan) + self::BLOK_CADANGAN;
        $barisAkhir = 6 + $blok * 3;
        foreach (range(0, $blok - 1) as $i) {
            $k = $karyawan[$i] ?? null;
            $site = $k === null ? null : ($master['kolomSite'][DmsRosterLokasiSite::kunciSite($k['site'])] ?? null);
            $sumberLokasi = $site === null
                ? 'Master!$A$2:$A$'.$master['barisA']
                : 'Master!$'.$site['kol'].'$2:$'.$site['kol'].'$'.($site['n'] + 1);
            $this->blokOrang($sh, 7 + $i * 3, $i, $k, $kolIsi, $hari1, $hariN, $sumberLokasi);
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

        $this->sheetMaster($buku, $master, $cek);
        $this->sheetPetunjuk($buku);
        $this->pasangMakro($buku);
        $buku->setActiveSheetIndex(0);

        return $buku;
    }

    /** True bila template akan berisi makro multi-pilih (file .xlsm). */
    public static function adaMakro(): bool
    {
        return is_file(resource_path(self::FILE_MAKRO));
    }

    private function pasangMakro(Spreadsheet $buku): void
    {
        if (! self::adaMakro()) {
            return;
        }
        foreach (self::CODENAME as $judul => $codename) {
            $buku->getSheetByName($judul)?->setCodeName($codename);
        }
        $buku->setMacrosCode((string) file_get_contents(resource_path(self::FILE_MAKRO)));
    }

    private function kepala(Worksheet $sh, CarbonImmutable $awal, CarbonImmutable $akhir, int $kolHari1): void
    {
        $sh->setCellValue('A1', 'ROSTER & PENUGASAN TIM SAFETY OPERATIONS');
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB(self::NAVY);
        $sh->setCellValue('A2', 'Periode: '.$awal->format('d/m/Y').' s/d '.$akhir->format('d/m/Y')
            .' · per orang: Shift, Lokasi, Yang dicek. Beberapa lokasi sehari: pisah koma, mis. "Disposal, BMO 1".');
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
    private function blokOrang(Worksheet $sh, int $r, int $i, ?array $k, int $kolIsi, string $hari1, string $hariN, string $sumberLokasi): void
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

        // Baris Lokasi (daftar site orang itu) & Yang dicek: dropdown dari sheet Master, tetap boleh diketik bebas.
        $sumber = [1 => $sumberLokasi, 2 => 'Master!$B$2:$B$'.self::MAKS_MASTER];
        foreach ([1 => 'Lokasi', 2 => 'Yang dicek'] as $j => $nama) {
            $area = $hari1.($r + $j).':'.$hariN.($r + $j);
            $sh->getStyle($area)->applyFromArray([
                'font' => ['size' => 8, 'color' => ['rgb' => '334155'], 'bold' => $j === 1],
                'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_TOP],
            ]);
            $this->validasiDaftar($sh, $area, $nama, $sumber[$j],
                'Bila tidak ada makro: beberapa pilihan boleh diketik dipisah koma, mis. "Disposal, BMO 1". Klik OK untuk tetap memakainya.');
        }
        $sh->getRowDimension($r + 1)->setRowHeight(24);
        $sh->getRowDimension($r + 2)->setRowHeight(24);
        // Garis tebal pemisah antar orang.
        $sh->getStyle('A'.($r + 2).':'.$hariN.($r + 2))->getBorders()->getBottom()
            ->setBorderStyle(Border::BORDER_MEDIUM)->getColor()->setRGB('94A3B8');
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
     * Tata letak sheet Master: kolom A = semua lokasi (gabungan semua site,
     * dibaca makro multi-pilih), kolom F dst. = satu kolom per site dari DB.
     *
     * @param  list<string>  $lokasi  daftar cadangan dari config
     * @param  array<string, list<string>>  $lokasiPerSite
     * @return array{semua: list<string>, barisA: int, kolomSite: array<string, array{site:string, kol:string, n:int, daftar:list<string>}>}
     */
    private function rencanaMaster(array $lokasi, array $lokasiPerSite): array
    {
        $semua = [];
        $kolomSite = [];
        $kol = self::KOLOM_SITE_PERTAMA;
        foreach ($lokasiPerSite as $site => $daftar) {
            $daftar = array_values(array_filter($daftar, static fn ($l): bool => is_string($l) && $l !== ''));
            if ($daftar === []) {
                continue;
            }
            foreach ($daftar as $l) {
                $semua[mb_strtolower($l)] ??= $l;
            }
            $kolomSite[DmsRosterLokasiSite::kunciSite((string) $site)] = ['site' => (string) $site, 'kol' => $this->k($kol), 'n' => count($daftar), 'daftar' => $daftar];
            $kol++;
        }
        if ($semua === []) {
            foreach ($lokasi as $l) {
                $semua[mb_strtolower($l)] ??= $l;
            }
        }
        $semua = array_values($semua);
        natcasesort($semua);
        $semua = array_values($semua);

        return ['semua' => $semua, 'barisA' => max(self::MAKS_MASTER, count($semua) + 1), 'kolomSite' => $kolomSite];
    }

    /**
     * @param  array{semua: list<string>, barisA: int, kolomSite: array<string, array{site:string, kol:string, n:int, daftar:list<string>}>}  $master
     * @param  list<string>  $cek
     */
    private function sheetMaster(Spreadsheet $buku, array $master, array $cek): void
    {
        $m = $buku->createSheet()->setTitle('Master');
        $m->fromArray([self::BARIS_LOKASI.' (semua site)', self::BARIS_CEK, '', 'Catatan'], null, 'A1');
        foreach ($master['semua'] as $i => $l) {
            $m->setCellValueExplicit('A'.($i + 2), $l, DataType::TYPE_STRING);
        }
        foreach (array_values($cek) as $i => $c) {
            $m->setCellValue('B'.($i + 2), $c);
        }
        foreach ($master['kolomSite'] as $s) {
            $m->setCellValue($s['kol'].'1', $s['site']);
            foreach ($s['daftar'] as $i => $l) {
                $m->setCellValueExplicit($s['kol'].($i + 2), $l, DataType::TYPE_STRING);
            }
            $m->getColumnDimension($s['kol'])->setWidth(30);
        }
        $catatan = $master['kolomSite'] === []
            ? ['Tambah / ubah daftar di kolom A (Lokasi) dan B (Yang dicek), mulai baris 2 tanpa baris kosong di tengah.',
                'Dropdown di sheet Roster membaca baris 2–'.$master['barisA'].'. Isian di luar daftar tetap boleh diketik.']
            : ['Lokasi per site (kolom '.self::KOLOM_SITE_HURUF.' dst.) diambil dari DB detail lokasi aktif. Dropdown Lokasi tiap orang = kolom site orang itu.',
                'Orang tanpa site yang cocok / blok kosong memakai kolom A (semua site). Isian di luar daftar tetap boleh diketik.'];
        $m->setCellValue('D2', $catatan[0]);
        $m->setCellValue('D3', $catatan[1]);
        $m->setCellValue('D4', 'Jangan pakai koma di dalam satu nama: koma dibaca sebagai pemisah antar-pilihan. Lokasi baru: tambahkan juga di kolom A agar bisa multi-pilih.');
        $kolAkhir = $master['kolomSite'] === [] ? 'B' : end($master['kolomSite'])['kol'];
        $m->getStyle('A1:'.$kolAkhir.'1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::NAVY]],
        ]);
        $m->getStyle('C1:D1')->getFill()->setFillType(Fill::FILL_NONE);
        $m->getStyle('C1:D1')->getFont()->getColor()->setRGB('000000');
        $m->getStyle('D1')->getFont()->setBold(true);
        $m->getStyle('D2:D4')->getFont()->setItalic(true)->getColor()->setRGB('595959');
        $m->getColumnDimension('A')->setWidth(32);
        $m->getColumnDimension('B')->setWidth(38);
        $m->getColumnDimension('C')->setWidth(3);
        $m->getColumnDimension('D')->setWidth(40);
        $m->getStyle('D2:D4')->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
        $m->freezePane('A2');
    }

    private function sheetPetunjuk(Spreadsheet $buku): void
    {
        $p = $buku->createSheet()->setTitle('Petunjuk');
        $p->fromArray([
            ['Petunjuk pengisian Roster & Penugasan Tim Safety'],
            ['1. Sheet Roster: setiap orang 3 baris. "Shift" = kode roster (D1–D13, N1–N7, OFF, CT, S, I, KG); "Lokasi" = lokasi yang ditugaskan (dropdown berisi detail lokasi aktif di site orang itu, lihat sheet Master); "Yang dicek" = apa yang diperiksa di lokasi itu.'],
            ['2. SEHARI BEBERAPA LOKASI: pilih lagi dari dropdown di sel yang sama — pilihan ditambahkan dengan koma, mis. pilih Disposal lalu BMO 1 → "Disposal, BMO 1".'],
            ['   Memilih item yang sudah ada di sel akan menghapusnya. Untuk mengosongkan sel tekan Delete. Berlaku juga untuk "Yang dicek".'],
            ['   Ini memakai makro: saat membuka file klik "Enable Content / Aktifkan Konten". Bila makro diblokir ("Microsoft telah memblokir makro"),'],
            ['   tutup file → klik kanan file → Properties → centang "Unblock" → OK, lalu buka lagi. Tanpa makro pun boleh: ketik manual dipisah koma.'],
            ['   Saat upload tiap lokasi disimpan terpisah; "Yang dicek" di sel itu berlaku untuk semua lokasi di hari tersebut.'],
            ['3. Lokasi / Yang dicek hanya boleh pada hari kerja (D1–D13, N1–N7, KG). Isian pada hari OFF/CT/S/I atau shift kosong ditolak saat upload.'],
            ['4. Jangan ubah judul kolom, label kolom "Isi", nama sheet, dan jangan pisahkan sel identitas yang digabung. Menambah orang: pakai blok kosong di bawah, isi SID di baris Shift.'],
            ['5. Jam Kerja Awal / Akhir boleh kosong = ikut jam bawaan kode. Total Jam Kerja otomatis.'],
            ['6. Upload lewat kartu "Upload roster" seperti biasa (.xlsm / .xlsx). Roster masuk approval; lokasi ikut tersimpan bersama roster itu.'],
            ['7. File dengan satu kesalahan saja ditolak utuh beserta daftar kesalahannya.'],
        ]);
        $p->getStyle('A1')->getFont()->setBold(true)->setSize(12);
    }

    private function k(int $kolom1): string
    {
        return Coordinate::stringFromColumnIndex($kolom1);
    }
}
