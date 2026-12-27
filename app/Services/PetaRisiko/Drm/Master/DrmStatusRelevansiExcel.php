<?php

declare(strict_types=1);

namespace App\Services\PetaRisiko\Drm\Master;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

/**
 * Berkas Excel halaman /peta-risiko-pja/master/relevansi, DUA sheet:
 * - "Status Relevansi": satu baris = satu kombinasi Site · Perusahaan · Aktivitas · Subaktivitas · Bahaya-risiko
 *   (ID baris HIRA + Site + Perusahaan), dengan dua kolom status yang bisa diedit (dropdown Relevan / Tidak
 *   Relevan — lihat STATUS/STATUS_BALIK). Kode internal sama ('relevan'/'tidak_relevan') untuk semua field, cuma
 *   label Excel-nya beda. Kolom dikenali dari JUDULNYA (bukan posisi), sama pola dengan DrmMasterBarisExcel.
 *   Versi = sidik dua nilai status saat diunduh (deteksi konflik).
 * - "Jadwal Aktivitas" (SHEET_JADWAL): baris jadwal rentang tanggal baru (site, perusahaan, aktivitas, tanggal
 *   mulai, tanggal selesai opsional, status Aktif/Non Aktif), dibaca lewat bacaJadwal() dan divalidasi di sana.
 *   Sheet ini menggantikan semantik "Status aktivitas (daily)" lama yang satu-hari-per-unggahan (dihapus dari
 *   sheet pertama).
 *
 * "Status relevansi Aktivitas" berlaku per (site, perusahaan, aktivitas), jadi nilainya berulang di semua baris
 * Aktivitas yang sama — cukup ubah di salah satu baris; kalau baris-baris itu diisi beda nilai, yang dipakai
 * adalah baris TERAKHIR di berkas (lihat DrmStatusRelevansiUnggah::pratinjau()).
 */
final class DrmStatusRelevansiExcel
{
    public const SHEET = 'Status Relevansi';

    public const SHEET_JADWAL = 'Jadwal Aktivitas';

    public const MAKS_BARIS = 20000;

    public const MAKS_BARIS_JADWAL = 200;

    /** field => [label Excel => kode status]. Kode internal sama untuk kedua field ('relevan' / 'tidak_relevan'). */
    public const STATUS = [
        'status_aktivitas' => ['Relevan' => 'relevan', 'Tidak Relevan' => 'tidak_relevan'],
        'status_bahaya' => ['Relevan' => 'relevan', 'Tidak Relevan' => 'tidak_relevan'],
    ];

    /** field => [kode status => label Excel]. */
    public const STATUS_BALIK = [
        'status_aktivitas' => ['relevan' => 'Relevan', 'tidak_relevan' => 'Tidak Relevan'],
        'status_bahaya' => ['relevan' => 'Relevan', 'tidak_relevan' => 'Tidak Relevan'],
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
        'versi' => ['Versi (jangan diubah)', 14, false],
    ];

    /** kunci => [judul kolom, lebar, bisa diedit] untuk sheet "Jadwal Aktivitas" (semua kolom bisa diedit). */
    public const KOLOM_JADWAL = [
        'site' => ['Site', 16, true],
        'perusahaan' => ['Perusahaan', 26, true],
        'aktivitas' => ['Aktivitas', 30, true],
        'tanggal_mulai' => ['Tanggal Mulai (YYYY-MM-DD)', 20, true],
        'tanggal_selesai' => ['Tanggal Selesai (kosongkan jika masih berlaku)', 30, true],
        'status' => ['Status (Aktif/Non Aktif)', 20, true],
    ];

    /** kunci => [judul kolom, lebar] untuk unduhan "Di luar daftar". */
    private const KOLOM_LUAR = [
        'site' => ['Site', 16],
        'perusahaan' => ['Perusahaan', 28],
        'aktivitas' => ['Aktivitas', 34],
        'sub' => ['Subaktivitas', 28],
        'bahaya' => ['Bahaya - risiko', 36],
        'label' => ['Status HIRA', 30],
        'mirip' => ['Nama mirip di HIRA', 30],
        'status_master' => ['Pengajuan ke master', 22],
        'nama_berkas' => ['Berkas', 28],
        'diunggah_oleh_nama' => ['Diunggah oleh', 22],
        'created_at' => ['Tanggal', 18],
    ];

