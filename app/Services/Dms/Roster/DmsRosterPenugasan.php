<?php

declare(strict_types=1);

namespace App\Services\Dms\Roster;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

/**
 * Penugasan harian Tim Safety dari sheet "Penugasan" (DmsRosterTimSafetyTemplate):
 * satu baris sheet = satu lokasi yang dikunjungi satu orang pada satu tanggal.
 * Roster-nya sendiri tetap dibaca DmsRosterMasterService::bacaSheet() dari
 * sheet "Roster".
 *
 * Alur di DmsRosterMasterService::simpan():
 *   bacaSheet($rows)          → baris penugasan mentah + galat format
 *   cocokkan($mentah, $hasil) → validasi terhadap jadwal hasil bacaSheet roster
 *   simpan($uploadId, ...)    → insert, di dalam transaksi upload
 */
final class DmsRosterPenugasan
{
    public const TABEL = 'dms_roster_master_penugasan';

    public const MAKS_LOKASI = 500;

    public const MAKS_CEK = 500;

    /** Panjang satu item (satu lokasi / satu hal yang dicek). */
    public const MAKS_ITEM = 150;

    /** Item per sel (dipisah ; , atau baris baru). */
    public const MAKS_JUMLAH_ITEM = 10;

    /** Pemisah item saat disimpan. */
    public const PEMISAH = '; ';

    /** Lokasi per orang per hari (kolom urutan = tinyint). */
    public const MAKS_PER_HARI = 50;

    private const MAKS_GALAT = 50;

    /**
     * Baca sheet Penugasan (hasil toArray tanpa hitung rumus). Baris tanpa
     * Tanggal, Lokasi, dan Yang dicek dilewati (mis. hanya SID dipilih).
     *
     * @param  list<list<mixed>>  $rows
     * @return array{galat: list<string>, mentah: list<array{baris:int, sid:string, tanggal:string, lokasi:?string, cek:?string}>}
     */
    public static function bacaSheet(array $rows): array
    {
        $rows = array_map('array_values', array_values($rows));
        $kolom = self::cariJudul($rows);
        if ($kolom === null) {
            return ['galat' => ['Sheet "Penugasan": judul kolom SID / Tanggal / Lokasi / Yang dicek tidak ditemukan.'], 'mentah' => []];
        }

        $galat = [];
        $mentah = [];
        foreach (array_slice($rows, $kolom['_baris'] + 1, null, true) as $i => $row) {
            $no = $i + 1;
            $ambil = static fn (string $k): string => trim((string) ($row[$kolom[$k]] ?? ''));
            $sid = mb_strtoupper($ambil('sid'));
            $lokasi = implode(self::PEMISAH, self::item($ambil('lokasi')));
            $cek = implode(self::PEMISAH, self::item($ambil('cek')));
            if ($ambil('tanggal') === '' && $lokasi === '' && $cek === '') {
                continue;
            }

            $pesan = null;
            $tgl = self::tanggal($row[$kolom['tanggal']] ?? null);
            if ($sid === '') {
                $pesan = 'SID kosong.';
            } elseif ($tgl === null) {
                $pesan = 'Tanggal "'.$ambil('tanggal').'" tidak terbaca (pakai DD/MM/YYYY).';
            } elseif ($lokasi === '') {
                $pesan = 'Lokasi kosong.';
            }
            if ($pesan !== null) {
                $galat[] = 'Sheet Penugasan baris '.$no.': '.$pesan;
                if (count($galat) >= self::MAKS_GALAT) {
                    break;
                }

                continue;
            }
            $mentah[] = ['baris' => $no, 'sid' => $sid, 'tanggal' => (string) $tgl, 'lokasi' => $lokasi, 'cek' => $cek === '' ? null : $cek];
        }

        return ['galat' => $galat, 'mentah' => $galat === [] ? $mentah : []];
    }

