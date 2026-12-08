<?php

declare(strict_types=1);

namespace App\Http\Controllers\OASe;

use App\Enums\OaseEventStatus;
use App\Http\Controllers\Controller;
use App\Models\OASe\OaseCompany;
use App\Models\OASe\OaseEvent;
use App\Models\OASe\OaseSite;
use App\Models\User;
use App\Services\OASe\OaseAccessScope;
use App\Services\OASe\OaseCodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Event Planner (PDF hlm. 6, "01 Event Planner"). Super Admin membuat
 * rencana; Assessor & Safety Operation hanya melihat (terbatas scope-nya).
 */
class OaseEventController extends Controller
{
    public function index(Request $request): View
    {
        $scope = new OaseAccessScope($request->user());

        $events = OaseEvent::query()
            ->when($scope->allowedSites(), fn ($q, $sites) => $q->whereIn('site', $sites))
            ->when($scope->restrictedToOwnEvents(), fn ($q) => $q->where('assessor_user_id', $request->user()->getKey()))
            ->when($request->filled('site'), fn ($q) => $q->where('site', $request->query('site')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($qq) => $qq
                ->where('theme', 'like', '%' . $request->query('q') . '%')
                ->orWhere('company', 'like', '%' . $request->query('q') . '%')
                ->orWhere('assessor_name', 'like', '%' . $request->query('q') . '%')))
            ->orderByDesc('planned_date')
            ->paginate(20)
            ->withQueryString();

        return view('oase.events.index', [
            'events' => $events,
            'sites' => OaseSite::query()->where('is_active', true)->orderBy('name')->get(),
            'statuses' => OaseEventStatus::cases(),
            'canManage' => $scope->isSuperAdmin(),
        ]);
    }

    public function create(): View
    {
        return view('oase.events.form', [
            'event' => new OaseEvent(['year' => (int) now()->format('Y'), 'plan_week' => (int) now()->format('W')]),
            'sites' => OaseSite::query()->where('is_active', true)->orderBy('name')->get(),
            'companies' => OaseCompany::query()->where('is_active', true)->orderBy('name')->get(),
            'assessors' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, OaseCodeGenerator $codes): RedirectResponse
    {
        $data = $this->validated($request);

        $event = new OaseEvent($data);
        $event->event_code = $codes->nextEventCode();
        $event->status = OaseEventStatus::Planned->value;
        $event->created_by = $request->user()->name;
        $event->save();

        return redirect()->route('oase.events.index')->with('success', "Event {$event->event_code} berhasil dibuat.");
    }

    public function edit(OaseEvent $event): View
    {
        return view('oase.events.form', [
            'event' => $event,
            'sites' => OaseSite::query()->where('is_active', true)->orderBy('name')->get(),
            'companies' => OaseCompany::query()->where('is_active', true)->orderBy('name')->get(),
            'assessors' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, OaseEvent $event): RedirectResponse
    {
        $event->fill($this->validated($request))->save();

        return redirect()->route('oase.events.index')->with('success', "Event {$event->event_code} berhasil diperbarui.");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'type' => ['nullable', 'string', 'max:50'],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'company' => ['required', 'string', 'max:150'],
            'site' => ['required', 'string', 'max:20'],
            'theme' => ['required', 'string', 'max:255'],
            'references' => ['nullable', 'array'],
            'references.*' => ['string', 'max:255'],
            'critical_controls' => ['nullable', 'array'],
            'critical_controls.*' => ['string', 'max:255'],
            'assessor_user_id' => ['required', 'integer'],
            'plan_week' => ['required', 'integer', 'min:1', 'max:53'],
            'planned_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $assessor = User::query()->find($data['assessor_user_id']);
        $data['assessor_name'] = $assessor?->name ?? '';
        $data['type'] = $data['type'] ?? 'Mini CA';

        return $data;
    }
}
