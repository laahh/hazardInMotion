<?php

declare(strict_types=1);

namespace App\Services\Ohs360;

use App\Services\SportEvaluation\RfidClickHouseClient;
use Carbon\CarbonImmutable;

/**
 * Pembaca ClickHouse untuk monitoring orang OHS 360 (hanya SELECT).
 *
 * `date time` di ch_rfid_sap_cuti_all_site berisi angka jam WITA tanpa zona,
 * jadi dibandingkan apa adanya; `event_time` DMS berisi UTC.
 */
class Ohs360OrangReader
{
    public const HARI_JEJAK = 14;

    private const TIMEOUT = 60;

    private const TABEL = 'obds.ch_rfid_sap_cuti_all_site';

    private const SAP = "'OBSERVASI','OBSERVASI AREA KRITIS','INSPEKSI','HAZARD','COACHING'";

    public function __construct(private readonly RfidClickHouseClient $ch) {}

    /** @return list<array<string, mixed>> sid, kode, status, kerja */
    public function roster(Ohs360Shift $s): array
    {
        $tgl = RfidClickHouseClient::quote($s->tanggal->toDateString());

        return $this->ch->select(<<<SQL
            SELECT upper(trim(ifNull(r.sid, ''))) AS kunci, any(r.kode_roster) AS kode,
                   any(r.status_roster) AS status, max(r.is_hari_kerja) AS kerja
            FROM obds.vw_roster_harian AS r
            WHERE r.tanggal = toDate({$tgl})
            GROUP BY kunci HAVING kunci != ''
            SQL, self::TIMEOUT);
    }

    /** @return list<array<string, mixed>> tap RFID dan jumlah SAP per orang */
    public function aktivitas(Ohs360Shift $s): array
    {
        $siang = $this->antara($s->jendelaMasuk(Ohs360Shift::SIANG));
        $malam = $this->antara($s->jendelaMasuk(Ohs360Shift::MALAM));
        $ini = $this->antara($s->jendelaMasuk());
        $keluar = $this->antara($s->jendelaKeluar());
        $kerja = $this->antara($s->jendelaKerja());
        $semua = $this->antara([$s->tanggal->setTime(4, 0), $s->tanggal->addDay()->setTime(11, 0)]);
        $in = "jenis_data = 'RFID' AND `status_checkin_out RFID` = 'CHECK IN'";
        $out = "jenis_data = 'RFID' AND `status_checkin_out RFID` = 'CHECK OUT'";
        $sap = self::SAP;
        $tabel = self::TABEL;

        return $this->ch->select(<<<SQL
            SELECT upper(trim(ifNull(kode_sid_pelapor, ''))) AS kunci,
                   countIf({$in} AND {$siang}) AS n_siang,
                   countIf({$in} AND {$malam}) AS n_malam,
                   toString(minIf(`date time`, {$in} AND {$ini})) AS masuk,
                   toString(maxIf(`date time`, {$in} AND {$keluar})) AS masuk_akhir,
                   toString(maxIf(`date time`, {$out} AND {$keluar})) AS keluar,
                   argMinIf(ifNull(`site RFID`, ''), `date time`, {$in} AND {$ini}) AS site_rfid,
                   argMinIf(ifNull(`pintu_gate RFID`, ''), `date time`, {$in} AND {$ini}) AS gate,
                   uniqExactIf(task, jenis_data IN ({$sap}) AND ifNull(status, '') != 'BUKAN TEMUAN' AND {$kerja}) AS sap
            FROM {$tabel}
            WHERE {$semua} AND (jenis_data = 'RFID' OR jenis_data IN ({$sap}))
            GROUP BY kunci HAVING kunci != ''
            SQL, self::TIMEOUT);
    }

    /** @return list<array<string, mixed>> SID yang pernah check-in dalam HARI_JEJAK hari sebelum shift */
    public function jejak(Ohs360Shift $s): array
    {
        $mulai = $s->jendelaMasuk()[0];
        $rentang = $this->antara([$mulai->subDays(self::HARI_JEJAK), $mulai]);
        $tabel = self::TABEL;

        return $this->ch->select(<<<SQL
            SELECT DISTINCT upper(trim(ifNull(kode_sid_pelapor, ''))) AS kunci
            FROM {$tabel}
            WHERE jenis_data = 'RFID' AND `status_checkin_out RFID` = 'CHECK IN' AND {$rentang}
            SQL, self::TIMEOUT);
    }

