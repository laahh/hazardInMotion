<?php

declare(strict_types=1);

namespace App\Http\Controllers\OASe;

use App\Enums\OaseBeatsStatus;
use App\Http\Controllers\Controller;
use App\Models\OASe\OaseBeatsReport;
use App\Models\OASe\OaseFinding;
use App\Services\OASe\OaseCodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * BEATS reporting (PDF hlm. 8): satu finding bisa punya beberapa report
 * (Hazard/Inspeksi). Draft bisa diedit; "Laporkan Semua BEATS" mengunci
 * seluruh draft finding tsb. Simulasi lokal - belum ada API BEATS sungguhan
 * (lihat roadmap Fase 3 pada PDF hlm. 13).
 */
class OaseBeatsController extends Controller
{
    public function store(Request $request, OaseFinding $finding, OaseCodeGenerator $codes): RedirectResponse
    {
        $data = $request->validate([
            'report_type' => ['required', 'string', 'in:hazard,inspeksi'],
            'deskripsi_temuan' => ['nullable', 'string'],
            'klasifikasi' => ['nullable', 'string', 'max:150'],
            'lokasi' => ['nullable', 'string', 'max:255'],
        ]);

        $finding->beatsReports()->create([
            'report_code' => $codes->nextBeatsCode(),
            'report_type' => $data['report_type'],
            'company' => $finding->company,
            'site' => $finding->site,
            'pic' => $finding->owner ?: $finding->assessor_name,
            'pelapor_user_id' => $request->user()->getKey(),
            'pelapor_name' => $request->user()->name,
            'deskripsi_temuan' => $data['deskripsi_temuan'] ?: $finding->description,
            'klasifikasi' => $data['klasifikasi'] ?? null,
            'lokasi' => $data['lokasi'] ?? null,
            'status' => OaseBeatsStatus::Draft->value,
        ]);

        return redirect()->back()
            ->with('success', 'Draft BEATS berhasil ditambahkan.')
            ->with('expand_finding', $finding->id);
    }

    public function update(Request $request, OaseBeatsReport $beats): RedirectResponse
    {
        abort_if($beats->isLocked(), 422, 'BEATS yang sudah dilaporkan tidak bisa diedit.');

        $data = $request->validate([
            'deskripsi_temuan' => ['required', 'string'],
            'klasifikasi' => ['nullable', 'string', 'max:150'],
            'lokasi' => ['nullable', 'string', 'max:255'],
        ]);

        $beats->fill($data)->save();

        return redirect()->back()
            ->with('success', "Draft {$beats->report_code} berhasil diperbarui.")
            ->with('expand_finding', $beats->finding_id);
    }

    public function report(OaseBeatsReport $beats): RedirectResponse
    {
        abort_if($beats->isLocked(), 422, 'BEATS ini sudah dilaporkan.');

        $beats->fill([
            'status' => OaseBeatsStatus::Reported->value,
            'reported_at' => now(),
        ])->save();

        return redirect()->back()
            ->with('success', "{$beats->report_code} berhasil dilaporkan dan dikunci.")
            ->with('expand_finding', $beats->finding_id);
    }

    public function reportAll(OaseFinding $finding): RedirectResponse
    {
        $finding->beatsReports()
            ->where('status', OaseBeatsStatus::Draft->value)
            ->get()
            ->each(fn (OaseBeatsReport $beats) => $beats->fill([
                'status' => OaseBeatsStatus::Reported->value,
                'reported_at' => now(),
            ])->save());

        return redirect()->back()
            ->with('success', 'Seluruh draft BEATS finding ini berhasil dilaporkan.')
            ->with('expand_finding', $finding->id);
    }
}
