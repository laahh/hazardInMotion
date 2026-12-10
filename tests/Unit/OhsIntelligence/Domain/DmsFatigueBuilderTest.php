<?php

namespace Tests\Unit\OhsIntelligence\Domain;

use App\Services\OhsIntelligence\Domain\DmsFatigueBuilder;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DmsFatigueBuilderTest extends TestCase
{
    private string $koneksiAsal;

    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia.');
        }
        $this->koneksiAsal = (string) config('database.default');
        config(['database.connections.uji_ohsic_dms' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::setDefaultConnection('uji_ohsic_dms');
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
        DB::purge('uji_ohsic_dms');
        DB::setDefaultConnection($this->koneksiAsal);
        parent::tearDown();
    }

    private function fake(array $rows): void
    {
        $body = implode("\n", array_map(fn ($r) => json_encode($r), $rows));
        Http::fake(['*' => Http::response($body, 200)]);
    }

    private function metric(string $site, string $key)
    {
        return DB::table('ohsic_metrics')->where('snapshot_id', 1)->where('domain', 'dms')
            ->where('site', $site)->where('metric_key', $key)->value('value');
    }

    private function build(bool $isFallback = false): array
    {
        return (new DmsFatigueBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-09 21:00:00', '2026-12-10 09:00:00', 1, $isFallback);
    }

    public function test_d01_counts_distinct_alerts_and_drivers_per_site(): void
    {
        $this->fake([
            ['alert_id' => 1, 'driver_sid' => 'S1', 'site' => 'BMO2', 'shift' => 1, 'event_time' => '2026-12-10 00:00:00', 'speed_gps' => 0],
            ['alert_id' => 2, 'driver_sid' => 'S2', 'site' => 'GMO', 'shift' => 1, 'event_time' => '2026-12-10 00:05:00', 'speed_gps' => 0],
        ]);

        $result = $this->build();

        $this->assertSame(2, $result['population_count']);
        $this->assertSame(1, (int) $this->metric('BMO2', 'dms_alert_count'));
        $this->assertSame(1, (int) $this->metric('BMO2', 'dms_driver_count'));
    }

    public function test_d02_moving_only_counts_positive_speed_null_is_unknown(): void
    {
        $this->fake([
            ['alert_id' => 1, 'driver_sid' => 'S1', 'site' => 'GMO', 'shift' => 1, 'event_time' => '2026-12-10 00:00:00', 'speed_gps' => 12.5],
            ['alert_id' => 2, 'driver_sid' => 'S2', 'site' => 'GMO', 'shift' => 1, 'event_time' => '2026-12-10 00:05:00', 'speed_gps' => 0],
            ['alert_id' => 3, 'driver_sid' => 'S3', 'site' => 'GMO', 'shift' => 1, 'event_time' => '2026-12-10 00:10:00', 'speed_gps' => null],
        ]);

        $this->build();

        $this->assertSame(1, (int) $this->metric('GMO', 'dms_moving_count'));
    }

    public function test_d03_repeat_driver_is_counted_once_per_site(): void
    {
        $this->fake([
            ['alert_id' => 1, 'driver_sid' => 'S1', 'site' => 'BMO2', 'shift' => 1, 'event_time' => '2026-12-10 00:00:00', 'speed_gps' => 0],
            ['alert_id' => 2, 'driver_sid' => 'S1', 'site' => 'BMO2', 'shift' => 1, 'event_time' => '2026-12-10 00:05:00', 'speed_gps' => 0],
            ['alert_id' => 3, 'driver_sid' => 'S2', 'site' => 'BMO2', 'shift' => 1, 'event_time' => '2026-12-10 00:10:00', 'speed_gps' => 0],
        ]);

        $this->build();

        $this->assertSame(1, (int) $this->metric('BMO2', 'dms_repeat_driver_count'));
        $this->assertSame(3, (int) $this->metric('BMO2', 'dms_alert_count'));
    }

    public function test_d04_fallback_alerts_are_labeled_historical_and_excluded_from_gap(): void
    {
        $this->fake([
            ['alert_id' => 1, 'driver_sid' => 'S1', 'site' => 'BMO2', 'shift' => 2, 'event_time' => '2026-12-09 20:00:00', 'speed_gps' => 0],
        ]);

        $result = $this->build(true);

        $record = json_decode(DB::table('ohsic_records')->where('record_key', '1')->value('payload'), true);
        $this->assertTrue($record['is_fallback']);
        $this->assertSame(0, DB::table('ohsic_records')->where('domain', 'dms')->where('is_action', true)->count());
        $this->assertSame(0, $result['gap_count']);
        $this->assertNotNull($result['note']);
    }

    public function test_d05_query_groups_by_alert_id_to_dedup_joined_rows(): void
    {
        // notifwa.md §11.1: "join mapping IDs to dimensional tables (dedup IDs)" — the join
        // against dms_alert_mapping/dms_mine_operation/dms_contractor can multiply raw rows
        // per alert id, so the query must collapse them back with GROUP BY a.id + any().
        $method = new \ReflectionMethod(DmsFatigueBuilder::class, 'sql');
        $method->setAccessible(true);
        $sql = $method->invoke(new DmsFatigueBuilder(), '2026-12-09 21:00:00', '2026-12-10 09:00:00', 1);

        $this->assertStringContainsString('GROUP BY a.id', $sql);
        $this->assertStringContainsString('any(a.driver_sid)', $sql);
    }

    public function test_d06_raw_site_name_with_spacing_variant_is_normalized_to_canonical_bucket(): void
    {
        $this->fake([
            ['alert_id' => 9, 'driver_sid' => 'S9', 'site' => 'BMO 2', 'shift' => 1, 'event_time' => '2026-12-10 06:00:00', 'speed_gps' => 0],
        ]);

        $this->build();

        $record = json_decode(DB::table('ohsic_records')->where('record_key', '9')->value('payload'), true);
        $this->assertSame('BMO2', $record['site']);
        $this->assertSame(1, (int) $this->metric('BMO2', 'dms_alert_count'));
        $this->assertNull($this->metric('BMO 2', 'dms_alert_count'));
    }
}