    private const PESAN = [
        'status_aktivitas' => 'Pilih Relevan atau Tidak Relevan. Berlaku untuk SEMUA baris Site+Perusahaan+Aktivitas yang sama; cukup ubah di salah satu baris.',
        'status_bahaya' => 'Pilih Relevan atau Tidak Relevan, khusus kombinasi Site+Perusahaan+Bahaya-risiko baris ini.',
    ];

    private const PESAN_GALAT = [
        'status_aktivitas' => 'Pilih Relevan atau Tidak Relevan.',
        'status_bahaya' => 'Pilih Relevan atau Tidak Relevan.',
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
        $this->tulisJudul($s, self::KOLOM);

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

        $jadwal = $x->createSheet()->setTitle(self::SHEET_JADWAL);
        $this->tulisJudul($jadwal, self::KOLOM_JADWAL);
        $akhirJadwal = 1 + self::MAKS_BARIS_JADWAL;
        $kolStatus = Coordinate::stringFromColumnIndex(array_search('status', array_keys(self::KOLOM_JADWAL), true) + 1);
        $jadwal->setDataValidation($kolStatus.'2:'.$kolStatus.$akhirJadwal, (new DataValidation())->setType(DataValidation::TYPE_LIST)
            ->setErrorStyle(DataValidation::STYLE_STOP)->setAllowBlank(true)->setShowDropDown(true)
            ->setShowErrorMessage(true)->setErrorTitle('Pilihan tidak dikenal')->setError('Pilih Aktif atau Non Aktif.')
            ->setShowInputMessage(true)->setPromptTitle('Status (Aktif/Non Aktif)')
            ->setPrompt('Pilih Aktif atau Non Aktif.')->setFormula1('"Aktif,Non Aktif"'));
        // Kolom tanggal diformat TEXT supaya tanggal yang diketik tidak diubah Excel jadi nilai tanggal (serial).
        // Berkas lama/yang formatnya diubah tetap aman: bacaJadwal() juga mengonversi serial tanggal Excel.
        foreach (['tanggal_mulai', 'tanggal_selesai'] as $k) {
            $kolTanggal = Coordinate::stringFromColumnIndex(array_search($k, array_keys(self::KOLOM_JADWAL), true) + 1);
            $jadwal->getStyle($kolTanggal.'2:'.$kolTanggal.$akhirJadwal)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        }

        $path = tempnam(sys_get_temp_dir(), 'dsrx').'.xlsx';
        (new Xlsx($x))->save($path);

        return $path;
    }

    /**
     * Unduhan daftar "di luar daftar" (masukan untuk melengkapi HIRA).
     *
     * @param  list<array<string, mixed>>  $baris  hasil DrmStatusRelevansiLuar::daftar()
     * @return string path berkas sementara .xlsx
     */
    public function tulisLuar(array $baris): string
    {
        $x = new Spreadsheet();
        $s = $x->getActiveSheet()->setTitle('Di luar daftar');
        $this->tulisJudul($s, array_map(fn ($k) => [...$k, false], self::KOLOM_LUAR));
        $n = 2;
        foreach ($baris as $b) {
            $b['label'] = DrmStatusRelevansiLuar::LABEL[$b['label']];
            $b['status_master'] = DrmStatusRelevansiLuar::STATUS_MASTER[$b['status_master']] ?? $b['status_master'];
            foreach (array_keys(self::KOLOM_LUAR) as $c => $k) {
                $s->setCellValueExplicit(Coordinate::stringFromColumnIndex($c + 1).$n, (string) ($b[$k] ?? ''), DataType::TYPE_STRING);
            }
            $n++;
        }
        $akhir = Coordinate::stringFromColumnIndex(count(self::KOLOM_LUAR)).max(2, $n - 1);
        $s->getStyle('A2:'.$akhir)->getAlignment()->setWrapText(true)->setVertical('top');
        $s->setAutoFilter('A1:'.$akhir);

        $path = tempnam(sys_get_temp_dir(), 'dsrl').'.xlsx';
        (new Xlsx($x))->save($path);

        return $path;
    }

