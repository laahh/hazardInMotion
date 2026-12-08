@extends('layouts.masterOase')

@section('title', $event->exists ? 'Edit Event' : 'Buat Event')
@section('content')
<x-oase-page-title title="OASe · Mini CA" pagetitle="{{ $event->exists ? 'Edit Event' : 'Buat Rencana Event' }}" />

<div class="card">
    <div class="card-header pb-0">
        <h5>{{ $event->exists ? 'Edit Rencana Event' : 'Buat Rencana Event' }}</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ $event->exists ? route('oase.events.update', $event) : route('oase.events.store') }}">
            @csrf
            @if($event->exists) @method('PUT') @endif

            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Event Type</label>
                    <input type="text" name="type" class="form-control" value="{{ old('type', $event->type ?? 'Mini CA') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tahun</label>
                    <input type="number" name="year" class="form-control" value="{{ old('year', $event->year) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Site</label>
                    <select name="site" class="form-select" required>
                        <option value="">Pilih site</option>
                        @foreach($sites as $site)
                        <option value="{{ $site->code }}" @selected(old('site', $event->site) === $site->code)>{{ $site->code }} - {{ $site->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Perusahaan</label>
                    <select name="company" class="form-select" required>
                        <option value="">Pilih perusahaan</option>
                        @foreach($companies as $company)
                        <option value="{{ $company->name }}" @selected(old('company', $event->company) === $company->name)>{{ $company->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-8">
                    <label class="form-label">Tema Assessment</label>
                    <textarea name="theme" class="form-control" rows="2" required>{{ old('theme', $event->theme) }}</textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Assessor</label>
                    <select name="assessor_user_id" class="form-select" required>
                        <option value="">Pilih assessor</option>
                        @foreach($assessors as $assessor)
                        <option value="{{ $assessor->id }}" @selected((int) old('assessor_user_id', $event->assessor_user_id) === $assessor->id)>{{ $assessor->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Plan Week</label>
                    <input type="number" name="plan_week" min="1" max="53" class="form-control" value="{{ old('plan_week', $event->plan_week) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Planned Date</label>
                    <input type="date" name="planned_date" class="form-control" value="{{ old('planned_date', optional($event->planned_date)->format('Y-m-d')) }}" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Reference / Standard <span class="text-muted small">(bisa lebih dari satu)</span></label>
                    @php $references = old('references', $event->references ?: ['']); @endphp
                    <div id="references-wrap">
                        @foreach($references as $i => $ref)
                        <input type="text" name="references[]" class="form-control mb-2" value="{{ $ref }}" placeholder="mis. Standar internal / SOP">
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="addField('references-wrap','references[]')">+ Tambah</button>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Critical Controls <span class="text-muted small">(bisa lebih dari satu)</span></label>
                    @php $controls = old('critical_controls', $event->critical_controls ?: ['']); @endphp
                    <div id="controls-wrap">
                        @foreach($controls as $i => $control)
                        <input type="text" name="critical_controls[]" class="form-control mb-2" value="{{ $control }}" placeholder="mis. Verifikasi LOTO">
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="addField('controls-wrap','critical_controls[]')">+ Tambah</button>
                </div>

                <div class="col-12">
                    <label class="form-label">Catatan</label>
                    <textarea name="notes" class="form-control" rows="2">{{ old('notes', $event->notes) }}</textarea>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Save Plan</button>
                <a href="{{ route('oase.events.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function addField(wrapId, name) {
        const wrap = document.getElementById(wrapId);
        const input = document.createElement('input');
        input.type = 'text';
        input.name = name;
        input.className = 'form-control mb-2';
        wrap.appendChild(input);
    }
</script>
@endsection
