<?php

declare(strict_types=1);

namespace App\Services\Dms\Roster;

use App\Models\DmsRosterMasterUpload;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Monitoring Daily Roster SOD (Safety Operations Department), per bulan.
 *
 * Per personil Tim Safety (DmsRosterTimSafety) per hari:
 *   - plan     kode shift dari roster DISETUJUI (roster disetujui terakhir menang)
 *              + lokasi penugasan (dms_roster_master_penugasan) dari roster yang sama;
 *   - aktual   tap RFID dan laporan SAP pelapor itu (ClickHouse
 *              obds.ch_rfid_sap_cuti_all_site, jenis_data RFID / SAP);
 *   - status   sesuai (kerja & hadir, atau off & tidak hadir), tidak_hadir,
 *              masuk_off, tanpa_plan, rencana (hari depan);
 *   - coverage lokasi penugasan yang punya ≥1 SAP pelapor itu di hari itu
 *              (dicocokkan lewat nama detail lokasi).
 * Hadir = ada tap RFID atau ada SAP di hari itu.
 */
final class DmsRosterSodMonitor
{
    public const JENIS_SAP = ['OBSERVASI', 'OBSERVASI AREA KRITIS', 'HAZARD', 'INSPEKSI', 'COACHING'];

    private const CACHE_DETIK = 600;

    private const TIMEOUT_DETIK = 60;

    private const SID_PER_QUERY = 500;

    private ?string $galat = null;

    public function __construct(
        private readonly DmsRosterTimSafety $tim,
        private readonly RfidClickHouseClient $ch,
    ) {}

    public function galatTerakhir(): ?string
    {
        return $this->galat;
    }

    /**
     * @return array<string, int>|null  site => jumlah personil
     */
    public function daftarSite(): ?array
    {
        return $this->tim->perSite();
    }

    /**
     * @return array<string, mixed>|null  null = personil tidak bisa dibaca
     */
    public function bulan(CarbonImmutable $bulan, string $site = ''): ?array
    {
        $personil = $this->tim->karyawan($site);
        if ($personil === null) {
            $this->galat = $this->tim->galatTerakhir();

            return null;
        }
        $awal = $bulan->startOfMonth();
        $kunci = 'dms_roster:sod_monitor:v1:'.$awal->format('Y-m').':'.md5($site);

        $hasil = Cache::get($kunci);
        if (is_array($hasil)) {
            return $hasil;
        }

        $akhir = $awal->endOfMonth()->startOfDay();
        $sids = array_values(array_unique(array_map(static fn (array $k): string => self::sid($k['sid']), $personil)));
        $plan = $this->plan($sids, $awal, $akhir);
        $aktual = $this->aktual($sids, $awal, $akhir);
        $hasil = self::susun($personil, $plan, $aktual ?? [], $awal, CarbonImmutable::today());
        $hasil['ch_gagal'] = $aktual === null;
        $hasil['tabel_penugasan'] = DmsRosterPenugasan::tabelAda();
        $hasil['dibuat'] = CarbonImmutable::now()->format('d/m/Y H:i');

        if ($aktual !== null) {
            Cache::put($kunci, $hasil, self::CACHE_DETIK);
        }

        return $hasil;
    }

    /**
     * Inti perhitungan (tanpa I/O).
     *
     * @param  list<array{sid:string,nama:string,perusahaan:string,jabatan:string,site:string}>  $personil
     * @param  array<string, array<string, array{kode:string, lokasi:list<string>}>>  $plan  sid => tgl => plan
     * @param  array<string, array<string, array{rfid:int, sap:int, lokasi:array<string,int>}>>  $aktual  sid => tgl => aktual (lokasi = nama ternormal => jumlah SAP)
     * @return array{hari: list<string>, personil: list<array<string, mixed>>, harian: array<string, array<string, int>>, ringkasan: array<string, int|float|null>}
     */
    public static function susun(array $personil, array $plan, array $aktual, CarbonImmutable $awal, CarbonImmutable $hariIni): array
    {
        $hari = [];
        for ($d = $awal->startOfMonth(); $d->month === $awal->month; $d = $d->addDay()) {
            $hari[] = $d->toDateString();
        }
        $kini = $hariIni->toDateString();
        $nol = ['kerja' => 0, 'hadir' => 0, 'tidak_hadir' => 0, 'masuk_off' => 0, 'tanpa_plan' => 0, 'tugas' => 0, 'cover' => 0, 'sap' => 0, 'sap_tugas' => 0];
        $harian = array_fill_keys($hari, $nol);
        $ring = $nol + ['personil' => count($personil), 'dinilai' => 0, 'sesuai' => 0];
        $orang = [];

        foreach ($personil as $k) {
            $sid = self::sid($k['sid']);
            $baris = ['sid' => $sid, 'nama' => $k['nama'], 'site' => $k['site'], 'jabatan' => $k['jabatan'], 'hari' => [],
                'total' => ['kerja' => 0, 'hadir' => 0, 'tugas' => 0, 'cover' => 0, 'sap' => 0]];
            foreach ($hari as $tgl) {
                $p = $plan[$sid][$tgl] ?? null;
                $a = $aktual[$sid][$tgl] ?? ['rfid' => 0, 'sap' => 0, 'lokasi' => []];
                $sel = self::sel($p, $a, $tgl > $kini);
                $baris['hari'][$tgl] = $sel;
                if ($sel['status'] === 'rencana') {
                    continue;
                }

                $tambah = self::hitungan($sel);
                foreach ($tambah as $kunci => $n) {
                    $harian[$tgl][$kunci] += $n;
                    $ring[$kunci] += $n;
                    if (isset($baris['total'][$kunci])) {
                        $baris['total'][$kunci] += $n;
                    }
                }
                if ($sel['status'] !== 'tanpa_plan') {
                    $ring['dinilai']++;
                    $ring['sesuai'] += in_array($sel['status'], ['sesuai', 'sesuai_off'], true) ? 1 : 0;
                }
            }
            $orang[] = $baris;
        }

        $ring['persen_sesuai'] = self::persen($ring['sesuai'], $ring['dinilai']);
        $ring['persen_hadir'] = self::persen($ring['hadir'], $ring['kerja']);
        $ring['persen_cover'] = self::persen($ring['cover'], $ring['tugas']);

        return ['hari' => $hari, 'personil' => $orang, 'harian' => $harian, 'ringkasan' => $ring];
    }