    /** Tulis baris judul (bold, warna isi sesuai bisa-diedit, lebar kolom, freeze pane) dari peta berbentuk KOLOM. */
    private function tulisJudul(Worksheet $s, array $peta): void
    {
        $i = 0;
        foreach ($peta as [$judul, $lebar, $edit]) {
            $kol = Coordinate::stringFromColumnIndex(++$i);
            $s->setCellValue($kol.'1', $judul);
            $s->getColumnDimension($kol)->setWidth($lebar);
            $s->getStyle($kol.'1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($edit ? 'DCE6FF' : 'E5E7EB');
        }
        $akhir = Coordinate::stringFromColumnIndex($i);
        $s->getStyle('A1:'.$akhir.'1')->getFont()->setBold(true);
        $s->freezePane('A2');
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
        $p = $this->petakanJudul($data[0] ?? [], self::KOLOM, ['ri', 'site', 'perusahaan']);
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
                'aktivitas' => $sel($row, 'aktivitas'),
                'sub' => $sel($row, 'sub'),
                'bahaya' => $sel($row, 'bahaya'),
                'versi' => $sel($row, 'versi'),
            ];
            foreach (['status_aktivitas', 'status_bahaya'] as $k) {
                $teks = $sel($row, $k);
                $r[$k.'_raw'] = $teks;
                $r[$k] = self::STATUS[$k][$teks] ?? ($teks === '' ? 'relevan' : '__invalid__');
            }
            $rows[] = $r;
        }

