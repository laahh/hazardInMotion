<?php

declare(strict_types=1);

namespace App\Services\Dms\Roster;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

/**
 * Penugasan harian Tim Safety (DmsRosterTimSafetyTemplate) dari dua sumber:
 *
 *   sheet Roster          baris "Lokasi" / "Yang dicek" di bawah baris Shift tiap
 *                         orang. Satu sel Lokasi boleh beberapa lokasi dipisah
 *                         ; , atau baris baru (pengganti multi-select) — masing-
 *                         masing jadi lokasi sendiri dengan Yang dicek yang sama.
 *   sheet Lokasi Tambahan satu baris per lokasi tambahan (Yang dicek sendiri).
 *
 * Urutan lokasi per orang per hari: sheet Roster dulu, lalu Lokasi Tambahan.
 *
 * Alur di DmsRosterMasterService::simpan():
 *   pisah($rows)                  → null bila sheet Roster bukan format Tim Safety;
 *                                   selain itu baris Shift saja (kolom Isi dibuang)
 *                                   untuk bacaSheet + isian Lokasi mentah
 *   dariRoster($mentah, $tanggal) → entri penugasan dari sheet Roster
 *   bacaTambahan($rows)           → entri penugasan dari sheet Lokasi Tambahan
 *   cocokkan($entri, $hasil)      → validasi terhadap jadwal + nomor urutan
 *   simpan($uploadId, ...)        → insert, di dalam transaksi upload
 */
final class DmsRosterPenugasan
{
    public const TABEL = 'dms_roster_master_penugasan';

    public const MAKS_CEK = 500;

    /** Panjang satu item (satu lokasi / satu hal yang dicek). */
    public const MAKS_ITEM = 150;

    /** Hal yang dicek per sel (dipisah ; , atau baris baru). */
    public const MAKS_JUMLAH_ITEM = 10;

    /** Pemisah item "Yang dicek" saat disimpan. */
    public const PEMISAH = '; ';

    /** Lokasi per orang per hari (kolom urutan = tinyint). */
    public const MAKS_PER_HARI = 50;

    private const MAKS_GALAT = 50;

    /**
     * Pisahkan sheet Roster format Tim Safety: baris Shift (kolom Isi dibuang)
     * untuk DmsRosterMasterService::bacaSheet(), dan isian Lokasi / Yang dicek
     * per SID per urutan kolom hari.
     *
     * @param  list<list<mixed>>  $rows
     * @return array{rows: list<list<mixed>>, mentah: array<string, array<int, array{baris:int, lokasi?:string, cek?:string}>>, galat: list<string>}|null
     */
    public static function pisah(array $rows): ?array
    {
        $rows = array_map('array_values', array_values($rows));
        [$barisJudul, $kolSid, $kolIsi] = self::cariJudulRoster($rows);
        if ($kolIsi === null) {
            return null;
        }

        $label = [
            mb_strtolower(DmsRosterTimSafetyTemplate::BARIS_LOKASI) => 'lokasi',
            mb_strtolower(DmsRosterTimSafetyTemplate::BARIS_CEK) => 'cek',
        ];
        $buang = static function (array $r) use ($kolIsi): array {
            array_splice($r, $kolIsi, 1);

            return $r;
        };
        $keluar = [];
        $mentah = [];
        $galat = [];
        $sidKini = null;
        foreach ($rows as $i => $row) {
            if ($i <= $barisJudul) {
                $keluar[] = $buang($row);

                continue;
            }
            $sid = mb_strtoupper(trim((string) ($row[$kolSid] ?? '')));
            $jenis = $label[mb_strtolower(trim((string) ($row[$kolIsi] ?? '')))] ?? null;
            if ($jenis === null) {
                // Baris Shift (atau baris tanpa label): ikut dibaca sebagai roster.
                if ($sid !== '') {
                    $sidKini = $sid;
                }
                $keluar[] = $buang($row);

                continue;
            }
            for ($c = $kolIsi + 1; $c < count($row); $c++) {
                $isi = trim((string) ($row[$c] ?? ''));
                if ($isi === '') {
                    continue;
                }
                if ($sidKini === null) {
                    $galat[] = 'Sheet Roster baris '.($i + 1).': baris "'.$row[$kolIsi].'" diisi tetapi tidak ada baris Shift dengan SID di atasnya.';
                    break;
                }
                $urutan = $c - $kolIsi - 1;
                $mentah[$sidKini][$urutan] = ($mentah[$sidKini][$urutan] ?? ['baris' => $i + 1]) + [$jenis => $isi];
            }
            if (count($galat) >= self::MAKS_GALAT) {
                break;
            }
        }

        return ['rows' => $keluar, 'mentah' => $mentah, 'galat' => $galat];
    }