    /**
     * @param  array{kode:string, lokasi:list<string>}|null  $p
     * @param  array{rfid:int, sap:int, lokasi:array<string,int>}  $a
     * @return array{kode:?string, kerja:bool, hadir:bool, rfid:int, sap:int, tugas:list<array{lokasi:string, sap:int}>, status:string}
     */
    private static function sel(?array $p, array $a, bool $depan): array
    {
        $kode = $p['kode'] ?? null;
        $kerja = $kode !== null && self::hariKerja($kode);
        $tugas = [];
        foreach ($p['lokasi'] ?? [] as $l) {
            $tugas[] = ['lokasi' => $l, 'sap' => (int) ($a['lokasi'][self::normal($l)] ?? 0)];
        }
        $hadir = $a['rfid'] > 0 || $a['sap'] > 0;
        $status = match (true) {
            $depan => 'rencana',
            $kode === null => 'tanpa_plan',
            $kerja => $hadir ? 'sesuai' : 'tidak_hadir',
            default => $hadir ? 'masuk_off' : 'sesuai_off',
        };

        return ['kode' => $kode, 'kerja' => $kerja, 'hadir' => $hadir, 'rfid' => $a['rfid'], 'sap' => $a['sap'], 'tugas' => $tugas, 'status' => $status];
    }

    /**
     * Sumbangan satu sel (hari lampau / hari ini) ke hitungan harian & ringkasan.
     *
     * @param  array{kerja:bool, hadir:bool, sap:int, tugas:list<array{lokasi:string, sap:int}>, status:string}  $sel
     * @return array<string, int>
     */
    private static function hitungan(array $sel): array
    {
        if ($sel['status'] === 'tanpa_plan') {
            return ['sap' => $sel['sap'], 'tanpa_plan' => 1];
        }

        return [
            'sap' => $sel['sap'],
            'kerja' => (int) $sel['kerja'],
            'hadir' => (int) ($sel['kerja'] && $sel['hadir']),
            'tidak_hadir' => (int) ($sel['kerja'] && ! $sel['hadir']),
            'masuk_off' => (int) (! $sel['kerja'] && $sel['hadir']),
            'tugas' => count($sel['tugas']),
            'cover' => count(array_filter($sel['tugas'], static fn (array $t): bool => $t['sap'] > 0)),
            'sap_tugas' => array_sum(array_column($sel['tugas'], 'sap')),
        ];
    }

    public static function hariKerja(string $kode): bool
    {
        return (DmsRosterMasterService::KODE[$kode][2] ?? null) !== null || $kode === DmsRosterMasterService::KODE_KEGIATAN;
    }

    /** Nama lokasi ternormal untuk mencocokkan penugasan dengan SAP. */
    public static function normal(string $lokasi): string
    {
        return mb_strtolower(DmsRosterLokasiSite::bersihkan($lokasi));
    }

    private static function sid(string $sid): string
    {
        return strtoupper(trim($sid));
    }

    private static function persen(int $a, int $b): ?float
    {
        return $b > 0 ? round($a * 100 / $b, 1) : null;
    }

