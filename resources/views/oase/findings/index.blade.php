@extends('layouts.masterOase')

@section('title', 'Findings & CAPA')

@section('css')
<style>
    .beats-toggle-icon { transition: transform .2s ease; width: 14px; height: 14px; }
    .beats-toggle:not(.collapsed) .beats-toggle-icon { transform: rotate(180deg); }
    tr.beats-panel-row > td { padding: 0 !important; border-top: none; }
    .beats-panel-body { background: #f8f9fa; border-top: 1px solid #e9ecef; border-bottom: 1px solid #e9ecef; }
</style>
@endsection

@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-sm-8">
            <h3>Findings &amp; CAPA Tracker</h3>
            <p class="text-muted mb-0">Monitoring temuan dari Execution Tracker, corrective action, PIC, due date, evidence, dan closing.</p>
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

<div class="row g-4">
    <div class="col-sm-6 col-xl-4">
        <div class="card o-hidden border-0 mb-0 h-100">
            <div class="bg-primary b-r-8 card-body">
                <div class="media static-top-widget">
                    <div class="align-self-center text-center"><i data-feather="file-text"></i></div>
                    <div class="media-body"><span class="m-0">Total Findings</span>
                        <h4 class="mb-0 counter">{{ $metrics['total'] }}</h4><i class="icon-bg" data-feather="file-text"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card o-hidden border-0 mb-0 h-100">
            <div class="bg-warning b-r-8 card-body">
                <div class="media static-top-widget">
                    <div class="align-self-center text-center"><i data-feather="folder"></i></div>
                    <div class="media-body"><span class="m-0">Open</span>
                        <h4 class="mb-0 counter">{{ $metrics['open'] }}</h4>
                        <span class="d-block small mt-1 text-nowrap">{{ $metrics['open_pct'] }}% dari total</span>
                        <i class="icon-bg" data-feather="folder"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card o-hidden border-0 mb-0 h-100">
            <div class="bg-success b-r-8 card-body">
                <div class="media static-top-widget">
                    <div class="align-self-center text-center"><i data-feather="check-circle"></i></div>
                    <div class="media-body"><span class="m-0">Closed</span>
                        <h4 class="mb-0 counter">{{ $metrics['closed'] }}</h4>
                        <span class="d-block small mt-1 text-nowrap">{{ $metrics['closed_pct'] }}% closure rate</span>
                        <i class="icon-bg" data-feather="check-circle"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card o-hidden border-0 mb-0 h-100">
            <div class="bg-danger b-r-8 card-body">
                <div class="media static-top-widget">
                    <div class="align-self-center text-center"><i data-feather="alert-octagon"></i></div>
                    <div class="media-body"><span class="m-0">Open Red Risk</span>
                        <h4 class="mb-0 counter">{{ $metrics['open_red'] }}</h4><i class="icon-bg" data-feather="alert-octagon"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card o-hidden border-0 mb-0 h-100">
            <div class="bg-secondary b-r-8 card-body">
                <div class="media static-top-widget">
                    <div class="align-self-center text-center"><i data-feather="alarm-clock"></i></div>
                    <div class="media-body"><span class="m-0">Overdue CAPA</span>
                        <h4 class="mb-0 counter">{{ $metrics['overdue'] }}</h4><i class="icon-bg" data-feather="alarm-clock"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card o-hidden border-0 mb-0 h-100">
            <div class="bg-info b-r-8 card-body">
                <div class="media static-top-widget">
                    <div class="align-self-center text-center"><i data-feather="send"></i></div>
                    <div class="media-body"><span class="m-0">% BEATS</span>
                        <h4 class="mb-0 counter">{{ $metrics['beats_pct'] }}%</h4>
                        <span class="d-block small mt-1 text-nowrap">{{ $metrics['beats_reported'] }}/{{ $metrics['total'] }} dilaporkan</span>
                        <i class="icon-bg" data-feather="send"></i>
                    </div>
                </div>
            </div>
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

<div class="card">
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3 align-items-center">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i data-feather="search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Search finding, PEEPO, owner..." value="{{ request('q') }}">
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
            <span>Showing {{ $findings->count() }} / {{ $findings->total() }} findings</span>
            <span>Prioritas: Red &rarr; overdue &rarr; open</span>
        </div>

        <div class="table-responsive">
            <table class="table table-bordernone table-hover align-middle">
                <thead>
                    <tr>
                        <th>Finding ID</th>
                        <th>Site</th>
                        <th>Event Theme</th>
                        <th>Description</th>
                        <th>Critical?</th>
                        <th>PEEPO</th>
                        <th>Risk</th>
                        <th>Kriteria</th>
                        <th>Detail Kriteria</th>
                        <th>Analisa</th>
                        <th>Pengendalian</th>
                        <th>CAPA PIC</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Event</th>
                        <th>BEATS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($findings as $finding)
                    @php
                        $draftCount = $finding->beatsReports->where('status', 'draft')->count();
                        $reportedCount = $finding->beatsReports->where('status', 'reported')->count();
                    @endphp
                    <tr id="row-finding-{{ $finding->id }}" class="{{ $finding->critical_flag ? 'table-danger' : '' }}">
                        <td><a href="{{ route('oase.findings.show', $finding) }}"><code>{{ $finding->finding_code }}</code></a></td>
                        <td>{{ $finding->site }}</td>
                        <td>{{ $finding->theme }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($finding->description, 50) }}</td>
                        <td>{{ $finding->critical_flag ? 'CRITICAL' : '—' }}</td>
                        <td>{{ $finding->peepo ?: '-' }}</td>
                        <td><span class="badge" style="background:{{ match($finding->risk){'Red'=>'#c54c50','Yellow'=>'#d6a33b','Blue'=>'#5685b6','Green'=>'#218b7d',default=>'#87949b'} }}">{{ $finding->risk }}</span></td>
                        <td>{{ $finding->criteria ?: '-' }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($finding->criteria_detail ?: '-', 40) }}</td>
                        <td>{{ $finding->analysis ?: '-' }}</td>
                        <td>{{ $finding->control ?: '-' }}</td>
                        <td>{{ $finding->owner ?: '-' }}</td>
                        <td>{{ optional($finding->due_date)->format('d M Y') ?: '-' }} @if($finding->isOverdue()) <i data-feather="alert-triangle" class="text-danger" style="width:14px;height:14px"></i> @endif</td>
                        <td><span class="badge badge-secondary">{{ $finding->statusEnum()->label() }}</span></td>
                        <td><code>{{ $finding->event->event_code ?? '-' }}</code></td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline-secondary beats-toggle collapsed d-inline-flex align-items-center gap-1" data-bs-toggle="collapse" data-bs-target="#beatsPanel{{ $finding->id }}" aria-expanded="false" aria-controls="beatsPanel{{ $finding->id }}">
                                BEATS ({{ $finding->beatsReports->count() }})
                                <i data-feather="chevron-down" class="beats-toggle-icon"></i>
                            </button>
                        </td>
                    </tr>
                    <tr class="beats-panel-row">
                        <td colspan="16">
                            <div class="collapse" id="beatsPanel{{ $finding->id }}">
                                <div class="p-3 beats-panel-body">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                                        <h6 class="mb-0">BEATS / {{ $finding->finding_code }} &middot; {{ $finding->theme }}</h6>
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="small text-muted">{{ $draftCount }} Draft / {{ $reportedCount }} Dilaporkan</span>
                                            <form method="POST" action="{{ route('oase.beats.report-all', $finding) }}" onsubmit="return confirm('Laporkan semua draft BEATS finding ini?');">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-warning" @disabled($draftCount === 0)>Laporkan Semua BEATS ({{ $draftCount }})</button>
                                            </form>
                                            <button type="button" class="btn btn-sm btn-link text-decoration-none" data-bs-toggle="collapse" data-bs-target="#beatsPanel{{ $finding->id }}">Collapse &uarr;</button>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <strong class="small text-uppercase text-muted">Daftar laporan</strong>
                                        <div class="d-flex gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#addHazard{{ $finding->id }}">+ Hazard</button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#addInspeksi{{ $finding->id }}">+ Inspeksi</button>
                                        </div>
                                    </div>

                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered bg-white mb-0">
                                            <thead>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Jenis</th>
                                                    <th>Pelapor</th>
                                                    <th>Lokasi</th>
                                                    <th>Deskripsi</th>
                                                    <th>Status</th>
                                                    <th>Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($finding->beatsReports as $beats)
                                                <tr>
                                                    <td><code>{{ $beats->report_code }}</code></td>
                                                    <td>{{ $beats->report_type === 'hazard' ? 'Hazard' : 'Inspeksi' }}</td>
                                                    <td>{{ $beats->pelapor_name }}</td>
                                                    <td>{{ $beats->lokasi ?: '-' }}</td>
                                                    <td>{{ \Illuminate\Support\Str::limit($beats->deskripsi_temuan ?: '-', 60) }}</td>
                                                    <td><span class="badge {{ $beats->isLocked() ? 'bg-success' : 'bg-warning text-dark' }}">{{ $beats->isLocked() ? 'Dilaporkan' : 'Draft' }}</span></td>
                                                    <td class="text-nowrap">
                                                        @if(!$beats->isLocked())
                                                        <form method="POST" action="{{ route('oase.beats.report', $beats) }}" class="d-inline" onsubmit="return confirm('Laporkan {{ $beats->report_code }} sekarang? Setelah dilaporkan tidak bisa diedit lagi.');">
                                                            @csrf
                                                            <button type="submit" class="btn btn-sm btn-success">Laporkan</button>
                                                        </form>
                                                        <a href="{{ route('oase.findings.show', $finding) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                                        @else
                                                        <a href="{{ route('oase.findings.show', $finding) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                                                        @endif
                                                    </td>
                                                </tr>
                                                @empty
                                                <tr><td colspan="7" class="text-center text-muted py-3">Belum ada laporan</td></tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>

                                    @include('oase.findings._beats-add-form', ['finding' => $finding, 'type' => 'hazard'])
                                    @include('oase.findings._beats-add-form', ['finding' => $finding, 'type' => 'inspeksi'])
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="16" class="text-center text-muted">Belum ada finding.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $findings->links() }}
    </div>
</div>

@if(session('expand_finding'))
@section('scripts')
<script>
(() => {
    const id = {{ (int) session('expand_finding') }};
    const panel = document.getElementById('beatsPanel' + id);
    const row = document.getElementById('row-finding-' + id);
    if (panel) {
        panel.classList.add('show');
        const toggle = document.querySelector('[data-bs-target="#' + panel.id + '"].beats-toggle');
        if (toggle) {
            toggle.classList.remove('collapsed');
            toggle.setAttribute('aria-expanded', 'true');
        }
    }
    if (row) {
        row.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
})();
</script>
@endsection
@endif
@endsection
