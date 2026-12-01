<?php

declare(strict_types=1);

namespace App\Services\PetaRisiko\Drm\Master;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

/**
 * Berkas Excel halaman /peta-risiko-pja/master/relevansi, SATU sheet: satu baris = satu kombinasi Site ·
 * Perusahaan · Aktivitas · Subaktivitas · Bahaya-risiko (ID baris HIRA + Site + Perusahaan), dengan tiga kolom
 * status yang bisa diedit (dropdown Relevan / Tidak Relevan untuk dua kolom relevansi, Aktif / Non Aktif untuk
 * "Status aktivitas (daily)" — lihat STATUS/STATUS_BALIK). Kode internal sama ('relevan'/'tidak_relevan') untuk
 * semua field, cuma label Excel-nya beda. Kolom dikenali dari JUDULNYA (bukan posisi), sama pola dengan
 * DrmMasterBarisExcel. Versi = sidik tiga nilai status saat diunduh (deteksi konflik).
 *
 * "Status relevansi Aktivitas" dan "Status aktivitas (daily)" berlaku per (site, perusahaan, aktivitas), jadi
 * nilainya berulang di semua baris Aktivitas yang sama — cukup ubah di salah satu baris; kalau baris-baris itu
 * diisi beda nilai, yang dipakai adalah baris TERAKHIR di berkas (lihat DrmStatusRelevansiUnggah::pratinjau()).
 * "Status aktivitas (daily)" dicatat untuk TANGGAL SAAT BERKAS INI DIUNGGAH, bukan tanggal saat diunduh.
 */
final class DrmStatusRelevansiExcel
{
    public const SHEET = 'Status Relevansi';

    public const MAKS_BARIS = 20000;

    /**
     * field => [label Excel => kode status]. Kode internal sama untuk semua field ('relevan' / 'tidak_relevan'),
     * tapi label yang ditampilkan beda untuk "Status aktivitas (daily)" (Aktif / Non Aktif, keputusan user 1 Des
     * 2026) dibanding dua kolom relevansi lain (Relevan / Tidak Relevan).
     */
    public const STATUS = [
        'status_aktivitas' => ['Relevan' => 'relevan', 'Tidak Relevan' => 'tidak_relevan'],
        'status_bahaya' => ['Relevan' => 'relevan', 'Tidak Relevan' => 'tidak_relevan'],
        'status_harian' => ['Aktif' => 'relevan', 'Non Aktif' => 'tidak_relevan'],
    ];

    /** field => [kode status => label Excel]. */
    public const STATUS_BALIK = [
        'status_aktivitas' => ['relevan' => 'Relevan', 'tidak_relevan' => 'Tidak Relevan'],
        'status_bahaya' => ['relevan' => 'Relevan', 'tidak_relevan' => 'Tidak Relevan'],
        'status_harian' => ['relevan' => 'Aktif', 'tidak_relevan' => 'Non Aktif'],
    ];

    /** kunci => [judul kolom, lebar, bisa diedit]. */
    public const KOLOM = [
        'ri' => ['ID baris (jangan diubah)', 10, false],
        'site' => ['Site', 16, false],
        'perusahaan' => ['Perusahaan', 26, false],
        'aktivitas' => ['Aktivitas', 30, false],
        'sub' => ['Subaktivitas', 26, false],
        'bahaya' => ['Bahaya - risiko', 36, false],
        'status_aktivitas' => ['Status relevansi Aktivitas', 26, true],
        'status_bahaya' => ['Status relevansi Bahaya Resiko per Aktivitas', 32, true],
        'status_harian' => ['Status aktivitas (daily)', 22, true],
        'versi' => ['Versi (jangan diubah)', 14, false],
    ];

    private const PESAN = [
        'status_aktivitas' => 'Pilih Relevan atau Tidak Relevan. Berlaku untuk SEMUA baris Site+Perusahaan+Aktivitas yang sama; cukup ubah di salah satu baris.',
        'status_bahaya' => 'Pilih Relevan atau Tidak Relevan, khusus kombinasi Site+Perusahaan+Bahaya-risiko baris ini.',
        'status_harian' => 'Pilih Aktif atau Non Aktif. Dicatat untuk TANGGAL SAAT BERKAS INI DIUNGGAH (bukan tanggal saat diunduh).',
    ];

    private const PESAN_GALAT = [
        'status_aktivitas' => 'Pilih Relevan atau Tidak Relevan.',
        'status_bahaya' => 'Pilih Relevan atau Tidak Relevan.',
        'status_harian' => 'Pilih Aktif atau Non Aktif.',
    ];

