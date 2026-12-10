<?php

namespace Tests\Feature\OhsIntelligence;

use App\Services\OhsIntelligence\OhsIntelligenceLiveData;
use Illuminate\Support\Facades\Http;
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
        Http::fake(['*' => Http::response('', 200)]);

        $response = $this->get('/ohs-intelligence-center/data/line')->assertOk();
        $response->assertJsonStructure(['domain', 'snapshot', 'status', 'metrics', 'records']);
    }

    public function test_data_endpoint_never_exposes_nik(): void
    {
        // Line Up's master population (and its real NIK column) comes from
        // docs/master_ohs_div.json, not from ClickHouse — an empty CH fake still exercises
        // the full population, so this is a genuine check of toPublicRecord()'s curation.
        Http::fake(['*' => Http::response('', 200)]);

        $response = $this->get('/ohs-intelligence-center/data/line')->assertOk();
        $response->assertDontSee('"nik"', escape: false);
    }

    public function test_domain_data_endpoint_is_reachable_without_login_for_each_known_domain(): void
    {
        Http::fake(['*' => Http::response('', 200)]);

        foreach (OhsIntelligenceLiveData::DOMAINS as $domain) {
            $response = $this->get("/ohs-intelligence-center/data/{$domain}")->assertOk();
            $response->assertJsonStructure(['domain', 'snapshot', 'status', 'metrics', 'records']);
        }
    }

    public function test_domain_data_endpoint_rejects_unknown_domain(): void
    {
        $this->get('/ohs-intelligence-center/data/not-a-real-domain')->assertNotFound();
    }

    public function test_domain_data_endpoint_reports_a_clickhouse_failure_in_the_response_instead_of_a_500(): void
    {
        // The whole point of going snapshot-less: a ClickHouse-side failure must surface
        // directly in this response (status.note), not only in a separate MySQL table or
        // log file the caller has to go dig through.
        Http::fake(['*' => Http::response('Code: 60. DB::Exception: Table does not exist', 500)]);

        $response = $this->get('/ohs-intelligence-center/data/ikk')->assertOk();

        $this->assertSame('unavailable', $response->json('status.status'));
        $this->assertNotNull($response->json('status.note'));
        $this->assertSame([], $response->json('records'));
    }
}
