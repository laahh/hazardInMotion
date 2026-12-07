<?php

declare(strict_types=1);

namespace Tests\Unit\OASe;

use App\Services\OASe\OaseCapaStatusService;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * Aturan transisi status CAPA (OASe_End_to_End_Workflow_2026.pdf hlm. 9):
 * Open/In Progress -> Closed set closed_date otomatis; Closed -> Closed
 * pertahankan tanggal; Closed -> Open -> Closed reset lalu set tanggal baru;
 * tidak ada input manual closed_date.
 */
class OaseCapaStatusServiceTest extends TestCase
{
    private OaseCapaStatusService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new OaseCapaStatusService();
    }

    public function test_open_to_closed_sets_closed_date_to_now(): void
    {
        $now = new DateTimeImmutable('2026-12-08');

        $result = $this->service->resolveClosedDate('open', 'closed', null, $now);

        $this->assertEquals($now, $result);
    }

    public function test_in_progress_to_closed_sets_closed_date_to_now(): void
    {
        $now = new DateTimeImmutable('2026-12-08');

        $result = $this->service->resolveClosedDate('in_progress', 'closed', null, $now);

        $this->assertEquals($now, $result);
    }

    public function test_closed_to_closed_keeps_previous_closed_date(): void
    {
        $previousClosedDate = new DateTimeImmutable('2026-12-01');
        $now = new DateTimeImmutable('2026-12-08');

        $result = $this->service->resolveClosedDate('closed', 'closed', $previousClosedDate, $now);

        $this->assertEquals($previousClosedDate, $result);
    }

    public function test_closed_to_open_resets_closed_date_to_null(): void
    {
        $previousClosedDate = new DateTimeImmutable('2026-12-01');
        $now = new DateTimeImmutable('2026-12-08');

        $result = $this->service->resolveClosedDate('closed', 'open', $previousClosedDate, $now);

        $this->assertNull($result);
    }

    public function test_closed_to_open_to_closed_sets_new_closing_date(): void
    {
        $now = new DateTimeImmutable('2026-12-08');

        // Simulasikan dua langkah: reopen (closed_date jadi null), baru close lagi.
        $afterReopen = $this->service->resolveClosedDate('closed', 'open', new DateTimeImmutable('2026-12-01'), $now);
        $afterRecloseNow = new DateTimeImmutable('2026-12-10');
        $result = $this->service->resolveClosedDate('open', 'closed', $afterReopen, $afterRecloseNow);

        $this->assertEquals($afterRecloseNow, $result);
    }

    public function test_open_still_overdue_past_due_date(): void
    {
        $dueDate = new DateTimeImmutable('2026-12-01');
        $now = new DateTimeImmutable('2026-12-08');

        $label = $this->service->overdueLabel('open', $dueDate, null, $now);

        $this->assertSame('Overdue', $label);
    }

    public function test_open_not_overdue_before_due_date(): void
    {
        $dueDate = new DateTimeImmutable('2026-12-20');
        $now = new DateTimeImmutable('2026-12-08');

        $label = $this->service->overdueLabel('open', $dueDate, null, $now);

        $this->assertNull($label);
    }

    public function test_closed_after_due_date_is_closed_overdue(): void
    {
        $dueDate = new DateTimeImmutable('2026-12-01');
        $closedDate = new DateTimeImmutable('2026-12-05');
        $now = new DateTimeImmutable('2026-12-08');

        $label = $this->service->overdueLabel('closed', $dueDate, $closedDate, $now);

        $this->assertSame('Closed Overdue', $label);
    }

    public function test_closed_before_due_date_is_not_overdue(): void
    {
        $dueDate = new DateTimeImmutable('2026-12-10');
        $closedDate = new DateTimeImmutable('2026-12-05');
        $now = new DateTimeImmutable('2026-12-08');

        $label = $this->service->overdueLabel('closed', $dueDate, $closedDate, $now);

        $this->assertNull($label);
    }

    public function test_no_due_date_is_never_overdue(): void
    {
        $now = new DateTimeImmutable('2026-12-08');

        $this->assertNull($this->service->overdueLabel('open', null, null, $now));
    }
}