    /**
     * Plan disetujui (roster disetujui terakhir menang per SID+tanggal) beserta
     * lokasi penugasan dari roster pemenang itu.
     *
     * @param  list<string>  $sids
     * @return array<string, array<string, array{kode:string, lokasi:list<string>}>>
     */
    private function plan(array $sids, CarbonImmutable $awal, CarbonImmutable $akhir): array
    {
        if ($sids === []) {
            return [];
        }
        $plan = [];
        foreach (array_chunk($sids, self::SID_PER_QUERY) as $potong) {
            $rows = DB::table('dms_roster_master_jadwal as j')
                ->join('dms_roster_master_upload as u', 'u.id', '=', 'j.upload_id')
                ->where('u.status', DmsRosterMasterUpload::STATUS_APPROVED)
                ->whereBetween('j.tanggal', [$awal->toDateString(), $akhir->toDateString()])
                ->whereIn(DB::raw('UPPER(TRIM(j.kode_sid))'), $potong)
                ->orderByRaw('COALESCE(u.direview_pada, u.created_at)')
                ->orderBy('u.id')
                ->get(['j.upload_id', 'j.kode_sid', 'j.tanggal', 'j.kode']);
            foreach ($rows as $r) {
                $tgl = CarbonImmutable::parse((string) $r->tanggal)->toDateString();
                $plan[self::sid((string) $r->kode_sid)][$tgl] = ['kode' => (string) $r->kode, 'upload' => (int) $r->upload_id, 'lokasi' => []];
            }
        }

        if (! DmsRosterPenugasan::tabelAda() || $plan === []) {
            return $plan;
        }
        foreach (array_chunk($sids, self::SID_PER_QUERY) as $potong) {
            $rows = DB::table(DmsRosterPenugasan::TABEL)
                ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
                ->whereIn(DB::raw('UPPER(TRIM(kode_sid))'), $potong)
                ->orderBy('urutan')
                ->get(['upload_id', 'kode_sid', 'tanggal', 'lokasi']);
            foreach ($rows as $r) {
                $sid = self::sid((string) $r->kode_sid);
                $tgl = CarbonImmutable::parse((string) $r->tanggal)->toDateString();
                $lokasi = trim((string) $r->lokasi);
                // Hanya penugasan dari roster yang berlaku hari itu.
                if ($lokasi !== '' && ($plan[$sid][$tgl]['upload'] ?? null) === (int) $r->upload_id) {
                    $plan[$sid][$tgl]['lokasi'][] = $lokasi;
                }
            }
        }

        return $plan;
    }

    /**
     * @param  list<string>  $sids
     * @return array<string, array<string, array{rfid:int, sap:int, lokasi:array<string,int>}>>|null
     */
    private function aktual(array $sids, CarbonImmutable $awal, CarbonImmutable $akhir): ?array
    {
        $hasil = [];
        $jenis = implode(',', array_map(RfidClickHouseClient::quote(...), self::JENIS_SAP));
        $dari = RfidClickHouseClient::quote($awal->format('Y-m-d 00:00:00'));
        $sampai = RfidClickHouseClient::quote($akhir->addDay()->format('Y-m-d 00:00:00'));
        try {
            foreach (array_chunk($sids, self::SID_PER_QUERY) as $potong) {
                $daftar = implode(',', array_map(RfidClickHouseClient::quote(...), $potong));
                $rows = $this->ch->select(<<<SQL
                    SELECT upperUTF8(trimBoth(kode_sid_pelapor)) AS sid,
                           toString(toDate(`date time`)) AS tgl,
                           if(jenis_data = 'RFID', '', trimBoth(ifNull(`detail lokasi`, ''))) AS lokasi,
                           countIf(jenis_data = 'RFID') AS rfid,
                           countIf(jenis_data IN ({$jenis})) AS sap
                    FROM obds.ch_rfid_sap_cuti_all_site
                    WHERE `date time` >= toDateTime({$dari}, 'UTC')
                      AND `date time` < toDateTime({$sampai}, 'UTC')
                      AND upperUTF8(trimBoth(ifNull(kode_sid_pelapor, ''))) IN ({$daftar})
                      AND (jenis_data = 'RFID' OR jenis_data IN ({$jenis}))
                    GROUP BY sid, tgl, lokasi
                    SQL, self::TIMEOUT_DETIK);
                foreach ($rows as $r) {
                    $sid = (string) $r['sid'];
                    $tgl = (string) $r['tgl'];
                    $hasil[$sid][$tgl] ??= ['rfid' => 0, 'sap' => 0, 'lokasi' => []];
                    $hasil[$sid][$tgl]['rfid'] += (int) $r['rfid'];
                    $hasil[$sid][$tgl]['sap'] += (int) $r['sap'];
                    $lokasi = (string) $r['lokasi'];
                    if ($lokasi !== '' && (int) $r['sap'] > 0) {
                        $n = self::normal($lokasi);
                        $hasil[$sid][$tgl]['lokasi'][$n] = ($hasil[$sid][$tgl]['lokasi'][$n] ?? 0) + (int) $r['sap'];
                    }
                }
            }
        } catch (\Throwable $e) {
            $this->galat = 'Data RFID/SAP (ClickHouse) gagal dibaca: '.$e->getMessage();
            Log::warning('DmsRosterSodMonitor: '.$this->galat);

            return null;
        }

        return $hasil;
    }
}
