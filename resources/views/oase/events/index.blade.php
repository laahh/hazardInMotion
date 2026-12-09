@extends('layouts.masterOase')

@section('title', 'Event Planner')
@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-sm-8">
            <h3>Event Planner</h3>
            <p class="text-muted mb-0">Susun program assessment, jadwal, assessor, critical control, dan target pelaksanaan.</p>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('oase.dashboard') }}">OASe &middot; Mini CA</a></li>
                <li class="breadcrumb-item active">Event Planner</li>
            </ol>
        </div>
        @if($canManage)
        <div class="col-sm-4 text-sm-end">
            <a href="{{ route('oase.events.create') }}" class="btn btn-primary">
                <i data-feather="plus"></i> Buat Rencana Event
            </a>
        </div>
        @endif
    </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="card panel-card">
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3 align-items-center oase-toolbar">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text"><i data-feather="search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Search theme, company, assessor..." value="{{ request('q') }}">
                </div>
            </div>
            <div class="col-auto">
                <select name="site" class="form-select" onchange="this.form.submit()">
                    <option value="">All Sites</option>
                    @foreach($sites as $site)
                    <option value="{{ $site->code }}" @selected(request('site') === $site->code)>{{ $site->code }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <select name="status" class="form-select" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    @foreach($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-outline-secondary">Filter</button>
            </div>
        </form>

        <div class="d-flex justify-content-between small text-muted mb-2">
            <span>Showing {{ $events->count() }} / {{ $events->total() }} events</span>
            <span>Klik baris untuk membuka detail / edit</span>
        </div>

        <div class="table-responsive">
            <table class="table table-bordernone table-hover align-middle">
                <thead>
                    <tr>
                        <th>Event ID</th>
                        <th>Site</th>
                        <th>Theme / Critical Activity</th>
                        <th>Company</th>
                        <th>Assessor</th>
                        <th>Plan Week</th>
                        <th>Plan Date</th>
                        <th>Status</th>
                        @if($canManage)<th>Action</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($events as $event)
                    <tr @if($canManage) style="cursor:pointer" onclick="window.location='{{ route('oase.events.edit', $event) }}'" @endif>
                        <td><code>{{ $event->event_code }}</code></td>
                        <td>{{ $event->site }}</td>
                        <td class="fw-semibold">{{ $event->theme }}</td>
                        <td>{{ $event->company }}</td>
                        <td>{{ $event->assessor_name }}</td>
                        <td>W{{ $event->plan_week }}</td>
                        <td>{{ $event->planned_date->format('d M Y') }}</td>
                        <td><span class="status-pill {{ $event->status }}">{{ $event->statusEnum()->label() }}</span></td>
                        @if($canManage)
                        <td>
                            <a href="{{ route('oase.events.edit', $event) }}" class="btn btn-outline-primary btn-sm" onclick="event.stopPropagation()">Edit Plan</a>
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
