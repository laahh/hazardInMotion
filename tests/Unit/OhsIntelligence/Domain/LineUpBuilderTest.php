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

    /** @param list<array<string, mixed>> $rows */
    private function fakeChRows(array $rows, array $ricRows = []): void
    {
        $body = implode("\n", array_map(fn ($r) => json_encode($r), $rows));
        $ricBody = implode("\n", array_map(fn ($r) => json_encode($r), $ricRows));
        Http::fake(function ($request) use ($body, $ricBody) {
            if (str_contains($request->body(), 'control_room_schedule_plans')) {
                return Http::response($ricBody, 200);
            }

            return Http::response($body, 200);
        });
    }

    private function build(string $workDate = '2026-12-10', int $shift = 1, string $shiftStart = '2026-12-10 05:00:00', string $shiftEnd = '2026-12-10 17:00:00', string $cutoff = '2026-12-10 23:59:00'): array
    {
        return (new LineUpBuilder())->build(new RfidClickHouseClient(), 1, $workDate, $shift, $shiftStart, $shiftEnd, $cutoff);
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

        $this->build();

        $this->assertSame('unknown', $this->recordFor('6V16Q')['status']);
    }

    public function test_l02_day_shift_pmo_gate_passed_master_bmo1_is_aligned(): void
    {
        $this->fakeChRows([
            ['sid' => '6V16Q', 'roster' => ['D4'], 'roster_status' => ['AKTIF'], 'work_flag' => 1, 'scans' => [['PMO', '2026-12-10 08:15:00', 'CHECK IN', 'PASSED']], 'offsite' => null],
        ]);

        $this->build();

        $this->assertSame('aligned', $this->recordFor('6V16Q')['status']);
    }

    public function test_l04_mismatch_when_only_bmo2_gate_passed_for_bmo2_master(): void
    {
        $this->fakeChRows([
            ['sid' => 'EYXTM', 'roster' => ['D4'], 'roster_status' => ['AKTIF'], 'work_flag' => 1, 'scans' => [['BMO2', '2026-12-10 08:15:00', 'CHECK IN', 'PASSED']], 'offsite' => null],
        ]);

        $this->build();

        $this->assertSame('mismatch', $this->recordFor('EYXTM')['status']);
    }

    public function test_l07_offsite_code_with_passed_scan_on_shift1_is_outside(): void
    {
        $this->fakeChRows([
            ['sid' => 'HUFS5', 'roster' => ['N4'], 'roster_status' => ['AKTIF'], 'work_flag' => 1, 'scans' => [['GMO', '2026-12-10 08:15:00', 'CHECK IN', 'PASSED']], 'offsite' => ['CT']],
        ]);

        $this->build();

        // not planned (N-roster on shift 1) but present -> outside
        $this->assertSame('outside', $this->recordFor('HUFS5')['status']);
    }

    public function test_l08_off_roster_code_excludes_from_planned_not_offsite_table(): void
    {
        // notifwa.md §5.1: "no separate offsite fact stored in H; offLabel uses roster codes
        // OFF/CT/I/S/KG" — off-determination is roster-code-only, the OFFSITE event table
        // does not by itself remove someone from the planned denominator.
        $this->fakeChRows([
            ['sid' => 'VLLX9', 'roster' => ['OFF'], 'roster_status' => ['AKTIF'], 'work_flag' => 0, 'scans' => null, 'offsite' => null],
        ]);

        $this->build();

        $record = $this->recordFor('VLLX9');
        $this->assertNotSame('missing', $record['status']);
        $this->assertSame('not_scheduled', $record['status']);
    }

    public function test_marine_override_sid_any_mapped_gate_is_aligned(): void
    {
        $this->fakeChRows([
            ['sid' => '4FRDF', 'roster' => ['D4'], 'roster_status' => ['AKTIF'], 'work_flag' => 1, 'scans' => [['GMO', '2026-12-10 08:15:00', 'CHECK IN', 'PASSED']], 'offsite' => null],
        ]);

        $this->build();

        $this->assertSame('aligned', $this->recordFor('4FRDF')['status']);
        $this->assertSame('MARINE', $this->recordFor('4FRDF')['site_evaluasi']);
    }

    public function test_roster_conflict_two_codes_same_date_is_unknown(): void
    {
        $this->fakeChRows([
            ['sid' => '6V16Q', 'roster' => ['D4', 'N4'], 'roster_status' => ['AKTIF', 'AKTIF'], 'work_flag' => 1, 'scans' => [['BMO1', '2026-12-10 08:15:00', 'CHECK IN', 'PASSED']], 'offsite' => null],
        ]);

        $this->build();

        $this->assertSame('unknown', $this->recordFor('6V16Q')['status']);
    }

    public function test_payload_never_contains_nik(): void
    {
        $this->fakeChRows([
            ['sid' => '6V16Q', 'roster' => ['D4'], 'roster_status' => ['AKTIF'], 'work_flag' => 1, 'scans' => [['BMO1', '2026-12-10 08:15:00', 'CHECK IN', 'PASSED']], 'offsite' => null],
        ]);

        $this->build();

        $payloadJson = DB::table('ohsic_records')->where('snapshot_id', 1)->pluck('payload')->implode(' ');
        $this->assertStringNotContainsStringIgnoringCase('"nik"', $payloadJson);
    }

    public function test_full_master_population_always_present_in_output_even_with_zero_matches(): void
    {
        $this->fakeChRows([
            ['sid' => '6V16Q', 'roster' => ['D4'], 'roster_status' => ['AKTIF'], 'work_flag' => 1, 'scans' => [['BMO1', '2026-12-10 08:15:00', 'CHECK IN', 'PASSED']], 'offsite' => null],
        ]);

        $this->build();

        $this->assertSame(101, DB::table('ohsic_records')->where('snapshot_id', 1)->where('domain', 'line')->count());
    }

    public function test_attendance_pct_is_null_when_planned_is_zero(): void
    {
        $this->fakeChRows([
            ['sid' => 'VLLX9', 'roster' => null, 'roster_status' => null, 'work_flag' => null, 'scans' => [['BMO3', '2026-12-10 08:15:00', 'CHECK IN', 'PASSED']], 'offsite' => null],
        ]);

        $this->build();

        $this->assertNull($this->metric('BMO3', 'attendance_pct'));
    }

    public function test_l09_ric_ho_replacement_is_aligned_not_mismatch_or_outside(): void
    {
        // notifwa.md §13.3 T04: RIC replacement & Hendra — #1242 S2 attendance valid; not
        // site mismatch/outside; no double slot. Hendra's regular site is GMO, but a valid
        // RIC HO S2 attendance makes him aligned at HO for the slot he filled.
        $this->fakeChRows(
            rows: [
                ['sid' => 'WGFUL', 'roster' => ['D3'], 'roster_status' => ['AKTIF'], 'work_flag' => 1, 'scans' => [['HO', '2026-12-09 18:08:26', 'CHECK IN', 'PASSED']], 'offsite' => null],
            ],
            ricRows: [
                ['plan_id' => 1242, 'work_date' => '2026-12-09', 'site_code' => 'HO', 'shift_code' => 'S2', 'plan_status' => 'draft',
                    'planned_sid' => 'WGFUL', 'planned_name' => 'HENDRA WIJAYA', 'attendance_id' => 738,
                    'actual_sid' => 'WGFUL', 'replacing_source_key' => null, 'attendance_status' => 'hadir_sesuai_jadwal',
                    'checked_in_at' => '2026-12-09 18:11:52', 'actual_name' => 'HENDRA WIJAYA'],
            ]
        );

        $this->build(workDate: '2026-12-09', shift: 2, shiftStart: '2026-12-09 17:00:00', shiftEnd: '2026-12-10 05:00:00');

        $record = $this->recordFor('WGFUL');
        $this->assertSame('aligned', $record['status']);
        $this->assertTrue($record['ric']);
        $this->assertTrue($record['ric_att']);
        $this->assertSame('RIC HO S2', $record['effective_roster']);
    }

    public function test_l10_short_ho_boundary_session_is_transit_not_the_work_match(): void
    {
        // notifwa.md §5.3 T05: short paired HO sessions (<=30 min) in the boundary window are
        // transit, excluded from "work" — the person's real site CI still determines alignment.
        $this->fakeChRows([
            ['sid' => 'ES9HC', 'roster' => ['D4'], 'roster_status' => ['AKTIF'], 'work_flag' => 1, 'scans' => [
                ['HO', '2026-12-10 06:00:31', 'CHECK IN', 'PASSED'],
                ['HO', '2026-12-10 06:04:51', 'CHECK OUT', 'PASSED'],
                ['BMO3', '2026-12-10 07:27:52', 'CHECK IN', 'PASSED'],
            ], 'offsite' => null],
        ]);

        $this->build();

        $record = $this->recordFor('ES9HC');
        $this->assertSame('aligned', $record['status']);
        $this->assertTrue($record['transit']);
    }

    public function test_l11_boundary_ho_checkin_without_checkout_is_uncertain(): void
    {
        // notifwa.md §5.3 T05: Ferry — CI without CO remains verify (uncertain), not missing.
        $this->fakeChRows([
            ['sid' => 'O7IYG', 'roster' => ['D4'], 'roster_status' => ['AKTIF'], 'work_flag' => 1, 'scans' => [
                ['HO', '2026-12-09 07:00:11', 'CHECK IN', 'PASSED'],
            ], 'offsite' => null],
        ]);

        $this->build(workDate: '2026-12-09', shiftStart: '2026-12-09 05:00:00', shiftEnd: '2026-12-09 17:00:00');

        $record = $this->recordFor('O7IYG');
        $this->assertSame('uncertain', $record['status']);
        $this->assertTrue($record['verify']);
    }

    public function test_l12_ric_other_shift_suppresses_regular_roster_for_selected_shift(): void
    {
        // notifwa.md §5.2: "If same SID has RIC assignment other shift, regular roster is
        // suppressed for selected shift in existing logic."
        $this->fakeChRows(
            rows: [
                ['sid' => 'FJAVJ', 'roster' => ['D4'], 'roster_status' => ['AKTIF'], 'work_flag' => 1, 'scans' => null, 'offsite' => null],
            ],
            ricRows: [
                ['plan_id' => 1, 'work_date' => '2026-12-10', 'site_code' => 'HO', 'shift_code' => 'S2', 'plan_status' => 'draft',
                    'planned_sid' => 'FJAVJ', 'planned_name' => 'AGUNG NUGROHO', 'attendance_id' => null,
                    'actual_sid' => null, 'replacing_source_key' => null, 'attendance_status' => null,
                    'checked_in_at' => null, 'actual_name' => null],
            ]
        );

        $this->build();

        $record = $this->recordFor('FJAVJ');
        $this->assertFalse($record['status'] === 'aligned');
        $this->assertSame('not_scheduled', $record['status']);
    }

    public function test_l13_check_in_window_does_not_leak_into_next_shift(): void
    {
        // Regression: the CI eligibility window must stay [shiftStart, shiftEnd) even though
        // the CO-pairing lookahead extends past shiftEnd — a lookahead bug previously let a
        // shift-2 build's raw-CI count swallow the entire next day's shift-1 scans.
        $this->fakeChRows([
            ['sid' => 'WGFUL', 'roster' => null, 'roster_status' => null, 'work_flag' => null, 'scans' => [
                ['GMO', '2026-12-10 07:21:53', 'CHECK IN', 'PASSED'],
            ], 'offsite' => null],
        ]);

        $this->build(workDate: '2026-12-09', shift: 2, shiftStart: '2026-12-09 17:00:00', shiftEnd: '2026-12-10 05:00:00');

        $this->assertSame(0, (int) $this->metric('ALL', 'total_checkin_rfid'));
    }

    public function test_l14_payload_includes_checkin_time_rfid_site_and_offsite_reason(): void
    {
        // Detail-table UI needs the raw primary check-in evidence (time + site) and any
        // offsite reason text alongside the computed status, not just the classification.
        $this->fakeChRows([
            ['sid' => 'V246G', 'roster' => ['D1'], 'roster_status' => ['AKTIF'], 'work_flag' => 1, 'scans' => [
                ['PMO', '2026-12-10 07:22:00', 'CHECK IN', 'PASSED'],
            ], 'offsite' => ['Sakit']],
        ]);

        $this->build();

        $record = $this->recordFor('V246G');
        $this->assertSame('2026-12-10 07:22:00', $record['checkin_time']);
        $this->assertSame('PMO', $record['rfid_site']);
        $this->assertSame('Sakit', $record['offsite_reason']);
        $this->assertTrue($record['planned']);
    }

    public function test_l15_payload_offsite_reason_is_null_when_no_offsite_row(): void
    {
        $this->fakeChRows([
            ['sid' => 'V246G', 'roster' => ['D1'], 'roster_status' => ['AKTIF'], 'work_flag' => 1, 'scans' => [], 'offsite' => null],
        ]);

        $this->build();

        $record = $this->recordFor('V246G');
        $this->assertNull($record['checkin_time']);
        $this->assertNull($record['rfid_site']);
        $this->assertNull($record['offsite_reason']);
    }

    public function test_l16_ric_sql_aliases_every_unaliased_qualified_column_so_clickhouse_never_returns_a_dotted_key(): void
    {
        // Same bug class already confirmed live for IkkBuilder ("Undefined array key
        // 'permit_id'" — SELECT p.permit_id with no AS). resolveRicSlots() reads
        // $row['shift_code'] with a `?? null` fallback: if ClickHouse ever returns this row
        // keyed "p.shift_code" instead, the fallback hides it as a silent null rather than a
        // crash, always classing the slot as Shift 2. site_code/replacing_source_key are the
        // other two columns in this query selected without an explicit alias.
        $method = new \ReflectionMethod(LineUpBuilder::class, 'ricSql');
        $method->setAccessible(true);
        $sql = $method->invoke(new LineUpBuilder(), '2026-12-10');

        $this->assertStringContainsString('AS site_code', $sql);
        $this->assertStringContainsString('AS shift_code', $sql);
        $this->assertStringContainsString('AS replacing_source_key', $sql);
    }
}
