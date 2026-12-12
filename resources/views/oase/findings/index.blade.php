@extends('layouts.masterOase')

@section('title', 'Findings & CAPA')

@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-sm-8">
            <h3>Findings &amp; CAPA Tracker</h3>
            <p class="text-muted mb-0">Pantau temuan hasil Execution Tracker per event &mdash; klik Detail untuk melihat &amp; mengelola finding milik event tersebut.</p>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('oase.dashboard') }}">OASe &middot; Mini CA</a></li>
                <li class="breadcrumb-item active">Findings & CAPA</li>
            </ol>
        </div>
        <div class="col-sm-4 text-sm-end">
            <a href="{{ route('oase.execution.index') }}" class="btn btn-outline-secondary">&larr; Execution Tracker</a>
        </div>
    </div>
</div>

<div class="metrics">
    <div class="metric">
        <div class="tag">Total Findings</div>
        <div class="big">{{ $metrics['total'] }}</div>
        <div class="mini">Imported + entered</div>
    </div>
    <div class="metric">
        <div class="tag">Open</div>
        <div class="big danger">{{ $metrics['open'] }}</div>
        <div class="mini">{{ $metrics['open_pct'] }}% dari total</div>
    </div>
    <div class="metric">
        <div class="tag">Closed</div>
        <div class="big positive">{{ $metrics['closed'] }}</div>
        <div class="mini">{{ $metrics['closed_pct'] }}% closure rate</div>
    </div>
    <div class="metric">
        <div class="tag">Open Red Risk</div>
        <div class="big danger">{{ $metrics['open_red'] }}</div>
        <div class="mini">Highest attention</div>
    </div>
    <div class="metric">
        <div class="tag">Overdue CAPA</div>
        <div class="big danger">{{ $metrics['overdue'] }}</div>
        <div class="mini">Due date exceeded</div>
    </div>
    <div class="metric">
        <div class="tag">% BEATS</div>
        <div class="big positive">{{ $metrics['beats_pct'] }}%</div>
        <div class="mini">{{ $metrics['beats_reported'] }}/{{ $metrics['total'] }} dilaporkan</div>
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
                <select name="risk" class="form-select" onchange="this.form.submit()">
                    <option value="">All Risk</option>
                    <option value="Red" @selected(request('risk') === 'Red')>Red</option>
                    <option value="Yellow" @selected(request('risk') === 'Yellow')>Yellow</option>
                    <option value="Blue" @selected(request('risk') === 'Blue')>Blue</option>
                    <option value="Green" @selected(request('risk') === 'Green')>Green</option>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-outline-secondary">Filter</button>
            </div>
        </form>

        <div class="d-flex justify-content-between small text-muted mb-2">
            <span>Menampilkan {{ $events->count() }} dari {{ $events->total() }} event</span>
            <span>Status/Risk memfilter event yang punya minimal 1 finding sesuai kriteria</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Site</th>
                        <th>Theme</th>
                        <th>Company</th>
                        <th>Assessor</th>
                        <th class="text-center">Total</th>
                        <th class="text-center">Open</th>
                        <th class="text-center">Closed</th>
                        <th class="text-center">Critical</th>
                        <th class="text-center">Overdue</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($events as $event)
                    <tr style="cursor:pointer" onclick="window.location='{{ route('oase.findings.by-event', $event) }}'">
                        <td><code>{{ $event->event_code }}</code></td>
                        <td>{{ $event->site }}</td>
                        <td class="fw-semibold">{{ \Illuminate\Support\Str::limit($event->theme, 40) }}</td>
                        <td>{{ $event->company }}</td>
                        <td>{{ $event->assessor_name }}</td>
                        <td class="text-center">{{ $event->findings_total }}</td>
                        <td class="text-center">
                            @if($event->findings_open > 0)
                            <span class="status-pill open">{{ $event->findings_open }}</span>
                            @else
                            <span class="text-muted">0</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($event->findings_closed > 0)
                            <span class="status-pill closed">{{ $event->findings_closed }}</span>
                            @else
                            <span class="text-muted">0</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($event->findings_critical > 0)
                            <span class="status-pill open">{{ $event->findings_critical }}</span>
                            @else
                            <span class="text-muted">0</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($event->findings_overdue > 0)
                            <span class="status-pill open">{{ $event->findings_overdue }}</span>
                            @else
                            <span class="text-muted">0</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('oase.findings.by-event', $event) }}" class="btn btn-sm btn-outline-primary" onclick="event.stopPropagation()">Detail</a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="11" class="text-center text-muted">Belum ada event dengan finding.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $events->links() }}
    </div>
</div>
@endsection