    /**
     * Entri penugasan dari isian sheet Roster. Tanggal = kolom hari ke-urutan.
     *
     * @param  array<string, array<int, array{baris:int, lokasi?:string, cek?:string}>>  $mentah
     * @param  list<string>  $tanggal  hasil bacaSheet roster
     * @return array{galat: list<string>, entri: list<array{sheet:string, baris:int, sid:string, tanggal:string, lokasi:string, cek:?string}>}
     */
    public static function dariRoster(array $mentah, array $tanggal): array
    {
        $galat = [];
        $entri = [];
        foreach ($mentah as $sid => $perHari) {
            foreach ($perHari as $urutan => $p) {
                $tgl = $tanggal[$urutan] ?? null;
                $lokasi = self::item($p['lokasi'] ?? '');
                $pesan = $tgl === null ? 'isian di luar kolom tanggal.'
                    : ($lokasi === [] ? '"Yang dicek" diisi tetapi "Lokasi" kosong.' : null);
                if ($pesan !== null) {
                    $galat[] = 'Sheet Roster baris '.$p['baris'].' ('.$sid.'): '.$pesan;

                    continue;
                }
                $cek = implode(self::PEMISAH, self::item($p['cek'] ?? ''));
                foreach ($lokasi as $l) {
                    $entri[] = ['sheet' => 'Roster', 'baris' => $p['baris'], 'sid' => (string) $sid, 'tanggal' => $tgl, 'lokasi' => $l, 'cek' => $cek === '' ? null : $cek];
                }
            }
        }

        return ['galat' => array_slice($galat, 0, self::MAKS_GALAT), 'entri' => $galat === [] ? $entri : []];
    }

    /**
     * Baca sheet Lokasi Tambahan (hasil toArray tanpa hitung rumus). Baris
     * tanpa Tanggal, Lokasi, dan Yang dicek dilewati (mis. hanya SID dipilih).
     *
     * @param  list<list<mixed>>  $rows
     * @return array{galat: list<string>, entri: list<array{sheet:string, baris:int, sid:string, tanggal:string, lokasi:string, cek:?string}>}
     */
    public static function bacaTambahan(array $rows): array
    {
        $nama = DmsRosterTimSafetyTemplate::SHEET_TAMBAHAN;
        $rows = array_map('array_values', array_values($rows));
        $kolom = self::cariJudulTambahan($rows);
        if ($kolom === null) {
            return ['galat' => ['Sheet "'.$nama.'": judul kolom SID / Tanggal / Lokasi / Yang dicek tidak ditemukan.'], 'entri' => []];
        }

        $galat = [];
        $entri = [];
        foreach (array_slice($rows, $kolom['_baris'] + 1, null, true) as $i => $row) {
            $ambil = static fn (string $k): string => trim((string) ($row[$kolom[$k]] ?? ''));
            $sid = mb_strtoupper($ambil('sid'));
            $lokasi = self::item($ambil('lokasi'));
            $cek = implode(self::PEMISAH, self::item($ambil('cek')));
            if ($ambil('tanggal') === '' && $lokasi === [] && $cek === '') {
                continue;
            }
            $tgl = self::tanggal($row[$kolom['tanggal']] ?? null);
            $pesan = match (true) {
                $sid === '' => 'SID kosong.',
                $tgl === null => 'Tanggal "'.$ambil('tanggal').'" tidak terbaca (pakai DD/MM/YYYY).',
                $lokasi === [] => 'Lokasi kosong.',
                default => null,
            };
            if ($pesan !== null) {
                $galat[] = 'Sheet '.$nama.' baris '.($i + 1).': '.$pesan;
                if (count($galat) >= self::MAKS_GALAT) {
                    break;
                }

                continue;
            }
            foreach ($lokasi as $l) {
                $entri[] = ['sheet' => $nama, 'baris' => $i + 1, 'sid' => $sid, 'tanggal' => (string) $tgl, 'lokasi' => $l, 'cek' => $cek === '' ? null : $cek];
            }
        }

        return ['galat' => $galat, 'entri' => $galat === [] ? $entri : []];
    }

