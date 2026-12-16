<?php

declare(strict_types=1);

namespace App\Services\Dms\Roster;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Penugasan harian (lokasi & yang dicek) dari file template Tim Safety
 * (DmsRosterTimSafetyTemplate). Murni pemrosesan baris sheet + simpan ke
 * dms_roster_master_penugasan; roster-nya sendiri tetap dibaca
 * DmsRosterMasterService::bacaSheet().
 *
 * Alur di DmsRosterMasterService::simpan():
 *   pisah($rows)            → null bila bukan format Tim Safety (tanpa kolom "Isi");
 *                             selain itu baris Shift saja (kolom Isi dibuang) untuk
 *                             bacaSheet + penugasan mentah per SID per urutan hari
 *   cocokkan($mentah, $hasil) → validasi terhadap jadwal hasil bacaSheet
 *   simpan($uploadId, ...)  → insert, di dalam transaksi upload
 */
final class DmsRosterPenugasan
{
    public const TABEL = 'dms_roster_master_penugasan';

    public const MAKS_LOKASI = 150;

    public const MAKS_CEK = 500;

    private const MAKS_GALAT = 50;

    /**
     * @param  list<list<mixed>>  $rows
     * @return array{rows: list<list<mixed>>, mentah: array<string, array<int, array{baris:int, lokasi?:string, cek?:string}>>, galat: list<string>}|null
     */
    public static function pisah(array $rows): ?array
    {
        $rows = array_map('array_values', array_values($rows));
        [$barisJudul, $kolSid, $kolIsi] = self::cariJudul($rows);
        if ($kolIsi === null) {
            return null;
        }

        $label = [
            mb_strtolower(DmsRosterTimSafetyTemplate::BARIS_LOKASI) => 'lokasi',
            mb_strtolower(DmsRosterTimSafetyTemplate::BARIS_CEK) => 'cek',
        ];
        $keluar = [];
        $mentah = [];
        $galat = [];
        $sidKini = null;
        $buang = static function (array $r) use ($kolIsi): array {
            array_splice($r, $kolIsi, 1);

            return $r;
        };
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
                $isi = trim(preg_replace('/\s+/u', ' ', (string) ($row[$c] ?? '')) ?? '');
                if ($isi === '') {
                    continue;
                }
                if ($sidKini === null) {
                    $galat[] = 'Baris '.($i + 1).': baris "'.($row[$kolIsi]).'" berisi penugasan tetapi tidak ada baris Shift dengan SID di atasnya.';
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
     * Cocokkan penugasan mentah dengan hasil bacaSheet(): tanggal per urutan
     * kolom hari, SID harus ada, hari itu harus hari kerja (jam masuk ada,
     * atau KG), panjang teks dibatasi.
     *
     * @param  array<string, array<int, array{baris:int, lokasi?:string, cek?:string}>>  $mentah
     * @param  array{tanggal: list<string>, karyawan: list<array{sid:string, jadwal: array<string, array{kode:string}>}>}  $hasil
     * @return array{galat: list<string>, baris: list<array{kode_sid:string, tanggal:string, lokasi:?string, yang_dicek:?string}>}
     */
    public static function cocokkan(array $mentah, array $hasil): array
    {
        $jadwal = [];
        foreach ($hasil['karyawan'] as $k) {
            $jadwal[$k['sid']] = $k['jadwal'];
        }
        $galat = [];
        $baris = [];
        foreach ($mentah as $sid => $perHari) {
            foreach ($perHari as $urutan => $p) {
                $tgl = $hasil['tanggal'][$urutan] ?? null;
                $lokasi = $p['lokasi'] ?? null;
                $cek = $p['cek'] ?? null;
                $pesan = self::galatSatu((string) $sid, $tgl, $jadwal, $lokasi, $cek);
                if ($pesan !== null) {
                    $galat[] = 'Baris '.$p['baris'].' ('.$sid.($tgl ? ' '.CarbonImmutable::parse($tgl)->format('d/m/Y') : '').'): '.$pesan;
                    if (count($galat) >= self::MAKS_GALAT) {
                        $galat[] = 'Pemeriksaan penugasan dihentikan setelah '.self::MAKS_GALAT.' kesalahan.';

                        return ['galat' => $galat, 'baris' => []];
                    }

                    continue;
                }
                $baris[] = ['kode_sid' => (string) $sid, 'tanggal' => (string) $tgl, 'lokasi' => $lokasi, 'yang_dicek' => $cek];
            }
        }

        return ['galat' => $galat, 'baris' => $galat === [] ? $baris : []];
    }

    public static function tabelAda(): bool
    {
        return Schema::hasTable(self::TABEL);
    }

    /**
     * @param  list<array{kode_sid:string, tanggal:string, lokasi:?string, yang_dicek:?string}>  $baris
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
     * @param  array<string, array<string, array{kode:string}>>  $jadwal
     */
    private static function galatSatu(string $sid, ?string $tgl, array $jadwal, ?string $lokasi, ?string $cek): ?string
    {
        if ($tgl === null) {
            return 'penugasan di luar kolom tanggal.';
        }
        if (! isset($jadwal[$sid])) {
            return 'SID tidak ada di baris Shift mana pun.';
        }
        $kode = $jadwal[$sid][$tgl]['kode'] ?? null;
        if ($kode === null) {
            return 'Lokasi / Yang dicek diisi, tetapi shift hari itu kosong.';
        }
        $jamMasuk = DmsRosterMasterService::KODE[$kode][2] ?? null;
        if ($jamMasuk === null && $kode !== DmsRosterMasterService::KODE_KEGIATAN) {
            return 'Lokasi / Yang dicek diisi, tetapi shift hari itu "'.$kode.'" (bukan hari kerja).';
        }
        if ($lokasi !== null && mb_strlen($lokasi) > self::MAKS_LOKASI) {
            return 'Lokasi lebih dari '.self::MAKS_LOKASI.' karakter.';
        }
        if ($cek !== null && mb_strlen($cek) > self::MAKS_CEK) {
            return 'Yang dicek lebih dari '.self::MAKS_CEK.' karakter.';
        }

        return null;
    }

    /**
     * Baris judul = baris pertama (20 teratas) yang punya sel "SID"; kolom
     * "Isi" dicari di baris yang sama.
     *
     * @param  list<list<mixed>>  $rows
     * @return array{0:int, 1:int, 2:?int}
     */
    private static function cariJudul(array $rows): array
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
}
