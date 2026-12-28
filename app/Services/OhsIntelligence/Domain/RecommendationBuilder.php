<?php

namespace App\Services\OhsIntelligence\Domain;

use App\Services\OhsIntelligence\OhsIntelligenceSiteNames;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Illuminate\Support\Facades\DB;

class RecommendationBuilder
{
    private const DOMAIN = 'rec';

    private const DUE_STATUSES = ['OPEN', 'PROGRESS', 'REJECT 2', 'REJECT 3'];

    public function build(RfidClickHouseClient $ch, int $snapshotId, string $asOfDate): array
    {
        $records = $this->computeRecords($ch, $asOfDate);

        $this->write($snapshotId, $records);

        return [
            'status' => 'available',
            'population_count' => count($records),
            'gap_count' => count(array_filter($records, fn ($r) => $r['is_due'])),
        ];
    }

    /**
     * Pure ClickHouse-to-records computation, with no MySQL side effect.
     *
     * @param  bool  $isPast  rebuild the status at the end of $asOfDate instead of reading today's status
     */
    public function computeRecords(RfidClickHouseClient $ch, string $asOfDate, bool $isPast = false): array
    {
        $rows = $ch->select($isPast ? $this->pastSql($asOfDate) : $this->sql($asOfDate));

        return array_map(function (array $row) {
            $status = $row['status_laporan'] ?? null;
            $site = $row['site'] ?? null;

            return [
                'report_id' => $row['id_laporan'],
                'site' => $site !== null ? OhsIntelligenceSiteNames::normalize($site) : null,
                'jenis_laporan' => $row['jenis_laporan'] ?? null,
                'pic' => $row['nama_pic'] ?? null,
                'pic_sid' => $row['kode_sid_pic'] ?? null,
                'department' => $row['departemen_pic'] ?? null,
                'company' => $row['perusahaan_pic'] ?? null,
                'due_date' => $row['tanggal_janji_penyelesaian'] ?? null,
                'actual_date' => $row['tanggal_aktual_penyelesaian'] ?? null,
                'status' => $status,
                'description' => $row['deskripsi_temuan'] ?? null,
                'follow_up' => $row['uraian_temuan_tindak_lanjut'] ?? null,
                'corrective_action' => $row['tindakan_perbaikan'] ?? null,
                'is_due' => in_array($status, self::DUE_STATUSES, true),
                'is_pending_verify' => $status === 'DONE',
            ];
        }, $rows);
    }

    /** @return array<string, array<string, int|float|null>> */
    public function computeMetrics(array $records): array
    {
        $metricsBySite = [];
        $sites = array_unique(array_filter(array_column($records, 'site')));
        foreach ([...$sites, 'ALL'] as $site) {
            $group = $site === 'ALL' ? $records : array_values(array_filter($records, fn ($r) => $r['site'] === $site));

            $metricsBySite[$site] = [
                'rec_total' => count($group),
                'rec_due' => count(array_filter($group, fn ($r) => $r['is_due'])),
                'rec_pending_verify' => count(array_filter($group, fn ($r) => $r['is_pending_verify'])),
            ];
        }

        return $metricsBySite;
    }

    /** The public-facing record shape (recommendation data has no sensitive/NIK-equivalent field, though pic_sid carries an employee SID — not a NIK). */
    public function toPublicRecord(array $r): array
    {
        return array_merge($r, [
            'record_key' => (string) $r['report_id'],
            'site' => $r['site'],
            'pic' => $r['pic'],
            'is_action' => $r['is_due'],
            'deadline_date' => $r['due_date'],
        ]);
    }

