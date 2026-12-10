<?php

namespace Tests\Unit\OhsIntelligence\Domain;

use App\Services\OhsIntelligence\Domain\ProjectTrackerBuilder;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProjectTrackerBuilderTest extends TestCase
{
    private string $koneksiAsal;

    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia.');
        }
        $this->koneksiAsal = (string) config('database.default');
        config(['database.connections.uji_ohsic_proj' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::setDefaultConnection('uji_ohsic_proj');
        (require base_path('database/migrations/2026_12_10_110000_create_ohsic_snapshots_table.php'))->up();
        (require base_path('database/migrations/2026_12_10_110100_create_ohsic_domain_status_table.php'))->up();
        (require base_path('database/migrations/2026_12_10_110200_create_ohsic_metrics_table.php'))->up();
        (require base_path('database/migrations/2026_12_10_110300_create_ohsic_records_table.php'))->up();
        DB::table('ohsic_snapshots')->insert([
            'id' => 1, 'work_date' => '2026-12-10', 'shift' => 1, 'window' => 'awal', 'revision' => 1,
            'status' => 'building', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        DB::purge('uji_ohsic_proj');
        DB::setDefaultConnection($this->koneksiAsal);
        parent::tearDown();
    }

    private function fake(array $rows): void
    {
        $body = implode("\n", array_map(fn ($r) => json_encode($r), $rows));
        Http::fake(['*' => Http::response($body, 200)]);
    }

    private function state(string $trackerId): string
    {
        $row = DB::table('ohsic_records')->where('snapshot_id', 1)->where('domain', 'project')->where('record_key', $trackerId)->first();

        return json_decode($row->payload, true)['state'];
    }

    public function test_p01_on_going_due_yesterday_is_overdue(): void
    {
        $this->fake([['TrackerId' => 'T1', 'Site' => 'BMO1', 'Status' => 'On Going', 'DueDate' => '2026-12-09']]);

        (new ProjectTrackerBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10');

        $this->assertSame('overdue', $this->state('T1'));
    }

    public function test_p02_closed_due_yesterday_is_not_overdue(): void
    {
        $this->fake([['TrackerId' => 'T2', 'Site' => 'BMO1', 'Status' => 'Closed', 'DueDate' => '2026-12-09']]);

        (new ProjectTrackerBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10');

        $this->assertSame('closed', $this->state('T2'));
    }

    public function test_p03_due_today_plus2_plus3_calendar_days(): void
    {
        $this->fake([
            ['TrackerId' => 'T3', 'Site' => 'BMO1', 'Status' => 'On Going', 'DueDate' => '2026-12-10'],
            ['TrackerId' => 'T4', 'Site' => 'BMO1', 'Status' => 'On Going', 'DueDate' => '2026-12-12'],
            ['TrackerId' => 'T5', 'Site' => 'BMO1', 'Status' => 'On Going', 'DueDate' => '2026-12-13'],
        ]);

        (new ProjectTrackerBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10');

        $this->assertSame('due_lt3', $this->state('T3'));
        $this->assertSame('due_lt3', $this->state('T4'));
        $this->assertSame('ongoing', $this->state('T5'));
    }

    public function test_p04_invalid_due_and_null_progress_is_unknown_not_zero(): void
    {
        $this->fake([['TrackerId' => 'T6', 'Site' => 'BMO1', 'Status' => 'On Going', 'DueDate' => null, 'CurrentPercentComplete' => null]]);

        (new ProjectTrackerBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10');

        $this->assertSame('unknown_due', $this->state('T6'));
    }

    public function test_only_latest_version_per_tracker_id_is_kept(): void
    {
        $this->fake([
            ['TrackerId' => 'T7', 'Site' => 'BMO1', 'Status' => 'On Going', 'DueDate' => '2026-12-20', 'LastUpdated' => '2026-12-01'],
            ['TrackerId' => 'T7', 'Site' => 'BMO1', 'Status' => 'Closed', 'DueDate' => '2026-12-20', 'LastUpdated' => '2026-12-09'],
        ]);

        (new ProjectTrackerBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10');

        $this->assertSame(1, DB::table('ohsic_records')->where('snapshot_id', 1)->where('domain', 'project')->count());
        $this->assertSame('closed', $this->state('T7'));
    }

    public function test_raw_site_name_with_spacing_variant_is_normalized_to_canonical_bucket(): void
    {
        $this->fake([['TrackerId' => 'T8', 'Site' => 'BMO 2', 'Status' => 'On Going', 'DueDate' => '2026-12-20']]);

        (new ProjectTrackerBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10');

        $row = DB::table('ohsic_records')->where('snapshot_id', 1)->where('domain', 'project')->where('record_key', 'T8')->first();
        $this->assertSame('BMO2', json_decode($row->payload, true)['site']);
        $this->assertSame('BMO2', $row->site);

        $metric = fn (string $site) => DB::table('ohsic_metrics')
            ->where('snapshot_id', 1)->where('domain', 'project')->where('site', $site)->where('metric_key', 'project_total')->value('value');
        $this->assertSame(1, (int) $metric('BMO2'));
        $this->assertNull($metric('BMO 2'));
    }
}