    /** @return list<array<string, mixed>> identitas orang yang ada di roster atau punya aktivitas */
    public function karyawan(Ohs360Shift $s): array
    {
        $tgl = RfidClickHouseClient::quote($s->tanggal->toDateString());
        $rentang = $this->antara([$s->tanggal->setTime(4, 0), $s->tanggal->addDay()->setTime(4, 0)]);
        $tabel = self::TABEL;

        return $this->ch->select(<<<SQL
            SELECT upper(trim(ifNull(k.kode_sid, ''))) AS kunci, any(ifNull(k.nama, '')) AS nm,
                   any(ifNull(k.nama_perusahaan, '')) AS pt, any(ifNull(k.site_dedicated, '')) AS site,
                   any(ifNull(k.jabatan_fungsional, '')) AS jabatan, any(ifNull(k.status_permit, '')) AS permit
            FROM obds.bep_vw_safety_all_karyawan AS k
            WHERE upper(trim(ifNull(k.kode_sid, ''))) IN (
                SELECT upper(trim(ifNull(sid, ''))) FROM obds.vw_roster_harian WHERE tanggal = toDate({$tgl})
                UNION ALL
                SELECT upper(trim(ifNull(kode_sid_pelapor, ''))) FROM {$tabel} WHERE jenis_data = 'RFID' AND {$rentang}
            )
            GROUP BY kunci HAVING kunci != ''
            SQL, self::TIMEOUT);
    }

    /** @return list<array<string, mixed>> layer pengawas, dan status banned hari kerja sebelumnya */
    public function bearc(Ohs360Shift $s): array
    {
        $kini = RfidClickHouseClient::quote($s->tanggal->toDateString());
        $lalu = RfidClickHouseClient::quote($s->tanggal->subDay()->toDateString());

        return $this->ch->select(<<<SQL
            SELECT upper(trim(ifNull(`sid pelapor all karyawan`, ''))) AS kunci,
                   argMax(`layer pengawasan`, `tanggal kerja`) AS layer,
                   maxIf(is_banned, `tanggal kerja` = toDate({$lalu})) AS banned,
                   anyIf(`status banned`, `tanggal kerja` = toDate({$lalu}) AND is_banned = 1) AS alasan
            FROM obds.ch_banned_layer_daily
            WHERE `tanggal kerja` IN (toDate({$lalu}), toDate({$kini}))
            GROUP BY kunci HAVING kunci != ''
            SQL, self::TIMEOUT);
    }

    /** @return list<array<string, mixed>> true alert fatigue DMS per driver dalam jam kerja shift */
    public function fatigue(Ohs360Shift $s): array
    {
        [$a, $b] = array_map(
            static fn (CarbonImmutable $w): string => RfidClickHouseClient::quote($w->utc()->format('Y-m-d H:i:s')),
            $s->jendelaKerja(),
        );

        return $this->ch->select(<<<SQL
            SELECT upper(trim(ifNull(a.driver_sid, ''))) AS kunci, uniqExact(a.id) AS n
            FROM dms_consolidation.dms_alert AS a
            INNER JOIN dms_consolidation.dms_alert_mapping AS m ON m.id = a.alert_name_mapping_id
            WHERE a.event_time >= toDateTime({$a}, 'UTC') AND a.event_time < toDateTime({$b}, 'UTC')
              AND a.l1_context_status = true AND m.name IN ('Menguap', 'Menutup Mata')
            GROUP BY kunci HAVING kunci != ''
            SQL, self::TIMEOUT);
    }

    /** @param array{0: CarbonImmutable, 1: CarbonImmutable} $rentang */
    private function antara(array $rentang): string
    {
        [$a, $b] = array_map(static fn (CarbonImmutable $w): string => RfidClickHouseClient::quote($w->format('Y-m-d H:i:s')), $rentang);

        return "(`date time` >= toDateTime({$a}, 'UTC') AND `date time` < toDateTime({$b}, 'UTC'))";
    }
}
