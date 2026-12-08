@extends('layouts.masterOase')

@section('title', $finding->finding_code)
@section('content')
<x-oase-page-title title="OASe · Mini CA" pagetitle="Finding {{ $finding->finding_code }}" />

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header pb-0">
                <h5>Finding Identity</h5>
            </div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-sm-4">Event</dt><dd class="col-sm-8"><code>{{ $finding->event->event_code }}</code> - {{ $finding->theme }}</dd>
                    <dt class="col-sm-4">Site / Perusahaan</dt><dd class="col-sm-8">{{ $finding->site }} · {{ $finding->company }}</dd>
                    <dt class="col-sm-4">Assessor</dt><dd class="col-sm-8">{{ $finding->assessor_name }}</dd>
                    <dt class="col-sm-4">Deskripsi</dt><dd class="col-sm-8">{{ $finding->description }}</dd>
                    <dt class="col-sm-4">PEEPO</dt><dd class="col-sm-8">{{ $finding->peepo ?: '-' }}</dd>
                    <dt class="col-sm-4">Kriteria</dt><dd class="col-sm-8">{{ $finding->criteria ?: '-' }} - {{ $finding->criteria_detail ?: '-' }}</dd>
                    <dt class="col-sm-4">Risk</dt><dd class="col-sm-8">{{ $finding->risk }}</dd>
                    <dt class="col-sm-4">Critical Finding</dt><dd class="col-sm-8">{{ $finding->critical_flag ? 'Yes - intervensi segera' : 'No' }}</dd>
                    <dt class="col-sm-4">Analisa Sistemik</dt><dd class="col-sm-8">{{ $finding->analysis ?: '-' }}</dd>
                    <dt class="col-sm-4">Pengendalian</dt><dd class="col-sm-8">{{ $finding->control ?: '-' }}</dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-header pb-0">
                <h5>CAPA</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('oase.findings.update', $finding) }}">
                    @csrf
                    @method('PUT')
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small">PIC</label>
                            <input type="text" name="owner" class="form-control" value="{{ $finding->owner }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Due Date</label>
                            <input type="date" name="due_date" class="form-control" value="{{ optional($finding->due_date)->format('Y-m-d') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label small">Follow-up</label>
                            <textarea name="followup" class="form-control" rows="2">{{ $finding->followup }}</textarea>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small">Evidence</label>
                            <input type="text" name="evidence" class="form-control" value="{{ $finding->evidence }}" placeholder="Nama file / catatan bukti">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Status</label>
                            <select name="status" class="form-select">
                                <option value="open" @selected($finding->status === 'open')>Open</option>
                                <option value="in_progress" @selected($finding->status === 'in_progress')>In Progress</option>
                                <option value="closed" @selected($finding->status === 'closed')>Closed</option>
                            </select>
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary btn-sm">Save CAPA</button>
                        @if($finding->closed_date)
                        <span class="text-muted small ms-2">Closed Date: {{ $finding->closed_date->format('d M Y') }} (otomatis)</span>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header pb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5>BEATS Reports</h5>
                @if($finding->beatsReports->where('status', 'draft')->count() > 0)
                <form method="POST" action="{{ route('oase.beats.report-all', $finding) }}" onsubmit="return confirm('Laporkan semua draft BEATS finding ini?');">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success">Laporkan Semua BEATS</button>
                </form>
                @endif
            </div>
            <div class="card-body">
                @foreach($finding->beatsReports as $beats)
                <div class="border rounded-3 p-2 mb-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <strong><code>{{ $beats->report_code }}</code> · {{ ucfirst($beats->report_type) }}</strong>
                        <span class="badge {{ $beats->isLocked() ? 'badge-success' : 'badge-warning' }}">
                            {{ $beats->isLocked() ? 'Reported / Locked' : 'Draft' }}
                        </span>
                    </div>
                    @if($beats->isLocked())
                        <p class="small mb-0 mt-1">{{ $beats->deskripsi_temuan }}</p>
                    @else
                        <form method="POST" action="{{ route('oase.beats.update', $beats) }}" class="mt-2">
                            @csrf
                            @method('PUT')
                            <textarea name="deskripsi_temuan" class="form-control form-control-sm mb-2" rows="2">{{ $beats->deskripsi_temuan }}</textarea>
                            <input type="text" name="klasifikasi" class="form-control form-control-sm mb-2" value="{{ $beats->klasifikasi }}" placeholder="Klasifikasi">
                            <input type="text" name="lokasi" class="form-control form-control-sm mb-2" value="{{ $beats->lokasi }}" placeholder="Lokasi">
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-sm btn-outline-primary">Save Draft</button>
                                <button type="submit" formaction="{{ route('oase.beats.report', $beats) }}" class="btn btn-sm btn-success">Laporkan</button>
                            </div>
                        </form>
                    @endif
                </div>
                @endforeach

                <form method="POST" action="{{ route('oase.beats.store', $finding) }}" class="mt-3 border-top pt-3">
                    @csrf
                    <label class="form-label small fw-bold">Draft BEATS Baru</label>
                    <select name="report_type" class="form-select form-select-sm mb-2" required>
                        <option value="hazard">Hazard</option>
                        <option value="inspeksi">Inspeksi</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline-primary">+ Tambah Draft</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
