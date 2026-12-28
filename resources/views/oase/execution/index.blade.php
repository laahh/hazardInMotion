@extends('layouts.masterOase')

@section('title', 'Execution Tracker')

@section('css')
<style>
    .oase-execution-table td { vertical-align: middle; }
    /* Modal Rencana: isian Reference/Critical Control sering panjang, jadi dibuat lebar. */
    @media (min-width: 1200px) {
        .rencana-dialog { max-width: min(1500px, 94vw); }
    }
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

@if(session('error'))
<div class="alert alert-danger" role="alert">{{ session('error') }}</div>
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
                            <div class="d-flex align-items-stretch gap-2">
                                {{-- Buka modal Rencana dulu (Reference & Critical Control), baru lanjut ke checklist. --}}
                                <button type="button" class="btn btn-sm btn-primary flex-grow-1 text-center js-buka-rencana" data-rencana-id="{{ $event->id }}">
                                    {{ $isDone ? 'Edit Actual + Findings' : 'Input Actual + Findings' }}
                                </button>
                                @if($isDone)
                                <a href="{{ route('oase.execution.laporan-pdf', $event) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center" title="Unduh laporan PDF">PDF</a>
                                <a href="{{ route('oase.execution.report', $event) }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center" title="Unduh formulir Excel">
                                    <i data-feather="download"></i>
                                </a>
                                @endif
                            </div>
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

{{-- Modal Rencana: tampilkan plan event, assessor lengkapi Reference / Standard & Critical Control (wajib), lalu lanjut ke checklist. --}}
@php
    $errRencana = $errors->getBag('rencana');
    $oldRencana = $errRencana->any()
        ? collect($rencanaKolom)->map(fn ($v, $nama) => array_values((array) old($nama, [])))->all()
        : null;
@endphp
<div class="modal fade" id="rencanaModal" tabindex="-1" aria-labelledby="rencanaModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable rencana-dialog">
        <form method="POST" class="modal-content" id="rencanaForm" novalidate>
            @csrf
            @method('PUT')
            <div class="modal-header">
                <div>
                    <h5 class="modal-title mb-0" id="rencanaModalTitle">Rencana Assessment</h5>
                    <span class="small text-muted" id="rencanaKode"></span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                @if(session('rencana_info'))
                <div class="alert alert-warning py-2 small">{{ session('rencana_info') }}</div>
                @endif
                @if($errRencana->any())
                <div class="alert alert-danger py-2 small mb-3">
                    @foreach($errRencana->all() as $msg)<div>{{ $msg }}</div>@endforeach
                </div>
                @endif

                <h6 class="text-uppercase small text-muted mb-2">Plan yang akan dikerjakan</h6>
                <dl class="row small mb-4 rencana-plan">
                    <dt class="col-sm-3">Theme</dt><dd class="col-sm-9" data-plan="theme"></dd>
                    <dt class="col-sm-3">Perusahaan</dt><dd class="col-sm-9" data-plan="company"></dd>
                    <dt class="col-sm-3">Site</dt><dd class="col-sm-9" data-plan="site"></dd>
                    <dt class="col-sm-3">Jadwal</dt><dd class="col-sm-9" data-plan="jadwal"></dd>
                    <dt class="col-sm-3">Asesor</dt><dd class="col-sm-9" data-plan="assessor"></dd>
                    <dt class="col-sm-3">Catatan</dt><dd class="col-sm-9" data-plan="notes"></dd>
                </dl>

                <h6 class="text-uppercase small text-muted mb-1">Reference, Major Event &amp; Critical Control</h6>
                <p class="small text-muted mb-3">Semua wajib diisi minimal 1 baris. Critical Control (Preventive &amp; Mitigative) akan diverifikasi satu per satu di checklist.</p>
                <div class="row g-4">
                    @foreach($rencanaKolom as $nama => [$judul, $keterangan, $placeholder])
                    <div class="col-md-6">
                        <label class="form-label small fw-bold d-block mb-0">{{ $judul }} <span class="text-danger">*</span></label>
                        <div class="small text-muted mb-2">{{ $keterangan }}</div>
                        <div class="d-flex flex-column gap-2" data-daftar="{{ $nama }}" data-placeholder="{{ $placeholder }}"></div>
                        <button type="button" class="btn btn-sm btn-outline-secondary mt-2" data-tambah="{{ $nama }}">+ Tambah</button>
                        <div class="invalid-feedback d-none" data-galat="{{ $nama }}">{{ $judul }} wajib diisi minimal 1.</div>
                    </div>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Lanjut ke Checklist &rarr;</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
