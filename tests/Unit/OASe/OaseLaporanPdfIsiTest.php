<?php

declare(strict_types=1);

namespace Tests\Unit\OASe;

use App\Models\OASe\OaseBeatsReport;
use App\Models\OASe\OaseChecklistAnswer;
use App\Models\OASe\OaseEvent;
use App\Models\OASe\OaseFinding;
use App\Models\OASe\OaseMasterChecklist;
use App\Models\OASe\OaseMasterChecklistItem;
use App\Services\OASe\OaseLaporanPdfIsi;
use Tests\TestCase;

/** Angka acuan = laporan contoh dari user (24 parameter, 5 temuan, 77,46%). Tanpa DB. */
class OaseLaporanPdfIsiTest extends TestCase
{
    /** PEEPO => daftar [level, sesuai]. */
    private const CONTOH = [
        'People' => [['Red', 1], ['Red', 1], ['Yellow', 0], ['Yellow', 1], ['Blue', 1]],
        'Equipment' => [['Red', 1], ['Yellow', 1], ['Yellow', 1], ['Blue', 1], ['Blue', 1]],
        'Environment' => [['Red', 1], ['Yellow', 1], ['Yellow', 1], ['Blue', 1], ['Blue', 1]],
        'Procedure' => [['Red', 0], ['Yellow', 0], ['Yellow', 0], ['Yellow', 1]],
        'Organization' => [['Red', 1], ['Yellow', 0], ['Yellow', 1], ['Blue', 1], ['Blue', 1]],
    ];

    /** @param  array<string, mixed>  $kolom */
    private function event(array $kolom = [], array $contoh = self::CONTOH): OaseEvent
    {
        $event = (new OaseEvent())->forceFill($kolom + [
            'event_code' => 'OASE-2026-0001',
            'theme' => 'Pemasangan Tiang Listrik Menggunakan Truck Crane',
            'company' => 'PT Contoh',
            'site' => 'BMO1',
            'assessor_name' => 'Compliance Specialist BMO1',
            'actual_date' => '2026-12-16',
            'references' => ['P-SFO-01', 'P-DCR-02'],
            'major_events' => ['Pekerja tertimpa tiang listrik yang sedang diangkat'],
            'critical_controls_preventive' => ['Zona eksklusi area angkat', 'Integritas truck crane'],
            'critical_controls_mitigative' => ['Pemisahan area kerja dari lalu lintas'],
            'control_results' => [
                ['control' => 'Zona eksklusi area angkat', 'result' => 'Non-Comply'],
                ['control' => 'Integritas truck crane', 'result' => 'Comply'],
            ],
            'conclusion_system_evaluation' => 'Memadai dengan Catatan',
            'conclusion_system_evaluation_note' => "- Standar kerja tersedia\n2) P2H belum konsisten\n\n1,5 kali tinggi tiang",
            'conclusion_critical_control' => 'Direncanakan & Tidak Diterapkan',
        ]);

        $id = 0;
        $items = $jawaban = $temuan = [];
        foreach ($contoh as $peepo => $daftar) {
            foreach ($daftar as $urut => [$level, $sesuai]) {
                $id++;
                $items[] = (new OaseMasterChecklistItem())->forceFill(['id' => $id, 'peepo' => $peepo, 'level' => $level, 'sort_order' => $urut]);
                $jawaban[] = (new OaseChecklistAnswer())->forceFill(['master_checklist_item_id' => $id, 'level' => $level, 'hasil_1' => 1, 'hasil_2' => $sesuai]);
                if ($sesuai === 0) {
                    $temuan[] = (new OaseFinding())->forceFill(['id' => $id, 'master_checklist_item_id' => $id, 'peepo' => $peepo, 'risk' => $level, 'description' => "Temuan {$peepo} {$id} <b>"])
                        ->setRelation('beatsReports', collect());
                }
            }
        }

        return $event
            ->setRelation('checklist', (new OaseMasterChecklist())->setRelation('items', collect($items)))
            ->setRelation('checklistAnswers', collect($jawaban))
            ->setRelation('findings', collect($temuan));
    }

    private function susun(OaseEvent $event): array
    {
        return (new OaseLaporanPdfIsi())->susun($event, true);
    }

    public function test_skor_berbobot_sama_dengan_laporan_contoh(): void
    {
        $l = $this->susun($this->event());

        $this->assertSame('77,46%', OaseLaporanPdfIsi::persen($l['skor']['total']));
        $this->assertSame(
            ['People' => '81,25%', 'Equipment' => '100%', 'Environment' => '100%', 'Procedure' => '23,08%', 'Organization' => '78,57%'],
            collect($l['skor']['peepo'])->mapWithKeys(fn ($p) => [$p['nama'] => OaseLaporanPdfIsi::persen($p['persen'])])->all()
        );
        $this->assertSame(['Red' => 1, 'Yellow' => 4, 'Blue' => 0, 'Green' => 0], $l['sebaran']);
        $this->assertSame(
            'Dari 24 parameter PEEPO yang dinilai, terdapat 5 ketidaksesuaian dengan 5 temuan: 1 Red dan 4 Yellow. Satu-satunya temuan Red berada pada Procedure.',
            $l['ringkasan']
        );
        $this->assertSame(['Procedure', '(23,08%) adalah parameter terlemah dan menyumbang 3 dari 5 temuan.'], $l['poin'][0]);
    }

