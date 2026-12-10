<?php

namespace Tests\Unit\OhsIntelligence\Domain;

use App\Services\OhsIntelligence\Domain\IkkBuilder;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IkkBuilderTest extends TestCase
{
    private string $koneksiAsal;

    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia.');
        }
        $this->koneksiAsal = (string) config('database.default');
        config(['database.connections.uji_ohsic_ikk' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::setDefaultConnection('uji_ohsic_ikk');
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
        DB::purge('uji_ohsic_ikk');
        DB::setDefaultConnection($this->koneksiAsal);
        parent::tearDown();
    }

    private function fake(array $rows): void
    {
        $body = implode("\n", array_map(fn ($r) => json_encode($r), $rows));
        Http::fake(['*' => Http::response($body, 200)]);
    }

    private function build(): array
    {
        return (new IkkBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10 10:18:00', '2026-12-10 00:00:00');
    }

    private function metric(string $site, string $key)
    {
        return DB::table('ohsic_metrics')->where('snapshot_id', 1)->where('domain', 'ikk')
            ->where('site', $site)->where('metric_key', $key)->value('value');
    }

    public function test_i01_one_permit_two_ipk_one_has_okk_is_incomplete_with_gap(): void
    {
        $this->fake([
            ['ra_site_name' => 'BMO1', 'permit_id' => 'P1', 'permit_code' => 'IKK-001', 'job' => 'Pengeboran', 'company' => 'BC', 'detail_lokasi' => 'Pit A', 'ipk_count' => 2, 'running_count' => 1, 'ipk_with_okk' => 1, 'okk_count' => 1],
        ]);

        $this->build();

        $record = json_decode(DB::table('ohsic_records')->where('record_key', 'P1')->value('payload'), true);
        $this->assertFalse($record['complete']);
        $this->assertSame(1, (int) $this->metric('BMO1', 'ikk_beraktivitas'));
        $this->assertSame(0, (int) $this->metric('BMO1', 'ikk_semua_ipk_ada_okk'));
        $this->assertSame(1, (int) $this->metric('BMO1', 'ikk_gap_verifikasi'));
        $this->assertSame(2, (int) $this->metric('BMO1', 'ipk_total'));
    }

    public function test_i02_one_ipk_many_okk_does_not_double_count_ipk(): void
    {
        $this->fake([
            ['ra_site_name' => 'GMO', 'permit_id' => 'P2', 'permit_code' => 'IKK-002', 'job' => 'Las', 'company' => 'BC', 'detail_lokasi' => 'Workshop', 'ipk_count' => 1, 'running_count' => 1, 'ipk_with_okk' => 1, 'okk_count' => 5],
        ]);

        $this->build();

        $this->assertSame(1, (int) $this->metric('GMO', 'ipk_total'));
        $this->assertSame(1, (int) $this->metric('GMO', 'ikk_beraktivitas'));
        $this->assertSame(1, (int) $this->metric('GMO', 'ikk_semua_ipk_ada_okk'));
        $this->assertSame(0, (int) $this->metric('GMO', 'ikk_gap_verifikasi'));
    }

    public function test_record_availability_rate_is_null_when_no_permits(): void
    {
        $this->fake([]);

        $this->build();

        $this->assertNull($this->metric('ALL', 'ikk_record_availability_pct'));
        $this->assertSame(0, (int) $this->metric('ALL', 'ikk_beraktivitas'));
    }

    public function test_all_site_metric_aggregates_across_sites(): void
    {
        $this->fake([
            ['ra_site_name' => 'BMO1', 'permit_id' => 'P1', 'permit_code' => 'A', 'job' => 'J', 'company' => 'C', 'detail_lokasi' => 'L', 'ipk_count' => 1, 'running_count' => 1, 'ipk_with_okk' => 1, 'okk_count' => 1],
            ['ra_site_name' => 'GMO', 'permit_id' => 'P2', 'permit_code' => 'B', 'job' => 'J', 'company' => 'C', 'detail_lokasi' => 'L', 'ipk_count' => 1, 'running_count' => 0, 'ipk_with_okk' => 0, 'okk_count' => 0],
        ]);

        $this->build();

        $this->assertSame(2, (int) $this->metric('ALL', 'ikk_beraktivitas'));
        $this->assertSame(1, (int) $this->metric('ALL', 'ikk_gap_verifikasi'));
        $this->assertSame(50.0, (float) $this->metric('ALL', 'ikk_record_availability_pct'));
    }

    public function test_raw_site_name_with_spacing_variant_is_normalized_to_canonical_bucket(): void
    {
        $this->fake([
            ['ra_site_name' => 'BMO 2', 'permit_id' => 'P9', 'permit_code' => 'C', 'job' => 'J', 'company' => 'C', 'detail_lokasi' => 'L', 'ipk_count' => 1, 'running_count' => 1, 'ipk_with_okk' => 1, 'okk_count' => 1],
        ]);

        $this->build();

        $this->assertSame(1, (int) $this->metric('BMO2', 'ikk_beraktivitas'));
        $this->assertNull($this->metric('BMO 2', 'ikk_beraktivitas'));
    }

    public function test_sql_aliases_every_unaliased_qualified_column_so_clickhouse_never_returns_a_dotted_key(): void
    {
        // Live production failure: "Undefined array key 'permit_id'" — `SELECT p.permit_id`
        // with no `AS permit_id` makes ClickHouse's JSONEachRow output return the row keyed
        // literally as "p.permit_id" (same bug class already fixed once for LineUpBuilder's
        // `SELECT p.sid`, commit 3b5ec339). Every column computePermits() reads by plain name
        // must carry an explicit alias in the SQL text.
        $method = new \ReflectionMethod(IkkBuilder::class, 'sql');
        $method->setAccessible(true);
        $sql = $method->invoke(new IkkBuilder(), '2026-12-10 10:18:00', '2026-12-10 00:00:00');

        $this->assertStringContainsString('AS permit_id', $sql);
        $this->assertStringContainsString('AS permit_code', $sql);
        $this->assertStringContainsString('AS ra_site_name', $sql);
    }
}
