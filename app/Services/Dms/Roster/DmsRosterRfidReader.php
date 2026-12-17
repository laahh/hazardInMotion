<?php

declare(strict_types=1);

namespace App\Services\Dms\Roster;

use App\Services\PembatasanLV\PembatasanLVOlapQuery;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Carbon\CarbonImmutable;

/**
 * Query baca-saja ke tap RFID untuk kartu aturan banned di Ringkasan Roster.
 *
 * Sumber tap: ClickHouse obds.aaj_vw_checkinout_rfid (selalu sampai hari
 * berjalan), BUKAN lagi Postgres bcsid.mv_checkinout_rfid — materialized view
 * itu berhenti ter-refresh, sehingga hari-hari terakhir terbaca "tidak ada
 * scan", jadi cuti > 5 hari, dan semua kartu (> 70 hari, > 13 hari beruntun,
 * 12 jam, mapping) menjadi 0. Sinkronisasi historis (DmsRosterSyncService
 * Tahap 3) sudah lebih dulu pindah ke tabel yang sama.
 * Pencarian karyawan aktif (cariKaryawanAktif) tetap ke Postgres OLAP.
 *
 * Pemasangan check-in ↔ check-out di semua query ini sama: sebuah CHECK IN
 * berpasangan dengan tap berikutnya bila tap itu CHECK OUT dan jaraknya
 * < 24 jam. Dengan begitu check-out pagi milik shift malam kemarin tidak
 * tertukar ke shift hari ini.
 */
final class DmsRosterRfidReader
{
    private const TABEL = 'obds.aaj_vw_checkinout_rfid';

    /** SID per query: IN-list tetap jauh di bawah max_query_size (256 KB). */
    private const SID_PER_QUERY = 2000;

    public function __construct(
        private readonly PembatasanLVOlapQuery $olap,
        private readonly RfidClickHouseClient $ch,
    ) {}

    /**
     * Kode shift per hari per SID dari CHECK IN pertama: offset hari => 'P'|'M'
     * (offset dihitung dari $awal).
     *
     * Jendela dipecah per N hari (reg_live.potongan_hari, default 30) dan
     * SID dipecah per SID_PER_QUERY, jadi tiap query tetap kecil.
     *
     * @param  list<string>|null  $sids  null = semua SID (hanya untuk uji/diagnosa).
     * @param  (callable(string, float, int): void)|null  $lapor  dipanggil per potongan: rentang, detik, jumlah SID.
     * @return array<string, array<int, string>>
     */
    public function kodeHarian(CarbonImmutable $awal, CarbonImmutable $hariIni, ?array $sids = null, ?callable $lapor = null): array
    {
        $potongan = max(7, (int) config('dms_roster.reg_live.potongan_hari', 30));
        $batasAkhir = $hariIni->addDay();
        $out = [];

        for ($dari = $awal; $dari->lt($batasAkhir); $dari = $dari->addDays($potongan)) {
            $sampai = $dari->addDays($potongan)->min($batasAkhir);
            $mulai = microtime(true);
            $hasil = $this->kodeHarianRentang($awal, $dari, $sampai, $sids);

            foreach ($hasil as $sid => $hari) {
                // + menjaga isi lama; rentang tidak beririsan, jadi tak ada tumpang.
                $out[$sid] = ($out[$sid] ?? []) + $hari;
            }

            if ($lapor !== null) {
                $lapor($dari->toDateString().' … '.$sampai->subDay()->toDateString(), microtime(true) - $mulai, count($hasil));
            }
        }

        return $out;
    }

