<?php

declare(strict_types=1);

namespace App\Http\Controllers\OASe;

use App\Enums\OaseEventStatus;
use App\Enums\OaseFindingStatus;
use App\Enums\OaseSiteCode;
use App\Http\Controllers\Controller;
use App\Models\OASe\OaseChecklistAnswer;
use App\Models\OASe\OaseEvent;
use App\Models\OASe\OaseMasterChecklist;
use App\Services\OASe\OaseAccessScope;
use App\Services\OASe\OaseCodeGenerator;
use App\Services\OASe\OaseExecutionReportExcelService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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

        // Execution Tracker sengaja selalu dibatasi ke event milik user yang
        // login (assessor_user_id), lepas dari permission 'oase.events.view-all'
        // — halaman ini adalah worklist eksekusi pribadi, bukan monitor lintas
        // assessor (itu peran Event Planner/Dashboard/Findings & CAPA).
        $baseQuery = fn () => OaseEvent::query()
            ->when($scope->allowedSites(), fn ($q, $sites) => $q->whereIn('site', $sites))
            ->where('assessor_user_id', $request->user()->getKey());

        $allAssigned = $baseQuery()->get();
        $realized = $allAssigned->filter(fn (OaseEvent $e) => $e->actual_date !== null || $e->status === 'done');
        $onTime = $realized->filter(fn (OaseEvent $e) => $e->actual_week !== null && $e->actual_week === $e->plan_week);

        $metrics = [
            'total_plan' => $allAssigned->count(),
            'realized' => $realized->count(),
            'realized_pct' => $allAssigned->count() ? (int) round($realized->count() / $allAssigned->count() * 100) : 0,
            'on_time' => $onTime->count(),
            'outside_schedule' => $realized->count() - $onTime->count(),
            'not_executed' => $allAssigned->count() - $realized->count(),
        ];

        $events = $baseQuery()
            ->withCount('findings')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($qq) => $qq
                ->where('theme', 'like', '%' . $request->query('q') . '%')
                ->orWhere('company', 'like', '%' . $request->query('q') . '%')
                ->orWhere('assessor_name', 'like', '%' . $request->query('q') . '%')))
            ->when($request->filled('site'), fn ($q) => $q->where('site', $request->query('site')))
            ->when($request->query('status') === 'planned', fn ($q) => $q->whereNull('actual_date'))
            ->when($request->query('status') === 'on_schedule', fn ($q) => $q->whereNotNull('actual_date')->whereColumn('actual_week', 'plan_week'))
            ->when($request->query('status') === 'off_schedule', fn ($q) => $q->whereNotNull('actual_date')->where(fn ($qq) => $qq
                ->whereColumn('actual_week', '!=', 'plan_week')
                ->orWhereNull('actual_week')))
            ->orderBy('planned_date')
            ->paginate(20)
            ->withQueryString();

        // Data modal Rencana per event di halaman ini (+ event dari ?rencana=
        // kalau tidak ada di halaman ini, mis. dialihkan dari edit()).
        $rencanaEvents = collect($events->items());
        $rencanaId = (int) $request->query('rencana', 0);
        if ($rencanaId > 0 && !$rencanaEvents->contains('id', $rencanaId)) {
            $tambahan = $baseQuery()->whereKey($rencanaId)->first();
            if ($tambahan) {
                $rencanaEvents->push($tambahan);
            }
        }

        $skemaBaru = self::skemaRencanaBaru();
        $rencana = $rencanaEvents->mapWithKeys(fn (OaseEvent $e) => [$e->id => [
            'code' => $e->event_code,
            'type' => $e->type,
            'company' => $e->company,
            'site' => $e->site,
            'theme' => $e->theme,
            'assessor' => $e->assessor_name,
            'planned' => optional($e->planned_date)->format('d M Y'),
            'week' => $e->plan_week,
            'notes' => $e->notes,
            'daftar' => self::isiDaftarRencana($e, $skemaBaru),
            'action' => route('oase.execution.siapkan', $e),
        ]]);

        return view('oase.execution.index', [
            'events' => $events,
            'metrics' => $metrics,
            'sites' => OaseSiteCode::options(),
            'rencana' => $rencana,
            'rencanaBuka' => $rencana->has($rencanaId) ? $rencanaId : null,
            'rencanaKolom' => self::kolomRencana($skemaBaru),
        ]);
    }

    /**
     * Daftar isian modal Rencana (semua wajib minimal 1 baris):
     * nama field => [judul, keterangan, placeholder].
     * Sebelum migrasi 2026_12_21_110000 jalan, pakai bentuk lama (Reference +
     * Critical Control saja) supaya halaman tidak error.
     *
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function kolomRencana(bool $skemaBaru): array
    {
        $reference = ['references' => ['Reference / Standard', 'Acuan yang dipakai saat assessment.', 'mis. Standar internal / SOP']];

        if (!$skemaBaru) {
            return $reference + [
                'critical_controls' => ['Critical Control', 'Diverifikasi satu per satu di checklist.', 'mis. Verifikasi LOTO'],
            ];
        }

        return $reference + [
            'major_events' => ['Potensi Kejadian Utama (Major Event)', 'Kejadian besar yang berpotensi terjadi dari aktivitas ini.', 'mis. Unit terguling di ramp'],
            'critical_controls_preventive' => ['Critical Control - Preventive', 'Pengendalian untuk mencegah Major Event.', 'mis. Pemeriksaan tanggul pengaman'],
            'critical_controls_mitigative' => ['Critical Control - Mitigative', 'Pengendalian untuk menurunkan keparahan jika Major Event terjadi.', 'mis. ROPS & seat belt'],
        ];
    }

    public static function skemaRencanaBaru(): bool
    {
        static $ada = null;

        return $ada ??= Schema::hasColumn('oase_events', 'critical_controls_mitigative');
    }

    /**
     * Isi awal tiap daftar di modal. Event lama yang belum punya pemisahan
     * Preventive/Mitigative: critical_controls lamanya ditaruh di Preventive
     * dulu supaya tidak hilang — assessor yang memindahkan bila perlu.
     *
     * @return array<string, list<string>>
     */
    public static function isiDaftarRencana(OaseEvent $event, bool $skemaBaru): array
    {
        $isi = [];
        foreach (array_keys(self::kolomRencana($skemaBaru)) as $kolom) {
            $isi[$kolom] = self::bersihkanDaftar($event->{$kolom});
        }

        if ($skemaBaru && $isi['critical_controls_preventive'] === [] && $isi['critical_controls_mitigative'] === []) {
            $isi['critical_controls_preventive'] = self::bersihkanDaftar($event->critical_controls);
        }

        return $isi;
    }

    /**
     * Simpan isian modal Rencana di Execution Tracker, lalu lanjut ke
     * checklist. Semua daftar wajib minimal 1 baris.
     */
    public function siapkan(Request $request, OaseEvent $event): RedirectResponse
    {
        $kolom = self::kolomRencana(self::skemaRencanaBaru());

        $data = [];
        $aturan = [];
        $pesan = [];
        foreach ($kolom as $nama => [$judul]) {
            $data[$nama] = self::bersihkanDaftar($request->input($nama, []));
            $aturan[$nama] = ['required', 'array', 'min:1', 'max:30'];
            $aturan[$nama.'.*'] = ['string', 'max:255'];
            $pesan[$nama.'.required'] = "{$judul} wajib diisi minimal 1.";
            $pesan[$nama.'.*.max'] = "Isian {$judul} maksimal 255 karakter.";
        }

        $validator = validator($data, $aturan, $pesan);
        if ($validator->fails()) {
            return redirect()
                ->route('oase.execution.index', ['rencana' => $event->id])
                ->withErrors($validator, 'rencana')
                ->withInput();
        }

        // critical_controls tetap gabungan Preventive + Mitigative: itu yang
        // diverifikasi di checklist & dibaca laporan Excel.
        if (isset($data['critical_controls_preventive'])) {
            $data['critical_controls'] = array_values(array_unique(array_merge(
                $data['critical_controls_preventive'],
                $data['critical_controls_mitigative']
            )));
        }

        $event->fill($data)->save();

        return redirect()->route('oase.execution.edit', $event);
    }

    /**
     * @param  mixed  $daftar
     * @return list<string>
     */
    private static function bersihkanDaftar($daftar): array
    {
        return collect(is_array($daftar) ? $daftar : [])
            ->map(fn ($v) => trim((string) $v))
            ->filter(fn (string $v) => $v !== '')
            ->unique()
            ->values()
            ->all();
    }

    /** Semua isian modal Rencana sudah terisi (syarat masuk checklist). */
    public static function rencanaLengkap(OaseEvent $event, ?bool $skemaBaru = null): bool
    {
        $skemaBaru ??= self::skemaRencanaBaru();
        foreach (array_keys(self::kolomRencana($skemaBaru)) as $kolom) {
            if (self::bersihkanDaftar($event->{$kolom}) === []) {
                return false;
            }
        }

        return true;
    }

    public function edit(OaseEvent $event): View|RedirectResponse
    {
        // Rencana belum lengkap -> kembali ke Execution Tracker dengan modal
        // Rencana terbuka; checklist baru bisa diisi setelah semuanya terisi.
        if (!self::rencanaLengkap($event)) {
            return redirect()
                ->route('oase.execution.index', ['rencana' => $event->id])
                ->with('rencana_info', 'Lengkapi isian Rencana (Reference, Major Event, Critical Control) dulu sebelum mengisi checklist.');
        }

        // Checklist (formulir "Operasional Assessment") diisi SEBELUM Finding,
        // lihat form view — seluruh checklist aktif dikirim sekaligus (JSON)
        // supaya ganti pilihan checklist di form tidak perlu reload halaman.
        $checklists = OaseMasterChecklist::query()
            ->where('is_active', true)
            ->with('items')
            ->orderBy('name')
            ->get()
            ->map(fn (OaseMasterChecklist $c) => [
                'id' => $c->id,
                'name' => $c->name,
                // Kunci peepo SENGAJA disamakan terhadap seluruh kategori
                // OasePeepoCategory (bukan cuma groupBy('peepo') apa adanya),
                // supaya checklist yang belum punya pertanyaan sama sekali
                // tetap serialize jadi JSON object (bukan array kosong []
                // yang bikin akses checklist.items['People'] di JS gagal diam-diam).
                'items' => collect(\App\Enums\OasePeepoCategory::cases())->mapWithKeys(
                    fn ($cat) => [$cat->value => $c->items->where('peepo', $cat->value)->map(fn ($i) => [
                        'id' => $i->id,
                        'pertanyaan' => $i->pertanyaan,
                        // Level ikut Master Checklist (atribut tetap per pertanyaan,
                        // lihat OaseMasterChecklistItem) — assessor TIDAK pilih ulang
                        // Level di sini, cuma centang Hasil; RISK dihitung dari ini.
                        'level' => $i->level,
                    ])->values()]
                ),
                'item_count' => $c->items->count(),
            ]);

        $existingAnswers = $event->checklistAnswers->keyBy('master_checklist_item_id')->map(fn (OaseChecklistAnswer $a) => [
            'level' => $a->level,
            'hasil_1' => $a->hasil_1,
            'hasil_2' => $a->hasil_2,
            'risk' => $a->risk,
            'keterangan_gap' => $a->keterangan_gap,
        ]);

        return view('oase.execution.form', [
            'event' => $event->load('findings'),
            'checklists' => $checklists,
            'existingAnswers' => $existingAnswers,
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
            'continuous_improvements' => collect($request->input('continuous_improvements', []))
                ->map(fn ($row) => [...$row, 'due_date' => ($row['due_date'] ?? '') === '' ? null : $row['due_date']])
                ->all(),
        ]);

        $data = $request->validate([
            'actual_date' => ['required', 'date'],
            'stop_operation' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string'],
            'control_results' => ['nullable', 'array'],
            'control_results.*' => ['nullable', 'string', 'in:Pending,Comply,Non-Comply,N/A'],
            'checklist_id' => ['nullable', 'integer', 'exists:oase_master_checklists,id'],
            'conclusion_system_evaluation' => ['nullable', 'string', 'in:Memadai,Memadai dengan Catatan,Tidak Memadai'],
            'conclusion_system_evaluation_note' => ['nullable', 'string'],
            'conclusion_critical_control' => ['nullable', 'string', 'in:Direncanakan & Diterapkan,Direncanakan & Tidak Diterapkan,Tidak Direncanakan'],
            'conclusion_critical_control_note' => ['nullable', 'string'],
            'conclusion_residual_risk' => ['nullable', 'string', 'in:Tidak Ada,Ada - Non Kritis,Ada - Kritis'],
            'conclusion_residual_risk_note' => ['nullable', 'string'],
            'conclusion_notes' => ['nullable', 'string'],
            'assessees' => ['nullable', 'array'],
            'assessees.*.name' => ['nullable', 'string', 'max:150'],
            'assessees.*.position' => ['nullable', 'string', 'max:150'],
            'continuous_improvements' => ['nullable', 'array'],
            'continuous_improvements.*.id' => ['nullable', 'string', 'max:64'],
            'continuous_improvements.*.issue' => ['nullable', 'string', 'max:255'],
            'continuous_improvements.*.perbaikan' => ['nullable', 'string'],
            'continuous_improvements.*.due_date' => ['nullable', 'date'],
            'continuous_improvements.*.pic' => ['nullable', 'string', 'max:150'],
            'answers' => ['nullable', 'array'],
            'answers.*.level' => ['nullable', 'string', 'in:Red,Yellow,Blue,Green'],
            'answers.*.hasil_1' => ['nullable', 'numeric', 'in:0,1'],
            'answers.*.hasil_2' => ['nullable', 'numeric', 'in:0,1'],
            'answers.*.risk' => ['nullable', 'string', 'max:20'],
            'answers.*.keterangan_gap' => ['nullable', 'string'],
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
            // 1 gap = 1 Finding: asal pertanyaan checklist + nomor gap-nya.
            'findings.*.master_checklist_item_id' => ['nullable', 'integer', 'min:1'],
            'findings.*.gap_no' => ['nullable', 'integer', 'min:1', 'max:999'],
        ]);

        // Kolom penghubung gap baru ada setelah migrasi 2026_12_21_100000;
        // sebelum itu Finding tetap tersimpan, hanya tanpa tautan gap.
        $adaTautanGap = Schema::hasColumn('oase_findings', 'gap_no');

        DB::transaction(function () use ($data, $event, $codes, $adaTautanGap) {
            $actualDate = Carbon::parse($data['actual_date']);

            $criticalControls = $event->critical_controls ?? [];
            $controlResults = [];
            foreach ($data['control_results'] ?? [] as $i => $result) {
                if (!isset($criticalControls[$i])) {
                    continue;
                }
                $controlResults[] = ['control' => $criticalControls[$i], 'result' => $result];
            }

            // Baris Assessee kosong (belum diisi nama/jabatan sama sekali) tidak
            // ikut disimpan, supaya klik "+ Tambah" lalu batal tidak nyampah.
            $assessees = collect($data['assessees'] ?? [])
                ->filter(fn ($row) => filled($row['name'] ?? null) || filled($row['position'] ?? null))
                ->values()->all();

            // Baris Perbaikan Berkelanjutan kosong tidak ikut disimpan, sama
            // seperti Assessee di atas.
            $continuousImprovements = collect($data['continuous_improvements'] ?? [])
                ->filter(fn ($row) => filled($row['issue'] ?? null) || filled($row['perbaikan'] ?? null) || filled($row['due_date'] ?? null) || filled($row['pic'] ?? null))
                ->values()->all();

            $event->fill([
                'actual_date' => $actualDate,
                'actual_week' => (int) $actualDate->format('W'),
                'status' => OaseEventStatus::Done->value,
                'stop_operation' => $data['stop_operation'] ?? null,
                'notes' => $data['notes'] ?? null,
                'control_results' => $controlResults,
                'master_checklist_id' => $data['checklist_id'] ?? null,
                'conclusion_system_evaluation' => $data['conclusion_system_evaluation'] ?? null,
                'conclusion_system_evaluation_note' => $data['conclusion_system_evaluation_note'] ?? null,
                'conclusion_critical_control' => $data['conclusion_critical_control'] ?? null,
                'conclusion_critical_control_note' => $data['conclusion_critical_control_note'] ?? null,
                'conclusion_residual_risk' => $data['conclusion_residual_risk'] ?? null,
                'conclusion_residual_risk_note' => $data['conclusion_residual_risk_note'] ?? null,
                'conclusion_notes' => $data['conclusion_notes'] ?? null,
                'assessees' => $assessees,
                'continuous_improvements' => $continuousImprovements,
            ])->save();

            foreach ($data['answers'] ?? [] as $itemId => $answer) {
                $isBlank = fn ($value) => $value === null || $value === '';
                if ($isBlank($answer['level'] ?? null) && $isBlank($answer['hasil_1'] ?? null)
                    && $isBlank($answer['hasil_2'] ?? null) && $isBlank($answer['risk'] ?? null)
                    && $isBlank($answer['keterangan_gap'] ?? null)) {
                    continue;
                }

                OaseChecklistAnswer::query()->updateOrCreate(
                    ['event_id' => $event->id, 'master_checklist_item_id' => $itemId],
                    [
                        'level' => $answer['level'] ?? null,
                        'hasil_1' => $answer['hasil_1'] ?? null,
                        'hasil_2' => $answer['hasil_2'] ?? null,
                        'risk' => $answer['risk'] ?? null,
                        'keterangan_gap' => $answer['keterangan_gap'] ?? null,
                    ]
                );
            }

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
                ]);

                if ($adaTautanGap) {
                    $itemId = (int) ($row['master_checklist_item_id'] ?? 0);
                    $gapNo = (int) ($row['gap_no'] ?? 0);
                    $finding->fill([
                        'master_checklist_item_id' => $itemId > 0 ? $itemId : null,
                        'gap_no' => $itemId > 0 && $gapNo > 0 ? $gapNo : null,
                    ]);
                }

                $finding->save();
            }
        });

        return redirect()->route('oase.execution.index')->with('success', "Aktualisasi {$event->event_code} dan seluruh finding berhasil disimpan.");
    }

    /** Download Formulir Operasional Assessment (checklist + finding) 1 event dalam bentuk Excel. */
    public function downloadReport(OaseEvent $event, OaseExecutionReportExcelService $report): StreamedResponse
    {
        $event->load(['checklist.items', 'checklistAnswers', 'findings']);

        return $report->download($event);
    }
}
