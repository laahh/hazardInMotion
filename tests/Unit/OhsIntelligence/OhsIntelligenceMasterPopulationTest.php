<?php

namespace Tests\Unit\OhsIntelligence;

use App\Services\OhsIntelligence\OhsIntelligenceMasterPopulation;
use Tests\TestCase;

class OhsIntelligenceMasterPopulationTest extends TestCase
{
    public function test_loads_101_active_sid_with_override_applied(): void
    {
        $rows = (new OhsIntelligenceMasterPopulation())->load();

        $this->assertCount(101, $rows);

        $bySid = collect($rows)->keyBy('sid');
        $this->assertSame('MARINE', $bySid['4FRDF']['site_evaluasi']);
        $this->assertSame('HO', $bySid['4FRDF']['site_final']); // site_final unchanged, only site_evaluasi overridden
        $this->assertSame('Heru Prasetya — override HO→MARINE, semua RFID valid', $bySid['4FRDF']['override_reason']);
        $this->assertNull($bySid['Z9N1I']['override_reason']); // non-overridden SID

        $this->assertSame(25, collect($rows)->where('site_evaluasi', 'HO')->count());
        $this->assertSame(3, collect($rows)->where('site_evaluasi', 'MARINE')->count());

        foreach ($rows as $row) {
            $this->assertSame(
                ['sid', 'nama', 'nik', 'site_final', 'site_evaluasi', 'override_reason', 'status_karyawan'],
                array_keys($row)
            );
            $this->assertSame('AKTIF', $row['status_karyawan']);
        }
    }
}