    /**
     * Satu potongan [$dari, $sampai) dari kodeHarian(). ClickHouse mengirim
     * per SID daftar "offset+kode" hanya untuk hari yang ada check-in-nya;
     * offset dihitung langsung dari $awal.
     *
     * @param  list<string>|null  $sids
     * @return array<string, array<int, string>>
     */
    private function kodeHarianRentang(CarbonImmutable $awal, CarbonImmutable $dari, CarbonImmutable $sampai, ?array $sids): array
    {
        $out = [];
        $this->perPotonganSid($sids, function (string $filterSid) use ($awal, $dari, $sampai, &$out): void {
            $rows = $this->pilih(
                'SELECT sid AS kode_sid, arrayStringConcat(groupArray(concat(toString(o), k)), \',\') AS pola
                 FROM (
                     SELECT trimBoth(kode_sid) AS sid,
                            dateDiff(\'day\', toDate('.$this->q($awal->toDateString()).'), toDate(date)) AS o,
                            if(min(toHour(date) * 60 + toMinute(date)) < '.(int) config('dms_roster.populasi.batas_menit_pagi', 720).', \'P\', \'M\') AS k
                     FROM '.self::TABEL.'
                     WHERE '.$this->syaratLolos().'
                       AND status_checkin_out = \'CHECK IN\'
                       AND date >= '.$this->q($dari->toDateTimeString()).'
                       AND date < '.$this->q($sampai->toDateTimeString()).'
                       '.$filterSid.'
                     GROUP BY sid, o
                 )
                 GROUP BY sid',
            );

            foreach ($rows as $row) {
                $hari = [];
                foreach (explode(',', (string) $row['pola']) as $item) {
                    if ($item !== '') {
                        $hari[(int) substr($item, 0, -1)] = substr($item, -1);
                    }
                }
                $out[(string) $row['kode_sid']] = $hari;
            }
        });

        return $out;
    }

    /**
     * Literal array Postgres untuk parameter ANY(?::text[]). Setiap elemen
     * dikutip & di-escape, jadi aman untuk SID apa pun.
     *
     * @param  list<string>  $nilai
     */
    public static function arrayPg(array $nilai): string
    {
        return '{'.implode(',', array_map(
            static fn (string $v): string => '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $v).'"',
            $nilai,
        )).'}';
    }

    /**
     * Shift lengkap terakhir per SID (check-in ≥ $awal) beserta gate-nya, dan
     * berapa shift dalam rentang itu yang melebihi $maksJam.
     *
     * @param  list<string>|null  $sids  Batasi ke SID yang dinilai (lihat kodeHarian()).
     * @return array<string, array{masuk:string,keluar:string,gate_in:string,gate_out:string,n_lebih:int,n_shift:int}>
     */
    public function shiftTerakhir(CarbonImmutable $awal, CarbonImmutable $hariIni, int $maksJam, ?array $sids = null): array
    {
        $out = [];
        $this->perPotonganSid($sids, function (string $filterSid) use ($awal, $hariIni, $maksJam, &$out): void {
            $rows = $this->pilih(
                'SELECT kode_sid,
                        '.$this->fmt('argMax(t, t)').' AS masuk,
                        '.$this->fmt('argMax(nt, t)').' AS keluar,
                        argMax(g, t) AS gate_in,
                        argMax(ng, t) AS gate_out,
                        countIf(dateDiff(\'second\', t, nt) > '.($maksJam * 3600).') AS n_lebih,
                        count() AS n_shift
                 FROM ('.$this->pasangan($awal, $hariIni, $filterSid).')
                 GROUP BY kode_sid',
            );

            foreach ($rows as $row) {
                $out[(string) $row['kode_sid']] = [
                    'masuk' => (string) $row['masuk'],
                    'keluar' => (string) $row['keluar'],
                    'gate_in' => trim((string) ($row['gate_in'] ?? '')) ?: '—',
                    'gate_out' => trim((string) ($row['gate_out'] ?? '')) ?: '—',
                    'n_lebih' => (int) $row['n_lebih'],
                    'n_shift' => (int) $row['n_shift'],
                ];
            }
        });

        return $out;
    }

    /**
     * Durasi kerja per hari per SID: CHECK IN yang langsung disusul CHECK OUT
     * (< 24 jam), sama dengan pemasangan di shiftTerakhir(). Hari dengan
     * beberapa shift memakai yang terpanjang.
     *
     * @param  list<string>  $sids
     * @return array<string, array<int, int>>  SID => [offset hari dari $awal => menit]
     */
    public function durasiHarian(CarbonImmutable $awal, CarbonImmutable $hariIni, array $sids): array
    {
        return $sids === [] ? [] : $this->menitPerHari(
            $awal, $awal, $hariIni, $sids, 'intDiv(max(dateDiff(\'second\', t, nt)), 60)',
        );
    }

    /**
     * Total waktu di site per hari per SID: check-in PERTAMA → check-out
     * TERAKHIR dari pasangan CHECK IN → CHECK OUT (< 24 jam) yang check-in-nya
     * pada tanggal itu. Beda dengan durasiHarian() (pasangan terpanjang):
     * tap ganda di gate mess/pos tidak membuat hari kerja penuh terbaca
     * singkat. Dipakai pengecualian hari ke-14 (DmsRosterHariSingkat).
     *
     * @param  list<string>  $sids
     * @return array<string, array<int, int>>  SID => [offset hari dari $awal => menit]
     */
    public function rentangHarian(CarbonImmutable $awal, CarbonImmutable $dari, CarbonImmutable $hariIni, array $sids): array
    {
        return $sids === [] ? [] : $this->menitPerHari(
            $awal, $dari, $hariIni, $sids, 'intDiv(dateDiff(\'second\', min(t), max(nt)), 60)',
        );
    }

    /**
     * Seluruh tap satu SID (±2 tap/hari).
     *
     * @return list<array{waktu:string,jenis:string,gate:string,lolos:bool}>
     */
    public function tapKaryawan(string $sid, CarbonImmutable $awal, CarbonImmutable $hariIni): array
    {
        $rows = $this->pilih(
            'SELECT '.$this->fmt('date').' AS waktu, status_checkin_out AS jenis, pintu_gate AS gate,
                    '.$this->syaratLolos().' AS lolos
             FROM '.self::TABEL.'
             WHERE trimBoth(kode_sid) = '.$this->q(trim($sid)).'
               AND date >= '.$this->q($awal->toDateTimeString()).'
               AND date < '.$this->q($hariIni->addDays(2)->toDateTimeString()).'
             ORDER BY date',
        );

        return array_map(static fn (array $r): array => [
            'waktu' => (string) $r['waktu'],
            'jenis' => strtoupper(trim((string) $r['jenis'])),
            'gate' => trim((string) ($r['gate'] ?? '')) ?: '—',
            'lolos' => (bool) $r['lolos'],
        ], $rows);
    }

    /**
     * Cari di SELURUH karyawan aktif (populasi.view_karyawan), bukan hanya
     * populasi roster. View ini tidak boleh diberi WHERE langsung: predikat
     * terdorong ke m_karyawan (6 GB) dan query melewati 30 detik. CTE
     * MATERIALIZED memblokir pushdown, jadi view dibaca utuh (±6 dtk) lalu
     * disaring di Postgres — yang dikirim hanya baris yang cocok. View memuat
     * kode_sid ganda, jadi baris pertama per SID yang menang.
     *
     * @return list<object{kode_sid:string,nik:string,nama:string,jabatan:?string,perusahaan:?string,site:?string}>
     */
    public function cariKaryawanAktif(string $teks, int $batas): array
    {
        $view = (string) config('dms_roster.populasi.view_karyawan', 'bcsid.bep_vw_safety_karyawan_aktif');
        $persis = mb_strtoupper($teks);
        $mirip = '%'.addcslashes($teks, '%_\\').'%';

        return $this->olap->select(
            "WITH k AS MATERIALIZED (
                 SELECT trim(kode_sid) AS kode_sid, trim(nik::text) AS nik, nama,
                        jabatan_struktural AS jabatan, nama_perusahaan AS perusahaan, site_dedicated AS site
                 FROM {$view}
             )
             SELECT * FROM (
                 SELECT DISTINCT ON (kode_sid) * FROM k
                 WHERE kode_sid <> ''
                   AND (upper(kode_sid) = ? OR nik = ? OR nama ILIKE ? OR kode_sid ILIKE ?)
                 ORDER BY kode_sid
             ) d
             ORDER BY (upper(kode_sid) = ? OR nik = ?) DESC, nama
             LIMIT ?",
            [$persis, $teks, $mirip, $mirip, $persis, $teks, $batas],
            // ±6 dtk di Postgres; PembatasanLVOlapQuery membatasi maks 20 dtk.
            (int) config('dms_roster.reg_live.timeout_cari_ms', 20000),
        );
    }

    /**
     * Nama & perusahaan terakhir satu SID menurut tap RFID — cadangan untuk
     * SID yang punya tap tapi tidak ada di view karyawan aktif.
     *
     * @return object{nama:string,perusahaan:?string}|null
     */
    public function identitasDariRfid(string $sid, CarbonImmutable $awal): ?object
    {
        $rows = $this->pilih(
            'SELECT nama_karyawan AS nama, nama_perusahaan AS perusahaan
             FROM '.self::TABEL.'
             WHERE trimBoth(kode_sid) = '.$this->q(trim($sid)).'
               AND date >= '.$this->q($awal->toDateTimeString()).'
             ORDER BY date DESC
             LIMIT 1',
        );

        return isset($rows[0]) ? (object) $rows[0] : null;
    }

    private function statusLolos(): string
    {
        return strtoupper((string) config('dms_roster.populasi.status_lolos_scan', 'PASSED'));
    }

    /**
     * Pasangan CHECK IN → tap berikutnya bila itu CHECK OUT dan < 24 jam,
     * dengan check-in di [$dari, $hariIni]. Check-out dibaca sampai sehari
     * sesudah hari ini supaya shift malam hari ini ikut terbaca.
     */
    private function pasangan(CarbonImmutable $dari, CarbonImmutable $hariIni, string $filterSid): string
    {
        return 'SELECT kode_sid, t, g, nt, ng
                FROM (
                    SELECT trimBoth(kode_sid) AS kode_sid,
                           date AS t, pintu_gate AS g, status_checkin_out AS j,
                           leadInFrame(date) OVER w AS nt,
                           leadInFrame(status_checkin_out) OVER w AS nj,
                           leadInFrame(pintu_gate) OVER w AS ng
                    FROM '.self::TABEL.'
                    WHERE '.$this->syaratLolos().'
                      AND status_checkin_out IN (\'CHECK IN\', \'CHECK OUT\')
                      AND date >= '.$this->q($dari->toDateTimeString()).'
                      AND date < '.$this->q($hariIni->addDays(2)->toDateTimeString()).'
                      AND kode_sid IS NOT NULL
                      AND trimBoth(kode_sid) <> \'\'
                      '.$filterSid.'
                    WINDOW w AS (PARTITION BY trimBoth(kode_sid) ORDER BY date
                                 ROWS BETWEEN UNBOUNDED PRECEDING AND UNBOUNDED FOLLOWING)
                )
                WHERE j = \'CHECK IN\'
                  AND nj = \'CHECK OUT\'
                  AND dateDiff(\'second\', t, nt) < 86400
                  AND t < '.$this->q($hariIni->addDay()->toDateTimeString());
    }

    /**
     * @param  list<string>  $sids
     * @return array<string, array<int, int>>
     */
    private function menitPerHari(CarbonImmutable $awal, CarbonImmutable $dari, CarbonImmutable $hariIni, array $sids, string $ekspresiMenit): array
    {
        $out = [];
        $this->perPotonganSid($sids, function (string $filterSid) use ($awal, $dari, $hariIni, $ekspresiMenit, &$out): void {
            $rows = $this->pilih(
                'SELECT kode_sid,
                        dateDiff(\'day\', toDate('.$this->q($awal->toDateString()).'), toDate(t)) AS o,
                        '.$ekspresiMenit.' AS menit
                 FROM ('.$this->pasangan($dari, $hariIni, $filterSid).')
                 GROUP BY kode_sid, o',
            );
            foreach ($rows as $row) {
                $out[(string) $row['kode_sid']][(int) $row['o']] = (int) $row['menit'];
            }
        });

        return $out;
    }

    /**
     * Jalankan $kerja per potongan daftar SID (IN-list ribuan SID bisa
     * melewati max_query_size ClickHouse). null = tanpa filter SID.
     *
     * @param  list<string>|null  $sids
     * @param  callable(string): void  $kerja  menerima potongan "AND trimBoth(kode_sid) IN (...)"
     */
    private function perPotonganSid(?array $sids, callable $kerja): void
    {
        if ($sids === null) {
            $kerja('');

            return;
        }
        foreach (array_chunk(array_values(array_unique(array_map('trim', $sids))), self::SID_PER_QUERY) as $potongan) {
            $kerja('AND trimBoth(kode_sid) IN ('.implode(',', array_map(fn (string $s): string => $this->q($s), $potongan)).')');
        }
    }

    private function syaratLolos(): string
    {
        return 'upperUTF8(trimBoth(ifNull(status_passed, \'\'))) = '.$this->q($this->statusLolos());
    }

    private function fmt(string $ekspresi): string
    {
        return 'formatDateTime('.$ekspresi.', \'%Y-%m-%d %H:%i:%S\')';
    }

    private function q(string $nilai): string
    {
        return RfidClickHouseClient::quote($nilai);
    }

    /**
     * select() ke ClickHouse OBDS. Galat (koneksi, sintaks, timeout) diteruskan
     * sebagai RuntimeException dan ditangkap pemanggil.
     *
     * @return list<array<string, mixed>>
     */
    private function pilih(string $sql): array
    {
        return $this->ch->select($sql, max(5, intdiv($this->timeout(), 1000)));
    }

    private function timeout(): int
    {
        return (int) config('dms_roster.reg_live.timeout_ms', 20000);
    }
}
