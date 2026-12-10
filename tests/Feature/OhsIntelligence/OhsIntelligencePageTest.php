<?php

namespace Tests\Feature\OhsIntelligence;

use Illuminate\Support\Facades\DB;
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
}
