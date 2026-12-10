<?php

namespace Tests\Unit\OhsIntelligence\Domain;

use App\Services\OhsIntelligence\Domain\IncidentRecBuilder;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IncidentRecBuilderTest extends TestCase
{
    private string $koneksiAsal;

    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia.');
        }
        $this->koneksiAsal = (string) config('database.default');
        config(['database.connections.uji_ohsic_inc' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::setDefaultConnection('uji_ohsic_inc');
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
        DB::purge('uji_ohsic_inc');
        DB::setDefaultConnection($this->koneksiAsal);
        parent::tearDown();
    }

    private function fake(array $aggregate, array $detail): void
    {
        $toBody = fn ($rows) => implode("\n", array_map(fn ($r) => json_encode($r), $rows));
        Http::fake(function ($request) use ($aggregate, $detail, $toBody) {
            $body = $request->body();
            if (str_contains($body, 'open_total')) {
                return Http::response($toBody($aggregate), 200);
            }
            if (str_contains($body, 'no_kecelakaan')) {
                return Http::response($toBody($detail), 200);
            }

            return Http::response('', 200);
        });
    }

    private function records(): array
    {
        return DB::table('ohsic_records')->where('snapshot_id', 1)->where('domain', 'inc')->get()
            ->map(fn ($row) => json_decode($row->payload, true))->all();
    }

    private function metric(string $site, string $key)
    {
        return DB::table('ohsic_metrics')->where('snapshot_id', 1)->where('domain', 'inc')
            ->where('site', $site)->where('metric_key', $key)->value('value');
    }

    public function test_i01_open_overdue_when_target_before_reference_date(): void
    {
        $this->fake(aggregate: [], detail: [
            ['no_kecelakaan' => 1, 'site' => 'BMO 1', 'status' => 'OPEN', 'target_waktu' => '2026-12-05 00:00:00'],
        ]);

        (new IncidentRecBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10');

        $record = $this->records()[0];
        $this->assertSame('OPEN Overdue', $record['classification']);
        $this->assertTrue($record['is_overdue']);
        $this->assertTrue($record['is_action']);
        $this->assertSame('BMO1', $record['site']);
    }

    public function test_i02_open_due_within_three_days_is_not_overdue(): void
    {
        $this->fake(aggregate: [], detail: [
            ['no_kecelakaan' => 2, 'site' => 'GMO', 'status' => 'OPEN', 'target_waktu' => '2026-12-11 00:00:00'],
        ]);

        (new IncidentRecBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10');

        $record = $this->records()[0];
        $this->assertSame('OPEN Due <3 hari', $record['classification']);
        $this->assertFalse($record['is_overdue']);
        $this->assertTrue($record['is_action']);
    }

    public function test_i03_open_target_null_is_missing_target_dq_and_actionable(): void
    {
        $this->fake(aggregate: [], detail: [
            ['no_kecelakaan' => 3, 'site' => 'HO', 'status' => 'OPEN', 'target_waktu' => null],
        ]);

        (new IncidentRecBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10');

        $record = $this->records()[0];
        $this->assertSame('OPEN / target missing DQ', $record['classification']);
        $this->assertTrue($record['is_action']);
    }

    public function test_i04_pending_approval_is_closed_operationally_never_overdue_or_action(): void
    {
        // notifwa.md §10B.6 regression: No_Kecelakaan 2447 (Indra Nur Sidiq), target 4 Dec 2026
        // (before reference date), Status_Perbaikan=PENDING APPROVAL, actual/verification
        // timestamps null — must still evaluate as Closed, not OPEN Overdue.
        $this->fake(aggregate: [], detail: [
            ['no_kecelakaan' => 2447, 'site' => 'HO', 'status' => 'PENDING APPROVAL', 'target_waktu' => '2026-12-04 00:00:00'],
        ]);

        (new IncidentRecBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10');

        $record = $this->records()[0];
        $this->assertSame('Closed — Pending Approval', $record['classification']);
        $this->assertFalse($record['is_overdue']);
        $this->assertFalse($record['is_action']);
    }

    public function test_i05_reject_is_not_action_and_not_overdue(): void
    {
        $this->fake(aggregate: [], detail: [
            ['no_kecelakaan' => 4, 'site' => 'SMO', 'status' => 'REJECT', 'target_waktu' => '2026-11-01 00:00:00'],
        ]);

        (new IncidentRecBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10');

        $record = $this->records()[0];
        $this->assertSame('Reject — Verifikasi', $record['classification']);
        $this->assertFalse($record['is_action']);
    }

    public function test_i06_same_no_kecelakaan_multiple_actions_get_distinct_record_keys(): void
    {
        $this->fake(aggregate: [], detail: [
            ['no_kecelakaan' => 5, 'site' => 'BMO 2', 'status' => 'OPEN', 'target_waktu' => '2026-12-05 00:00:00'],
            ['no_kecelakaan' => 5, 'site' => 'BMO 2', 'status' => 'REJECT', 'target_waktu' => '2026-11-01 00:00:00'],
        ]);

        (new IncidentRecBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10');

        $keys = DB::table('ohsic_records')->where('snapshot_id', 1)->where('domain', 'inc')->pluck('record_key')->all();
        $this->assertCount(2, array_unique($keys));
    }

    public function test_i07_metrics_are_read_from_aggregate_query_per_site_and_all(): void
    {
        $this->fake(aggregate: [
            ['site' => 'BMO 1', 'open_total' => 6, 'open_overdue' => 3, 'open_due' => 2, 'closed_op' => 331, 'pending_approval' => 3, 'reject' => 0, 'closed_overdue' => 79, 'open_missing_target' => 0, 'unknown_status' => 5],
            ['site' => 'GMO', 'open_total' => 12, 'open_overdue' => 2, 'open_due' => 1, 'closed_op' => 394, 'pending_approval' => 2, 'reject' => 0, 'closed_overdue' => 63, 'open_missing_target' => 0, 'unknown_status' => 0],
        ], detail: []);

        (new IncidentRecBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10');

        $this->assertSame(6, (int) $this->metric('BMO1', 'inc_open_total'));
        $this->assertSame(18, (int) $this->metric('ALL', 'inc_open_total'));
        $this->assertSame(725, (int) $this->metric('ALL', 'inc_closed_op'));
    }

    public function test_i09_aggregate_sql_scopes_main_metrics_to_target_year_and_exposes_unscoped_backlog(): void
    {
        // notifwa.md §10B.3/10B.5: "Main KPI" is target-year scoped (Target_Waktu >= 2026-01-01
        // OR NULL) for every column — an all-year OPEN item from before 2026 is "all-year
        // backlog" context, not part of the main action-queue numbers. Feedback 2026-12-10:
        // the previous all-year/unscoped main query (411 OPEN / 284 overdue) was shown as the
        // KPI headline, but no longer matched the detail record list (still 2026-01-01-scoped
        // per notifwa.md §10B.4), so the breakdown looked wrong (291 vs 21). Main metrics are
        // scoped again; the unscoped all-year figures survive as separate backlog_* fields.
        $method = new \ReflectionMethod(IncidentRecBuilder::class, 'aggregateSql');
        $method->setAccessible(true);
        $sql = $method->invoke(new IncidentRecBuilder(), '2026-12-10');

        $this->assertStringContainsString('2026-01-01', $sql);
        $this->assertStringContainsString('AS backlog_open_total', $sql);
        $this->assertStringContainsString('AS backlog_open_overdue', $sql);
    }

    public function test_i10_backlog_metrics_are_unscoped_and_separate_from_main_open_total(): void
    {
        $this->fake(aggregate: [
            ['site' => 'BMO 1', 'open_total' => 6, 'open_overdue' => 3, 'open_due' => 2, 'closed_op' => 331, 'pending_approval' => 3, 'reject' => 0, 'closed_overdue' => 79, 'open_missing_target' => 0, 'unknown_status' => 5, 'backlog_open_total' => 10, 'backlog_open_overdue' => 7],
        ], detail: []);

        (new IncidentRecBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10');

        $this->assertSame(10, (int) $this->metric('BMO1', 'inc_backlog_open_total'));
        $this->assertSame(7, (int) $this->metric('BMO1', 'inc_backlog_open_overdue'));
    }

    public function test_i08_dq_unknown_status_is_not_action(): void
    {
        $this->fake(aggregate: [], detail: [
            ['no_kecelakaan' => 6, 'site' => 'LMO', 'status' => null, 'target_waktu' => null],
        ]);

        (new IncidentRecBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10');

        $record = $this->records()[0];
        $this->assertSame('DQ, separate', $record['classification']);
        $this->assertFalse($record['is_action']);
    }
}
