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
 *                             bacaSheet + penugasan mentah per SID per urutan hari per slot
 *
 * Satu hari bisa beberapa lokasi: tiap orang punya slot bernomor
 * ("Lokasi 1"/"Yang dicek 1", "Lokasi 2"/"Yang dicek 2", …), satu baris
 * tabel per slot terisi. Label tanpa nomor ("Lokasi") = slot 1, sehingga
 * file template versi pertama tetap terbaca.
 *   cocokkan($mentah, $hasil) → validasi terhadap jadwal hasil bacaSheet
 *   simpan($uploadId, ...)  → insert, di dalam transaksi upload
 */
final class DmsRosterPenugasan
{
    public const TABEL = 'dms_roster_master_penugasan';

    /** Panjang total isi sel sesudah dirapikan (semua item digabung "; "). */
    public const MAKS_LOKASI = 500;

    public const MAKS_CEK = 500;

    /** Panjang satu item (satu lokasi / satu hal yang dicek). */
    public const MAKS_ITEM = 150;

    /** Item per sel (dipisah ; , atau baris baru). */
    public const MAKS_JUMLAH_ITEM = 10;

    /** Pemisah item saat disimpan. */
    public const PEMISAH = '; ';

    private const MAKS_GALAT = 50;

    /**
     * @param  list<list<mixed>>  $rows
     * @return array{rows: list<list<mixed>>, mentah: array<string, array<int, array<int, array{baris:int, lokasi?:string, cek?:string}>>>, galat: list<string>}|null
     *         mentah[sid][urutan hari][slot]
     */
    public static function pisah(array $rows): ?array
    {
        $rows = array_map('array_values', array_values($rows));
        [$barisJudul, $kolSid, $kolIsi] = self::cariJudul($rows);
        if ($kolIsi === null) {
            return null;
        }

        $keluar = [];
        $mentah = [];
        $galat = [];
        $sidKini = null;
        $barisSid = 0;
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
            [$jenis, $slot] = self::label((string) ($row[$kolIsi] ?? ''));
            if ($jenis === null) {
                // Baris Shift (atau baris tanpa label): ikut dibaca sebagai roster.
                if ($sid !== '') {
                    $sidKini = $sid;
                    $barisSid = $i + 1;
                }
                $keluar[] = $buang($row);

                continue;
            }

            for ($c = $kolIsi + 1; $c < count($row); $c++) {
                $isi = implode(self::PEMISAH, self::item((string) ($row[$c] ?? '')));
                if ($isi === '') {
                    continue;
                }
                if ($sidKini === null) {
                    $galat[] = 'Baris '.($i + 1).': baris "'.($row[$kolIsi]).'" berisi penugasan tetapi tidak ada baris Shift dengan SID di atasnya.';
                    break;
                }
                $urutan = $c - $kolIsi - 1;
                $mentah[$sidKini][$urutan][$slot] = ($mentah[$sidKini][$urutan][$slot] ?? ['baris' => $i + 1]) + [$jenis => $isi];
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
     * atau KG), panjang teks dibatasi. Satu baris hasil per slot terisi.
     *
     * @param  array<string, array<int, array<int, array{baris:int, lokasi?:string, cek?:string}>>>  $mentah
     * @param  array{tanggal: list<string>, karyawan: list<array{sid:string, jadwal: array<string, array{kode:string}>}>}  $hasil
     * @return array{galat: list<string>, baris: list<array{kode_sid:string, tanggal:string, urutan:int, lokasi:?string, yang_dicek:?string}>}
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
            foreach ($perHari as $urutan => $perSlot) {
                ksort($perSlot);
                $tgl = $hasil['tanggal'][$urutan] ?? null;
                $tempat = static fn (int $b, int $slot): string => 'Baris '.$b.' ('.$sid
                    .($tgl ? ' '.CarbonImmutable::parse($tgl)->format('d/m/Y') : '').', slot '.$slot.'): ';
                $pesanHari = self::galatHari((string) $sid, $tgl, $jadwal);
                foreach ($perSlot as $slot => $p) {
                    $lokasi = $p['lokasi'] ?? null;
                    $cek = $p['cek'] ?? null;
                    $pesan = $pesanHari ?? self::galatIsi($slot, $lokasi, $cek);
                    if ($pesan !== null) {
                        $galat[] = $tempat($p['baris'], $slot).$pesan;
                        if (count($galat) >= self::MAKS_GALAT) {
                            $galat[] = 'Pemeriksaan penugasan dihentikan setelah '.self::MAKS_GALAT.' kesalahan.';

                            return ['galat' => $galat, 'baris' => []];
                        }
                        if ($pesanHari !== null) {
                            break;  // satu pesan per hari cukup bila harinya sendiri salah
                        }

                        continue;
                    }
                    $baris[] = ['kode_sid' => (string) $sid, 'tanggal' => (string) $tgl, 'urutan' => $slot, 'lokasi' => $lokasi, 'yang_dicek' => $cek];
                }
            }
        }

