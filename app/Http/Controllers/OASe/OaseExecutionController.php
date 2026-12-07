<?php

declare(strict_types=1);

namespace App\Http\Controllers\OASe;

use App\Enums\OaseEventStatus;
use App\Enums\OaseFindingStatus;
use App\Http\Controllers\Controller;
use App\Models\OASe\OaseEvent;
use App\Services\OASe\OaseAccessScope;
use App\Services\OASe\OaseCodeGenerator;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Execution Tracker (PDF hlm. 6, "02 Execution Tracker"): assessor mengisi
 * aktualisasi dan mendaftarkan finding dalam satu form yang sama
 * ("Save Actual & All Findings"), disimpan dalam satu transaksi DB.
 */
class OaseExecutionController extends Controller
{
    public function index(Request $request): View
    {
        $scope = new OaseAccessScope($request->user());

        $events = OaseEvent::query()
            ->when($scope->allowedSites(), fn ($q, $sites) => $q->whereIn('site', $sites))
            ->when($scope->restrictedToOwnEvents(), fn ($q) => $q->where('assessor_user_id', $request->user()->getKey()))
            ->orderBy('planned_date')
            ->paginate(20)
            ->withQueryString();

        return view('oase.execution.index', ['events' => $events]);
    }

    public function edit(OaseEvent $event): View
    {
        return view('oase.execution.form', [
            'event' => $event->load('findings'),
        ]);
    }

    public function update(Request $request, OaseEvent $event, OaseCodeGenerator $codes): RedirectResponse
    {
        // Input date kosong datang sebagai '' (bukan null); 'nullable' tidak
        // menyaring itu, jadi dinormalisasi dulu supaya rule 'date' tidak gagal.
        $request->merge([
            'findings' => collect($request->input('findings', []))
                ->map(fn ($row) => [...$row, 'due_date' => ($row['due_date'] ?? '') === '' ? null : $row['due_date']])
                ->all(),
        ]);

        $data = $request->validate([
            'actual_date' => ['required', 'date'],
            'stop_operation' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string'],
            'findings' => ['nullable', 'array'],
            // Input hidden kosong untuk finding baru: '' bukan null, jadi
            // sengaja tidak divalidasi integer di sini (lihat sanitasi di bawah).
            'findings.*.id' => ['nullable'],
            'findings.*.description' => ['required_with:findings.*.risk', 'string'],
            'findings.*.peepo' => ['nullable', 'string', 'max:50'],
            'findings.*.criteria' => ['nullable', 'string', 'max:100'],
            'findings.*.criteria_detail' => ['nullable', 'string', 'max:255'],
            'findings.*.analysis' => ['nullable', 'string', 'max:150'],
            'findings.*.control' => ['nullable', 'string'],
            'findings.*.risk' => ['required_with:findings.*.description', 'string', 'in:Red,Yellow,Blue,Green'],
            'findings.*.critical_flag' => ['nullable', 'boolean'],
            'findings.*.followup' => ['nullable', 'string'],
            'findings.*.owner' => ['nullable', 'string', 'max:150'],
            'findings.*.due_date' => ['nullable', 'date'],
        ]);

        DB::transaction(function () use ($data, $event, $codes) {
            $actualDate = Carbon::parse($data['actual_date']);

            $event->fill([
                'actual_date' => $actualDate,
                'actual_week' => (int) $actualDate->format('W'),
                'status' => OaseEventStatus::Done->value,
                'stop_operation' => $data['stop_operation'] ?? null,
                'notes' => $data['notes'] ?? null,
            ])->save();

            foreach ($data['findings'] ?? [] as $row) {
                if (empty($row['description']) || empty($row['risk'])) {
                    continue;
                }

                $findingId = $row['id'] ?? null;
                $finding = ($findingId !== null && $findingId !== '')
                    ? $event->findings()->whereKey($findingId)->first()
                    : null;

                if ($finding === null) {
                    $finding = $event->findings()->make();
                    $finding->finding_code = $codes->nextFindingCode();
                    $finding->company = $event->company;
                    $finding->site = $event->site;
                    $finding->theme = $event->theme;
                    $finding->assessor_name = $event->assessor_name;
                    $finding->status = OaseFindingStatus::Open->value;
                    $finding->created_date = now()->toDateString();
                }

                $finding->fill([
                    'description' => $row['description'],
                    'peepo' => $row['peepo'] ?? null,
                    'criteria' => $row['criteria'] ?? null,
                    'criteria_detail' => $row['criteria_detail'] ?? null,
                    'analysis' => $row['analysis'] ?? null,
                    'control' => $row['control'] ?? null,
                    'risk' => $row['risk'],
                    'critical_flag' => (bool) ($row['critical_flag'] ?? false),
                    'followup' => $row['followup'] ?? null,
                    'owner' => $row['owner'] ?? null,
                    'due_date' => $row['due_date'] ?? null,
                ])->save();
            }
        });

        return redirect()->route('oase.execution.index')->with('success', "Aktualisasi {$event->event_code} dan seluruh finding berhasil disimpan.");
    }
}
