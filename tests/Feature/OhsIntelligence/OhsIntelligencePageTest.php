<?php

namespace Tests\Feature\OhsIntelligence;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OhsIntelligencePageTest extends TestCase
{
    public function test_page_is_reachable_without_login(): void
    {
        // no $this->actingAs(...) anywhere in this test
        $this->get('/ohs-intelligence-center')->assertOk();
    }

    public function test_data_endpoint_is_reachable_without_login_and_has_expected_shape(): void
    {
        if (! Schema::hasTable('ohsic_snapshots')) {
            $this->markTestSkipped('Tabel ohsic_* belum dimigrasikan ke DB ini (migrate dijalankan manual oleh user).');
        }

        $response = $this->get('/ohs-intelligence-center/data/line')->assertOk();
        $response->assertJsonStructure(['snapshot', 'metrics', 'records']);
    }

    public function test_data_endpoint_never_exposes_nik(): void
    {
        if (! Schema::hasTable('ohsic_snapshots')) {
            $this->markTestSkipped('Tabel ohsic_* belum dimigrasikan ke DB ini (migrate dijalankan manual oleh user).');
        }

        $snapshotId = DB::table('ohsic_snapshots')->insertGetId([
            'work_date' => '2026-12-10', 'shift' => 1, 'window' => 'awal', 'revision' => 1,
            'status' => 'complete', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('ohsic_records')->insert([
            'snapshot_id' => $snapshotId, 'domain' => 'line', 'record_key' => 'Z9N1I', 'site' => 'HO',
            'is_action' => false, 'payload' => json_encode(['sid' => 'Z9N1I', 'nama' => 'Test', 'status' => 'aligned']),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->get('/ohs-intelligence-center/data/line');
        $response->assertDontSee('NIK', escape: false)->assertDontSeeText('nik');

        DB::table('ohsic_records')->where('snapshot_id', $snapshotId)->delete();
        DB::table('ohsic_snapshots')->where('id', $snapshotId)->delete();
    }

    public function test_domain_data_endpoint_is_reachable_without_login_for_each_known_domain(): void
    {
        if (! Schema::hasTable('ohsic_snapshots')) {
            $this->markTestSkipped('Tabel ohsic_* belum dimigrasikan ke DB ini (migrate dijalankan manual oleh user).');
        }

        foreach (['ban', 'project', 'coverage', 'ikk', 'rec', 'inc', 'dms'] as $domain) {
            $response = $this->get("/ohs-intelligence-center/data/{$domain}")->assertOk();
            $response->assertJsonStructure(['domain', 'snapshot', 'metrics', 'records']);
        }
    }

    public function test_domain_data_endpoint_rejects_unknown_domain(): void
    {
        $this->get('/ohs-intelligence-center/data/not-a-real-domain')->assertNotFound();
    }

    public function test_metric_values_are_returned_as_json_numbers_not_decimal_strings(): void
    {
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia.');
        }

        $koneksiAsal = (string) config('database.default');
        config(['database.connections.uji_ohsic_page' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::setDefaultConnection('uji_ohsic_page');
        (require base_path('database/migrations/2026_12_10_110000_create_ohsic_snapshots_table.php'))->up();
        (require base_path('database/migrations/2026_12_10_110100_create_ohsic_domain_status_table.php'))->up();
        (require base_path('database/migrations/2026_12_10_110200_create_ohsic_metrics_table.php'))->up();
        (require base_path('database/migrations/2026_12_10_110300_create_ohsic_records_table.php'))->up();

        try {
            $snapshotId = DB::table('ohsic_snapshots')->insertGetId([
                'work_date' => '2026-12-10', 'shift' => 1, 'window' => 'awal', 'revision' => 1,
                'status' => 'complete', 'captured_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('ohsic_metrics')->insert([
                'snapshot_id' => $snapshotId, 'domain' => 'coverage', 'site' => 'ALL',
                'metric_key' => 'coverage_critical_total', 'value' => 10, 'label' => null,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            $response = $this->get('/ohs-intelligence-center/data/coverage?snapshot_id='.$snapshotId)->assertOk();
            $value = $response->json('metrics.ALL.coverage_critical_total');

            // A DECIMAL column comes back from the query builder as the PHP string "10.00";
            // if the controller forwards that unconverted, json_encode quotes it, and the
            // Blade view's `a + b` metric arithmetic then does string concatenation
            // ("10.00" + "20.00" = "10.0020.00") instead of addition, which later shows up
            // as NaN% once that garbled multi-decimal string fails a numeric parse.
            $this->assertTrue(is_int($value) || is_float($value), 'metric value must decode as a JSON number, got '.gettype($value));
        } finally {
            DB::purge('uji_ohsic_page');
            DB::setDefaultConnection($koneksiAsal);
        }
    }

    public function test_refresh_endpoint_builds_a_fresh_snapshot_from_clickhouse_and_returns_its_id(): void
    {
        if (! Schema::hasTable('ohsic_snapshots')) {
            $this->markTestSkipped('Tabel ohsic_* belum dimigrasikan ke DB ini (migrate dijalankan manual oleh user).');
        }

        Http::fake(['*' => Http::response('', 200)]);

        $snapshotId = null;

        try {
            $response = $this->get('/ohs-intelligence-center/refresh')->assertOk();
            $response->assertJsonStructure(['snapshot_id']);
            $snapshotId = $response->json('snapshot_id');

            $this->assertSame(1, DB::table('ohsic_snapshots')->where('id', $snapshotId)->where('status', 'complete')->count());
        } finally {
            if ($snapshotId !== null) {
                DB::table('ohsic_records')->where('snapshot_id', $snapshotId)->delete();
                DB::table('ohsic_metrics')->where('snapshot_id', $snapshotId)->delete();
                DB::table('ohsic_domain_status')->where('snapshot_id', $snapshotId)->delete();
                DB::table('ohsic_snapshots')->where('id', $snapshotId)->delete();
            }
        }
    }

    public function test_refresh_endpoint_reuses_a_very_recent_snapshot_instead_of_rebuilding(): void
    {
        if (! Schema::hasTable('ohsic_snapshots')) {
            $this->markTestSkipped('Tabel ohsic_* belum dimigrasikan ke DB ini (migrate dijalankan manual oleh user).');
        }

        Http::fake(['*' => Http::response('', 200)]);

        $firstId = null;

        try {
            $firstId = $this->get('/ohs-intelligence-center/refresh')->assertOk()->json('snapshot_id');
            $second = $this->get('/ohs-intelligence-center/refresh')->assertOk();

            $this->assertSame($firstId, $second->json('snapshot_id'));
            $this->assertTrue($second->json('reused'));
        } finally {
            if ($firstId !== null) {
                DB::table('ohsic_records')->where('snapshot_id', $firstId)->delete();
                DB::table('ohsic_metrics')->where('snapshot_id', $firstId)->delete();
                DB::table('ohsic_domain_status')->where('snapshot_id', $firstId)->delete();
                DB::table('ohsic_snapshots')->where('id', $firstId)->delete();
            }
        }
    }
}
