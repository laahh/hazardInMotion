<?php

declare(strict_types=1);

namespace App\Http\Controllers\PncMonitoring;

use App\Http\Controllers\Controller;
use App\Http\Requests\PncMonitoring\PncMonitoringInventoryCompanyRequest;
use App\Models\PncMonitoring\PncMonitoringInventoryCompany;
use App\Models\PncMonitoring\PncMonitoringInventoryCompanyTool;
use App\Models\PncMonitoring\PncMonitoringInventoryToolMaster;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class PncMonitoringInventoryCompanyController extends Controller
{
    public function index(): View
    {
        return view('pnc-monitoring.inventory-companies.index', [
            'rows' => PncMonitoringInventoryCompany::query()->withCount(['assets', 'tools'])->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('pnc-monitoring.inventory-companies.form', [
            'mode' => 'create',
            'row' => new PncMonitoringInventoryCompany(),
            'toolMasters' => $this->toolMasters(),
        ]);
    }

    public function store(PncMonitoringInventoryCompanyRequest $request): RedirectResponse
    {
        $company = DB::transaction(function () use ($request): PncMonitoringInventoryCompany {
            $company = PncMonitoringInventoryCompany::query()->create($request->corePayload());
            $this->syncTools($company, $request);

            return $company;
        });

        return redirect()
            ->route('pnc-monitoring.inventory-companies.edit', $company)
            ->with('success', 'Perusahaan disimpan.');
    }

    public function edit(PncMonitoringInventoryCompany $inventoryCompany): View
    {
        $inventoryCompany->load('tools.toolMaster');

        return view('pnc-monitoring.inventory-companies.form', [
            'mode' => 'edit',
            'row' => $inventoryCompany,
            'toolMasters' => $this->toolMasters(),
        ]);
    }

    public function update(PncMonitoringInventoryCompanyRequest $request, PncMonitoringInventoryCompany $inventoryCompany): RedirectResponse
    {
        DB::transaction(function () use ($request, $inventoryCompany): void {
            $inventoryCompany->update($request->corePayload());
            $this->syncTools($inventoryCompany, $request);
        });

        return redirect()
            ->route('pnc-monitoring.inventory-companies.edit', $inventoryCompany)
            ->with('success', 'Perusahaan diperbarui.');
    }

    public function destroy(PncMonitoringInventoryCompany $inventoryCompany): RedirectResponse
    {
        if ($inventoryCompany->assets()->exists()) {
            return back()->withErrors(['company' => 'Perusahaan tidak bisa dihapus karena masih dipakai aset.']);
        }

        $inventoryCompany->delete();

        return redirect()
            ->route('pnc-monitoring.inventory-companies.index')
            ->with('success', 'Perusahaan dihapus.');
    }

    /**
     * @return Collection<int, PncMonitoringInventoryToolMaster>
     */
    private function toolMasters(): Collection
    {
        return PncMonitoringInventoryToolMaster::query()
            ->with('category')
            ->orderBy('standard_name')
            ->get();
    }

    private function syncTools(PncMonitoringInventoryCompany $company, PncMonitoringInventoryCompanyRequest $request): void
    {
        $companyId = $company->company_id;

        PncMonitoringInventoryCompanyTool::query()->where('company_id', $companyId)->delete();

        $rows = $request->toolsPayload();
        if ($rows === []) {
            return;
        }

        PncMonitoringInventoryCompanyTool::query()->insert(array_map(
            static fn (array $row): array => ['company_id' => $companyId, ...$row],
            $rows,
        ));
    }
}
