<?php

namespace Tests\Unit\OhsIntelligence\Domain;

use App\Services\OhsIntelligence\Domain\RecommendationBuilder;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RecommendationBuilderTest extends TestCase
{
    private string $koneksiAsal;

    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia.');
        }
        $this->koneksiAsal = (string) config('database.default');
        config(['database.connections.uji_ohsic_rec' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::setDefaultConnection('uji_ohsic_rec');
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
        DB::purge('uji_ohsic_rec');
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
        return DB::table('ohsic_metrics')->where('snapshot_id', 1)->where('domain', 'rec')
            ->where('site', $site)->where('metric_key', $key)->value('value');
    }

    private function build(): array
    {
        return (new RecommendationBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10');
    }

    public function test_r01_open_status_counts_as_due(): void
    {
        $this->fake([
            ['site' => 'BMO1', 'id_laporan' => 'L1', 'status_laporan' => 'OPEN'],
        ]);

        $this->build();

        $this->assertSame(1, (int) $this->metric('BMO1', 'rec_due'));
        $this->assertSame(0, (int) $this->metric('BMO1', 'rec_pending_verify'));
    }

    public function test_r05_rec_total_counts_every_record_in_window_regardless_of_status(): void
    {
        // Feedback 2026-12-10: KPI card showed only rec_due (415) with no visible total (671),
        // confusing readers about where the gap (DONE, pending verification) went.
        $this->fake([
            ['site' => 'BMO1', 'id_laporan' => 'L1', 'status_laporan' => 'OPEN'],
            ['site' => 'BMO1', 'id_laporan' => 'L2', 'status_laporan' => 'DONE'],
        ]);

        $this->build();

        $this->assertSame(2, (int) $this->metric('BMO1', 'rec_total'));
        $this->assertSame(1, (int) $this->metric('BMO1', 'rec_due'));
        $this->assertSame(1, (int) $this->metric('BMO1', 'rec_pending_verify'));
    }

    public function test_r02_done_status_counts_as_pending_verify_not_due(): void
    {
        $this->fake([
            ['site' => 'GMO', 'id_laporan' => 'L2', 'status_laporan' => 'DONE'],
        ]);

        $this->build();

        $this->assertSame(0, (int) $this->metric('GMO', 'rec_due'));
        $this->assertSame(1, (int) $this->metric('GMO', 'rec_pending_verify'));
    }

    public function test_r03_unknown_status_is_kept_as_record_but_not_counted_in_either_metric(): void
    {
        $this->fake([
            ['site' => 'SMO', 'id_laporan' => 'L3', 'status_laporan' => 'CLOSED'],
        ]);

        $result = $this->build();

        $this->assertSame(1, $result['population_count']);
        $this->assertSame(0, (int) $this->metric('SMO', 'rec_due'));
        $this->assertSame(0, (int) $this->metric('SMO', 'rec_pending_verify'));
        $this->assertSame(1, DB::table('ohsic_records')->where('domain', 'rec')->count());
    }

    public function test_r04_raw_site_name_with_spacing_variant_is_normalized_to_canonical_bucket(): void
    {
        $this->fake([
            ['site' => 'BMO 2', 'id_laporan' => 'L4', 'status_laporan' => 'OPEN'],
        ]);

        $this->build();

        $this->assertSame(1, (int) $this->metric('BMO2', 'rec_due'));
        $this->assertNull($this->metric('BMO 2', 'rec_due'));
    }
}