    public function test_temuan_urut_level_dan_membawa_nomor_pertanyaan(): void
    {
        $t = $this->susun($this->event())['temuan'];

        $this->assertSame('Red', $t[0]['level']);
        $this->assertSame(['Procedure', 1], [$t[0]['peepo'], $t[0]['no_pertanyaan']]);
        $this->assertSame('STOP & Eskalasi ke PJO', $t[0]['tindak_lanjut']);
        $this->assertSame(['People', 3], [$t[1]['peepo'], $t[1]['no_pertanyaan']]);
    }

    public function test_tidak_relevan_belum_dinilai_dan_tanpa_level_tidak_ikut_skor(): void
    {
        $event = $this->event([], ['People' => [['Red', 1], ['Yellow', 1], ['Blue', 1], ['Green', 1]]]);
        $event->checklistAnswers[1]->forceFill(['hasil_1' => 0, 'hasil_2' => null]);
        $event->checklistAnswers[2]->forceFill(['hasil_2' => null]);
        $event->checklistAnswers[3]->forceFill(['level' => null, 'hasil_2' => 0]);
        $event->checklist->items[3]->level = null;
        // Sisa jawaban dari checklist yang pernah dipakai sebelumnya.
        $event->checklistAnswers->push((new OaseChecklistAnswer())->forceFill(['master_checklist_item_id' => 999, 'level' => 'Red', 'hasil_1' => 1, 'hasil_2' => 0]));

        $s = $this->susun($event)['skor'];

        $this->assertSame([100.0, 2, 1, 1, 1], [(float) $s['total'], $s['dinilai'], $s['tidakSesuai'], $s['belumDinilai'], $s['tanpaLevel']]);
    }

    public function test_critical_control_memakai_hasil_verifikasi(): void
    {
        $k = $this->susun($this->event())['kontrol'];

        $this->assertSame(['Tidak sesuai (Non-Comply)', 'Sesuai (Comply)', 'Belum diverifikasi'], array_column($k, 'status'));
        $this->assertSame(['Preventive', 'Preventive', 'Mitigative'], array_column($k, 'jenis'));
    }

    public function test_catatan_dipecah_per_baris_tanpa_merusak_angka(): void
    {
        $this->assertSame(
            ['Standar kerja tersedia', 'P2H belum konsisten', '1,5 kali tinggi tiang'],
            $this->susun($this->event())['kesimpulan'][0]['catatan']
        );
    }

    public function test_lokasi_rinci_dari_beats(): void
    {
        $event = $this->event();
        $event->findings[0]->setRelation('beatsReports', collect([(new OaseBeatsReport())->forceFill(['lokasi' => 'Hauling', 'detail_lokasi' => 'Jalan Hauling Agathis Km 12'])]));

        $this->assertSame(['Lokasi', 'Jalan Hauling Agathis Km 12, BMO1'], $this->susun($event)['info'][2]);
        $this->assertSame(['Tanggal', '16 Desember 2026'], $this->susun($event)['info'][3]);
    }

    public function test_view_dirender_dan_teks_di_escape(): void
    {
        $html = view('oase.execution.laporan-pdf', ['laporan' => $this->susun($this->event())])->render();

        $this->assertStringContainsString('77,46%', $html);
        $this->assertStringContainsString('PERINGATAN KESELAMATAN', $html);
        $this->assertStringContainsString('&lt;b&gt;', $html);
        $this->assertStringNotContainsString('Cetak / Simpan PDF', $html);
    }

    public function test_event_kosong_tetap_bisa_dirender(): void
    {
        $event = (new OaseEvent())->forceFill(['event_code' => 'OASE-X', 'actual_date' => '2026-12-16'])
            ->setRelation('checklist', null)->setRelation('checklistAnswers', collect())->setRelation('findings', collect());

        $html = view('oase.execution.laporan-pdf', ['laporan' => $this->susun($event), 'cetakManual' => true])->render();

        $this->assertStringContainsString('Belum ada pertanyaan checklist yang dinilai', $html);
        $this->assertStringNotContainsString('PERINGATAN KESELAMATAN', $html);
        $this->assertStringContainsString('Cetak / Simpan PDF', $html);
    }

    public function test_temuan_banyak_pindah_ke_lampiran_tanpa_ada_yang_hilang(): void
    {
        $event = $this->event([], ['Procedure' => array_fill(0, 9, ['Yellow', 0])]);
        $html = view('oase.execution.laporan-pdf', ['laporan' => $this->susun($event)])->render();

        $this->assertStringContainsString('LAMPIRAN: DAFTAR TEMUAN LENGKAP', $html);
        $this->assertStringContainsString('4 temuan lain ada di lampiran', $html);
        foreach (range(1, 9) as $n) {
            $this->assertStringContainsString("Temuan Procedure {$n} ", $html);
        }

        $sedikit = view('oase.execution.laporan-pdf', ['laporan' => $this->susun($this->event())])->render();
        $this->assertStringNotContainsString('LAMPIRAN', $sedikit);
    }
}
