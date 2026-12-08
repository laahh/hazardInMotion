@extends('layouts.masterHando')

@section('title', 'Findings & CAPA')
@section('content')
<x-hando-page-title title="OASe · Mini CA" pagetitle="Findings & CAPA" />

<div class="card">
    <div class="card-body">
        <h5 class="mb-3 fw-bold">Daftar Finding</h5>

        <form method="GET" class="row g-2 mb-3">
            <div class="col-auto">
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <select name="risk" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Semua Risk</option>
                    <option value="Red" @selected(request('risk') === 'Red')>Red</option>
                    <option value="Yellow" @selected(request('risk') === 'Yellow')>Yellow</option>
                    <option value="Blue" @selected(request('risk') === 'Blue')>Blue</option>
                    <option value="Green" @selected(request('risk') === 'Green')>Green</option>
                </select>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Finding ID</th>
                        <th>Event</th>
                        <th>Site</th>
                        <th>Deskripsi</th>
                        <th>Risk</th>
                        <th>Critical</th>
                        <th>PIC</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th width="70">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($findings as $finding)
                    <tr class="{{ $finding->critical_flag ? 'table-danger' : '' }}">
                        <td><code>{{ $finding->finding_code }}</code></td>
                        <td><code>{{ $finding->event->event_code ?? '-' }}</code></td>
                        <td>{{ $finding->site }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($finding->description, 60) }}</td>
                        <td><span class="badge" style="background:{{ match($finding->risk){'Red'=>'#dc3545','Yellow'=>'#f4a313','Blue'=>'#24695c',default=>'#51bb25'} }}">{{ $finding->risk }}</span></td>
                        <td>{{ $finding->critical_flag ? 'Yes' : 'No' }}</td>
                        <td>{{ $finding->owner ?: '-' }}</td>
                        <td>{{ optional($finding->due_date)->format('d M Y') ?: '-' }}</td>
                        <td><span class="badge bg-secondary-subtle text-secondary fw-semibold">{{ $finding->statusEnum()->label() }}</span></td>
                        <td>
                            <a href="{{ route('oase.findings.show', $finding) }}" class="btn btn-icon btn-sm bg-primary-subtle">
                                <i class="mdi mdi-eye-outline text-primary"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="10" class="text-center text-muted">Belum ada finding.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $findings->links() }}
    </div>
</div>
@endsection
