@extends('layouts.masterOase')

@section('title', 'OASe Overview')
@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-sm-8">
            <div class="text-muted small text-uppercase mb-1">Control Room &middot; {{ now()->format('Y') }}</div>
            <h3>Event Management Overview</h3>
            <p class="text-muted mb-0">End-to-end visibility: planning &rarr; execution &rarr; findings &rarr; corrective action</p>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('oase.dashboard') }}">OASe &middot; Mini CA</a></li>
                <li class="breadcrumb-item active">Overview</li>
            </ol>
        </div>
        <div class="col-sm-4 text-sm-end">
            <form method="GET">
                <select name="site" class="form-select d-inline-block" style="max-width:220px" onchange="this.form.submit()">
                    <option value="">Semua Site</option>
                    @foreach($sites as $site)
                    <option value="{{ $site->code }}" @selected($siteFilter === $site->code)>{{ $site->code }}</option>
                    @endforeach
                </select>
            </form>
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
                        <h4 class="mb-0 counter">{{ $metrics['total_plan'] }}</h4>
                        <span class="d-block small mt-1 text-nowrap">Event terdaftar</span>
                        <i class="icon-bg" data-feather="calendar"></i>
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
                    <div class="media-body"><span class="m-0">Executed</span>
                        <h4 class="mb-0 counter">{{ $metrics['executed'] }}</h4>
                        <span class="d-block small mt-1 text-nowrap">{{ $metrics['execution_rate'] }}% dari plan</span>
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
                    <div class="media-body"><span class="m-0">On Schedule</span>
                        <h4 class="mb-0 counter">{{ $metrics['on_schedule'] }}</h4>
                        <span class="d-block small mt-1 text-nowrap">{{ $metrics['on_schedule_pct'] }}% dari eksekusi</span>
                        <i class="icon-bg" data-feather="clock"></i>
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
                    <div class="media-body"><span class="m-0">Off Schedule</span>
                        <h4 class="mb-0 counter">{{ $metrics['off_schedule'] }}</h4>
                        <span class="d-block small mt-1 text-nowrap">Di luar minggu rencana</span>
                        <i class="icon-bg" data-feather="alert-triangle"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4 col-xxl">
        <div class="card o-hidden border-0 mb-0 h-100">
            <div class="bg-danger b-r-8 card-body">
                <div class="media static-top-widget">
                    <div class="align-self-center text-center"><i data-feather="alert-octagon"></i></div>
                    <div class="media-body"><span class="m-0">Open Findings</span>
                        <h4 class="mb-0 counter">{{ $metrics['open_findings'] }}</h4>
                        <span class="d-block small mt-1 text-nowrap">{{ $metrics['open_findings_critical'] }} kritikal</span>
                        <i class="icon-bg" data-feather="alert-octagon"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-xl-7 box-col-7">
        <div class="card">
            <div class="card-header pb-0">
                <h5>Plan vs Execution by Week</h5>
                <span class="text-muted small">Distribusi rencana dan realisasi event (nomor minggu)</span>
            </div>
            <div class="card-body">
                <canvas id="planVsActualChart" height="110"></canvas>
            </div>
        </div>
    </div>
    <div class="col-xl-5 box-col-5">
        <div class="card">
            <div class="card-header pb-0">
                <h5>Execution Compliance</h5>
                <span class="text-muted small">Status pelaksanaan event</span>
            </div>
            <div class="card-body">
                @foreach($executionCompliance as $label => $value)
                <div class="d-flex justify-content-between small mb-1">
                    <span>{{ ['on_schedule' => 'On schedule', 'off_schedule' => 'Off schedule', 'pending' => 'Pending'][$label] }}</span>
                    <b>{{ $value }}%</b>
                </div>
                <div class="progress mb-3" style="height:8px">
                    <div class="progress-bar {{ ['on_schedule' => 'bg-success', 'off_schedule' => 'bg-warning', 'pending' => 'bg-secondary'][$label] }}" style="width:{{ $value }}%"></div>
                </div>
                @endforeach
                <div class="text-muted small mt-2">
                    <b>Execution:</b> {{ $metrics['executed'] }} / {{ $metrics['total_plan'] }} event &middot;
                    {{ $metrics['total_plan'] - $metrics['executed'] }} belum selesai.
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-xl-6 box-col-6">
        <div class="card">
            <div class="card-header pb-0 d-flex justify-content-between align-items-start">
                <div>
                    <h5>Execution by Site</h5>
                    <span class="text-muted small">Completed vs total plan</span>
                </div>
                <a href="{{ route('oase.execution.index', array_filter(['site' => $siteFilter])) }}" class="btn btn-sm btn-outline-primary">Explore &rarr;</a>
            </div>
            <div class="card-body">
                @forelse($executionBySite as $site => $row)
                <div class="d-flex justify-content-between small mb-1">
                    <span>{{ $site }}</span>
                    <b>{{ $row['done'] }} / {{ $row['total'] }} &middot; {{ $row['pct'] }}%</b>
                </div>
                <div class="progress mb-3" style="height:8px">
                    <div class="progress-bar bg-primary" style="width:{{ $row['pct'] }}%"></div>
                </div>
                @empty
                <p class="text-muted mb-0">Belum ada data.</p>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-xl-6 box-col-6">
        <div class="card">
            <div class="card-header pb-0 d-flex justify-content-between align-items-start">
                <div>
                    <h5>Findings &amp; Risk Exposure</h5>
                    <span class="text-muted small">Distribusi jumlah temuan berdasarkan risiko</span>
                </div>
                <a href="{{ route('oase.findings.index', array_filter(['site' => $siteFilter])) }}" class="btn btn-sm btn-outline-primary">View findings &rarr;</a>
            </div>
            <div class="card-body">
                <canvas id="riskExposureChart" height="110"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header pb-0">
                <h5>Findings &amp; Risk Exposure — per Site</h5>
                <span class="text-muted small">Status mutually exclusive &middot; Completion = (Closed + Closed OD) / Total</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordernone table-sm align-middle">
                        <thead>
                            <tr>
                                <th rowspan="2">Site</th>
                                <th rowspan="2">Total</th>
                                <th colspan="5" class="text-center">Kategori Risiko</th>
                                <th colspan="4" class="text-center">Status</th>
                                <th rowspan="2">Completion</th>
                            </tr>
                            <tr>
                                <th>Red</th><th>Yellow</th><th>Blue</th><th>Green</th><th>Other</th>
                                <th>Open</th><th>Overdue</th><th>Closed</th><th>Closed OD</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($riskBreakdownPerSite as $site => $row)
                            <tr>
                                <td>{{ $site }}</td>
                                <td>{{ $row['total'] }}</td>
                                <td>{{ $row['risk']['Red'] }}</td>
                                <td>{{ $row['risk']['Yellow'] }}</td>
                                <td>{{ $row['risk']['Blue'] }}</td>
                                <td>{{ $row['risk']['Green'] }}</td>
                                <td>{{ $row['risk']['Other'] }}</td>
                                <td>{{ $row['status']['Open'] }}</td>
                                <td>{{ $row['status']['Overdue'] }}</td>
                                <td>{{ $row['status']['Closed'] }}</td>
                                <td>{{ $row['status']['Closed OD'] }}</td>
                                <td><b>{{ $row['completion_pct'] }}%</b></td>
                            </tr>
                            @empty
                            <tr><td colspan="12" class="text-center text-muted">Belum ada data.</td></tr>
                            @endforelse
                            <tr class="fw-bold">
                                <td>TOTAL</td>
                                <td>{{ $riskBreakdownTotal['total'] }}</td>
                                <td>{{ $riskBreakdownTotal['risk']['Red'] ?? 0 }}</td>
                                <td>{{ $riskBreakdownTotal['risk']['Yellow'] ?? 0 }}</td>
                                <td>{{ $riskBreakdownTotal['risk']['Blue'] ?? 0 }}</td>
                                <td>{{ $riskBreakdownTotal['risk']['Green'] ?? 0 }}</td>
                                <td>{{ $riskBreakdownTotal['risk']['Other'] ?? 0 }}</td>
                                <td>{{ $riskBreakdownTotal['status']['Open'] ?? 0 }}</td>
                                <td>{{ $riskBreakdownTotal['status']['Overdue'] ?? 0 }}</td>
                                <td>{{ $riskBreakdownTotal['status']['Closed'] ?? 0 }}</td>
                                <td>{{ $riskBreakdownTotal['status']['Closed OD'] ?? 0 }}</td>
                                <td>{{ $riskBreakdownTotal['completion_pct'] ?? 0 }}%</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header pb-0">
                <h5>Priority Attention — Event Themes</h5>
                <span class="text-muted small">Stop aktivitas, partial stop, temuan kritikal dan prioritas tindak lanjut</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordernone table-sm align-middle">
                        <thead>
                            <tr><th>Event</th><th>Site</th><th>Theme</th><th>Stop Aktivitas</th><th>Partial</th><th>Priority Attention</th><th>Critical Findings</th></tr>
                        </thead>
                        <tbody>
                            @forelse($priorityAttentionThemes as $row)
                            <tr>
                                <td><a href="{{ route('oase.execution.edit', $row['event']) }}"><code>{{ $row['event']->event_code }}</code></a></td>
                                <td>{{ $row['event']->site }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($row['event']->theme, 60) }}</td>
                                <td>{{ $row['full_stop'] ? 'YES' : '—' }}</td>
                                <td>{{ $row['partial_stop'] ? 'YES' : '—' }}</td>
                                <td>{{ $row['priority_count'] ?: '0' }}</td>
                                <td>{{ $row['critical_count'] ?: '0' }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="7" class="text-center text-muted">Tidak ada event yang memerlukan perhatian khusus.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header pb-0">
                <h5>Critical Findings &amp; Priority CAPA</h5>
                <span class="text-muted small">Klik finding untuk melihat detail CAPA</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordernone table-sm align-middle">
                        <thead>
                            <tr><th>ID</th><th>Site</th><th>Theme</th><th>Finding</th><th>Critical</th><th>Risk</th><th>Status</th><th>PIC</th></tr>
                        </thead>
                        <tbody>
                            @forelse($priorityFindings as $finding)
                            <tr class="{{ $finding->critical_flag ? 'table-danger' : '' }}" style="cursor:pointer" onclick="window.location='{{ route('oase.findings.show', $finding) }}'">
                                <td><code>{{ $finding->finding_code }}</code></td>
                                <td>{{ $finding->site }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($finding->event->theme ?? $finding->theme, 50) }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($finding->description, 50) }}</td>
                                <td>{{ $finding->critical_flag ? 'CRITICAL' : '—' }}</td>
                                <td><span class="badge" style="background:{{ match($finding->risk){'Red'=>'#c54c50','Yellow'=>'#d6a33b','Blue'=>'#5685b6','Green'=>'#218b7d',default=>'#87949b'} }}">{{ $finding->risk }}</span></td>
                                <td>{{ $finding->statusEnum()->label() }}</td>
                                <td>{{ $finding->owner ?: '-' }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="8" class="text-center text-muted">Tidak ada finding prioritas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header pb-0">
                <h5>Finding Classification Distribution</h5>
                <span class="text-muted small">Distribusi klasifikasi temuan (Kriteria, Detail Kriteria, Analisa)</span>
            </div>
            <div class="card-body">
                <div class="row">
                    @foreach($classificationDistribution as $group)
                    <div class="col-lg-4 col-md-6 mb-3 mb-lg-0">
                        <h6 class="mb-2">{{ $group['title'] }}</h6>
                        @forelse($group['rows'] as $row)
                        <div class="d-flex justify-content-between small mb-1">
                            <span>{{ $row['value'] }}</span>
                            <b>{{ $row['count'] }} &middot; {{ $row['pct'] }}%</b>
                        </div>
                        <div class="progress mb-3" style="height:8px">
                            <div class="progress-bar bg-primary" style="width:{{ $row['pct'] }}%"></div>
                        </div>
                        @empty
                        <p class="text-muted mb-0">Belum ada data.</p>
                        @endforelse
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
@php
    // @json() Blade meledak kalau ada koma mentah di dalam ekspresinya (lihat
    // Illuminate\View\Compilers\Concerns\CompilesJson::compileJson, yang
    // explode(',') tanpa sadar nesting) — jadi warna dihitung dulu di sini,
    // bukan lewat match() langsung di dalam @json().
    // Warna disamakan persis dengan peta warna di prototype Mini CA OASe.
    $riskColorMap = ['Red' => '#c54c50', 'Yellow' => '#d6a33b', 'Blue' => '#5685b6', 'Green' => '#218b7d'];
    $riskColors = $riskExposure->keys()->map(fn ($risk) => $riskColorMap[$risk] ?? '#87949b');
@endphp
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js"></script>
<script>
    new Chart(document.getElementById('planVsActualChart'), {
        type: 'bar',
        data: {
            labels: @json($planVsActual->pluck('week')->map(fn($w) => 'W' . $w)),
            datasets: [
                { label: 'Plan', data: @json($planVsActual->pluck('plan')), backgroundColor: '#c6c9ca' },
                { label: 'Actual', data: @json($planVsActual->pluck('actual')), backgroundColor: '#f4a313' },
            ],
        },
        options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } },
    });

    new Chart(document.getElementById('riskExposureChart'), {
        type: 'doughnut',
        data: {
            labels: @json($riskExposure->keys()),
            datasets: [{
                data: @json($riskExposure->values()),
                backgroundColor: @json($riskColors),
            }],
        },
        options: { responsive: true },
    });
</script>
@endsection