    /**
     * Cocokkan penugasan dengan hasil bacaSheet() roster: SID harus ada di
     * sheet Roster, tanggal dalam periode, hari itu hari kerja (jam masuk ada,
     * atau KG). Beberapa baris SID + tanggal sama = urutan 1, 2, 3 … ; baris
     * kembar (lokasi sama) digabung yang dicek-nya.
     *
     * @param  list<array{baris:int, sid:string, tanggal:string, lokasi:?string, cek:?string}>  $mentah
     * @param  array{tanggal: list<string>, karyawan: list<array{sid:string, jadwal: array<string, array{kode:string}>}>}  $hasil
     * @return array{galat: list<string>, baris: list<array{kode_sid:string, tanggal:string, urutan:int, lokasi:?string, yang_dicek:?string}>}
     */
    public static function cocokkan(array $mentah, array $hasil): array
    {
        $jadwal = [];
        foreach ($hasil['karyawan'] as $k) {
            $jadwal[$k['sid']] = $k['jadwal'];
        }
        $periode = array_flip($hasil['tanggal']);
        $galat = [];
        $keluar = [];
        $posisi = [];   // sid|tanggal|lokasi => indeks di $keluar
        $jumlah = [];   // sid|tanggal => lokasi terpakai
        foreach ($mentah as $m) {
            $hari = $m['sid'].'|'.$m['tanggal'];
            $sama = $hari.'|'.mb_strtolower((string) $m['lokasi']);
            $pesan = self::galatBaris($m, $jadwal, $periode);
            if ($pesan === null && isset($posisi[$sama])) {
                $j = $posisi[$sama];
                $gabung = self::item(($keluar[$j]['yang_dicek'] ?? '').';'.($m['cek'] ?? ''));
                $keluar[$j]['yang_dicek'] = $gabung === [] ? null : implode(self::PEMISAH, $gabung);

                continue;
            }
            if ($pesan === null && ($jumlah[$hari] ?? 0) >= self::MAKS_PER_HARI) {
                $pesan = 'lebih dari '.self::MAKS_PER_HARI.' lokasi dalam sehari.';
            }
            if ($pesan !== null) {
                $galat[] = 'Sheet Penugasan baris '.$m['baris'].' ('.$m['sid'].' '.CarbonImmutable::parse($m['tanggal'])->format('d/m/Y').'): '.$pesan;
                if (count($galat) >= self::MAKS_GALAT) {
                    $galat[] = 'Pemeriksaan penugasan dihentikan setelah '.self::MAKS_GALAT.' kesalahan.';
                    break;
                }

                continue;
            }
            $jumlah[$hari] = ($jumlah[$hari] ?? 0) + 1;
            $posisi[$sama] = count($keluar);
            $keluar[] = ['kode_sid' => $m['sid'], 'tanggal' => $m['tanggal'], 'urutan' => $jumlah[$hari], 'lokasi' => $m['lokasi'], 'yang_dicek' => $m['cek']];
        }

        return ['galat' => $galat, 'baris' => $galat === [] ? $keluar : []];
    }

    public static function tabelAda(): bool
    {
        return Schema::hasTable(self::TABEL);
    }

    /**
     * @param  list<array{kode_sid:string, tanggal:string, urutan:int, lokasi:?string, yang_dicek:?string}>  $baris
     */
    public static function simpan(int $uploadId, array $baris): void
    {
        foreach (array_chunk($baris, 1000) as $potong) {
            DB::table(self::TABEL)->insert(array_map(
                static fn (array $b): array => ['upload_id' => $uploadId] + $b,
                $potong,
            ));
        }
    }

    public static function hapus(int $uploadId): void
    {
        if (self::tabelAda()) {
            DB::table(self::TABEL)->where('upload_id', $uploadId)->delete();
        }
    }

    /**
     * Pecah isi satu sel menjadi daftar item: pemisah titik koma, koma, atau
     * baris baru. Item kosong dan duplikat (beda huruf besar/kecil) dibuang.
     *
     * @return list<string>
     */
    public static function item(string $isi): array
    {
        $hasil = [];
        foreach (preg_split('/[;,\r\n]+/u', $isi) ?: [] as $bagian) {
            $bagian = trim(preg_replace('/\s+/u', ' ', $bagian) ?? '');
            if ($bagian !== '' && ! isset($hasil[mb_strtolower($bagian)])) {
                $hasil[mb_strtolower($bagian)] = $bagian;
            }
        }

        return array_values($hasil);
    }

