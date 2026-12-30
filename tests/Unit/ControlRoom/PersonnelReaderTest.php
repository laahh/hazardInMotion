<?php

declare(strict_types=1);

namespace Tests\Unit\ControlRoom;

use App\Services\ControlRoom\Reference\PersonnelReader;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

/** Personil dibaca dari ClickHouse, bukan view Postgres OLAP. */
final class PersonnelReaderTest extends TestCase
{
    private const ROWS = [
        ['sid' => 'AB12C', 'emp_name' => 'Ani Uji', 'position' => 'Safety Foreman', 'site_dedicated' => 'BMO 1'],
        ['sid' => 'XY99Z', 'emp_name' => 'Budi Uji', 'position' => 'Evaluator', 'site_dedicated' => ''],
    ];

    /** @var list<string> */
    private array $sql = [];

    private bool $down = false;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'cache.default' => 'array',
            'database.connections.clickhouse_obds.host' => 'ch.uji',
            'database.connections.clickhouse_obds.port' => '8123',
        ]);
        Cache::flush();

        Http::fake(function (Request $request) {
            $this->sql[] = $request->body();
            if ($this->down) {
                return Http::response('error', 500);
            }
            $rows = array_filter(
                self::ROWS,
                static fn (array $row): bool => ! str_contains($request->body(), 'sid IN (') || str_contains($request->body(), "'{$row['sid']}'"),
            );

            return Http::response(implode("\n", array_map('json_encode', $rows))."\n");
        });
    }

    public function test_semua_personil_dibaca_dari_bcsid_lalu_disimpan(): void
    {
        $personnel = $this->reader()->all();
        $this->reader()->all();

        $this->assertSame(['Ani Uji', 'Budi Uji'], $personnel->pluck('emp_name')->all());
        $this->assertSame('BMO 1', $personnel->first()->site_dedicated);
        $this->assertCount(1, $this->sql);
        $this->assertStringContainsString('FROM bcsid.m_safety_all_karyawan FINAL', $this->sql[0]);
        $this->assertStringContainsString("status_karyawan = 'AKTIF'", $this->sql[0]);
    }

    public function test_cari_satu_sid_tanpa_peduli_huruf_dan_input_di_escape(): void
    {
        $this->assertSame('Ani Uji', $this->reader()->find(' ab12c ')?->emp_name);
        $this->assertFalse($this->reader()->existsAndActive("TIDAK' OR 1=1"));
        $this->assertStringContainsString("sid IN ('TIDAK\\' OR 1=1')", $this->sql[1]);
        $this->assertNull($this->reader()->find('  '));
        $this->assertCount(2, $this->sql);
    }

    public function test_jabatan_per_sid(): void
    {
        $this->assertSame(['AB12C' => 'Safety Foreman'], $this->reader()->positions(['AB12C']));
        $this->assertSame([], $this->reader()->positions([]));
    }

    public function test_clickhouse_mati_memakai_salinan_terakhir(): void
    {
        $this->reader()->all();
        $this->down = true;
        $this->travel(2)->hours();

        $this->assertCount(2, $this->reader()->all());
        $this->assertTrue($this->reader()->existsAndActive('AB12C'));
        $this->assertFalse($this->reader()->existsAndActive('TIDAKADA'));
    }

    public function test_clickhouse_mati_tanpa_salinan(): void
    {
        $this->down = true;

        $this->assertTrue($this->reader()->all()->isEmpty());

        $this->expectException(RuntimeException::class);
        $this->reader()->find('AB12C');
    }

    private function reader(): PersonnelReader
    {
        return app(PersonnelReader::class);
    }
}
