@extends('layouts.masterOase')

@section('title', 'Execution - ' . $event->event_code)
@section('content')
<x-oase-page-title title="OASe · Mini CA" pagetitle="Execution Tracker · {{ $event->event_code }}" />

<form method="POST" action="{{ route('oase.execution.update', $event) }}">
    @csrf
    @method('PUT')

    <div class="card mb-3">
        <div class="card-header pb-0">
            <h5>Aktualisasi</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Site / Perusahaan / Tema</label>
                    <input type="text" class="form-control" value="{{ $event->site }} · {{ $event->company }} · {{ $event->theme }}" readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Actual Date</label>
                    <input type="date" name="actual_date" class="form-control" value="{{ old('actual_date', optional($event->actual_date)->format('Y-m-d')) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Stop Operation</label>
                    <select name="stop_operation" class="form-select">
                        <option value="">Tidak ada</option>
                        <option value="Ya" @selected(old('stop_operation', $event->stop_operation) === 'Ya')>Ya</option>
                        <option value="Ya (Parsial)" @selected(old('stop_operation', $event->stop_operation) === 'Ya (Parsial)')>Ya (Parsial)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Catatan Eksekusi</label>
                    <input type="text" name="notes" class="form-control" value="{{ old('notes', $event->notes) }}">
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header pb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5>Finding</h5>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addFindingRow()">
                <i data-feather="plus"></i> Tambah Finding
            </button>
        </div>
        <div class="card-body">
            <div id="findings-wrap" class="d-flex flex-column gap-3"></div>
        </div>
    </div>

    <div class="d-flex gap-2 mb-4">
        <button type="submit" class="btn btn-primary">Save Actual &amp; All Findings</button>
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
                <input type="text" name="__NAME__[criteria]" class="form-control">
            </div>
            <div class="col-md-8">
                <label class="form-label small">Detail Kriteria</label>
                <input type="text" name="__NAME__[criteria_detail]" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label small">Analisa Sistemik (Leadership/People/Process/Technology)</label>
                <input type="text" name="__NAME__[analysis]" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label small">Pengendalian / Initial Action</label>
                <input type="text" name="__NAME__[control]" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label small">Follow-up</label>
                <input type="text" name="__NAME__[followup]" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label small">PIC</label>
                <input type="text" name="__NAME__[owner]" class="form-control">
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

    function addFindingRow(prefill) {
        const template = document.getElementById('finding-row-template').innerHTML;
        const html = template
            .replaceAll('__NAME__', `findings[${findingIndex}]`)
            .replaceAll('__INDEX__', findingIndex);

        const wrap = document.getElementById('findings-wrap');
        const div = document.createElement('div');
        div.innerHTML = html;
        wrap.appendChild(div.firstElementChild);

        if (prefill) {
            const row = wrap.lastElementChild;
            Object.entries(prefill).forEach(([field, value]) => {
                const el = row.querySelector(`[name="findings[${findingIndex}][${field}]"]`);
                if (!el) return;
                if (el.type === 'checkbox') {
                    el.checked = !!value;
                } else {
                    el.value = value ?? '';
                }
            });
        }

        findingIndex++;
    }

    const existingFindings = @json($existingFindingsData);

    existingFindings.forEach(f => addFindingRow(f));
    if (existingFindings.length === 0) {
        addFindingRow();
    }
</script>
@endsection
