<?php

declare(strict_types=1);

namespace App\Http\Controllers\OASe;

use App\Enums\OaseFindingStatus;
use App\Http\Controllers\Controller;
use App\Models\OASe\OaseFinding;
use App\Models\OASe\OaseSite;
use App\Services\OASe\OaseAccessScope;
use App\Services\OASe\OaseCapaStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Finding & CAPA (PDF hlm. 7 & 9). Safety Operation mengawal penyelesaian:
 * owner/due_date/status bisa diubah, closed_date SELALU dihitung server
 * (tidak pernah diterima dari input) lewat OaseCapaStatusService.
 */
class OaseFindingController extends Controller
{
    public function index(Request $request): View
    {
        $scope = new OaseAccessScope($request->user());

        $baseQuery = fn () => OaseFinding::query()
            ->when($scope->allowedSites(), fn ($q, $sites) => $q->whereIn('site', $sites))
            ->when($scope->restrictedToOwnEvents(), fn ($q) => $q->whereHas(
                'event',
                fn ($eq) => $eq->where('assessor_user_id', $request->user()->getKey())
            ));

        $allScoped = $baseQuery()->with('beatsReports')->get();
        $open = $allScoped->filter(fn (OaseFinding $f) => $f->status !== 'closed');
        $closed = $allScoped->filter(fn (OaseFinding $f) => $f->status === 'closed');
        $overdueOpen = $open->filter(fn (OaseFinding $f) => $f->isOverdue());
        $reported = $allScoped->filter(fn (OaseFinding $f) => $f->beatsReports->contains(fn ($b) => $b->status === 'reported'));

        $metrics = [
            'total' => $allScoped->count(),
            'open' => $open->count(),
            'open_pct' => $allScoped->count() ? (int) round($open->count() / $allScoped->count() * 100) : 0,
            'closed' => $closed->count(),
            'closed_pct' => $allScoped->count() ? (int) round($closed->count() / $allScoped->count() * 100) : 0,
            'open_red' => $open->where('risk', 'Red')->count(),
            'overdue' => $overdueOpen->count(),
            'beats_pct' => $allScoped->count() ? (int) round($reported->count() / $allScoped->count() * 100) : 0,
            'beats_reported' => $reported->count(),
        ];

        $findings = $baseQuery()
            ->with(['event', 'beatsReports'])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($qq) => $qq
                ->where('description', 'like', '%' . $request->query('q') . '%')
                ->orWhere('owner', 'like', '%' . $request->query('q') . '%')
                ->orWhere('peepo', 'like', '%' . $request->query('q') . '%')))
            ->when($request->filled('site'), fn ($q) => $q->where('site', $request->query('site')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('risk'), fn ($q) => $q->where('risk', $request->query('risk')))
            ->orderByDesc('created_date')
            ->paginate(20)
            ->withQueryString();

        return view('oase.findings.index', [
            'findings' => $findings,
            'statuses' => OaseFindingStatus::cases(),
            'metrics' => $metrics,
            'sites' => OaseSite::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function show(OaseFinding $finding): View
    {
        return view('oase.findings.show', [
            'finding' => $finding->load(['event', 'beatsReports']),
        ]);
    }

    public function update(Request $request, OaseFinding $finding, OaseCapaStatusService $capa): RedirectResponse
    {
        // '' (due date dikosongkan) bukan null bagi 'nullable'; normalisasi
        // dulu supaya rule 'date' tidak gagal saat field sengaja dikosongkan.
        if ($request->input('due_date') === '') {
            $request->merge(['due_date' => null]);
        }

        $data = $request->validate([
            'owner' => ['nullable', 'string', 'max:150'],
            'due_date' => ['nullable', 'date'],
            'followup' => ['nullable', 'string'],
            'evidence' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'string', 'in:open,in_progress,closed'],
        ]);

        $previousStatus = $finding->status;
        $previousClosedDate = $finding->closed_date;

        $finding->fill([
            'owner' => $data['owner'] ?? null,
            'due_date' => $data['due_date'] ?? null,
            'followup' => $data['followup'] ?? null,
            'evidence' => $data['evidence'] ?? null,
            'status' => $data['status'],
        ]);

        $finding->closed_date = $capa->resolveClosedDate(
            $previousStatus,
            $data['status'],
            $previousClosedDate,
            now()
        );

        $finding->save();

        return redirect()->route('oase.findings.show', $finding)->with('success', "CAPA {$finding->finding_code} berhasil diperbarui.");
    }
}
