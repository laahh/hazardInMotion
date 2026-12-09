@extends('layouts.masterOase')

@section('title', 'Findings & CAPA')

@section('css')
<style>
    /* Skin halaman mengikuti tema "compact-enterprise" pada prototipe resmi
       OASe (public/theme-viho/index.html) — di-scope ke .oase-viho supaya
       tidak bocor ke layout/sidebar admin bersama. */
    .oase-viho {
        --oase-bg: #f1f3f5; --oase-ink: #17252e; --oase-muted: #596773;
        --oase-stroke: #d5dce1; --oase-brand: #12665b; --oase-brand2: #258376;
        font-family: Arial, "Segoe UI", sans-serif; color: var(--oase-ink); font-size: 12px; line-height: 1.4;
    }
    .oase-viho .page-title { font-size: 20px; font-weight: 800; letter-spacing: -.3px; }
    .oase-viho .subtitle { color: var(--oase-muted); font-size: 11px; }

    .oase-viho .metrics { display: grid; grid-template-columns: repeat(6, minmax(0,1fr)); gap: 0; margin-bottom: 16px; border: 1px solid var(--oase-stroke); background: #fff; border-radius: 2px; overflow: hidden; }
    .oase-viho .metric { border-right: 1px solid var(--oase-stroke); padding: 12px 14px; min-height: 78px; }
    .oase-viho .metric:last-child { border-right: 0; }
    .oase-viho .metric .tag { font-size: 10px; color: var(--oase-muted); font-weight: 700; text-transform: uppercase; letter-spacing: .3px; }
    .oase-viho .metric .big { font-size: 24px; font-weight: 800; letter-spacing: -.5px; margin: 4px 0 2px; color: var(--oase-ink); line-height: 1.1; }
    .oase-viho .metric .big.positive { color: #15836d; }
    .oase-viho .metric .big.danger { color: #d95054; }
    .oase-viho .metric .mini { font-size: 10px; color: #8995a6; }
    @media (max-width: 1100px) { .oase-viho .metrics { grid-template-columns: repeat(3,1fr); } .oase-viho .metric { border-bottom: 1px solid var(--oase-stroke); } }
    @media (max-width: 650px) { .oase-viho .metrics { grid-template-columns: repeat(2,1fr); } }

    .oase-viho .panel-card { background: #fff; border: 1px solid var(--oase-stroke); border-radius: 2px; box-shadow: none; }

    .oase-viho .toolbar .form-control, .oase-viho .toolbar .form-select {
        border-radius: 2px; border: 1px solid var(--oase-stroke); font-size: 12px; padding: 7px 10px; color: var(--oase-ink);
    }
    .oase-viho .toolbar .input-group-text { border-radius: 2px 0 0 2px; border-color: var(--oase-stroke); background: #fff; }
    .oase-viho .btn { border-radius: 2px; font-size: 12px; }
    .oase-viho .btn-outline-secondary { color: var(--oase-ink); border-color: var(--oase-stroke); }
    .oase-viho .btn-primary, .oase-viho .btn-warning, .oase-viho .btn-success { background: var(--oase-brand); border-color: var(--oase-brand); color: #fff; }
    .oase-viho .btn-primary:hover, .oase-viho .btn-warning:hover, .oase-viho .btn-success:hover { background: #0e544b; border-color: #0e544b; color: #fff; }

    .oase-viho .data-table { border-collapse: collapse; width: 100%; }
    .oase-viho .data-table thead th {
        background: #e9edf0; color: #394953; font-size: 10px; text-transform: uppercase; letter-spacing: .15px;
        font-weight: 700; border: 1px solid #dce2e6; padding: 8px; white-space: nowrap; position: sticky; top: 0; z-index: 1;
    }
    .oase-viho .data-table tbody td { border: 1px solid #dce2e6; padding: 7px 8px; font-size: 11px; vertical-align: middle; }
    /* Setiap finding memakai 3 <tr> (data + panel CAPA + panel BEATS, 2 panel
       disembunyikan via padding:0 saat collapsed) — baris "data" selalu ada
       di posisi 3i-2, jadi selang-seling per finding jatuh di posisi 6n+1. */
    .oase-viho .data-table tbody tr:nth-child(6n+1) { background: #f7f8f9; }
    .oase-viho .data-table tbody tr:hover { background: #eaf4f1; }
    .oase-viho .data-table tbody tr.table-danger { background: #fdeeee !important; }

    .oase-viho .status-pill { display: inline-flex; gap: 4px; align-items: center; border-radius: 2px; padding: 2px 6px; font-size: 10px; font-weight: 700; background: #f3f6fa; color: #6b7990; white-space: nowrap; }
    .oase-viho .status-pill.closed { background: #e3f5ee; color: #168166; }
    .oase-viho .status-pill.open { background: #fff0ef; color: #cf5353; }
    .oase-viho .status-pill.in_progress { background: #fff4df; color: #a67820; }

    .oase-viho .risk { display: inline-flex; align-items: center; gap: 5px; font-weight: 800; font-size: 11px; }
    .oase-viho .risk:before { content: ""; height: 7px; width: 7px; background: #a0adc0; }
    .oase-viho .risk.red:before { background: #dc5359; }
    .oase-viho .risk.yellow:before { background: #f3b84e; }
    .oase-viho .risk.green:before { background: #27a886; }
    .oase-viho .risk.blue:before { background: #5987de; }

    .beats-toggle-icon { transition: transform .2s ease; width: 14px; height: 14px; }
    .beats-toggle:not(.collapsed) .beats-toggle-icon { transform: rotate(180deg); }
    tr.beats-panel-row > td, tr.capa-panel-row > td { padding: 0 !important; border-top: none; }
    .beats-panel-body { background: #f8f9fa; border-top: 1px solid #e9ecef; border-bottom: 1px solid #e9ecef; }
    .capa-panel-body { background: #fff; border-top: 1px solid #e9ecef; border-bottom: 1px solid #e9ecef; }

    /* Gaya form Tambah Laporan Hazard/Inspeksi — mengikuti .beats-grid pada
       prototipe resmi OASe (public/theme-viho/index.html). */
    .beats-form-card { border: 1px solid #cbd6da; background: #fff; padding: 10px; border-radius: 4px; }
    .beats-form-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding-bottom: 8px; }
    .beats-form-grid { display: grid; grid-template-columns: repeat(4, minmax(150px, 1fr)); gap: 9px; }
    .beats-form-grid label { display: flex; flex-direction: column; gap: 4px; font-size: 11px; font-weight: 600; color: #344953; }
    .beats-form-grid input, .beats-form-grid select, .beats-form-grid textarea {
        width: 100%; min-width: 0; padding: 6px 8px; border: 1px solid #cbd6da; border-radius: 3px;
        font: inherit; font-weight: 400; font-size: 12px; color: #253650; background: #fff;
    }
    .beats-form-grid textarea { min-height: 42px; resize: vertical; }
    .beats-form-grid input[readonly] { background: #edf1f2; color: #475569; cursor: not-allowed; }
    .beats-form-grid .beats-wide { grid-column: span 3; }
    .beats-form-grid .beats-checkbox { flex-direction: row; align-items: center; gap: 6px; }
    .beats-form-grid .beats-checkbox input[type=checkbox] { width: auto; }
    .beats-form-foot { display: flex; align-items: center; justify-content: space-between; margin-top: 10px; padding-top: 8px; border-top: 1px solid #e9ecef; }
    @media (max-width: 900px) {
        .beats-form-grid { grid-template-columns: repeat(2, minmax(130px, 1fr)); }
        .beats-form-grid .beats-wide { grid-column: span 2; }
    }
</style>
@endsection

@section('content')
<div class="oase-viho">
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
        <form method="GET" class="row g-2 mb-3 align-items-center toolbar">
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
            <table class="table table-bordernone table-hover align-middle data-table">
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
                        <td><span class="risk {{ strtolower($finding->risk) }}">{{ $finding->risk }}</span></td>
                        <td>{{ $finding->criteria ?: '-' }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($finding->criteria_detail ?: '-', 40) }}</td>
                        <td>{{ $finding->analysis ?: '-' }}</td>
                        <td>{{ $finding->control ?: '-' }}</td>
                        <td>{{ $finding->owner ?: '-' }}</td>
                        <td>{{ optional($finding->due_date)->format('d M Y') ?: '-' }} @if($finding->isOverdue()) <i data-feather="alert-triangle" class="text-danger" style="width:14px;height:14px"></i> @endif</td>
                        <td><span class="status-pill {{ $finding->status }}">{{ $finding->statusEnum()->label() }}</span></td>
                        <td><code>{{ $finding->event->event_code ?? '-' }}</code></td>
                        <td>
                            <div class="d-flex flex-column gap-1">
                                <button type="button" class="btn btn-sm btn-outline-secondary beats-toggle collapsed d-inline-flex align-items-center gap-1" data-bs-toggle="collapse" data-bs-target="#beatsPanel{{ $finding->id }}" aria-expanded="false" aria-controls="beatsPanel{{ $finding->id }}">
                                    BEATS ({{ $finding->beatsReports->count() }})
                                    <i data-feather="chevron-down" class="beats-toggle-icon"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#capaPanel{{ $finding->id }}">
                                    Edit CAPA
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr class="capa-panel-row">
                        <td colspan="16">
                            <div class="collapse" id="capaPanel{{ $finding->id }}">
                                <div class="p-3 capa-panel-body">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="mb-0">Edit CAPA / {{ $finding->finding_code }}</h6>
                                        <button type="button" class="btn btn-sm btn-link text-decoration-none" data-bs-toggle="collapse" data-bs-target="#capaPanel{{ $finding->id }}">Collapse &uarr;</button>
                                    </div>
                                    <form method="POST" action="{{ route('oase.findings.update', $finding) }}" class="row g-2">
                                        @csrf
                                        @method('PUT')
                                        <div class="col-md-3">
                                            <label class="form-label small mb-1">PIC</label>
                                            <input type="text" name="owner" class="form-control form-control-sm" value="{{ $finding->owner }}">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small mb-1">Due Date</label>
                                            <input type="date" name="due_date" class="form-control form-control-sm" value="{{ optional($finding->due_date)->format('Y-m-d') }}">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small mb-1">Status</label>
                                            <select name="status" class="form-select form-select-sm">
                                                <option value="open" @selected($finding->status === 'open')>Open</option>
                                                <option value="in_progress" @selected($finding->status === 'in_progress')>In Progress</option>
                                                <option value="closed" @selected($finding->status === 'closed')>Closed</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label small mb-1">Evidence</label>
                                            <input type="text" name="evidence" class="form-control form-control-sm" value="{{ $finding->evidence }}" placeholder="Nama file / catatan bukti">
                                        </div>
                                        <div class="col-md-12">
                                            <label class="form-label small mb-1">Follow-up</label>
                                            <textarea name="followup" class="form-control form-control-sm" rows="2">{{ $finding->followup }}</textarea>
                                        </div>
                                        <div class="col-12 d-flex justify-content-between align-items-center mt-1">
                                            <span class="small text-muted">
                                                @if($finding->closed_date)
                                                Closed Date: {{ $finding->closed_date->format('d M Y') }} (otomatis)
                                                @endif
                                            </span>
                                            <button type="submit" class="btn btn-sm btn-primary">Save CAPA</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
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
                                                    <td><span class="status-pill {{ $beats->isLocked() ? 'closed' : 'in_progress' }}">{{ $beats->isLocked() ? 'Dilaporkan' : 'Draft' }}</span></td>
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
</div>

@section('scripts')
<script>
(() => {
    function expandPanel(panelId, row) {
        const panel = document.getElementById(panelId);
        if (!panel) return;
        panel.classList.add('show');
        const toggle = document.querySelector('[data-bs-target="#' + panelId + '"].beats-toggle');
        if (toggle) {
            toggle.classList.remove('collapsed');
            toggle.setAttribute('aria-expanded', 'true');
        }
        if (row) {
            row.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    @if(session('expand_finding'))
    expandPanel('beatsPanel{{ (int) session('expand_finding') }}', document.getElementById('row-finding-{{ (int) session('expand_finding') }}'));
    @endif

    @if(session('expand_capa'))
    expandPanel('capaPanel{{ (int) session('expand_capa') }}', document.getElementById('row-finding-{{ (int) session('expand_capa') }}'));
    @endif
})();
</script>

<script>
(() => {
    // Dropdown Lokasi/Detail Lokasi/Ketidaksesuaian/Sub Ketidaksesuaian/Quick
    // Action di form "Tambah Laporan Hazard/Inspeksi" diisi via AJAX dari
    // ClickHouse (OaseBeatsLookupController) — dimuat sekali per panel, saat
    // panel itu pertama kali dibuka (bukan semua form sekaligus saat load).
    const urls = {
        toolsPengamatan: @json(route('oase.beats-lookup.tools-pengamatan')),
        lokasi: @json(route('oase.beats-lookup.lokasi')),
        detailLokasi: @json(route('oase.beats-lookup.detail-lokasi')),
        ketidaksesuaian: @json(route('oase.beats-lookup.ketidaksesuaian')),
        subKetidaksesuaian: @json(route('oase.beats-lookup.sub-ketidaksesuaian')),
        quickAction: @json(route('oase.beats-lookup.quick-action')),
        pic: @json(route('oase.beats-lookup.pic')),
        areaPjaBc: @json(route('oase.beats-lookup.area-pja-bc')),
        areaPjaMitra: @json(route('oase.beats-lookup.area-pja-mitra')),
    };

    const cache = {};
    async function fetchJson(url) {
        if (cache[url]) return cache[url];
        const promise = fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then((res) => res.json())
            .catch(() => ({ options: [] }));
        cache[url] = promise;
        return promise;
    }

    function fillSelect(select, options, placeholder) {
        const current = select.value;
        select.innerHTML = '';
        const ph = document.createElement('option');
        ph.value = '';
        ph.textContent = placeholder;
        select.appendChild(ph);
        (options || []).forEach((opt) => {
            const o = document.createElement('option');
            o.value = opt.value;
            o.textContent = opt.label;
            if (opt.id !== null && opt.id !== undefined) o.dataset.id = opt.id;
            select.appendChild(o);
        });
        if ([...select.options].some((o) => o.value === current)) select.value = current;
    }

    function initToolsPengamatan(panel) {
        const select = panel.querySelector('.js-oase-tools-pengamatan');
        if (!select || select.dataset.loaded) return;
        select.dataset.loaded = '1';

        fetchJson(urls.toolsPengamatan).then((data) => fillSelect(select, data.options, '— Pilih —'));
    }

    function initLokasi(panel) {
        const lokasiSelect = panel.querySelector('.js-oase-lokasi');
        const detailSelect = panel.querySelector('.js-oase-detail-lokasi');
        if (!lokasiSelect || lokasiSelect.dataset.loaded) return;
        lokasiSelect.dataset.loaded = '1';

        fetchJson(urls.lokasi + '?site=' + encodeURIComponent(lokasiSelect.dataset.site || ''))
            .then((data) => fillSelect(lokasiSelect, data.options, '— Pilih —'));

        lokasiSelect.addEventListener('change', () => {
            const opt = lokasiSelect.selectedOptions[0];
            const id = opt ? opt.dataset.id : '';
            detailSelect.disabled = true;
            fillSelect(detailSelect, [], '— Pilih Lokasi dulu —');
            if (!id) return;
            fillSelect(detailSelect, [], 'Memuat…');
            fetchJson(urls.detailLokasi + '?lokasi_id=' + encodeURIComponent(id)).then((data) => {
                detailSelect.disabled = false;
                fillSelect(detailSelect, data.options, '— Pilih —');
            });
        });
    }

    function initKetidaksesuaian(panel) {
        const select = panel.querySelector('.js-oase-ketidaksesuaian');
        const subSelect = panel.querySelector('.js-oase-sub-ketidaksesuaian');
        if (!select || select.dataset.loaded) return;
        select.dataset.loaded = '1';

        fetchJson(urls.ketidaksesuaian).then((data) => fillSelect(select, data.options, '— Pilih —'));

        select.addEventListener('change', () => {
            const opt = select.selectedOptions[0];
            const id = opt ? opt.dataset.id : '';
            subSelect.disabled = true;
            fillSelect(subSelect, [], '— Pilih Ketidaksesuaian dulu —');
            if (!id) return;
            fillSelect(subSelect, [], 'Memuat…');
            fetchJson(urls.subKetidaksesuaian + '?ketidaksesuaian_id=' + encodeURIComponent(id)).then((data) => {
                subSelect.disabled = false;
                fillSelect(subSelect, data.options, '— Pilih —');
            });
        });
    }

    function initQuickAction(panel) {
        const select = panel.querySelector('.js-oase-quick-action');
        if (!select || select.dataset.loaded) return;
        select.dataset.loaded = '1';

        fetchJson(urls.quickAction).then((data) => fillSelect(select, data.options, '— Pilih —'));
    }

    function initAreaPjaBc(panel) {
        const select = panel.querySelector('.js-oase-area-pja-bc');
        if (!select || select.dataset.loaded) return;
        select.dataset.loaded = '1';

        fetchJson(urls.areaPjaBc + '?site=' + encodeURIComponent(select.dataset.site || ''))
            .then((data) => fillSelect(select, data.options, '— Pilih —'));
    }

    function initAreaPjaMitra(panel) {
        const select = panel.querySelector('.js-oase-area-pja-mitra');
        if (!select || select.dataset.loaded) return;
        select.dataset.loaded = '1';

        fetchJson(urls.areaPjaMitra + '?site=' + encodeURIComponent(select.dataset.site || ''))
            .then((data) => fillSelect(select, data.options, '— Pilih —'));
    }

    function initPicSearch(panel) {
        const input = panel.querySelector('.js-oase-pic-search');
        const hidden = panel.querySelector('.js-oase-pic-value');
        const results = panel.querySelector('.js-oase-pic-results');
        if (!input || input.dataset.loaded) return;
        input.dataset.loaded = '1';

        let timer = null;

        function hideResults() {
            results.style.display = 'none';
            results.innerHTML = '';
        }

        function search(query) {
            fetch(urls.pic + '?q=' + encodeURIComponent(query), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then((res) => res.json())
                .catch(() => ({ options: [] }))
                .then((data) => {
                    const options = data.options || [];
                    results.innerHTML = '';
                    if (!options.length) {
                        hideResults();
                        return;
                    }
                    options.forEach((opt) => {
                        const item = document.createElement('li');
                        item.className = 'list-group-item list-group-item-action py-1 px-2 small';
                        item.style.cursor = 'pointer';
                        item.textContent = opt.label;
                        item.addEventListener('mousedown', (e) => {
                            e.preventDefault();
                            input.value = opt.value;
                            hidden.value = opt.value;
                            hideResults();
                        });
                        results.appendChild(item);
                    });
                    results.style.display = 'block';
                });
        }

        input.addEventListener('input', () => {
            hidden.value = input.value;
            clearTimeout(timer);
            const query = input.value.trim();
            if (query.length < 2) {
                hideResults();
                return;
            }
            timer = setTimeout(() => search(query), 300);
        });

        input.addEventListener('blur', () => setTimeout(hideResults, 150));
    }

    document.querySelectorAll('[id^="addHazard"], [id^="addInspeksi"]').forEach((panel) => {
        panel.addEventListener('shown.bs.collapse', () => {
            initToolsPengamatan(panel);
            initLokasi(panel);
            initKetidaksesuaian(panel);
            initQuickAction(panel);
            initPicSearch(panel);
            initAreaPjaBc(panel);
            initAreaPjaMitra(panel);
        });
    });
})();
</script>
@endsection
@endsection
