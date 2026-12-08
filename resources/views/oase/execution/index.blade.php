@extends('layouts.masterOase')

@section('title', 'Execution Tracker')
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

<div class="row g-4">
    <div class="col-sm-6 col-xl-4 col-xxl">
        <div class="card o-hidden border-0 mb-0 h-100">
            <div class="bg-primary b-r-8 card-body">
                <div class="media static-top-widget">
                    <div class="align-self-center text-center"><i data-feather="calendar"></i></div>
                    <div class="media-body"><span class="m-0">Total Plan</span>
                        <h4 class="mb-0 counter">{{ $metrics['total_plan'] }}</h4><i class="icon-bg" data-feather="calendar"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4 col-xxl">
        <div class="card o-hidden border-0 mb-0 h-100">
            <div class="bg-success b-r-8 card-body">
                <div class="media static-top-widget">
                    <div class="align-self-center text-center"><i data-feather="check-square"></i></div>
                    <div class="media-body"><span class="m-0">Realized</span>
                        <h4 class="mb-0 counter">{{ $metrics['realized'] }}</h4>
                        <span class="d-block small mt-1 text-nowrap">{{ $metrics['realized_pct'] }}% dari plan</span>
                        <i class="icon-bg" data-feather="check-square"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4 col-xxl">
        <div class="card o-hidden border-0 mb-0 h-100">
            <div class="bg-info b-r-8 card-body">
                <div class="media static-top-widget">
                    <div class="align-self-center text-center"><i data-feather="clock"></i></div>
                    <div class="media-body"><span class="m-0">On Time</span>
                        <h4 class="mb-0 counter">{{ $metrics['on_time'] }}</h4><i class="icon-bg" data-feather="clock"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4 col-xxl">
        <div class="card o-hidden border-0 mb-0 h-100">
            <div class="bg-warning b-r-8 card-body">
                <div class="media static-top-widget">
                    <div class="align-self-center text-center"><i data-feather="alert-triangle"></i></div>
                    <div class="media-body"><span class="m-0">Outside Schedule</span>
                        <h4 class="mb-0 counter">{{ $metrics['outside_schedule'] }}</h4><i class="icon-bg" data-feather="alert-triangle"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4 col-xxl">
        <div class="card o-hidden border-0 mb-0 h-100">
            <div class="bg-secondary b-r-8 card-body">
                <div class="media static-top-widget">
                    <div class="align-self-center text-center"><i data-feather="pause-circle"></i></div>
                    <div class="media-body"><span class="m-0">Not Executed</span>
                        <h4 class="mb-0 counter">{{ $metrics['not_executed'] }}</h4><i class="icon-bg" data-feather="pause-circle"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="alert alert-light border mb-3">
    Kesesuaian jadwal dihitung otomatis ketika tanggal rencana dan aktual lengkap; untuk jadwal yang hanya berupa Week Jadwal, digunakan perbandingan Week Jadwal vs Week Actual.
</div>

<div class="card">
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3 align-items-center">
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
            <table class="table table-bordernone table-hover align-middle">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Site</th>
                        <th>Theme</th>
                        <th>Plan Date / Week</th>
                        <th>Actual Date / Week</th>
                        <th>Plan Compliance</th>
                        <th>Recorded Status</th>
                        <th>Actualization &amp; Findings</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($events as $event)
                    @php
                        $isDone = $event->actual_date !== null;
                        $onSchedule = $isDone && $event->actual_week === $event->plan_week;
                        $compliance = !$isDone
                            ? ['label' => 'Planned', 'class' => 'badge-secondary']
                            : ($onSchedule ? ['label' => 'On Schedule', 'class' => 'badge-success'] : ['label' => 'Off Schedule', 'class' => 'badge-warning']);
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
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td><span class="badge {{ $compliance['class'] }}">{{ $compliance['label'] }}</span></td>
                        <td>{{ $event->statusEnum()->label() }}</td>
                        <td>
                            <a href="{{ route('oase.execution.edit', $event) }}" class="btn btn-sm btn-primary">
                                {{ $isDone ? 'Edit Actual + Findings' : 'Input Actual + Findings' }}
                            </a>
                            <div class="text-muted small mt-1">{{ $event->findings_count }} findings</div>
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
