<?php

namespace Tests\Unit\OhsIntelligence\Domain;

use App\Services\OhsIntelligence\Domain\BeArcBuilder;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BeArcBuilderTest extends TestCase
{
    private string $koneksiAsal;

    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia.');
        }
        $this->koneksiAsal = (string) config('database.default');
        config(['database.connections.uji_ohsic_ban' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::setDefaultConnection('uji_ohsic_ban');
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
        DB::purge('uji_ohsic_ban');
        DB::setDefaultConnection($this->koneksiAsal);
        parent::tearDown();
    }

    private function fake(array $daily, array $weekly, array $repeat = []): void
    {
        $toBody = fn ($rows) => implode("\n", array_map(fn ($r) => json_encode($r), $rows));
        Http::fake(function ($request) use ($daily, $weekly, $repeat, $toBody) {
            $body = $request->body();
            if (str_contains($body, 'ch_banned_layer_daily')) {
                return Http::response($toBody($daily), 200);
            }
            if (str_contains($body, 'ch_banned_layer_weekly')) {
                return Http::response($toBody($weekly), 200);
            }
            if (str_contains($body, 'sid_pengawas_weekly_banned_log')) {
                return Http::response($toBody($repeat), 200);
            }

            return Http::response('', 200);
        });
    }

    private function record(string $sid): array
    {
        $row = DB::table('ohsic_records')->where('snapshot_id', 1)->where('domain', 'ban')->where('record_key', $sid)->first();

        return json_decode($row->payload, true);
    }

    public function test_b01_daily_and_weekly_same_sid_becomes_one_record_with_two_flags(): void
    {
        $this->fake(
            daily: [['sid' => 'Z9N1I', 'nama' => 'A', 'source_site' => 'HO', 'is_banned' => 1, 'obs_actual' => 1, 'obs_target' => 3, 'ins_actual' => null, 'ins_target' => null, 'haz_actual' => null, 'haz_target' => null]],
            weekly: [['sid' => 'Z9N1I', 'nama' => 'A', 'source_site' => 'HO', 'is_banned' => 1]],
        );

        (new BeArcBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10', '2026-12-06');

        $this->assertSame(1, DB::table('ohsic_records')->where('snapshot_id', 1)->where('domain', 'ban')->count());
        $record = $this->record('Z9N1I');
        $this->assertTrue($record['daily']);
        $this->assertTrue($record['weekly']);
    }

    public function test_b02_actual_exceeds_target_gap_is_zero(): void
    {
        $this->fake(
            daily: [['sid' => 'Z9N1I', 'is_banned' => 1, 'obs_actual' => 5, 'obs_target' => 3, 'ins_actual' => null, 'ins_target' => null, 'haz_actual' => null, 'haz_target' => null]],
            weekly: [],
        );

        (new BeArcBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10', '2026-12-06');

        $this->assertSame(0, $this->record('Z9N1I')['gaps']['obs']);
    }

    public function test_b03_null_target_is_unknown_not_hundred_percent(): void
    {
        $this->fake(
            daily: [['sid' => 'Z9N1I', 'is_banned' => 1, 'obs_actual' => null, 'obs_target' => null, 'ins_actual' => null, 'ins_target' => null, 'haz_actual' => null, 'haz_target' => null]],
            weekly: [],
        );

        (new BeArcBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10', '2026-12-06');

        $this->assertNull($this->record('Z9N1I')['gaps']['obs']);
    }

    public function test_b04_repeat_person_counted_once_from_prior_history(): void
    {
        $this->fake(
            daily: [],
            weekly: [['sid' => 'Z9N1I', 'is_banned' => 1]],
            repeat: [['sid' => 'Z9N1I', 'prior_weekly_bans' => 2]],
        );

        (new BeArcBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10', '2026-12-06');

        $this->assertTrue($this->record('Z9N1I')['repeat']);
    }

    public function test_not_evaluated_is_not_treated_as_candidate(): void
    {
        $this->fake(
            daily: [['sid' => 'Z9N1I', 'is_banned' => 0]],
            weekly: [],
        );

        (new BeArcBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10', '2026-12-06');

        $this->assertSame(0, DB::table('ohsic_records')->where('snapshot_id', 1)->where('domain', 'ban')->count());
    }

    public function test_b05_hspa_department_excludes_from_repeat_only(): void
    {
        $this->fake(
            daily: [],
            weekly: [['sid' => 'Z9N1I', 'is_banned' => 1, 'dept' => 'HEALTH & SAFETY PERFORMANCE ASSURANCE (HSPA)']],
            repeat: [['sid' => 'Z9N1I', 'prior_weekly_bans' => 3]],
        );

        (new BeArcBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10', '2026-12-06');

        $record = $this->record('Z9N1I');
        $this->assertTrue($record['weekly']);
        $this->assertTrue($record['repeat_raw']);
        $this->assertTrue($record['department_excluded']);
        $this->assertFalse($record['repeat']);
    }

    public function test_b06_asssurance_typo_spelling_also_excludes(): void
    {
        $this->fake(
            daily: [],
            weekly: [['sid' => 'Z9N1I', 'is_banned' => 1, 'dept' => 'HEALTH & SAFETY PERFORMANCE ASSSURANCE']],
            repeat: [['sid' => 'Z9N1I', 'prior_weekly_bans' => 1]],
        );

        (new BeArcBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10', '2026-12-06');

        $this->assertFalse($this->record('Z9N1I')['repeat']);
    }

    public function test_b07_non_excluded_department_keeps_repeat(): void
    {
        $this->fake(
            daily: [],
            weekly: [['sid' => 'Z9N1I', 'is_banned' => 1, 'dept' => 'OPERATION']],
            repeat: [['sid' => 'Z9N1I', 'prior_weekly_bans' => 1]],
        );

        (new BeArcBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10', '2026-12-06');

        $record = $this->record('Z9N1I');
        $this->assertTrue($record['repeat_raw']);
        $this->assertFalse($record['department_excluded']);
        $this->assertTrue($record['repeat']);
    }

    public function test_b08_scope_uses_full_master_population_not_department_subset(): void
    {
        // '6V16Q' (PT Berau Coal, "OPERATIONS COMPLIANCE DEPARTMENT") is outside the old
        // SAFETY/ER&SS/OHS department-text filter; notifwa.md §6.1 says scope is the full
        // 101-SID active master population, so it must still be queried/candidate-eligible.
        $this->fake(
            daily: [['sid' => '6V16Q', 'is_banned' => 1, 'obs_actual' => null, 'obs_target' => null, 'ins_actual' => null, 'ins_target' => null, 'haz_actual' => null, 'haz_target' => null]],
            weekly: [],
        );

        (new BeArcBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10', '2026-12-06');

        $this->assertSame(1, DB::table('ohsic_records')->where('snapshot_id', 1)->where('domain', 'ban')->where('record_key', '6V16Q')->count());
    }

    public function test_raw_source_site_with_spacing_variant_is_normalized_to_canonical_bucket(): void
    {
        $this->fake(
            daily: [['sid' => 'Z9N1I', 'nama' => 'A', 'source_site' => 'BMO 2', 'is_banned' => 1, 'obs_actual' => 1, 'obs_target' => 3, 'ins_actual' => null, 'ins_target' => null, 'haz_actual' => null, 'haz_target' => null]],
            weekly: [],
        );

        (new BeArcBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10', '2026-12-06');

        $record = $this->record('Z9N1I');
        $this->assertSame('BMO2', $record['source_site']);

        $dbSite = DB::table('ohsic_records')->where('snapshot_id', 1)->where('domain', 'ban')->where('record_key', 'Z9N1I')->value('site');
        $this->assertSame('BMO2', $dbSite);
    }
}
