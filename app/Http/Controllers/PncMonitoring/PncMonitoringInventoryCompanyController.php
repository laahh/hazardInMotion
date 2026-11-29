<?php

declare(strict_types=1);

namespace App\Http\Controllers\PncMonitoring;

use App\Http\Controllers\Controller;
use App\Http\Requests\PncMonitoring\PncMonitoringInventoryCompanyRequest;
use App\Models\PncMonitoring\PncMonitoringInspeksiPengguna;
use App\Models\PncMonitoring\PncMonitoringInventoryCompany;
use App\Models\PncMonitoring\PncMonitoringInventoryCompanyTool;
use App\Models\PncMonitoring\PncMonitoringInventoryToolMaster;
use App\Services\PncMonitoring\PncMonitoringInventoryAssetProvisioningService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class PncMonitoringInventoryCompanyController extends Controller
{
    public function __construct(
        private readonly PncMonitoringInventoryAssetProvisioningService $provisioning,
    ) {}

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
            'companyNames' => $this->companyNames(),
            'inspeksiPengguna' => $this->inspeksiPengguna(),
        ]);
    }

    public function store(PncMonitoringInventoryCompanyRequest $request): RedirectResponse
    {
        [$company, $created] = DB::transaction(function () use ($request): array {
            $company = PncMonitoringInventoryCompany::query()->create($request->corePayload());
            $rows = $request->toolsPayload();
            $this->syncTools($company, $rows);
            $created = $this->provisionAssets($company, $rows);

            return [$company, $created];
        });

        return redirect()
            ->route('pnc-monitoring.inventory-companies.edit', $company)
            ->with('success', $this->savedMessage('Perusahaan disimpan.', $created));
    }

    public function edit(PncMonitoringInventoryCompany $inventoryCompany): View
    {
        $inventoryCompany->load('tools.toolMaster', 'tools.inspectorPengguna');
        $inventoryCompany->load(['assets' => fn ($q) => $q->with('toolMaster')->orderBy('tool_master_id')->orderBy('asset_id')]);

        return view('pnc-monitoring.inventory-companies.form', [
            'mode' => 'edit',
            'row' => $inventoryCompany,
            'toolMasters' => $this->toolMasters(),
            'companyNames' => $this->companyNames(),
            'inspeksiPengguna' => $this->inspeksiPengguna(),
        ]);
    }

    public function update(PncMonitoringInventoryCompanyRequest $request, PncMonitoringInventoryCompany $inventoryCompany): RedirectResponse
    {
        $created = DB::transaction(function () use ($request, $inventoryCompany): int {
            $inventoryCompany->update($request->corePayload());
            $rows = $request->toolsPayload();
            $this->syncTools($inventoryCompany, $rows);

            return $this->provisionAssets($inventoryCompany, $rows);
        });

        return redirect()
            ->route('pnc-monitoring.inventory-companies.edit', $inventoryCompany)
            ->with('success', $this->savedMessage('Perusahaan diperbarui.', $created));
    }

    public function labels(PncMonitoringInventoryCompany $inventoryCompany): View
    {
        $inventoryCompany->load(['assets' => fn ($q) => $q->with('toolMaster')->orderBy('tool_master_id')->orderBy('asset_id')]);

        return view('pnc-monitoring.inventory-companies.labels', [
            'company' => $inventoryCompany,
        ]);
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

    /**
     * @return SupportCollection<int, string>
     */
    private function companyNames(): SupportCollection
    {
        return PncMonitoringInventoryCompany::query()
            ->orderBy('name')
            ->pluck('name')
            ->unique()
            ->values();
    }

    /**
     * @return Collection<int, PncMonitoringInspeksiPengguna>
     */
    private function inspeksiPengguna(): Collection
    {
        return PncMonitoringInspeksiPengguna::query()
            ->orderBy('nama')
            ->get();
    }

    /**
     * @param  list<array{tool_master_id:int,quantity:int,inspector_pengguna_id:?int}>  $rows
     */
    private function syncTools(PncMonitoringInventoryCompany $company, array $rows): void
    {
        $companyId = $company->company_id;

        PncMonitoringInventoryCompanyTool::query()->where('company_id', $companyId)->delete();

        if ($rows === []) {
            return;
        }

        PncMonitoringInventoryCompanyTool::query()->insert(array_map(
            static fn (array $row): array => ['company_id' => $companyId, ...$row],
            $rows,
        ));
    }

    /**
     * Buat unit aset (inventory_id + rfid_code otomatis) sampai jumlahnya mencapai
     * kuantitas yang diminta per jenis alat — tidak pernah menghapus unit yang
     * sudah terdaftar.
     *
     * @param  list<array{tool_master_id:int,quantity:int,inspector_pengguna_id:?int}>  $rows
     */
    private function provisionAssets(PncMonitoringInventoryCompany $company, array $rows): int
    {
        $quantityByTool = [];
        foreach ($rows as $row) {
            $quantityByTool[$row['tool_master_id']] = ($quantityByTool[$row['tool_master_id']] ?? 0) + $row['quantity'];
        }

        $created = 0;
        foreach ($quantityByTool as $toolMasterId => $quantity) {
            $created += $this->provisioning->provisionForCompanyTool($company->company_id, $toolMasterId, $quantity, $company->type);
        }

        return $created;
    }

    private function savedMessage(string $base, int $created): string
    {
        if ($created === 0) {
            return $base;
        }

        return $base." {$created} unit aset baru dibuat otomatis beserta kode RFID & QR-nya.";
    }
}
