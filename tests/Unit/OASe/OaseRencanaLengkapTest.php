<?php

declare(strict_types=1);

namespace Tests\Unit\OASe;

use App\Models\OASe\OaseEvent;
use App\Services\OASe\OaseRencanaEvent;
use PHPUnit\Framework\TestCase;

class OaseRencanaLengkapTest extends TestCase
{
    /** @param  array<string, list<string>|null>  $kolom */
    private function event(array $kolom): OaseEvent
    {
        $event = new OaseEvent();
        $event->setRawAttributes(array_map(fn ($v) => $v === null ? null : json_encode($v), $kolom));

        return $event;
    }

    public function test_skema_lama_cukup_reference_dan_critical_control(): void
    {
        $this->assertTrue(OaseRencanaEvent::lengkap(
            $this->event(['references' => ['SOP A'], 'critical_controls' => ['LOTO']]), false
        ));
        $this->assertFalse(OaseRencanaEvent::lengkap(
            $this->event(['references' => ['  ', ''], 'critical_controls' => ['LOTO']]), false
        ));
    }

    public function test_skema_baru_wajib_major_event_preventive_dan_mitigative(): void
    {
        $lengkap = [
            'references' => ['SOP A'],
            'major_events' => ['Unit terguling'],
            'critical_controls_preventive' => ['Tanggul pengaman'],
            'critical_controls_mitigative' => ['ROPS'],
        ];
        $this->assertTrue(OaseRencanaEvent::lengkap($this->event($lengkap), true));

        foreach (['major_events', 'critical_controls_preventive', 'critical_controls_mitigative'] as $kosong) {
            $this->assertFalse(
                OaseRencanaEvent::lengkap($this->event([...$lengkap, $kosong => []]), true),
                "{$kosong} kosong harus dianggap belum lengkap"
            );
        }
    }

    public function test_critical_control_lama_masuk_preventive_kalau_belum_dipisah(): void
    {
        $isi = OaseRencanaEvent::isi(
            $this->event(['references' => ['SOP A'], 'critical_controls' => ['LOTO', ' ']]), true
        );

        $this->assertSame(['LOTO'], $isi['critical_controls_preventive']);
        $this->assertSame([], $isi['critical_controls_mitigative']);
        $this->assertSame([], $isi['major_events']);
    }

    public function test_input_dibersihkan_dan_critical_controls_digabung(): void
    {
        $data = OaseRencanaEvent::dariInput([
            'references' => [' SOP A ', '', 'SOP A'],
            'major_events' => ['Terguling'],
            'critical_controls_preventive' => ['Tanggul', 'ROPS'],
            'critical_controls_mitigative' => ['ROPS', 'Seat belt'],
        ], true);

        $this->assertSame(['SOP A'], $data['references']);
        $this->assertSame(['Tanggul', 'ROPS', 'Seat belt'], $data['critical_controls']);
    }

    public function test_planner_opsional_execution_wajib(): void
    {
        [$opsional] = OaseRencanaEvent::aturan(false, true);
        [$wajib] = OaseRencanaEvent::aturan(true, true);

        $this->assertContains('nullable', $opsional['major_events']);
        $this->assertNotContains('required', $opsional['major_events']);
        $this->assertContains('required', $wajib['major_events']);
    }
}
