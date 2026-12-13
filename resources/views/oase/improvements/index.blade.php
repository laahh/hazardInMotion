@extends('layouts.masterOase')

@section('title', 'Perbaikan Berkelanjutan')

@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-sm-8">
            <h3>Perbaikan Berkelanjutan</h3>
            <p class="text-muted mb-0">Semua tindakan perbaikan dari step Aktualisasi, lintas semua event — cari nama PIC untuk mempersempit ke tanggung jawab Anda sendiri.</p>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('oase.dashboard') }}">OASe &middot; Mini CA</a></li>
                <li class="breadcrumb-item active">Perbaikan Berkelanjutan</li>
            </ol>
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
    <ul class="mb-0 ps-3">
        @foreach($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="card panel-card">
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3 align-items-center oase-toolbar">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i data-feather="search"></i></span>
                    <input type="text" name="pic" class="form-control" placeholder="Cari nama PIC (opsional)..." value="{{ $picFilter }}">
                </div>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-outline-secondary">Cari</button>
            </div>
            @if($picFilter !== '')
            <div class="col-auto">
                <a href="{{ route('oase.improvements.index') }}" class="btn btn-link">Reset</a>
            </div>
            @endif
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Site</th>
                        <th>Perusahaan</th>
                        <th>Issue</th>
                        <th>Perbaikan</th>
                        <th>PIC</th>
                        <th style="width:220px">Due Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                    @php
                        $isOverdue = $row['due_date'] && \Illuminate\Support\Carbon::parse($row['due_date'])->isPast() && !\Illuminate\Support\Carbon::parse($row['due_date'])->isToday();
                    @endphp
                    <tr>
                        <td><code>{{ $row['event_code'] }}</code><div class="text-muted small">{{ \Illuminate\Support\Str::limit($row['theme'], 40) }}</div></td>
                        <td>{{ $row['site'] }}</td>
                        <td>{{ $row['company'] }}</td>
                        <td class="fw-semibold">{{ $row['issue'] ?: '—' }}</td>
                        <td>{{ $row['perbaikan'] ?: '—' }}</td>
                        <td>{{ $row['pic'] ?: '—' }}</td>
                        <td>
                            @if($row['item_id'])
                            <form method="POST" action="{{ route('oase.improvements.update-due-date', [$row['event_id'], $row['item_id']]) }}" class="d-flex gap-2 align-items-center">
                                @csrf
                                @method('PUT')
                                <input type="date" name="due_date" value="{{ $row['due_date'] }}" class="form-control form-control-sm @if($isOverdue) border-danger text-danger @endif" style="width:150px">
                                <button type="submit" class="btn btn-sm btn-primary">Simpan</button>
                            </form>
                            @else
                            <span class="text-muted small">{{ $row['due_date'] ?: '—' }} (item lama, edit lewat Execution Tracker)</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            {{ $picFilter !== '' ? 'Tidak ada perbaikan dengan nama PIC tersebut.' : 'Belum ada data perbaikan berkelanjutan — belum ada yang di-assign dari step Aktualisasi manapun.' }}
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
