<?php

namespace Tests\Unit\OhsIntelligence;

use App\Services\OhsIntelligence\OhsIntelligenceLiveData;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OhsIntelligenceLiveDataTest extends TestCase
{
    public function test_rejects_unknown_domain(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new OhsIntelligenceLiveData())->fetch(new RfidClickHouseClient(), 'not-a-real-domain');
    }

    /** @dataProvider domains */
    public function test_fetch_computes_records_and_metrics_for_every_domain_with_no_clickhouse_rows(string $domain): void
    {
        Http::fake(['*' => Http::response('', 200)]);

        $result = (new OhsIntelligenceLiveData())->fetch(new RfidClickHouseClient(), $domain);

        $this->assertArrayHasKey('records', $result);
        $this->assertArrayHasKey('metrics', $result);
        $this->assertArrayHasKey('population_count', $result);
        $this->assertArrayHasKey('gap_count', $result);
        $this->assertIsArray($result['records']);
        $this->assertIsArray($result['metrics']);
    }

    public static function domains(): array
    {
        return array_map(fn ($d) => [$d], OhsIntelligenceLiveData::DOMAINS);
    }

    public function test_fetch_line_returns_full_master_population_even_with_no_clickhouse_rows(): void
    {
        // Line Up's master population comes from docs/master_ohs_div.json, not ClickHouse —
        // it must still appear (all "unknown"/not-present) even when every CH query is empty.
        Http::fake(['*' => Http::response('', 200)]);

        $result = (new OhsIntelligenceLiveData())->fetch(new RfidClickHouseClient(), 'line');

        $this->assertSame(101, $result['population_count']);
        $this->assertArrayHasKey('ALL', $result['metrics']);
        $this->assertSame(101, (int) $result['metrics']['ALL']['master_total']);
    }

    public function test_fetch_never_includes_nik_in_line_records(): void
    {
        Http::fake(['*' => Http::response('', 200)]);

        $result = (new OhsIntelligenceLiveData())->fetch(new RfidClickHouseClient(), 'line');

        foreach ($result['records'] as $record) {
            $this->assertArrayNotHasKey('nik', $record);
        }
    }

    public function test_time_context_derives_sunday_week_start_for_bearc_and_coverage(): void
    {
        // Thursday 2026-12-10 10:00 WITA -> preceding Sunday 2026-12-06 (notifwa.md §6.3/§8.3).
        $ctx = (new OhsIntelligenceLiveData())->timeContext(Carbon::parse('2026-12-10 10:00:00', 'Asia/Makassar'));

        $this->assertSame('2026-12-10', $ctx['workDate']);
        $this->assertSame('2026-12-06 00:00:00', $ctx['weekStartLocal']);
    }
}