        return $rows;
    }

    /**
     * Baca sheet "Jadwal Aktivitas": satu entri per baris Excel berisi (site, perusahaan, aktivitas, tanggal mulai,
     * tanggal selesai, status), divalidasi di sini (galat null kalau baris layak dipakai).
     *
     * @return list<array{baris:int, site:string, perusahaan:string, aktivitas:string, tanggal_mulai:string, tanggal_selesai:string, status:string, galat:?string}>
     */
    public function bacaJadwal(string $path): array
    {
        $x = IOFactory::createReader('Xlsx')->setReadDataOnly(true)->load($path);
        $s = $x->getSheetByName(self::SHEET_JADWAL) ?? throw new RuntimeException('Sheet "'.self::SHEET_JADWAL.'" tidak ditemukan. Gunakan berkas hasil Unduh Excel.');
        $data = $s->toArray(null, false, false, false);
        $p = $this->petakanJudul($data[0] ?? [], self::KOLOM_JADWAL, array_keys(self::KOLOM_JADWAL));
        $sel = fn (array $row, string $k) => trim(preg_replace('/\s+/u', ' ', (string) ($row[$p[$k]] ?? '')));
        // Kolom tanggal: sel yang diformat tanggal oleh Excel terbaca sebagai serial angka (toArray formatData=false),
        // jadi serial dikonversi ke Y-m-d dulu; selain itu diperlakukan sebagai teks biasa seperti kolom lain.
        $selTanggal = function (array $row, string $k) use ($p, $sel): string {
            $raw = $row[$p[$k]] ?? '';
            // 2958465 = serial Excel untuk 9999-12-31 (tanggal maksimum yang sah) — angka biasa yang lebih besar
            // dari itu (mis. "20261205" hasil ketik tanpa pemisah) tidak dianggap tanggal, jatuh ke teks biasa.
            if (is_numeric($raw) && (float) $raw > 0 && (float) $raw <= 2958465) {
                try {
                    return Date::excelToDateTimeObject((float) $raw)->format('Y-m-d');
                } catch (\Throwable) {
                    // bukan serial yang sah — jatuh ke pembacaan teks biasa di bawah
                }
            }

            return $sel($row, $k);
        };
        $tanggalValid = fn (string $v) => \DateTime::createFromFormat('Y-m-d', $v) !== false && \DateTime::createFromFormat('Y-m-d', $v)->format('Y-m-d') === $v;

        $rows = [];
        foreach (array_slice($data, 1, null, true) as $n => $row) {
            if (trim(implode('', array_map('strval', $row))) === '') {
                continue;
            }
            $site = $sel($row, 'site');
            $perusahaan = $sel($row, 'perusahaan');
            $aktivitas = $sel($row, 'aktivitas');
            $mulai = $selTanggal($row, 'tanggal_mulai');
            $selesai = $selTanggal($row, 'tanggal_selesai');
            $statusTeks = $sel($row, 'status');
            $status = match ($statusTeks) {
                'Aktif' => 'relevan',
                'Non Aktif' => 'tidak_relevan',
                default => $statusTeks,
            };

            $galat = match (true) {
                $site === '' || $perusahaan === '' || $aktivitas === '' || $mulai === '' => 'Site, Perusahaan, Aktivitas, dan Tanggal Mulai wajib diisi.',
                ! $tanggalValid($mulai) => 'Format Tanggal Mulai harus YYYY-MM-DD.',
                $selesai !== '' && ! $tanggalValid($selesai) => 'Format Tanggal Selesai harus YYYY-MM-DD.',
                $selesai !== '' && $selesai < $mulai => 'Tanggal Selesai tidak boleh sebelum Tanggal Mulai.',
                ! in_array($statusTeks, ['Aktif', 'Non Aktif'], true) => 'Status wajib dipilih (Aktif atau Non Aktif).',
                default => null,
            };

            $rows[] = [
                'baris' => $n + 1,
                'site' => $site,
                'perusahaan' => $perusahaan,
                'aktivitas' => $aktivitas,
                'tanggal_mulai' => $mulai,
                'tanggal_selesai' => $selesai,
                'status' => $status,
                'galat' => $galat,
            ];
        }

        return $rows;
    }

    /**
     * Petakan kunci kolom → indeks kolom dengan mencocokkan JUDUL (huruf kecil, dipangkas) baris pertama dengan peta
     * berbentuk KOLOM. Kolom di $wajib yang tidak ditemukan → RuntimeException.
     *
     * @param  array<int, mixed>  $barisJudul
     * @param  array<string, array{0: string, 1: int, 2: bool}>  $kolom
     * @param  list<string>  $wajib
     * @return array<string, int>
     */
    private function petakanJudul(array $barisJudul, array $kolom, array $wajib): array
    {
        $judul = array_map(fn ($v) => mb_strtolower(trim((string) $v)), $barisJudul);
        $p = [];
        foreach ($kolom as $k => [$teks]) {
            $idx = array_search(mb_strtolower($teks), $judul, true);
            if ($idx !== false) {
                $p[$k] = $idx;
            }
        }
        foreach ($wajib as $k) {
            if (! isset($p[$k])) {
                throw new RuntimeException('Kolom "'.$kolom[$k][0].'" tidak ditemukan di baris judul. Gunakan berkas hasil Unduh Excel.');
            }
        }

        return $p;
    }

    /** Sidik dua nilai status (dipakai deteksi konflik: baris sudah diubah orang lain sejak diunduh). */
    public static function versi(array $r): string
    {
        return substr(md5(($r['status_aktivitas'] ?? '').'|'.($r['status_bahaya'] ?? '')), 0, 12);
    }

    /** Huruf kolom untuk kunci KOLOM. */
    public function kol(string $kunci): string
    {
        return Coordinate::stringFromColumnIndex(array_search($kunci, array_keys(self::KOLOM), true) + 1);
    }

    /** Dropdown (Relevan/Tidak Relevan) + petunjuk sel untuk kedua kolom status. */
    private function dropdown(Worksheet $s, int $batas): void
    {
        foreach (['status_aktivitas', 'status_bahaya'] as $k) {
            $kol = $this->kol($k);
            $s->setDataValidation($kol.'2:'.$kol.$batas, (new DataValidation())->setType(DataValidation::TYPE_LIST)
                ->setErrorStyle(DataValidation::STYLE_STOP)->setAllowBlank(true)->setShowDropDown(true)
                ->setShowErrorMessage(true)->setErrorTitle('Pilihan tidak dikenal')->setError(self::PESAN_GALAT[$k])
                ->setShowInputMessage(true)->setPromptTitle(self::KOLOM[$k][0])->setPrompt(self::PESAN[$k])
                ->setFormula1('"'.implode(',', array_keys(self::STATUS[$k])).'"'));
        }
    }
}
