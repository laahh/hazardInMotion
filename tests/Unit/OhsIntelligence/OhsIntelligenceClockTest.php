<?php

namespace Tests\Unit\OhsIntelligence;

use App\Services\OhsIntelligence\OhsIntelligenceClock;
use Carbon\Carbon;
use Tests\TestCase;

class OhsIntelligenceClockTest extends TestCase
{
    // Case 1 deviates from the plan brief's stated "awal" expectation: by the stated
    // nearest-named-point algorithm, 10:18 is 102 min from 12:00 vs 138 min from 08:00,
    // so the correct nearest point is 12:00 (tengah). See ledger Task 3 ruling.
    public function test_shift1_midday_resolves_to_nearest_window_tengah(): void
    {
        $slot = OhsIntelligenceClock::resolveSlot(Carbon::parse('2026-12-10 10:18:00', 'Asia/Makassar'));

        $this->assertSame('2026-12-10', $slot['work_date']);
        $this->assertSame(1, $slot['shift']);
        $this->assertSame('tengah', $slot['window']);
        $this->assertSame('2026-12-10 05:00:00', $slot['shift_start_local']);
        $this->assertSame('2026-12-10 17:00:00', $slot['shift_end_local']);
    }

    public function test_shift2_crossing_midnight_keeps_work_date_at_shift_start_day(): void
    {
        $slot = OhsIntelligenceClock::resolveSlot(Carbon::parse('2026-12-10 23:30:00', 'Asia/Makassar'));

        $this->assertSame('2026-12-10', $slot['work_date']);
        $this->assertSame(2, $slot['shift']);
        $this->assertSame('tengah', $slot['window']);
        $this->assertSame('2026-12-10 17:00:00', $slot['shift_start_local']);
        $this->assertSame('2026-12-11 05:00:00', $slot['shift_end_local']);
    }

    public function test_shift1_near_shift_end_resolves_to_window_akhir(): void
    {
        $slot = OhsIntelligenceClock::resolveSlot(Carbon::parse('2026-12-10 16:59:00', 'Asia/Makassar'));

        $this->assertSame('2026-12-10', $slot['work_date']);
        $this->assertSame(1, $slot['shift']);
        $this->assertSame('akhir', $slot['window']);
    }

    public function test_early_morning_after_midnight_belongs_to_previous_days_shift2(): void
    {
        $slot = OhsIntelligenceClock::resolveSlot(Carbon::parse('2026-12-11 02:00:00', 'Asia/Makassar'));

        $this->assertSame('2026-12-10', $slot['work_date']);
        $this->assertSame(2, $slot['shift']);
        $this->assertSame('tengah', $slot['window']);
        $this->assertSame('2026-12-10 17:00:00', $slot['shift_start_local']);
        $this->assertSame('2026-12-11 05:00:00', $slot['shift_end_local']);
    }
}
