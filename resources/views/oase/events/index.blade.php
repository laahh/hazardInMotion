@extends('layouts.masterHando')

@section('title', 'Event Planner')
@section('content')
<x-hando-page-title title="OASe · Mini CA" pagetitle="Event Planner" />

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h5 class="mb-0 fw-bold">Daftar Event</h5>
            @if($canManage)
            <a href="{{ route('oase.events.create') }}" class="btn btn-primary btn-sm">
                <i class="mdi mdi-plus"></i> Buat Rencana Event
            </a>
            @endif
        </div>

        <form method="GET" class="row g-2 mb-3">
            <div class="col-auto">
                <select name="site" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Semua Site</option>
                    @foreach($sites as $site)
                    <option value="{{ $site->code }}" @selected(request('site') === $site->code)>{{ $site->code }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Semua Status</option>
                    @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Event ID</th>
                        <th>Site</th>
                        <th>Perusahaan</th>
                        <th>Tema</th>
                        <th>Assessor</th>
                        <th>Plan Week</th>
                        <th>Planned Date</th>
                        <th>Status</th>
                        @if($canManage)<th width="80">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($events as $event)
                    <tr>
                        <td><code>{{ $event->event_code }}</code></td>
                        <td>{{ $event->site }}</td>
                        <td>{{ $event->company }}</td>
                        <td>{{ $event->theme }}</td>
                        <td>{{ $event->assessor_name }}</td>
                        <td>W{{ $event->plan_week }}</td>
                        <td>{{ $event->planned_date->format('d M Y') }}</td>
                        <td><span class="badge bg-secondary-subtle text-secondary fw-semibold">{{ $event->statusEnum()->label() }}</span></td>
                        @if($canManage)
                        <td>
                            <a href="{{ route('oase.events.edit', $event) }}" class="btn btn-icon btn-sm bg-primary-subtle" title="Edit">
                                <i class="mdi mdi-pencil-outline text-primary"></i>
                            </a>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr><td colspan="9" class="text-center text-muted">Belum ada event.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $events->links() }}
    </div>
</div>
@endsection