    private function write(int $snapshotId, array $records): void
    {
        $now = now();

        DB::table('ohsic_records')->where('snapshot_id', $snapshotId)->where('domain', self::DOMAIN)->delete();
        DB::table('ohsic_metrics')->where('snapshot_id', $snapshotId)->where('domain', self::DOMAIN)->delete();

        $rows = array_map(function (array $r) use ($snapshotId, $now) {
            $public = $this->toPublicRecord($r);
            $wrapperKeys = ['record_key', 'site', 'pic', 'is_action', 'deadline_date'];

            return [
                'snapshot_id' => $snapshotId,
                'domain' => self::DOMAIN,
                'record_key' => $public['record_key'],
                'site' => $public['site'],
                'pic' => $public['pic'],
                'priority' => null,
                'is_action' => $public['is_action'],
                'deadline_date' => $public['deadline_date'],
                'payload' => json_encode(array_diff_key($public, array_flip($wrapperKeys))),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }, $records);

        foreach (array_chunk($rows, 200) as $chunk) {
            if ($chunk !== []) {
                DB::table('ohsic_records')->insert($chunk);
            }
        }

        $metricRows = [];
        foreach ($this->computeMetrics($records) as $site => $metrics) {
            foreach ($metrics as $key => $value) {
                $metricRows[] = [
                    'snapshot_id' => $snapshotId,
                    'domain' => self::DOMAIN,
                    'site' => $site,
                    'metric_key' => $key,
                    'value' => $value,
                    'label' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        DB::table('ohsic_metrics')->insert($metricRows);
    }

    /**
     * The source keeps only the latest status, but also when a report was completed and verified: not completed by
     * $asOfDate = OPEN, completed but not yet verified = DONE, verified = closed (left out, as in sql()).
     */
    private function pastSql(string $asOfDate): string
    {
        $asOf = RfidClickHouseClient::quote($asOfDate);

        return <<<SQL
            SELECT site,id_laporan,jenis_laporan,nama_pic,kode_sid_pic,
                   departemen_pic,perusahaan_pic,tanggal_janji_penyelesaian,
                   if(masih_open,NULL,aktual) AS tanggal_aktual_penyelesaian,
                   if(masih_open,'OPEN','DONE') AS status_laporan,
                   deskripsi_temuan,uraian_temuan_tindak_lanjut,tindakan_perbaikan
            FROM (
             SELECT site,id_laporan,jenis_laporan,nama_pic,kode_sid_pic,
                    departemen_pic,perusahaan_pic,tanggal_janji_penyelesaian,
                    tanggal_aktual_penyelesaian AS aktual,
                    (tanggal_aktual_penyelesaian IS NULL
                     OR tanggal_aktual_penyelesaian > toDate({$asOf})) AS masih_open,
                    deskripsi_temuan,uraian_temuan_tindak_lanjut,tindakan_perbaikan
             FROM obds.ch_inspeksi_hazard
             WHERE tanggal_janji_penyelesaian >= toDate({$asOf})
               AND tanggal_janji_penyelesaian < addDays(toDate({$asOf}),3)
               AND toDate(tanggal_laporan) <= toDate({$asOf})
               AND ifNull(status_laporan,'') != 'BUKAN TEMUAN'
               AND (tanggal_aktual_penyelesaian IS NULL
                    OR tanggal_aktual_penyelesaian > toDate({$asOf})
                    OR waktu_verifikasi IS NULL
                    OR toDate(waktu_verifikasi) > toDate({$asOf}))
            )
            ORDER BY tanggal_janji_penyelesaian,id_laporan
            SQL;
    }

    private function sql(string $asOfDate): string
    {
        $asOf = RfidClickHouseClient::quote($asOfDate);

        return <<<SQL
            SELECT site,id_laporan,jenis_laporan,nama_pic,kode_sid_pic,
                   departemen_pic,perusahaan_pic,tanggal_janji_penyelesaian,
                   tanggal_aktual_penyelesaian,status_laporan,
                   deskripsi_temuan,uraian_temuan_tindak_lanjut,tindakan_perbaikan
            FROM obds.ch_inspeksi_hazard
            WHERE tanggal_janji_penyelesaian >= toDate({$asOf})
              AND tanggal_janji_penyelesaian < addDays(toDate({$asOf}),3)
              AND status_laporan IN ('OPEN','PROGRESS','REJECT 2','REJECT 3','DONE')
            ORDER BY tanggal_janji_penyelesaian,id_laporan
            SQL;
    }
}
