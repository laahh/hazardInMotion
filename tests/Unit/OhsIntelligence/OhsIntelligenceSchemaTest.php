<?php

namespace Tests\Unit\OhsIntelligence;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OhsIntelligenceSchemaTest extends TestCase
{
    private string $koneksiAsal;

    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia.');
        }
        $this->koneksiAsal = (string) config('database.default');
        config(['database.connections.uji_ohsic' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
        DB::setDefaultConnection('uji_ohsic');
        (require base_path('database/migrations/2026_12_10_110000_create_ohsic_snapshots_table.php'))->up();
        (require base_path('database/migrations/2026_12_10_110100_create_ohsic_domain_status_table.php'))->up();
        (require base_path('database/migrations/2026_12_10_110200_create_ohsic_metrics_table.php'))->up();
        (require base_path('database/migrations/2026_12_10_110300_create_ohsic_records_table.php'))->up();
    }

    protected function tearDown(): void
    {
        DB::purge('uji_ohsic');
        DB::setDefaultConnection($this->koneksiAsal);
        parent::tearDown();
    }

    public function test_migrations_create_four_tables_with_expected_indexes(): void
    {
        $this->assertTrue(Schema::hasTable('ohsic_snapshots'));
        $this->assertTrue(Schema::hasTable('ohsic_domain_status'));
        $this->assertTrue(Schema::hasTable('ohsic_metrics'));
        $this->assertTrue(Schema::hasTable('ohsic_records'));
        $this->assertTrue(Schema::hasColumn('ohsic_records', 'payload'));

        $snapshotIndexes = collect(Schema::getIndexes('ohsic_snapshots'));
        $this->assertTrue($snapshotIndexes->contains(fn ($idx) => $idx['unique'] && $idx['columns'] === ['work_date', 'shift', 'window', 'revision']));

        $domainStatusIndexes = collect(Schema::getIndexes('ohsic_domain_status'));
        $this->assertTrue($domainStatusIndexes->contains(fn ($idx) => $idx['unique'] && $idx['columns'] === ['snapshot_id', 'domain']));

        $metricsIndexes = collect(Schema::getIndexes('ohsic_metrics'));
        $this->assertTrue($metricsIndexes->contains(fn ($idx) => $idx['columns'] === ['snapshot_id', 'domain', 'site']));

        $recordsIndexes = collect(Schema::getIndexes('ohsic_records'));
        $this->assertTrue($recordsIndexes->contains(fn ($idx) => $idx['columns'] === ['snapshot_id', 'domain']));
        $this->assertTrue($recordsIndexes->contains(fn ($idx) => $idx['columns'] === ['snapshot_id', 'domain', 'is_action']));
    }
}