    /**
     * @param  list<array<string, mixed>>  $baris  kunci sesuai KOLOM (status_* berisi kode 'relevan'/'tidak_relevan')
     * @return string path berkas sementara .xlsx
     */
    public function tulis(array $baris): string
    {
        $x = new Spreadsheet();
        $s = $x->getActiveSheet()->setTitle(self::SHEET);
        $kunci = array_keys(self::KOLOM);
        $i = 0;
        foreach (self::KOLOM as [$judul, $lebar, $edit]) {
            $kol = Coordinate::stringFromColumnIndex(++$i);
            $s->setCellValue($kol.'1', $judul);
            $s->getColumnDimension($kol)->setWidth($lebar);
            $s->getStyle($kol.'1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($edit ? 'DCE6FF' : 'E5E7EB');
        }
        $s->getStyle('A1:'.$this->kol('versi').'1')->getFont()->setBold(true);
        $s->freezePane('A2');

        $n = 2;
        foreach ($baris as $b) {
            foreach ($kunci as $c => $k) {
                $v = match (true) {
                    isset(self::STATUS_BALIK[$k]) => self::STATUS_BALIK[$k][$b[$k]] ?? self::STATUS_BALIK[$k]['relevan'],
                    $k === 'versi' => self::versi($b),
                    default => $b[$k] ?? '',
                };
                $s->setCellValueExplicit(Coordinate::stringFromColumnIndex($c + 1).$n, (string) $v, DataType::TYPE_STRING);
            }
            $n++;
        }
        $akhir = max(2, $n - 1);
        $s->getStyle('A2:'.$this->kol('versi').$akhir)->getAlignment()->setWrapText(true)->setVertical('top');
        $s->setAutoFilter('A1:'.$this->kol('versi').$akhir);
        $this->dropdown($s, $akhir);

        $path = tempnam(sys_get_temp_dir(), 'dsrx').'.xlsx';
        (new Xlsx($x))->save($path);

        return $path;
    }

    /**
     * Baca berkas unggahan, satu entri per baris Excel (penggabungan baris Aktivitas yang sama dikerjakan di
     * DrmStatusRelevansiUnggah::pratinjau(), bukan di sini).
     *
     * @return list<array<string, mixed>>
     */
    public function baca(string $path): array
    {
        $x = IOFactory::createReader('Xlsx')->setReadDataOnly(true)->load($path);
        $s = $x->getSheetByName(self::SHEET) ?? throw new RuntimeException('Sheet "'.self::SHEET.'" tidak ditemukan. Gunakan berkas hasil Unduh Excel.');
        $data = $s->toArray(null, false, false, false);
        $judul = array_map(fn ($v) => mb_strtolower(trim((string) $v)), $data[0] ?? []);
        $p = [];
        foreach (self::KOLOM as $k => [$teks]) {
            $idx = array_search(mb_strtolower($teks), $judul, true);
            if ($idx !== false) {
                $p[$k] = $idx;
            }
        }
        foreach (['ri', 'site', 'perusahaan'] as $k) {
            if (! isset($p[$k])) {
                throw new RuntimeException('Kolom "'.self::KOLOM[$k][0].'" tidak ditemukan di baris judul. Gunakan berkas hasil Unduh Excel.');
            }
        }
        $sel = fn (array $row, string $k) => isset($p[$k]) ? trim(preg_replace('/\s+/u', ' ', (string) ($row[$p[$k]] ?? ''))) : '';

        $rows = [];
        $jumlah = 0;
        foreach (array_slice($data, 1, null, true) as $n => $row) {
            if (trim(implode('', array_map('strval', $row))) === '') {
                continue;
            }
            if (++$jumlah > self::MAKS_BARIS) {
                throw new RuntimeException('Maksimal '.self::MAKS_BARIS.' baris per unggahan.');
            }
            $ri = $sel($row, 'ri');
            $r = [
                'baris' => $n + 1,
                'ri' => ctype_digit($ri) ? (int) $ri : 0,
                'site' => $sel($row, 'site'),
                'perusahaan' => $sel($row, 'perusahaan'),
                'versi' => $sel($row, 'versi'),
            ];
            foreach (['status_aktivitas', 'status_bahaya', 'status_harian'] as $k) {
                $teks = $sel($row, $k);
                $r[$k.'_raw'] = $teks;
                $r[$k] = self::STATUS[$k][$teks] ?? ($teks === '' ? 'relevan' : '__invalid__');
            }
            $rows[] = $r;
        }

        return $rows;
    }

    /** Sidik tiga nilai status (dipakai deteksi konflik: baris sudah diubah orang lain sejak diunduh). */
    public static function versi(array $r): string
    {
        return substr(md5(($r['status_aktivitas'] ?? '').'|'.($r['status_bahaya'] ?? '').'|'.($r['status_harian'] ?? '')), 0, 12);
    }

    /** Huruf kolom untuk kunci KOLOM. */
    public function kol(string $kunci): string
    {
        return Coordinate::stringFromColumnIndex(array_search($kunci, array_keys(self::KOLOM), true) + 1);
    }

    /** Dropdown (Relevan/Tidak Relevan, atau Aktif/Non Aktif untuk harian) + petunjuk sel untuk ketiga kolom status. */
    private function dropdown(Worksheet $s, int $batas): void
    {
        foreach (['status_aktivitas', 'status_bahaya', 'status_harian'] as $k) {
            $kol = $this->kol($k);
            $s->setDataValidation($kol.'2:'.$kol.$batas, (new DataValidation())->setType(DataValidation::TYPE_LIST)
                ->setErrorStyle(DataValidation::STYLE_STOP)->setAllowBlank(true)->setShowDropDown(true)
                ->setShowErrorMessage(true)->setErrorTitle('Pilihan tidak dikenal')->setError(self::PESAN_GALAT[$k])
                ->setShowInputMessage(true)->setPromptTitle(self::KOLOM[$k][0])->setPrompt(self::PESAN[$k])
                ->setFormula1('"'.implode(',', array_keys(self::STATUS[$k])).'"'));
        }
    }
}
