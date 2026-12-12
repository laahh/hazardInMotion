@extends('layouts.masterOase')

@section('title', $event->exists ? 'Edit Event' : 'Buat Event')
@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-sm-8">
            <div class="eyebrow mb-1">Event Planner</div>
            <h3>{{ $event->exists ? 'Edit Rencana Event' : 'Buat Rencana Event' }}</h3>
            <p class="text-muted mb-0">{{ $event->exists ? 'Perbarui detail rencana assessment ' . $event->event_code . '.' : 'Daftarkan rencana assessment baru — otomatis masuk ke Execution Tracker.' }}</p>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('oase.dashboard') }}">OASe &middot; Mini CA</a></li>
                <li class="breadcrumb-item"><a href="{{ route('oase.events.index') }}">Event Planner</a></li>
                <li class="breadcrumb-item active">{{ $event->exists ? 'Edit' : 'Buat Rencana' }}</li>
            </ol>
        </div>
        <div class="col-sm-4 text-sm-end">
            <a href="{{ route('oase.events.index') }}" class="btn btn-outline-secondary">&larr; Event Planner</a>
        </div>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@if($errors->any())
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <strong class="d-block mb-1">Periksa kembali isian berikut:</strong>
    <ul class="mb-0 ps-3">
        @foreach($errors->all() as $message)
        <li>{{ $message }}</li>
        @endforeach
    </ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<form method="POST" action="{{ $event->exists ? route('oase.events.update', $event) : route('oase.events.store') }}">
    @csrf
    @if($event->exists) @method('PUT') @endif

    <div class="card panel-card mb-3">
        <div class="card-header pb-0">
            <h5>Informasi Event</h5>
            <span class="text-muted small">Identitas dasar rencana assessment: jenis, tahun, perusahaan, site, dan tema</span>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small">Event Type</label>
                    <input type="text" name="type" class="form-control" value="{{ old('type', $event->type ?? 'Mini CA') }}" list="event-type-options">
                    <datalist id="event-type-options">
                        <option value="Mini CA">
                    </datalist>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Tahun</label>
                    <input type="number" name="year" class="form-control" value="{{ old('year', $event->year) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Perusahaan</label>
                    <select name="company" class="form-select" required>
                        <option value="">Pilih perusahaan</option>
                        @foreach($companies as $company)
                        <option value="{{ $company->name }}" @selected(old('company', $event->company) === $company->name)>{{ $company->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Site</label>
                    <select name="site" class="form-select" required>
                        <option value="">Pilih site</option>
                        @foreach($sites as $site)
                        <option value="{{ $site->code }}" @selected(old('site', $event->site) === $site->code)>{{ $site->code }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label small">Tema Assessment</label>
                    <textarea name="theme" class="form-control" rows="2" required>{{ old('theme', $event->theme) }}</textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="card panel-card mb-3">
        <div class="card-header pb-0">
            <h5>Penjadwalan &amp; Penugasan</h5>
            <span class="text-muted small">Assessor yang bertanggung jawab serta target minggu dan tanggal pelaksanaan</span>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small">Assessor</label>
                    <select name="assessor_user_id" class="form-select" required>
                        <option value="">Pilih assessor</option>
                        @foreach($assessors as $assessor)
                        <option value="{{ $assessor->id }}" @selected((int) old('assessor_user_id', $event->assessor_user_id) === $assessor->id)>{{ $assessor->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small">Plan Week</label>
                    <input type="number" name="plan_week" min="1" max="53" class="form-control" value="{{ old('plan_week', $event->plan_week) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small">Planned Date</label>
                    <input type="date" name="planned_date" class="form-control" value="{{ old('planned_date', optional($event->planned_date)->format('Y-m-d')) }}" required>
                </div>
            </div>
            <div class="alert notice mb-0 mt-3">
                Event baru otomatis masuk ke <strong>Execution Tracker</strong>. Aktualisasi (tanggal pelaksanaan, verifikasi critical control, dan pencatatan finding) hanya dilakukan lewat Execution Tracker, bukan dari form ini.
            </div>
        </div>
    </div>

    <div class="card panel-card mb-3">
        <div class="card-header pb-0">
            <h5>Reference / Standard &amp; Critical Control</h5>
            <span class="text-muted small">Daftar acuan dan critical control yang akan diverifikasi satu per satu saat Execution Tracker</span>
        </div>
        <div class="card-body">
            <div class="row g-4">
                <div class="col-md-6">
                    <label class="form-label small d-block">Reference / Standard</label>
                    @php $references = old('references', $event->references ?: ['']); @endphp
                    <div id="references-wrap" class="d-flex flex-column gap-2">
                        @foreach($references as $ref)
                        <div class="input-group">
                            <input type="text" name="references[]" class="form-control" value="{{ $ref }}" placeholder="mis. Standar internal / SOP">
                            <button type="button" class="btn btn-outline-secondary" onclick="removeRow(this)" title="Hapus baris">&times;</button>
                        </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary mt-2" onclick="addField('references-wrap','references[]','mis. Standar internal / SOP')">
                        <i data-feather="plus"></i> Tambah Reference
                    </button>
                </div>
                <div class="col-md-6">
                    <label class="form-label small d-block">Critical Control</label>
                    @php $controls = old('critical_controls', $event->critical_controls ?: ['']); @endphp
                    <div id="controls-wrap" class="d-flex flex-column gap-2">
                        @foreach($controls as $control)
                        <div class="input-group">
                            <input type="text" name="critical_controls[]" class="form-control" value="{{ $control }}" placeholder="mis. Verifikasi LOTO">
                            <button type="button" class="btn btn-outline-secondary" onclick="removeRow(this)" title="Hapus baris">&times;</button>
                        </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary mt-2" onclick="addField('controls-wrap','critical_controls[]','mis. Verifikasi LOTO')">
                        <i data-feather="plus"></i> Tambah Critical Control
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="card panel-card mb-3">
        <div class="card-header pb-0">
            <h5>Catatan Perencanaan</h5>
            <span class="text-muted small">Opsional — konteks tambahan untuk assessor</span>
        </div>
        <div class="card-body">
            <textarea name="notes" class="form-control" rows="2">{{ old('notes', $event->notes) }}</textarea>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Simpan Rencana</button>
        <a href="{{ route('oase.events.index') }}" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>
@endsection

@section('scripts')
<script>
    function addField(wrapId, name, placeholder) {
        const wrap = document.getElementById(wrapId);

        const group = document.createElement('div');
        group.className = 'input-group';

        const input = document.createElement('input');
        input.type = 'text';
        input.name = name;
        input.className = 'form-control';
        if (placeholder) input.placeholder = placeholder;

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'btn btn-outline-secondary';
        removeBtn.title = 'Hapus baris';
        removeBtn.innerHTML = '&times;';
        removeBtn.onclick = () => removeRow(removeBtn);

        group.appendChild(input);
        group.appendChild(removeBtn);
        wrap.appendChild(group);
        input.focus();
    }

    function removeRow(btn) {
        const wrap = btn.closest('[id$="-wrap"]');
        const group = btn.closest('.input-group');
        if (wrap && wrap.children.length > 1) {
            group.remove();
        } else {
            group.querySelector('input').value = '';
        }
    }
</script>
@endsection