    /**
     * @param  array{sid:string, tanggal:string, lokasi:?string, cek:?string}  $m
     * @param  array<string, array<string, array{kode:string}>>  $jadwal
     * @param  array<string, int>  $periode
     */
    private static function galatBaris(array $m, array $jadwal, array $periode): ?string
    {
        if (! isset($jadwal[$m['sid']])) {
            return 'SID tidak ada di sheet Roster.';
        }
        if (! isset($periode[$m['tanggal']])) {
            return 'tanggal di luar periode sheet Roster.';
        }
        $kode = $jadwal[$m['sid']][$m['tanggal']]['kode'] ?? null;
        if ($kode === null) {
            return 'shift hari itu di sheet Roster kosong.';
        }
        if ((DmsRosterMasterService::KODE[$kode][2] ?? null) === null && $kode !== DmsRosterMasterService::KODE_KEGIATAN) {
            return 'shift hari itu "'.$kode.'" (bukan hari kerja).';
        }
        foreach (['Lokasi' => [$m['lokasi'], self::MAKS_LOKASI], 'Yang dicek' => [$m['cek'], self::MAKS_CEK]] as $nama => [$isi, $maks]) {
            if ($isi === null) {
                continue;
            }
            $item = explode(self::PEMISAH, $isi);
            if (count($item) > self::MAKS_JUMLAH_ITEM) {
                return $nama.' berisi '.count($item).' item, maksimal '.self::MAKS_JUMLAH_ITEM.'.';
            }
            foreach ($item as $satu) {
                if (mb_strlen($satu) > self::MAKS_ITEM) {
                    return $nama.' "'.mb_substr($satu, 0, 30).'…" lebih dari '.self::MAKS_ITEM.' karakter.';
                }
            }
            if (mb_strlen($isi) > $maks) {
                return $nama.' total lebih dari '.$maks.' karakter.';
            }
        }

        return null;
    }

    /** Nomor seri Excel, teks DD/MM/YYYY atau YYYY-MM-DD → Y-m-d; selain itu null. */
    private static function tanggal(mixed $nilai): ?string
    {
        if (is_int($nilai) || is_float($nilai) || (is_string($nilai) && is_numeric(trim($nilai)))) {
            $angka = (float) $nilai;
            if ($angka < 1 || $angka > 2958465) {
                return null;
            }

            return CarbonImmutable::instance(ExcelDate::excelToDateTimeObject($angka))->toDateString();
        }
        $teks = trim((string) $nilai);
        foreach (['d/m/Y', 'j/n/Y', 'd-m-Y', 'Y-m-d'] as $format) {
            try {
                $t = CarbonImmutable::createFromFormat('!'.$format, $teks);
                if ($t !== false && $t->format($format) === $teks) {
                    return $t->toDateString();
                }
            } catch (Throwable) {
                // bukan format ini; coba berikutnya
            }
        }

        return null;
    }

    /**
     * Baris judul = baris pertama (20 teratas) yang punya sel "SID"; kolom
     * lain dicari lewat teks judul di baris itu.
     *
     * @param  list<list<mixed>>  $rows
     * @return array{_baris:int, sid:int, tanggal:int, lokasi:int, cek:int}|null
     */
    private static function cariJudul(array $rows): ?array
    {
        $nama = ['sid' => 'sid', 'tanggal' => 'tanggal', 'lokasi' => 'lokasi', 'yang dicek' => 'cek'];
        foreach (array_slice($rows, 0, 20) as $i => $row) {
            $kolom = [];
            foreach ($row as $c => $sel) {
                $kunci = $nama[mb_strtolower(trim((string) $sel))] ?? null;
                if ($kunci !== null && ! isset($kolom[$kunci])) {
                    $kolom[$kunci] = $c;
                }
            }
            if (isset($kolom['sid'])) {
                return count($kolom) === 4 ? ['_baris' => $i] + $kolom : null;
            }
        }

        return null;
    }
}
