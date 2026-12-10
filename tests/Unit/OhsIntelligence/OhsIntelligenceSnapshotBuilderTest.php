<?php

namespace Tests\Unit\OhsIntelligence;

use App\Services\OhsIntelligence\OhsIntelligenceSnapshotBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OhsIntelligenceSnapshotBuilderTest extends TestCase
{
    private string $koneksiAsal;

    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia.');
        }
        $this->koneksiAsal = (string) config('database.default');
        config(['database.connections.uji_ohsic_snap' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::setDefaultConnection('uji_ohsic_snap');
        (require base_path('database/migrations/2026_12_10_110000_create_ohsic_snapshots_table.php'))->up();
        (require base_path('database/migrations/2026_12_10_110100_create_ohsic_domain_status_table.php'))->up();
        (require base_path('database/migrations/2026_12_10_110200_create_ohsic_metrics_table.php'))->up();
        (require base_path('database/migrations/2026_12_10_110300_create_ohsic_records_table.php'))->up();
    }

    protected function tearDown(): void
    {
        DB::purge('uji_ohsic_snap');
        DB::setDefaultConnection($this->koneksiAsal);
        parent::tearDown();
    }

    public function test_build_creates_snapshot_row_and_marks_line_domain_available(): void
    {
        Http::fake(['*' => Http::response('', 200)]);

        $id = (new OhsIntelligenceSnapshotBuilder())->build('2026-12-10', 1, 'awal');

        $snapshot = DB::table('ohsic_snapshots')->where('id', $id)->first();
        $this->assertSame('complete', $snapshot->status);

        $status = DB::table('ohsic_domain_status')->where('snapshot_id', $id)->where('domain', 'line')->first();
        $this->assertSame('available', $status->status);
    }

    public function test_build_marks_domain_unavailable_on_exception_without_failing_whole_sync(): void
    {
        Http::fake(['*' => Http::response('', 500)]);

        $id = (new OhsIntelligenceSnapshotBuilder())->build('2026-12-10', 1, 'awal');

        $snapshot = DB::table('ohsic_snapshots')->where('id', $id)->first();
        $this->assertSame('complete', $snapshot->status);

        $status = DB::table('ohsic_domain_status')->where('snapshot_id', $id)->where('domain', 'line')->first();
        $this->assertSame('unavailable', $status->status);
        $this->assertNotEmpty($status->note);
    }

    public function test_rerunning_same_slot_creates_new_revision_not_duplicate(): void
    {
        Http::fake(['*' => Http::response('', 200)]);

        (new OhsIntelligenceSnapshotBuilder())->build('2026-12-10', 1, 'awal');
        (new OhsIntelligenceSnapshotBuilder())->build('2026-12-10', 1, 'awal');

        $rows = DB::table('ohsic_snapshots')->where('work_date', '2026-12-10')->where('shift', 1)->where('window', 'awal')->orderBy('revision')->get();
        $this->assertCount(2, $rows);
        $this->assertSame(1, $rows[0]->revision);
        $this->assertSame(2, $rows[1]->revision);
    }

    public function test_week_start_for_thursday_work_date_resolves_to_preceding_sunday(): void
    {
        $bodies = [];
        Http::fake(function ($request) use (&$bodies) {
            $bodies[] = $request->body();

            return Http::response('', 200);
        });

        // 2026-12-10 is a Thursday; notifwa.md §6.3/§6.1 defines the week as
        // Sunday-start (toStartOfWeek(date,0)), so W50 must resolve to 2026-12-06,
        // not the ISO Monday 2026-12-07.
        (new OhsIntelligenceSnapshotBuilder())->build('2026-12-10', 1, 'awal');

        $weeklyBodies = array_filter($bodies, fn ($body) => str_contains($body, 'minggu mulai'));
        $this->assertNotEmpty($weeklyBodies, 'expected at least one BeARC weekly query to be sent');
        foreach ($weeklyBodies as $body) {
            $this->assertStringContainsString('2026-12-06', $body);
            $this->assertStringNotContainsString('2026-12-07', $body);
        }
    }
}
