@extends('layouts.masterOase')

@section('title', 'Execution - ' . $event->event_code)
@section('content')
<div class="page-header">
    <div class="row align-items-start">
        <div class="col-sm-8">
            <div class="eyebrow mb-1">Execution Tracker &middot; Aktualisasi</div>
            <h3>{{ $event->event_code }}</h3>
            <p class="text-muted mb-0">{{ $event->theme }} &middot; {{ $event->site }} &middot; {{ $event->company }}</p>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('oase.dashboard') }}">OASe &middot; Mini CA</a></li>
                <li class="breadcrumb-item"><a href="{{ route('oase.execution.index') }}">Execution Tracker</a></li>
                <li class="breadcrumb-item active">{{ $event->event_code }}</li>
            </ol>
        </div>
        <div class="col-sm-4 text-sm-end">
            <a href="{{ route('oase.execution.index') }}" class="btn btn-outline-secondary">&larr; Execution Tracker</a>
        </div>
    </div>
</div>

<form method="POST" action="{{ route('oase.execution.update', $event) }}">
    @csrf
    @method('PUT')

    <div class="card panel-card mb-3">
        <div class="card-header pb-0">
            <h5>Aktualisasi</h5>
            <span class="text-muted small">Tanggal pelaksanaan sebenarnya, status stop operation, dan catatan eksekusi</span>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Actual Date</label>
                    <input type="date" name="actual_date" class="form-control" value="{{ old('actual_date', optional($event->actual_date)->format('Y-m-d')) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Stop Operation</label>
                    <select name="stop_operation" id="stop_operation" class="form-select">
                        <option value="">Tidak ada</option>
                        <option value="Ya" @selected(old('stop_operation', $event->stop_operation) === 'Ya')>Ya</option>
                        <option value="Ya (Parsial)" @selected(old('stop_operation', $event->stop_operation) === 'Ya (Parsial)')>Ya (Parsial)</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Catatan Eksekusi</label>
                    <input type="text" name="notes" class="form-control" value="{{ old('notes', $event->notes) }}" placeholder="Opsional — catatan hasil pelaksanaan">
                </div>
            </div>
        </div>
    </div>

    @if(!empty($event->critical_controls))
    <div class="card panel-card mb-3">
        <div class="card-header pb-0">
            <h5>Verifikasi Critical Control</h5>
            <span class="text-muted small">Reference: {{ collect($event->references)->filter()->implode(' · ') ?: '—' }}</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle mb-0">
                    <thead>
                        <tr><th style="width:48px">No.</th><th>Critical Control</th><th style="width:200px">Hasil</th></tr>
                    </thead>
                    <tbody>
                        @foreach($event->critical_controls as $i => $control)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $control }}</td>
                            <td>
                                @php $currentResult = old("control_results.$i", $event->controlResultFor($control)); @endphp
                                <select name="control_results[{{ $i }}]" class="form-select form-select-sm">
                                    @foreach(['Pending', 'Comply', 'Non-Comply', 'N/A'] as $option)
                                    <option value="{{ $option }}" @selected($currentResult === $option)>{{ $option }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    <div class="card panel-card mb-3">
        <div class="card-header pb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5>Finding</h5>
                <span class="text-muted small">Daftarkan semua temuan hasil assessment ini — disimpan bersamaan dengan aktualisasi</span>
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addFindingRow()">
                <i data-feather="plus"></i> Tambah Finding
            </button>
        </div>
        <div class="card-body">
            <div id="findings-wrap" class="d-flex flex-column gap-3"></div>
            <p class="text-muted small mb-0 mt-2" id="no-finding-hint">Tidak ada temuan? Biarkan daftar finding kosong — seluruh data tetap disimpan sekaligus.</p>
        </div>
    </div>

    <div class="d-flex gap-2 mb-4">
        <button type="submit" class="btn btn-primary">Simpan Aktualisasi &amp; Semua Finding</button>
        <a href="{{ route('oase.execution.index') }}" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>

<template id="finding-row-template">
    <div class="finding-row border rounded-3 p-3 position-relative">
        <input type="hidden" name="__NAME__[id]">
        <div class="row g-2">
            <div class="col-md-6">
                <label class="form-label small">Deskripsi Temuan</label>
                <textarea name="__NAME__[description]" class="form-control" rows="2" required></textarea>
            </div>
            <div class="col-md-3">
                <label class="form-label small">PEEPO</label>
                <select name="__NAME__[peepo]" class="form-select">
                    <option value="">-</option>
                    <option>People</option>
                    <option>Equipment</option>
                    <option>Environment</option>
                    <option>Procedure</option>
                    <option>Organization</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Risk</label>
                <select name="__NAME__[risk]" class="form-select" required>
                    <option value="Red">Red</option>
                    <option value="Yellow" selected>Yellow</option>
                    <option value="Blue">Blue</option>
                    <option value="Green">Green</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small">Kriteria</label>
                <select name="__NAME__[criteria]" class="form-select" data-options="criteria">
                    <option value="">— Pilih —</option>
                    <option>0</option>
                    <option>Bersifat administratif</option>
                    <option>Frekuensi</option>
                    <option>Jumlah</option>
                    <option>Lingkungan</option>
                    <option>Pekerja</option>
                    <option>Peralatan</option>
                    <option>Peraturan</option>
                    <option>Resources</option>
                    <option>System</option>
                    <option>Tidak memenuhi persyaratan Be GeMS</option>
                </select>
            </div>
            <div class="col-md-8">
                <label class="form-label small">Detail Kriteria</label>
                <select name="__NAME__[criteria_detail]" class="form-select" data-options="criteriaDetail">
                    <option value="">— Pilih —</option>
                    <option>14 Hari</option>
                    <option>30 Hari</option>
                    <option>60 Hari</option>
                    <option>Berpotensi FA/MTI/RWI</option>
                    <option>Berpotensi LTI/Fatality (incl. pelanggaran GR)</option>
                    <option>Berpotensi kerusakan minor pada unit/equipment</option>
                    <option>Berpotensi unit/equipment dioperasikan dengan fungsi terbatas</option>
                    <option>Berpotensi unit/equipment tidak dapat dioperasikan</option>
                    <option>Bersifat administratif</option>
                    <option>High</option>
                    <option>Lama Penyelesaian</option>
                    <option>Low</option>
                    <option>Medium</option>
                    <option>Pemenuhan sumber daya &gt; 80% s/d &lt; 100% dari perencanaan</option>
                    <option>Sistem manajemen tidak konsisten</option>
                    <option>Sistem manajemen tidak memadai</option>
                    <option>Tidak memenuhi persyaratan Be GeMS</option>
                    <option>Tidak memiliki/melaksanakan sistem manajemen</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small">Analisa Sistemik</label>
                <select name="__NAME__[analysis]" class="form-select" data-options="analysis">
                    <option value="">— Pilih —</option>
                    <option>Leadership - Direct</option>
                    <option>Leadership - Middle</option>
                    <option>Leadership - Top</option>
                    <option>People - Awareness</option>
                    <option>People - Knowledge</option>
                    <option>People - Resource</option>
                    <option>People - Understanding</option>
                    <option>Process - No System</option>
                    <option>Process - System Not Running</option>
                    <option>Technology - Not Available</option>
                    <option>Technology - Not Running</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small">Pengendalian</label>
                <select name="__NAME__[control]" class="form-select" data-options="control">
                    <option value="">— Pilih —</option>
                    <option>Administrasi</option>
                    <option>Alat Pelindung Diri</option>
                    <option>Eliminasi</option>
                    <option>Praktik Kerja</option>
                    <option>Rekayasa</option>
                    <option>Substitusi</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small">Follow-up</label>
                <input type="text" name="__NAME__[followup]" class="form-control">
            </div>
            <div class="col-md-3 position-relative">
                <label class="form-label small">PIC</label>
                <input type="text" class="form-control js-oase-pic-search" autocomplete="off" placeholder="Cari nama/SID karyawan&hellip;">
                <input type="hidden" name="__NAME__[owner]" class="js-oase-pic-value">
                <ul class="list-group js-oase-pic-results position-absolute w-100 shadow-sm"
                    style="z-index: 1000; display: none; max-height: 220px; overflow-y: auto; top: 100%;"></ul>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Due Date</label>
                <input type="date" name="__NAME__[due_date]" class="form-control">
            </div>
            <div class="col-12 form-check">
                <input type="checkbox" class="form-check-input" name="__NAME__[critical_flag]" value="1" id="critical___INDEX__">
                <label class="form-check-label text-danger fw-bold" for="critical___INDEX__">Critical Finding - Stop aktivitas berbahaya</label>
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-link text-danger position-absolute top-0 end-0" onclick="this.closest('.finding-row').remove()">Hapus</button>
    </div>
</template>

@endsection

@section('scripts')
@php
    // @json() Blade meledak kalau ekspresinya mengandung koma mentah (lihat
    // Illuminate\View\Compilers\Concerns\CompilesJson::compileJson, yang
    // explode(',') tanpa sadar nesting) — array finding dihitung dulu di
    // sini, bukan lewat closure literal array langsung di dalam @json().
    $existingFindingsData = $event->findings->map(fn ($f) => [
        'id' => $f->id,
        'description' => $f->description,
        'peepo' => $f->peepo,
        'risk' => $f->risk,
        'criteria' => $f->criteria,
        'criteria_detail' => $f->criteria_detail,
        'analysis' => $f->analysis,
        'control' => $f->control,
        'followup' => $f->followup,
        'owner' => $f->owner,
        'due_date' => optional($f->due_date)->format('Y-m-d'),
        'critical_flag' => $f->critical_flag,
    ]);
@endphp
<script>
    let findingIndex = 0;

    const picLookupUrl = @json(route('oase.beats-lookup.pic'));

    // PIC di tiap baris finding dicari dari data karyawan (sumber sama dengan
    // pencarian PIC di panel BEATS findings, lihat OaseBeatsLookupController::pic) —
    // bukan isian bebas lagi, supaya nama PIC konsisten dengan master karyawan.
    function initPicSearch(row) {
        const input = row.querySelector('.js-oase-pic-search');
        const hidden = row.querySelector('.js-oase-pic-value');
        const results = row.querySelector('.js-oase-pic-results');
        if (!input || input.dataset.loaded) return;
        input.dataset.loaded = '1';

        let timer = null;

        function hideResults() {
            results.style.display = 'none';
            results.innerHTML = '';
        }

        function search(query) {
            fetch(picLookupUrl + '?q=' + encodeURIComponent(query), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then((res) => res.json())
                .catch(() => ({ options: [] }))
                .then((data) => {
                    const options = data.options || [];
                    results.innerHTML = '';
                    if (!options.length) { hideResults(); return; }
                    options.forEach((opt) => {
                        const item = document.createElement('li');
                        item.className = 'list-group-item list-group-item-action py-1 px-2 small';
                        item.style.cursor = 'pointer';
                        item.textContent = opt.label;
                        item.addEventListener('mousedown', (e) => {
                            e.preventDefault();
                            input.value = opt.value;
                            hidden.value = opt.value;
                            hideResults();
                        });
                        results.appendChild(item);
                    });
                    results.style.display = 'block';
                });
        }

        input.addEventListener('input', () => {
            hidden.value = input.value;
            clearTimeout(timer);
            const query = input.value.trim();
            if (query.length < 2) { hideResults(); return; }
            timer = setTimeout(() => search(query), 300);
        });
        input.addEventListener('blur', () => setTimeout(hideResults, 150));
    }

    function addFindingRow(prefill) {
        const template = document.getElementById('finding-row-template').innerHTML;
        const html = template
            .replaceAll('__NAME__', `findings[${findingIndex}]`)
            .replaceAll('__INDEX__', findingIndex);

        const wrap = document.getElementById('findings-wrap');
        const div = document.createElement('div');
        div.innerHTML = html;
        wrap.appendChild(div.firstElementChild);

        const row = wrap.lastElementChild;

        if (prefill) {
            Object.entries(prefill).forEach(([field, value]) => {
                const el = row.querySelector(`[name="findings[${findingIndex}][${field}]"]`);
                if (!el) return;
                if (el.type === 'checkbox') {
                    el.checked = !!value;
                } else if (el.tagName === 'SELECT' && value && ![...el.options].some(o => o.value === value)) {
                    el.add(new Option(value, value, true, true));
                } else {
                    el.value = value ?? '';
                    if (field === 'owner') {
                        const search = row.querySelector('.js-oase-pic-search');
                        if (search) search.value = value ?? '';
                    }
                }
            });
        }

        initPicSearch(row);
        window.oaseSelect2(row);

        findingIndex++;
    }

    const existingFindings = @json($existingFindingsData);

    // Mengikuti flow resmi OASe (public/theme-viho/index.html ->
    // openExecutionModal): tabel finding boleh kosong kalau memang tidak ada
    // temuan — tidak otomatis ditambah 1 baris kosong.
    existingFindings.forEach(f => addFindingRow(f));

    // Finding Critical dicentang -> Stop Operation otomatis "Ya". Dilepas
    // lagi ke kosong hanya kalau tidak ada finding critical lain yang masih
    // tercentang, supaya pilihan manual "Ya (Parsial)" tidak ditimpa diam-diam.
    document.getElementById('findings-wrap').addEventListener('change', (e) => {
        if (!e.target.matches('input[type="checkbox"][name$="[critical_flag]"]')) return;

        const stopOperation = document.getElementById('stop_operation');
        if (!stopOperation) return;

        if (e.target.checked) {
            window.oaseSelectSet(stopOperation, 'Ya');
        } else {
            const stillCritical = document.querySelector('#findings-wrap input[name$="[critical_flag]"]:checked');
            if (!stillCritical && stopOperation.value === 'Ya') {
                window.oaseSelectSet(stopOperation, '');
            }
        }
    });
</script>
@endsection
