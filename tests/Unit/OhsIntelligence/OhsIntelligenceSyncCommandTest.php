<?php

namespace Tests\Unit\OhsIntelligence;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OhsIntelligenceSyncCommandTest extends TestCase
{
    private string $koneksiAsal;

    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia.');
        }
        $this->koneksiAsal = (string) config('database.default');
        config(['database.connections.uji_ohsic_cmd' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::setDefaultConnection('uji_ohsic_cmd');
        (require base_path('database/migrations/2026_12_10_110000_create_ohsic_snapshots_table.php'))->up();
        (require base_path('database/migrations/2026_12_10_110100_create_ohsic_domain_status_table.php'))->up();
        (require base_path('database/migrations/2026_12_10_110200_create_ohsic_metrics_table.php'))->up();
        (require base_path('database/migrations/2026_12_10_110300_create_ohsic_records_table.php'))->up();
        Http::fake(['*' => Http::response('', 200)]);
    }

    protected function tearDown(): void
    {
        DB::purge('uji_ohsic_cmd');
        DB::setDefaultConnection($this->koneksiAsal);
        parent::tearDown();
    }

    public function test_sync_command_builds_snapshot_for_given_slot(): void
    {
        $this->artisan('ohs-intelligence:sync', ['--work-date' => '2026-12-10', '--shift' => 1, '--window' => 'awal'])
            ->assertExitCode(0);

        $this->assertSame(1, DB::table('ohsic_snapshots')
            ->where('work_date', '2026-12-10')->where('shift', 1)->where('window', 'awal')->count());
    }
}
