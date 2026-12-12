<?php

declare(strict_types=1);

namespace App\Http\Controllers\OASe;

use App\Enums\OaseFindingStatus;
use App\Enums\OaseSiteCode;
use App\Http\Controllers\Controller;
use App\Models\OASe\OaseEvent;
use App\Models\OASe\OaseFinding;
use App\Services\OASe\OaseAccessScope;
use App\Services\OASe\OaseBeatsLookupService;
use App\Services\OASe\OaseCapaStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Finding & CAPA (PDF hlm. 7 & 9). Safety Operation mengawal penyelesaian:
 * owner/due_date/status bisa diubah, closed_date SELALU dihitung server
 * (tidak pernah diterima dari input) lewat OaseCapaStatusService.
 *
 * Index menampilkan EVENT (induk) dulu, bukan finding mentah — klik "Detail"
 * baru masuk ke daftar finding milik event itu (lihat byEvent()), atas
 * permintaan eksplisit user supaya navigasinya ikut struktur Execution
 * Tracker (per event), bukan tabel finding datar seperti sebelumnya.
 *
 * Sama seperti Execution Tracker, halaman ini SELALU dibatasi ke event milik
 * user yang login (assessor_user_id), lepas dari permission
 * 'oase.events.view-all' — worklist pribadi, bukan monitor lintas assessor.
 */
class OaseFindingController extends Controller
{
    public function index(Request $request): View
    {
        $scope = new OaseAccessScope($request->user());

        $findingsScope = fn () => OaseFinding::query()
            ->when($scope->allowedSites(), fn ($q, $sites) => $q->whereIn('site', $sites))
            ->whereHas('event', fn ($eq) => $eq->where('assessor_user_id', $request->user()->getKey()));

        $allScoped = $findingsScope()->with('beatsReports')->get();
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

        // Event yang punya minimal 1 finding sesuai filter status/risk yang
        // dipilih (filter itu tetap bekerja atas data finding, cuma yang
        // ditampilkan jadi daftar event induknya, bukan finding satu-satu).
        $eventIds = $findingsScope()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('risk'), fn ($q) => $q->where('risk', $request->query('risk')))
            ->pluck('event_id')
            ->unique();

        $events = OaseEvent::query()
            ->whereIn('id', $eventIds)
            ->where('assessor_user_id', $request->user()->getKey())
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($qq) => $qq
                ->where('theme', 'like', '%' . $request->query('q') . '%')
                ->orWhere('company', 'like', '%' . $request->query('q') . '%')
                ->orWhere('assessor_name', 'like', '%' . $request->query('q') . '%')))
            ->when($request->filled('site'), fn ($q) => $q->where('site', $request->query('site')))
            ->withCount([
                'findings as findings_total',
                'findings as findings_open' => fn ($q) => $q->where('status', '!=', 'closed'),
                'findings as findings_closed' => fn ($q) => $q->where('status', 'closed'),
                'findings as findings_critical' => fn ($q) => $q->where('critical_flag', true),
                'findings as findings_overdue' => fn ($q) => $q->where('status', '!=', 'closed')
                    ->whereNotNull('due_date')
                    ->where('due_date', '<', now()->toDateString()),
            ])
            ->orderByDesc('planned_date')
            ->paginate(20)
            ->withQueryString();

        return view('oase.findings.index', [
            'events' => $events,
            'statuses' => OaseFindingStatus::cases(),
            'metrics' => $metrics,
            'sites' => OaseSiteCode::options(),
        ]);
    }

    public function byEvent(Request $request, OaseEvent $event, OaseBeatsLookupService $lookup): View
    {
        $scope = new OaseAccessScope($request->user());

        abort_if(
            $scope->allowedSites() !== null && ! in_array($event->site, $scope->allowedSites(), true),
            403
        );
        abort_if($event->assessor_user_id !== $request->user()->getKey(), 403);

        $riskOrder = ['Red' => 0, 'Yellow' => 1, 'Blue' => 2, 'Green' => 3];

        $findings = $event->findings()
            ->with('beatsReports')
            ->get()
            ->sortBy(fn (OaseFinding $f) => sprintf(
                '%d-%d-%d',
                $riskOrder[$f->risk] ?? 4,
                $f->isOverdue() ? 0 : 1,
                $f->status === 'closed' ? 1 : 0
            ))
            ->values();

        // Pelapor BEATS (SID) di form "Tambah Laporan Hazard/Inspeksi"
        // default-nya dicocokkan ke user yang sedang login (by nama, karena
        // users.name di aplikasi ini TIDAK menyimpan SID) — assessor yang
        // sama dengan pelapor tidak perlu cari manual tiap kali menambah
        // draft; tetap bisa diganti lewat pencarian kalau pelapor
        // sebenarnya orang lain.
        $defaultPelapor = collect($lookup->pelaporOptions($request->user()->name))->first();

        return view('oase.findings.event', [
            'event' => $event,
            'findings' => $findings,
            'defaultPelapor' => $defaultPelapor,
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

        return redirect()->back()
            ->with('success', "CAPA {$finding->finding_code} berhasil diperbarui.")
            ->with('expand_capa', $finding->id);
    }
}
