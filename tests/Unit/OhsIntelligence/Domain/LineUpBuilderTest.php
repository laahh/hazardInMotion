<?php

namespace Tests\Unit\OhsIntelligence\Domain;

use App\Services\OhsIntelligence\Domain\LineUpBuilder;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LineUpBuilderTest extends TestCase
{
    private string $koneksiAsal;

    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia.');
        }
        $this->koneksiAsal = (string) config('database.default');
        config(['database.connections.uji_ohsic_lineup' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::setDefaultConnection('uji_ohsic_lineup');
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
        DB::purge('uji_ohsic_lineup');
        DB::setDefaultConnection($this->koneksiAsal);
        parent::tearDown();
    }

    private function fakeChRows(array $rows): void
    {
        $body = implode("\n", array_map(fn ($r) => json_encode($r), $rows));
        Http::fake(['*' => Http::response($body, 200)]);
    }

    private function recordFor(string $sid): array
    {
        $row = DB::table('ohsic_records')->where('snapshot_id', 1)->where('domain', 'line')->where('record_key', $sid)->first();
        return json_decode($row->payload, true);
    }

    private function metric(string $site, string $key): mixed
    {
        $row = DB::table('ohsic_metrics')->where('snapshot_id', 1)->where('domain', 'line')->where('site', $site)->where('metric_key', $key)->first();
        return $row?->value;
    }

    public function test_l01_sid_without_roster_stays_unknown_not_outside(): void
    {
        $this->fakeChRows([
            ['sid' => '6V16Q', 'roster' => null, 'roster_status' => null, 'work_flag' => null, 'scans' => null, 'offsite' => null],
        ]);

        (new LineUpBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10', 1, '2026-12-10 05:00:00', '2026-12-10 17:00:00');

        $this->assertSame('unknown', $this->recordFor('6V16Q')['status']);
    }

    public function test_l02_day_shift_pmo_gate_passed_master_bmo1_is_aligned(): void
    {
        $this->fakeChRows([
            ['sid' => '6V16Q', 'roster' => ['D4'], 'roster_status' => ['AKTIF'], 'work_flag' => 1, 'scans' => [['PMO', '2026-12-10 08:15:00', 'PASSED']], 'offsite' => null],
        ]);

        (new LineUpBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10', 1, '2026-12-10 05:00:00', '2026-12-10 17:00:00');

        $this->assertSame('aligned', $this->recordFor('6V16Q')['status']);
    }

    public function test_l04_mismatch_when_only_bmo2_gate_passed_for_bmo2_master(): void
    {
        $this->fakeChRows([
            ['sid' => 'EYXTM', 'roster' => ['D4'], 'roster_status' => ['AKTIF'], 'work_flag' => 1, 'scans' => [['BMO2', '2026-12-10 08:15:00', 'PASSED']], 'offsite' => null],
        ]);

        (new LineUpBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10', 1, '2026-12-10 05:00:00', '2026-12-10 17:00:00');

        $this->assertSame('mismatch', $this->recordFor('EYXTM')['status']);
    }

    public function test_l07_offsite_code_with_passed_scan_on_shift1_is_outside(): void
    {
        $this->fakeChRows([
            ['sid' => 'HUFS5', 'roster' => ['N4'], 'roster_status' => ['AKTIF'], 'work_flag' => 1, 'scans' => [['GMO', '2026-12-10 08:15:00', 'PASSED']], 'offsite' => ['CT']],
        ]);

        (new LineUpBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10', 1, '2026-12-10 05:00:00', '2026-12-10 17:00:00');

        // not planned (N-roster on shift 1) but present -> outside
        $this->assertSame('outside', $this->recordFor('HUFS5')['status']);
    }

    public function test_l08_valid_offsite_excludes_from_planned_denominator(): void
    {
        $this->fakeChRows([
            ['sid' => 'VLLX9', 'roster' => ['D4'], 'roster_status' => ['AKTIF'], 'work_flag' => 1, 'scans' => null, 'offsite' => ['OFF']],
        ]);

        (new LineUpBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10', 1, '2026-12-10 05:00:00', '2026-12-10 17:00:00');

        $record = $this->recordFor('VLLX9');
        $this->assertNotSame('missing', $record['status']); // excluded from planned, not a missing-roster gap
        $this->assertSame('not_scheduled', $record['status']);
    }

    public function test_marine_override_sid_any_gate_is_aligned(): void
    {
        $this->fakeChRows([
            ['sid' => '4FRDF', 'roster' => ['D4'], 'roster_status' => ['AKTIF'], 'work_flag' => 1, 'scans' => [['GMO', '2026-12-10 08:15:00', 'PASSED']], 'offsite' => null],
        ]);

        (new LineUpBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10', 1, '2026-12-10 05:00:00', '2026-12-10 17:00:00');

        $this->assertSame('aligned', $this->recordFor('4FRDF')['status']);
        $this->assertSame('MARINE', $this->recordFor('4FRDF')['site_evaluasi']);
    }

    public function test_roster_conflict_two_codes_same_date_is_unknown(): void
    {
        $this->fakeChRows([
            ['sid' => '6V16Q', 'roster' => ['D4', 'N4'], 'roster_status' => ['AKTIF', 'AKTIF'], 'work_flag' => 1, 'scans' => [['BMO1', '2026-12-10 08:15:00', 'PASSED']], 'offsite' => null],
        ]);

        (new LineUpBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10', 1, '2026-12-10 05:00:00', '2026-12-10 17:00:00');

        $this->assertSame('unknown', $this->recordFor('6V16Q')['status']);
    }

    public function test_payload_never_contains_nik(): void
    {
        $this->fakeChRows([
            ['sid' => '6V16Q', 'roster' => ['D4'], 'roster_status' => ['AKTIF'], 'work_flag' => 1, 'scans' => [['BMO1', '2026-12-10 08:15:00', 'PASSED']], 'offsite' => null],
        ]);

        (new LineUpBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10', 1, '2026-12-10 05:00:00', '2026-12-10 17:00:00');

        $payloadJson = DB::table('ohsic_records')->where('snapshot_id', 1)->pluck('payload')->implode(' ');
        $this->assertStringNotContainsStringIgnoringCase('"nik"', $payloadJson);
    }

    public function test_full_master_population_always_present_in_output_even_with_zero_matches(): void
    {
        $this->fakeChRows([
            ['sid' => '6V16Q', 'roster' => ['D4'], 'roster_status' => ['AKTIF'], 'work_flag' => 1, 'scans' => [['BMO1', '2026-12-10 08:15:00', 'PASSED']], 'offsite' => null],
        ]);

        (new LineUpBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10', 1, '2026-12-10 05:00:00', '2026-12-10 17:00:00');

        $this->assertSame(101, DB::table('ohsic_records')->where('snapshot_id', 1)->where('domain', 'line')->count());
    }

    public function test_attendance_pct_is_null_when_planned_is_zero(): void
    {
        $this->fakeChRows([
            ['sid' => 'VLLX9', 'roster' => null, 'roster_status' => null, 'work_flag' => null, 'scans' => [['BMO3', '2026-12-10 08:15:00', 'PASSED']], 'offsite' => null],
        ]);

        (new LineUpBuilder())->build(new RfidClickHouseClient(), 1, '2026-12-10', 1, '2026-12-10 05:00:00', '2026-12-10 17:00:00');

        $this->assertNull($this->metric('BMO3', 'attendance_pct'));
    }
}
