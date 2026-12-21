<?php

declare(strict_types=1);

namespace Tests\Unit\OASe;

use App\Http\Controllers\OASe\OaseExecutionController;
use App\Models\OASe\OaseEvent;
use PHPUnit\Framework\TestCase;

class OaseRencanaLengkapTest extends TestCase
{
    private function event(?array $references, ?array $controls): OaseEvent
    {
        $event = new OaseEvent();
        $event->setRawAttributes([
            'references' => $references === null ? null : json_encode($references),
            'critical_controls' => $controls === null ? null : json_encode($controls),
        ]);

        return $event;
    }

    public function test_lengkap_kalau_keduanya_punya_isi(): void
    {
        $this->assertTrue(OaseExecutionController::rencanaLengkap($this->event(['SOP A'], ['LOTO'])));
    }

    public function test_tidak_lengkap_kalau_salah_satu_kosong_atau_hanya_spasi(): void
    {
        $this->assertFalse(OaseExecutionController::rencanaLengkap($this->event(null, ['LOTO'])));
        $this->assertFalse(OaseExecutionController::rencanaLengkap($this->event(['SOP A'], [])));
        $this->assertFalse(OaseExecutionController::rencanaLengkap($this->event(['  ', ''], ['LOTO'])));
    }
}
