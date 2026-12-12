@extends('layouts.masterOase')

@section('title', 'Execution Tracker')

@section('css')
<style>
    .oase-execution-table td { vertical-align: middle; }
    .oase-execution-table .js-report-link { color: var(--oase-brand); font-weight: 600; }
    .oase-execution-table .js-report-link:hover { color: var(--oase-brand2); }
</style>
@endsection

@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-sm-8">
            <h3>Plan vs Actual Monitor</h3>
            <p class="text-muted mb-0">Update realisasi dan evaluasi kesesuaian waktu secara otomatis.</p>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('oase.dashboard') }}">OASe &middot; Mini CA</a></li>
                <li class="breadcrumb-item active">Execution Tracker</li>
            </ol>
        </div>
        <div class="col-sm-4 text-sm-end">
            <a href="{{ route('oase.events.index') }}" class="btn btn-primary">View Event Planner</a>
        </div>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="metrics" style="grid-template-columns:repeat(5,minmax(0,1fr))">
    <div class="metric">
        <div class="tag">Total Plan</div>
        <div class="big">{{ $metrics['total_plan'] }}</div>
        <div class="mini">Event terdaftar</div>
    </div>
    <div class="metric">
        <div class="tag">Realized</div>
        <div class="big positive">{{ $metrics['realized'] }}</div>
        <div class="mini">{{ $metrics['realized_pct'] }}% dari plan</div>
    </div>
    <div class="metric">
        <div class="tag">On Time</div>
        <div class="big positive">{{ $metrics['on_time'] }}</div>
        <div class="mini">&nbsp;</div>
    </div>
    <div class="metric">
        <div class="tag">Outside Schedule</div>
        <div class="big warning">{{ $metrics['outside_schedule'] }}</div>
        <div class="mini">&nbsp;</div>
    </div>
    <div class="metric">
        <div class="tag">Not Executed</div>
        <div class="big">{{ $metrics['not_executed'] }}</div>
        <div class="mini">&nbsp;</div>
    </div>
</div>

<div class="alert alert-light border mb-3">
    Kesesuaian jadwal dihitung otomatis ketika tanggal rencana dan aktual lengkap; untuk jadwal yang hanya berupa Week Jadwal, digunakan perbandingan Week Jadwal vs Week Actual.
</div>

<div class="card panel-card">
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3 align-items-center oase-toolbar">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text"><i data-feather="search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Search execution..." value="{{ request('q') }}">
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
                    <option value="planned" @selected(request('status') === 'planned')>Planned</option>
                    <option value="on_schedule" @selected(request('status') === 'on_schedule')>On Schedule</option>
                    <option value="off_schedule" @selected(request('status') === 'off_schedule')>Off Schedule</option>
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-outline-secondary">Filter</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle oase-execution-table">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Site</th>
                        <th>Theme</th>
                        <th>Plan Date / Week</th>
                        <th>Actual Date / Week</th>
                        <th>Plan Compliance</th>
                        <th>Recorded Status</th>
                        <th style="min-width:200px">Actualization &amp; Findings</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($events as $event)
                    @php
                        $isDone = $event->actual_date !== null;
                        $onSchedule = $isDone && $event->actual_week === $event->plan_week;
                        $compliance = !$isDone
                            ? ['label' => 'Planned', 'class' => 'muted']
                            : ($onSchedule ? ['label' => 'On Schedule', 'class' => 'success'] : ['label' => 'Off Schedule', 'class' => 'warning']);
                    @endphp
                    <tr>
                        <td><code>{{ $event->event_code }}</code></td>
                        <td>{{ $event->site }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($event->theme, 50) }}</td>
                        <td>{{ $event->planned_date->format('d M Y') }}<div class="text-muted small">W{{ $event->plan_week }}</div></td>
                        <td>
                            @if($isDone)
                                {{ $event->actual_date->format('d M Y') }}<div class="text-muted small">W{{ $event->actual_week }}</div>
                            @else
                                <span class="text-muted">&mdash;</span><div class="text-muted small">&nbsp;</div>
                            @endif
                        </td>
                        <td><span class="status-pill {{ $compliance['class'] }}">{{ $compliance['label'] }}</span></td>
                        <td><span class="status-pill {{ $event->status }}">{{ $event->statusEnum()->label() }}</span></td>
                        <td>
                            <a href="{{ route('oase.execution.edit', $event) }}" class="btn btn-sm btn-primary d-block w-100">
                                {{ $isDone ? 'Edit Actual + Findings' : 'Input Actual + Findings' }}
                            </a>
                            <div class="d-flex align-items-center justify-content-between mt-1">
                                <span class="text-muted small">{{ $event->findings_count }} findings</span>
                                @if($isDone)
                                <a href="{{ route('oase.execution.report', $event) }}" class="js-report-link small text-decoration-none d-inline-flex align-items-center gap-1">
                                    <i data-feather="download"></i> Laporan
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center text-muted">Tidak ada event yang ditugaskan ke Anda.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $events->links() }}
    </div>
</div>
@endsection