(() => {
    const rencana = @json($rencana);
    const bukaOtomatis = @json($rencanaBuka);
    const oldInput = @json($oldRencana);

    const modalEl = document.getElementById('rencanaModal');
    const form = document.getElementById('rencanaForm');
    const namaDaftar = [...form.querySelectorAll('[data-daftar]')].map((el) => el.dataset.daftar);
    const modal = () => bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);

    function tambahBaris(nama, nilai = '') {
        const wrap = form.querySelector(`[data-daftar="${nama}"]`);
        const baris = document.createElement('div');
        baris.className = 'input-group';
        const input = document.createElement('input');
        input.type = 'text';
        input.name = nama + '[]';
        input.maxLength = 255;
        input.className = 'form-control form-control-sm';
        input.placeholder = wrap.dataset.placeholder;
        input.value = nilai;
        input.addEventListener('input', () => tandaiGalat(nama, false));
        const hapus = document.createElement('button');
        hapus.type = 'button';
        hapus.className = 'btn btn-sm btn-outline-secondary';
        hapus.title = 'Hapus baris';
        hapus.innerHTML = '&times;';
        hapus.addEventListener('click', () => {
            baris.remove();
            if (!wrap.children.length) tambahBaris(nama);
        });
        baris.append(input, hapus);
        wrap.appendChild(baris);
        return input;
    }

    function isiDaftar(nama, nilai) {
        form.querySelector(`[data-daftar="${nama}"]`).innerHTML = '';
        (nilai && nilai.length ? nilai : ['']).forEach((v) => tambahBaris(nama, v));
    }

    function tandaiGalat(nama, ada) {
        form.querySelector(`[data-galat="${nama}"]`).classList.toggle('d-none', !ada);
        form.querySelectorAll(`[data-daftar="${nama}"] input`).forEach((i) => i.classList.toggle('is-invalid', ada));
    }

    function bukaRencana(id, pakaiOld = false) {
        const ev = rencana[id];
        if (!ev) return;
        form.action = ev.action;
        document.getElementById('rencanaKode').textContent = [ev.code, ev.type].filter(Boolean).join(' · ');
        const plan = {
            theme: ev.theme,
            company: ev.company,
            site: ev.site,
            jadwal: [ev.planned, ev.week ? 'W' + ev.week : ''].filter(Boolean).join(' · '),
            assessor: ev.assessor,
            notes: ev.notes,
        };
        Object.entries(plan).forEach(([k, v]) => {
            form.querySelector(`[data-plan="${k}"]`).textContent = v || '—';
        });
        const src = pakaiOld && oldInput ? oldInput : ev.daftar;
        namaDaftar.forEach((nama) => {
            isiDaftar(nama, src[nama]);
            tandaiGalat(nama, false);
        });
        modal().show();
    }

    form.querySelectorAll('[data-tambah]').forEach((btn) => {
        btn.addEventListener('click', () => tambahBaris(btn.dataset.tambah).focus());
    });

    form.addEventListener('submit', (e) => {
        let valid = true;
        namaDaftar.forEach((nama) => {
            const terisi = [...form.querySelectorAll(`[data-daftar="${nama}"] input`)].some((i) => i.value.trim() !== '');
            tandaiGalat(nama, !terisi);
            if (!terisi) valid = false;
        });
        if (!valid) {
            e.preventDefault();
            const pertama = form.querySelector('.is-invalid');
            if (pertama) pertama.focus();
        }
    });

    document.querySelectorAll('.js-buka-rencana').forEach((btn) => {
        btn.addEventListener('click', () => bukaRencana(btn.dataset.rencanaId));
    });

    if (bukaOtomatis) bukaRencana(bukaOtomatis, true);
})();
</script>
@endsection
