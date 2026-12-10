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
        $rows = $ch->select($this->sql($asOfDate));

        $records = array_map(function (array $row) {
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

        $this->write($snapshotId, $records);

        return [
            'status' => 'available',
            'population_count' => count($records),
            'gap_count' => count(array_filter($records, fn ($r) => $r['is_due'])),
        ];
    }

    private function write(int $snapshotId, array $records): void
    {
        $now = now();

        DB::table('ohsic_records')->where('snapshot_id', $snapshotId)->where('domain', self::DOMAIN)->delete();
        DB::table('ohsic_metrics')->where('snapshot_id', $snapshotId)->where('domain', self::DOMAIN)->delete();

        $rows = array_map(function (array $r) use ($snapshotId, $now) {
            return [
                'snapshot_id' => $snapshotId,
                'domain' => self::DOMAIN,
                'record_key' => (string) $r['report_id'],
                'site' => $r['site'],
                'pic' => $r['pic'],
                'priority' => null,
                'is_action' => $r['is_due'],
                'deadline_date' => $r['due_date'],
                'payload' => json_encode($r),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }, $records);

        foreach (array_chunk($rows, 200) as $chunk) {
            if ($chunk !== []) {
                DB::table('ohsic_records')->insert($chunk);
            }
        }

        $sites = array_unique(array_filter(array_column($records, 'site')));
        foreach ([...$sites, 'ALL'] as $site) {
            $group = $site === 'ALL' ? $records : array_values(array_filter($records, fn ($r) => $r['site'] === $site));

            $due = count(array_filter($group, fn ($r) => $r['is_due']));
            $pending = count(array_filter($group, fn ($r) => $r['is_pending_verify']));

            $metrics = [
                'rec_due' => $due,
                'rec_pending_verify' => $pending,
            ];

            $metricRows = [];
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
            DB::table('ohsic_metrics')->insert($metricRows);
        }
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
