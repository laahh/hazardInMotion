<?php

namespace App\Services\OhsIntelligence\Domain;

use App\Services\OhsIntelligence\OhsIntelligenceSiteNames;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Illuminate\Support\Facades\DB;

class ProjectTrackerBuilder
{
    private const DOMAIN = 'project';

    public function build(RfidClickHouseClient $ch, int $snapshotId, string $asOfDate): array
    {
        $projects = $this->computeProjects($ch, $asOfDate);

        $this->write($snapshotId, $projects);

        return [
            'status' => 'available',
            'population_count' => count($projects),
            'gap_count' => count(array_filter($projects, fn ($p) => ! $p['closed'])),
        ];
    }

    /** Pure ClickHouse-to-projects computation, with no MySQL side effect. */
    public function computeProjects(RfidClickHouseClient $ch, string $asOfDate): array
    {
        $rows = $ch->select($this->sql());
        $latestByTracker = $this->latestPerTracker($rows);

        $projects = [];
        foreach ($latestByTracker as $row) {
            $projects[] = $this->evaluate($row, $asOfDate);
        }

        return $projects;
    }

    /** @return array<string, array<string, int|float|null>> */
    public function computeMetrics(array $projects): array
    {
        $metricsBySite = [];
        $sites = array_unique(array_filter(array_column($projects, 'site')));
        foreach ([...$sites, 'ALL'] as $site) {
            $group = $site === 'ALL' ? $projects : array_values(array_filter($projects, fn ($p) => $p['site'] === $site));

            $total = count($group);
            $closed = count(array_filter($group, fn ($p) => $p['closed']));

            $metricsBySite[$site] = [
                'project_total' => $total,
                'project_closed' => $closed,
                'project_overdue' => count(array_filter($group, fn ($p) => $p['state'] === 'overdue')),
                'project_due_lt3' => count(array_filter($group, fn ($p) => $p['state'] === 'due_lt3')),
                'project_ongoing' => count(array_filter($group, fn ($p) => $p['state'] === 'ongoing')),
                'project_unknown_due' => count(array_filter($group, fn ($p) => $p['state'] === 'unknown_due')),
                'project_completion_pct' => $total > 0 ? round($closed / $total * 100, 2) : null,
            ];
        }

        return $metricsBySite;
    }

    /** The public-facing record shape (project data has no sensitive/NIK-equivalent field). */
    public function toPublicRecord(array $p): array
    {
        return array_merge($p, [
            'record_key' => (string) $p['tracker_id'],
            'site' => $p['site'],
            'pic' => $p['pic'],
            'is_action' => ! $p['closed'],
            'deadline_date' => $p['due_date'],
        ]);
    }

    private function evaluate(array $row, string $asOfDate): array
    {
        $status = strtoupper(trim((string) ($row['Status'] ?? '')));
        $closed = $status === 'CLOSED';

        $dueDate = $row['DueDate'] ?? null;
        $daysRemaining = null;
        if ($dueDate) {
            try {
                $daysRemaining = (new \DateTimeImmutable($dueDate))->diff(new \DateTimeImmutable($asOfDate))->days
                    * ((new \DateTimeImmutable($dueDate)) < (new \DateTimeImmutable($asOfDate)) ? -1 : 1);
            } catch (\Exception) {
                $daysRemaining = null;
            }
        }

        $state = match (true) {
            $closed => 'closed',
            $dueDate === null || $daysRemaining === null => 'unknown_due',
            $daysRemaining < 0 => 'overdue',
            $daysRemaining < 3 => 'due_lt3',
            default => 'ongoing',
        };

        $pic = $row['PICName'] ?? $row['ProjectLeaderName'] ?? null;
        $site = $row['Site'] ?? null;

        return [
            'tracker_id' => $row['TrackerId'],
            'site' => $site !== null ? OhsIntelligenceSiteNames::normalize($site) : null,
            'title' => $row['ProjectIssueName'] ?? $row['Title'] ?? null,
            'pic' => $pic,
            'status' => $row['Status'] ?? null,
            'due_date' => $dueDate,
            'days_remaining' => $daysRemaining,
            'progress' => $row['CurrentPercentComplete'] ?? null,
            'closed' => $closed,
            'state' => $state,
        ];
    }

    private function latestPerTracker(array $rows): array
    {
        $byTracker = [];
        foreach ($rows as $row) {
            $id = $row['TrackerId'];
            $existing = $byTracker[$id] ?? null;
            if (! $existing || $this->isNewer($row, $existing)) {
                $byTracker[$id] = $row;
            }
        }

        return array_values($byTracker);
    }

    private function isNewer(array $candidate, array $existing): bool
    {
        $candidateTs = $candidate['LastUpdated'] ?? $candidate['_airbyte_extracted_at'] ?? '';
        $existingTs = $existing['LastUpdated'] ?? $existing['_airbyte_extracted_at'] ?? '';

        return strcmp((string) $candidateTs, (string) $existingTs) > 0;
    }

    private function write(int $snapshotId, array $projects): void
    {
        $now = now();

        DB::table('ohsic_records')->where('snapshot_id', $snapshotId)->where('domain', self::DOMAIN)->delete();
        DB::table('ohsic_metrics')->where('snapshot_id', $snapshotId)->where('domain', self::DOMAIN)->delete();

        $records = array_map(function (array $p) use ($snapshotId, $now) {
            $public = $this->toPublicRecord($p);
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
        }, $projects);

        foreach (array_chunk($records, 200) as $chunk) {
            if ($chunk !== []) {
                DB::table('ohsic_records')->insert($chunk);
            }
        }

        $rows = [];
        foreach ($this->computeMetrics($projects) as $site => $metrics) {
            foreach ($metrics as $key => $value) {
                $rows[] = [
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
        DB::table('ohsic_metrics')->insert($rows);
    }

    private function sql(): string
    {
        return <<<'SQL'
            SELECT TrackerId,Site,ProjectIssueName,Title,PICName,ProjectLeaderName,
                   PICEmpId,PICSiteDedicated,Status,DueDate,CurrentPercentComplete,
                   DescriptionProject,Description,CurrentRemarks,ProgressUpdate,
                   LastUpdated,_airbyte_extracted_at
            FROM app_mixer_besentry.ProjectIssueTracker
            SQL;
    }
}
