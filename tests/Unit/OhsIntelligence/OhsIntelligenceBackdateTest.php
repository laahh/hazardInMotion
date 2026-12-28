<?php

namespace Tests\Unit\OhsIntelligence;

use App\Services\OhsIntelligence\OhsIntelligenceLiveData;
use App\Services\SportEvaluation\RfidClickHouseClient;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Filter tanggal /ohs-intelligence-center: konteks waktu, kueri, dan penolakan tanggal yang tidak bisa ditampilkan. */
class OhsIntelligenceBackdateTest extends TestCase
{
    private const NOW = '2026-12-28 09:00:00'; // Senin, shift 1

    /** @var list<string> */
    private array $sql = [];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse(self::NOW, 'Asia/Makassar'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** @param  array<string, list<array<string, mixed>>>  $rowsByTable  potongan SQL => baris jawaban */
    private function fake(array $rowsByTable = []): void
    {
        Http::fake(function ($request) use ($rowsByTable) {
            $this->sql[] = $request->body();
            foreach ($rowsByTable as $needle => $rows) {
                if (str_contains($request->body(), $needle)) {
                    return Http::response(implode("\n", array_map('json_encode', $rows)), 200);
                }
            }

            return Http::response('', 200);
        });
    }

    private function context(?string $date, ?int $shift, string $now = self::NOW): array
    {
        return (new OhsIntelligenceLiveData())->timeContext(Carbon::parse($now, 'Asia/Makassar'), $date, $shift);
    }

    private function url(string $domain, string $date, int|string $shift = 1): string
    {
        return "/ohs-intelligence-center/data/{$domain}?date={$date}&shift={$shift}";
    }

    public function test_past_day_shift_uses_the_finished_shift_and_stops_at_the_end_of_that_day(): void
    {
        $t = $this->context('2026-12-10', 1);

        $this->assertTrue($t['isBackdate']);
        $this->assertSame(['2026-12-10', 1, 'akhir'], [$t['workDate'], $t['shift'], $t['window']]);
        $this->assertSame(['2026-12-10 05:00:00', '2026-12-10 17:00:00'], [$t['shiftStartLocal'], $t['shiftEndLocal']]);
        $this->assertSame('2026-12-06 00:00:00', $t['weekStartLocal']);
        $this->assertSame('2026-12-11 00:00:00', $t['dayCutoffLocal']);
        $this->assertSame(['2026-12-09 21:00:00', '2026-12-10 09:00:00'], [$t['shiftStartUtc'], $t['shiftEndUtc']]);
    }

    public function test_past_night_shift_runs_into_the_next_morning(): void
    {
        $t = $this->context('2026-12-10', 2);

        $this->assertSame(['2026-12-10', 2, 'akhir'], [$t['workDate'], $t['shift'], $t['window']]);
        $this->assertSame(['2026-12-10 17:00:00', '2026-12-11 05:00:00'], [$t['shiftStartLocal'], $t['shiftEndLocal']]);
    }

    public function test_no_date_or_the_running_shift_is_live(): void
    {
        $live = $this->context(null, null);

        $this->assertFalse($live['isBackdate']);
        $this->assertSame('2026-12-28 09:00:00', $live['dayCutoffLocal']);
        $this->assertSame($live, $this->context('2026-12-28', 1));
    }

    public function test_earlier_shift_of_today_never_reads_past_now(): void
    {
        $t = $this->context('2026-12-28', 1, '2026-12-28 20:00:00');

        $this->assertTrue($t['isBackdate']);
        $this->assertSame('2026-12-28 20:00:00', $t['dayCutoffLocal']);
    }

    public function test_after_midnight_the_running_night_shift_still_belongs_to_yesterday(): void
    {
        $this->assertFalse($this->context('2026-12-27', 2, '2026-12-28 01:00:00')['isBackdate']);
        $this->expectException(\InvalidArgumentException::class);
        $this->context('2026-12-28', 1, '2026-12-28 01:00:00');
    }

    /** @dataProvider invalidSelections */
    public function test_endpoint_rejects_a_selection_it_cannot_show(string $date, string $shift): void
    {
        $this->fake();

        $response = $this->get($this->url('line', $date, $shift))->assertStatus(422);

        $this->assertNotEmpty($response->json('message'));
        Http::assertNothingSent();
    }

    public static function invalidSelections(): array
    {
        return [
            'besok' => ['2026-12-29', '1'], 'shift belum mulai' => ['2026-12-28', '2'], 'terlalu lama' => ['2025-12-31', '1'],
            'bukan tanggal' => ["2026-12-10'", '1'], 'tanggal mustahil' => ['2026-02-31', '1'], 'shift salah' => ['2026-12-10', '3'],
            'tanpa shift' => ['2026-12-10', ''],
        ];
    }

    public function test_closing_sap_is_rebuilt_from_dates_for_a_past_day_only(): void
    {
        $this->fake(['ch_inspeksi_hazard' => [
            ['site' => 'BMO1', 'id_laporan' => 1, 'status_laporan' => 'OPEN'],
            ['site' => 'BMO1', 'id_laporan' => 2, 'status_laporan' => 'DONE'],
        ]]);

        $response = $this->get($this->url('rec', '2026-12-10'))->assertOk();
        $this->assertSame(1, (int) $response->json('metrics.ALL.rec_due'));
        $this->assertSame(1, (int) $response->json('metrics.ALL.rec_pending_verify'));
        $this->assertStringContainsString("tanggal_aktual_penyelesaian > toDate('2026-12-10')", $this->sql[0]);
        $this->assertStringContainsString("toDate(waktu_verifikasi) > toDate('2026-12-10')", $this->sql[0]);

        $this->get('/ohs-intelligence-center/data/rec')->assertOk();
        $this->assertStringNotContainsString('waktu_verifikasi', $this->sql[1]);
    }

    /** @dataProvider currentOnlyDomains */
    public function test_domains_without_history_stay_on_current_data_and_say_so(string $domain): void
    {
        $this->fake();

        $snapshot = $this->get($this->url($domain, '2026-12-10'))->assertOk()->json('snapshot');

        $this->assertSame('2026-12-28', $snapshot['work_date']);
        $this->assertFalse($snapshot['is_backdate']);
        $this->assertStringNotContainsString('2026-12-10', implode(' ', $this->sql));
    }

    public static function currentOnlyDomains(): array
    {
        return [['project'], ['inc']];
    }

    /** @dataProvider domainsNeedingHistory */
    public function test_missing_history_is_unavailable_instead_of_a_false_zero(string $domain): void
    {
        $this->fake();

        $response = $this->get($this->url($domain, '2026-01-05'))->assertOk();

        $this->assertSame('unavailable', $response->json('status.status'));
        $this->assertStringContainsString('5 Jan 2026', $response->json('status.note'));
    }

    public static function domainsNeedingHistory(): array
    {
        return [['line'], ['ban'], ['coverage'], ['ikk']];
    }

    public function test_a_day_with_banned_data_but_no_candidate_is_a_real_zero(): void
    {
        $this->fake(['count() AS n' => [['n' => 4631]]]);

        $response = $this->get($this->url('ban', '2026-12-10'))->assertOk();

        $this->assertSame('available', $response->json('status.status'));
        $this->assertSame(0, $response->json('status.gap_count'));
    }

    public function test_coverage_query_stops_at_the_end_of_the_selected_day(): void
    {
        $this->fake(['lokasi_histori' => [['detail_id' => 1, 'site' => 'BMO1', 'critical' => 1, 'sap_wtd' => 2, 'sap_daily' => 1]]]);

        $response = $this->get($this->url('coverage', '2026-12-10'))->assertOk();

        $this->assertSame('available', $response->json('status.status'));
        $this->assertTrue($response->json('snapshot.is_backdate'));
        $this->assertStringContainsString("`date time` < toDateTime('2026-12-11 00:00:00','UTC')", $this->sql[0]);
        $this->assertStringNotContainsString('2026-12-28', $this->sql[0]);
    }

    public function test_page_offers_the_date_filter_with_its_limits(): void
    {
        $this->get('/ohs-intelligence-center')->assertOk()
            ->assertSee('id="dateSel"', false)->assertSee('min="2026-01-01"', false)->assertSee('max="2026-12-28"', false);
    }
}
