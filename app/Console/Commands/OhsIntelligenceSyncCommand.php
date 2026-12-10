<?php

namespace App\Console\Commands;

use App\Services\OhsIntelligence\OhsIntelligenceSnapshotBuilder;
use Illuminate\Console\Command;

class OhsIntelligenceSyncCommand extends Command
{
    protected $signature = 'ohs-intelligence:sync {--work-date=} {--shift=} {--window=}';

    protected $description = 'Build an OHS Intelligence Center snapshot from ClickHouse (read-only)';

    public function handle(OhsIntelligenceSnapshotBuilder $builder): int
    {
        $workDate = $this->option('work-date');
        $shift = $this->option('shift') !== null ? (int) $this->option('shift') : null;
        $window = $this->option('window');

        $snapshotId = $builder->build($workDate, $shift, $window);

        $this->info("OHS Intelligence Center snapshot #{$snapshotId} built.");

        return self::SUCCESS;
    }
}