        return ['galat' => $galat, 'baris' => $galat === [] ? $baris : []];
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
     * @param  array<string, array<string, array{kode:string}>>  $jadwal
     */
    private static function galatHari(string $sid, ?string $tgl, array $jadwal): ?string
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

        return null;
    }

    private static function galatIsi(int $slot, ?string $lokasi, ?string $cek): ?string
    {
        if ($lokasi === null && $slot > 1) {
            return '"Yang dicek '.$slot.'" diisi tetapi "Lokasi '.$slot.'" kosong.';
        }
        foreach (['Lokasi' => [$lokasi, self::MAKS_LOKASI], 'Yang dicek' => [$cek, self::MAKS_CEK]] as $nama => [$isi, $maks]) {
            if ($isi === null) {
                continue;
            }
            $item = explode(self::PEMISAH, $isi);
            if (count($item) > self::MAKS_JUMLAH_ITEM) {
                return $nama.' '.$slot.' berisi '.count($item).' item, maksimal '.self::MAKS_JUMLAH_ITEM.'.';
            }
            foreach ($item as $satu) {
                if (mb_strlen($satu) > self::MAKS_ITEM) {
                    return $nama.' '.$slot.' "'.mb_substr($satu, 0, 30).'…" lebih dari '.self::MAKS_ITEM.' karakter.';
                }
            }
            if (mb_strlen($isi) > $maks) {
                return $nama.' '.$slot.' total lebih dari '.$maks.' karakter.';
            }
        }

        return null;
    }

    /**
     * Label kolom "Isi" → [jenis, slot]: "Lokasi 2" → ['lokasi', 2],
     * "Yang dicek" → ['cek', 1]; "Shift" / lainnya → [null, 0].
     *
     * @return array{0:?string, 1:int}
     */
    private static function label(string $teks): array
    {
        $pola = '/^('.preg_quote(mb_strtolower(DmsRosterTimSafetyTemplate::BARIS_LOKASI), '/')
            .'|'.preg_quote(mb_strtolower(DmsRosterTimSafetyTemplate::BARIS_CEK), '/').')\s*(\d{0,2})$/u';
        if (preg_match($pola, mb_strtolower(trim(preg_replace('/\s+/u', ' ', $teks) ?? '')), $m) !== 1) {
            return [null, 0];
        }
        $slot = max(1, (int) ($m[2] ?: 1));

        return [$m[1] === mb_strtolower(DmsRosterTimSafetyTemplate::BARIS_LOKASI) ? 'lokasi' : 'cek', $slot];
    }

    /**
     * Pecah isi satu sel menjadi daftar item: pemisah titik koma, koma, atau
     * baris baru (Alt+Enter di Excel / Ctrl+Enter di Google Sheets). Dropdown
     * multi-pilih Google Sheets menulis "A, B", jadi ikut terbaca. Item kosong
     * dan duplikat (beda huruf besar/kecil) dibuang, urutan dipertahankan.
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
