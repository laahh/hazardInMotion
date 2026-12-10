<?php

declare(strict_types=1);

namespace App\Http\Controllers\OASe;

use App\Enums\OaseFindingRisk;
use App\Enums\OasePeepoCategory;
use App\Http\Controllers\Controller;
use App\Models\OASe\OaseMasterChecklist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Master Checklist OASe (mis. "Mini CA"): bank pertanyaan PEEPO yang jadi
 * template. Bobot/skor ("HASIL" 2 kolom, "RISK") & Level di sini TETAP per
 * pertanyaan — bukan input assessment hidup (lihat pembahasan awal fitur
 * ini). Integrasi ke Execution Tracker nyata belum dibangun, ini cuma induk
 * data templatenya dulu.
 */
class OaseMasterChecklistController extends Controller
{
    public function index(Request $request): View
    {
        $checklists = OaseMasterChecklist::query()
            ->withCount('items')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . $request->query('q') . '%'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('oase.master-checklist.index', [
            'checklists' => $checklists,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $checklist = OaseMasterChecklist::create([
            ...$data,
            'is_active' => true,
            'created_by' => $request->user()->name,
        ]);

        return redirect()->route('oase.master-checklist.edit', $checklist)
            ->with('success', "Master Checklist \"{$checklist->name}\" berhasil dibuat. Lengkapi daftar pertanyaannya di bawah.");
    }

    public function edit(OaseMasterChecklist $checklist): View
    {
        return view('oase.master-checklist.edit', [
            'checklist' => $checklist,
            'itemsByPeepo' => $checklist->items()->get()->groupBy('peepo'),
            'peepoCategories' => OasePeepoCategory::ordered(),
            'levels' => OaseFindingRisk::cases(),
        ]);
    }

    public function update(Request $request, OaseMasterChecklist $checklist): RedirectResponse
    {
        $peepoValues = array_map(fn ($c) => $c->value, OasePeepoCategory::cases());
        $levelValues = array_map(fn ($c) => $c->value, OaseFindingRisk::cases());

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'items' => ['nullable', 'array'],
            'items.*.id' => ['nullable'],
            'items.*.peepo' => ['required', 'string', Rule::in($peepoValues)],
            'items.*.pertanyaan' => ['required', 'string'],
            'items.*.level' => ['required', 'string', Rule::in($levelValues)],
            'items.*.bobot_hasil_1' => ['nullable', 'numeric'],
            'items.*.bobot_hasil_2' => ['nullable', 'numeric'],
            'items.*.risk_default' => ['nullable', 'string', 'max:20'],
            'items.*.keterangan_default' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($data, $checklist) {
            $checklist->fill([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? false),
            ])->save();

            $keepIds = [];
            foreach ($data['items'] ?? [] as $index => $row) {
                $itemId = $row['id'] ?? null;
                $item = ($itemId !== null && $itemId !== '')
                    ? $checklist->items()->whereKey($itemId)->first()
                    : null;

                if ($item === null) {
                    $item = $checklist->items()->make();
                }

                $item->fill([
                    'peepo' => $row['peepo'],
                    'pertanyaan' => $row['pertanyaan'],
                    'level' => $row['level'],
                    'bobot_hasil_1' => $row['bobot_hasil_1'] ?? 1,
                    'bobot_hasil_2' => $row['bobot_hasil_2'] ?? 1,
                    'risk_default' => $row['risk_default'] ?? '-',
                    'keterangan_default' => $row['keterangan_default'] ?? null,
                    'sort_order' => $index,
                ])->save();

                $keepIds[] = $item->id;
            }

            $checklist->items()->whereNotIn('id', $keepIds)->delete();
        });

        return redirect()->route('oase.master-checklist.edit', $checklist)
            ->with('success', "Master Checklist \"{$checklist->name}\" berhasil disimpan.");
    }

    public function destroy(OaseMasterChecklist $checklist): RedirectResponse
    {
        $name = $checklist->name;
        $checklist->delete();

        return redirect()->route('oase.master-checklist.index')
            ->with('success', "Master Checklist \"{$name}\" berhasil dihapus.");
    }
}
