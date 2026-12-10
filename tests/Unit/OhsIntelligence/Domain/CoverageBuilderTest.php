<?php

namespace Tests\Unit\OhsIntelligence\Domain;

use App\Services\OhsIntelligence\Domain\CoverageBuilder;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CoverageBuilderTest extends TestCase
{
    private string $koneksiAsal;

    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia.');
        }
        $this->koneksiAsal = (string) config('database.default');
        config(['database.connections.uji_ohsic_cov' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::setDefaultConnection('uji_ohsic_cov');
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
        DB::purge('uji_ohsic_cov');
        DB::setDefaultConnection($this->koneksiAsal);
        parent::tearDown();
    }

    private function fake(array $rows): void
    {
        $body = implode("\n", array_map(fn ($r) => json_encode($r), $rows));
        Http::fake(['*' => Http::response($body, 200)]);
    }

    private function record(string $id): array
    {
        $row = DB::table('ohsic_records')->where('snapshot_id', 1)->where('domain', 'coverage')->where('record_key', $id)->first();

        return json_decode($row->payload, true);
    }

    public function test_c01_same_name_different_id_are_two_entities(): void
    {
        $this->fake([
            ['detail_id' => 1, 'site' => 'BMO1', 'detail' => 'Pos Yankes', 'critical' => 1, 'sap_wtd' => 1, 'sap_daily' => 1],
            ['detail_id' => 2, 'site' => 'BMO1', 'detail' => 'Pos Yankes', 'critical' => 1, 'sap_wtd' => 0, 'sap_daily' => 0],
        ]);

        (new CoverageBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-06 00:00:00', '2026-12-10 10:18:00', '2026-12-10 00:00:00', '2026-12-11 00:00:00');

        $this->assertSame(2, DB::table('ohsic_records')->where('snapshot_id', 1)->where('domain', 'coverage')->count());
        $this->assertFalse($this->record('1')['wgap']);
        $this->assertTrue($this->record('2')['wgap']);
    }

    public function test_c05_critical_gap_daily_and_wtd_tracked_independently(): void
    {
        $this->fake([
            ['detail_id' => 3, 'site' => 'GMO', 'detail' => 'X', 'critical' => 1, 'sap_wtd' => 2, 'sap_daily' => 0],
        ]);

        (new CoverageBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-06 00:00:00', '2026-12-10 10:18:00', '2026-12-10 00:00:00', '2026-12-11 00:00:00');

        $record = $this->record('3');
        $this->assertFalse($record['wgap']);
        $this->assertTrue($record['dgap']);
    }

    public function test_noncritical_daily_gap_is_tracked(): void
    {
        // notifwa.md §8.3 defines 4 gap categories including
        // "noncritdaily: Area Non Kritis Tidak Tercover Daily" — dgap must
        // apply to noncritical locations too, not only critical ones.
        $this->fake([
            ['detail_id' => 4, 'site' => 'GMO', 'detail' => 'Y', 'critical' => 0, 'sap_wtd' => 0, 'sap_daily' => 0],
        ]);

        (new CoverageBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-06 00:00:00', '2026-12-10 10:18:00', '2026-12-10 00:00:00', '2026-12-11 00:00:00');

        $record = $this->record('4');
        $this->assertTrue($record['wgap']);
        $this->assertTrue($record['dgap']);
    }

    public function test_noncritical_covered_daily_has_no_gap(): void
    {
        $this->fake([
            ['detail_id' => 5, 'site' => 'GMO', 'detail' => 'Z', 'critical' => 0, 'sap_wtd' => 1, 'sap_daily' => 1],
        ]);

        (new CoverageBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-06 00:00:00', '2026-12-10 10:18:00', '2026-12-10 00:00:00', '2026-12-11 00:00:00');

        $record = $this->record('5');
        $this->assertFalse($record['wgap']);
        $this->assertFalse($record['dgap']);
    }

    public function test_metrics_include_noncritical_daily_and_overall_combined(): void
    {
        $this->fake([
            ['detail_id' => 6, 'site' => 'GMO', 'detail' => 'K1', 'critical' => 1, 'sap_wtd' => 1, 'sap_daily' => 1],
            ['detail_id' => 7, 'site' => 'GMO', 'detail' => 'K2', 'critical' => 1, 'sap_wtd' => 0, 'sap_daily' => 0],
            ['detail_id' => 8, 'site' => 'GMO', 'detail' => 'N1', 'critical' => 0, 'sap_wtd' => 1, 'sap_daily' => 1],
            ['detail_id' => 9, 'site' => 'GMO', 'detail' => 'N2', 'critical' => 0, 'sap_wtd' => 1, 'sap_daily' => 0],
        ]);

        (new CoverageBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-06 00:00:00', '2026-12-10 10:18:00', '2026-12-10 00:00:00', '2026-12-11 00:00:00');

        $metric = fn (string $site, string $key) => DB::table('ohsic_metrics')
            ->where('snapshot_id', 1)->where('domain', 'coverage')->where('site', $site)->where('metric_key', $key)->value('value');

        $this->assertSame(2, (int) $metric('ALL', 'coverage_noncritical_total'));
        $this->assertSame(1, (int) $metric('ALL', 'coverage_noncritical_covered_daily'));
        $this->assertSame(1, (int) $metric('ALL', 'coverage_gap_noncritical_daily'));
        $this->assertSame(4, (int) $metric('ALL', 'coverage_total_locations'));
        $this->assertSame(2, (int) $metric('ALL', 'coverage_overall_daily'));
        $this->assertSame(3, (int) $metric('ALL', 'coverage_overall_wtd'));
    }

    public function test_c06_raw_site_name_with_spacing_variant_is_normalized_to_canonical_bucket(): void
    {
        $this->fake([
            ['detail_id' => 9, 'site' => 'BMO 2', 'detail' => 'Pos Yankes', 'critical' => 1, 'sap_wtd' => 1, 'sap_daily' => 1],
        ]);

        (new CoverageBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-06 00:00:00', '2026-12-10 10:18:00', '2026-12-10 00:00:00', '2026-12-11 00:00:00');

        $row = DB::table('ohsic_records')->where('snapshot_id', 1)->where('domain', 'coverage')->where('record_key', '9')->first();
        $this->assertSame('BMO2', $row->site);

        $metric = fn (string $site, string $key) => DB::table('ohsic_metrics')
            ->where('snapshot_id', 1)->where('domain', 'coverage')->where('site', $site)->where('metric_key', $key)->value('value');

        $this->assertSame(1, (int) $metric('BMO2', 'coverage_critical_total'));
        $this->assertNull($metric('BMO 2', 'coverage_critical_total'));
    }

    public function test_sql_aliases_every_unaliased_qualified_column_so_clickhouse_never_returns_a_dotted_key(): void
    {
        // Same bug class confirmed live for IkkBuilder ("Undefined array key 'permit_id'" —
        // SELECT p.permit_id with no AS). computeLocations() reads $row['last_sap'] with a
        // `?? null` fallback, which would silently hide a dotted "sap.last_sap" key as null
        // rather than crash.
        $method = new \ReflectionMethod(CoverageBuilder::class, 'sql');
        $method->setAccessible(true);
        $sql = $method->invoke(new CoverageBuilder(), '2026-12-06 00:00:00', '2026-12-10 10:18:00', '2026-12-10 00:00:00', '2026-12-11 00:00:00');

        // "AS last_sap" appears once inside the sap CTE regardless; the outer SELECT's own
        // qualified reference (sap.last_sap) needs its own explicit alias too, so this must
        // appear twice once fixed.
        $this->assertSame(2, substr_count($sql, 'AS last_sap'));
    }
}