    /**
     * Validasi entri terhadap jadwal hasil bacaSheet() roster: SID ada, tanggal
     * dalam periode, hari kerja (jam masuk ada, atau KG). Urutan 1, 2, 3 … per
     * SID + tanggal sesuai urutan entri; lokasi kembar digabung yang dicek-nya.
     *
     * @param  list<array{sheet:string, baris:int, sid:string, tanggal:string, lokasi:string, cek:?string}>  $entri
     * @param  array{tanggal: list<string>, karyawan: list<array{sid:string, jadwal: array<string, array{kode:string}>}>}  $hasil
     * @return array{galat: list<string>, baris: list<array{kode_sid:string, tanggal:string, urutan:int, lokasi:string, yang_dicek:?string}>}
     */
    public static function cocokkan(array $entri, array $hasil): array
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
        foreach ($entri as $m) {
            $hari = $m['sid'].'|'.$m['tanggal'];
            $sama = $hari.'|'.mb_strtolower($m['lokasi']);
            $pesan = self::galatEntri($m, $jadwal, $periode);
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
                $galat[] = 'Sheet '.$m['sheet'].' baris '.$m['baris'].' ('.$m['sid'].' '.CarbonImmutable::parse($m['tanggal'])->format('d/m/Y').'): '.$pesan;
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
     * @param  list<array{kode_sid:string, tanggal:string, urutan:int, lokasi:string, yang_dicek:?string}>  $baris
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
     * @param  array{sid:string, tanggal:string, lokasi:string, cek:?string}  $m
     * @param  array<string, array<string, array{kode:string}>>  $jadwal
     * @param  array<string, int>  $periode
     */
    private static function galatEntri(array $m, array $jadwal, array $periode): ?string
    {
        if (! isset($jadwal[$m['sid']])) {
            return 'SID tidak ada di sheet Roster.';
        }
        if (! isset($periode[$m['tanggal']])) {
            return 'tanggal di luar periode sheet Roster.';
        }
        $kode = $jadwal[$m['sid']][$m['tanggal']]['kode'] ?? null;
        if ($kode === null) {
            return 'lokasi diisi, tetapi shift hari itu kosong.';
        }
        if ((DmsRosterMasterService::KODE[$kode][2] ?? null) === null && $kode !== DmsRosterMasterService::KODE_KEGIATAN) {
            return 'lokasi diisi, tetapi shift hari itu "'.$kode.'" (bukan hari kerja).';
        }
        if (mb_strlen($m['lokasi']) > self::MAKS_ITEM) {
            return 'Lokasi "'.mb_substr($m['lokasi'], 0, 30).'…" lebih dari '.self::MAKS_ITEM.' karakter.';
        }
        if ($m['cek'] !== null) {
            $item = explode(self::PEMISAH, $m['cek']);
            if (count($item) > self::MAKS_JUMLAH_ITEM) {
                return 'Yang dicek berisi '.count($item).' item, maksimal '.self::MAKS_JUMLAH_ITEM.'.';
            }
            foreach ($item as $satu) {
                if (mb_strlen($satu) > self::MAKS_ITEM) {
                    return 'Yang dicek "'.mb_substr($satu, 0, 30).'…" lebih dari '.self::MAKS_ITEM.' karakter.';
                }
            }
            if (mb_strlen($m['cek']) > self::MAKS_CEK) {
                return 'Yang dicek total lebih dari '.self::MAKS_CEK.' karakter.';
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
     * Sheet Roster: baris judul = baris pertama (20 teratas) yang punya sel
     * "SID"; kolom "Isi" dicari di baris yang sama.
     *
     * @param  list<list<mixed>>  $rows
     * @return array{0:int, 1:int, 2:?int}
     */
    private static function cariJudulRoster(array $rows): array
    {
        foreach (array_slice($rows, 0, 20) as $i => $row) {
            $sid = null;
            $isi = null;
            foreach ($row as $c => $sel) {
                $teks = mb_strtolower(trim((string) $sel));
                if ($teks === 'sid' && $sid === null) {
                    $sid = $c;
                } elseif ($teks === mb_strtolower(DmsRosterTimSafetyTemplate::JUDUL_ISI) && $isi === null) {
                    $isi = $c;
                }
            }
            if ($sid !== null) {
                return [$i, $sid, $isi];
            }
        }

        return [0, 0, null];
    }

    /**
     * Sheet Lokasi Tambahan: kolom dicari lewat teks judul di baris yang punya "SID".
     *
     * @param  list<list<mixed>>  $rows
     * @return array{_baris:int, sid:int, tanggal:int, lokasi:int, cek:int}|null
     */
    private static function cariJudulTambahan(array $rows): ?array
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
