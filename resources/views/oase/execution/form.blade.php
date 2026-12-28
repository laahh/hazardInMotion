@extends('layouts.masterOase')

@section('title', 'Execution - ' . $event->event_code)

@section('css')
<style>
    .oase-checklist-toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 1.25rem;
        align-items: flex-end;
        justify-content: space-between;
        padding-bottom: 1rem;
        margin-bottom: 1rem;
        border-bottom: 1px solid var(--oase-stroke, #e5e7eb);
    }
    .oase-checklist-toolbar__select { min-width: 240px; flex: 0 0 auto; }
    .oase-checklist-toolbar__meta { display: flex; flex-wrap: wrap; gap: 1.5rem; }
    .oase-meta-item__label { display: block; font-size: 12.5px; color: #6c757d; margin-bottom: 2px; }
    .oase-meta-item__value { display: block; font-weight: 600; font-size: 13.5px; }
    .oase-meta-item--stat .oase-meta-item__value { font-size: 20px; font-weight: 700; line-height: 1; }

    {{--
        Palet teal/emerald + chip pastel bulat mengikuti mockup desain yang
        diberikan user — menggantikan pendekatan .risk dot+teks/.status-pill
        sebelumnya. Di-scope ke halaman ini saja (style block per halaman),
        tidak mengubah tema global modul OASe.
    --}}
    .oase-mini-stat {
        display: flex; flex-direction: column; gap: 2px; padding: .5rem .9rem;
        border-radius: 10px; min-width: 64px;
    }
    .oase-mini-stat span { font-size: 12.5px; font-weight: 700; }
    .oase-mini-stat b { font-size: 19px; font-weight: 800; }
    .oase-mini-stat--red { background: #fde2e2; } .oase-mini-stat--red span, .oase-mini-stat--red b { color: #dc2626; }
    .oase-mini-stat--yellow { background: #fef3c7; } .oase-mini-stat--yellow span, .oase-mini-stat--yellow b { color: #b45309; }
    .oase-mini-stat--blue { background: #dbeafe; } .oase-mini-stat--blue span, .oase-mini-stat--blue b { color: #2563eb; }
    .oase-mini-stat--green { background: #dcfce7; } .oase-mini-stat--green span, .oase-mini-stat--green b { color: #16a34a; }

    .oase-chip {
        display: inline-flex; align-items: center; justify-content: center;
        padding: .3rem .85rem; border-radius: 8px; font-size: 12.5px; font-weight: 700; line-height: 1.2;
    }
    .oase-chip--red { background: #fde2e2; color: #dc2626; }
    .oase-chip--yellow { background: #fef3c7; color: #b45309; }
    .oase-chip--blue { background: #dbeafe; color: #2563eb; }
    .oase-chip--green { background: #dcfce7; color: #16a34a; }
    .oase-chip--muted { background: #f1f3f5; color: #6b7280; }

    .oase-progress { width: 90px; height: 5px; background: #e5e7eb; border-radius: 999px; margin-top: 5px; overflow: hidden; }
    .oase-progress__bar { display: block; height: 100%; width: 0; background: #0f9d78; border-radius: 999px; transition: width .3s ease; }

    {{--
        Selector di-prefix .shell supaya menang spesifisitas atas aturan
        tabel global (.shell .table thead th / .shell .table td di
        layouts/masterOase.blade.php), bukan cuma mengandalkan urutan sumber.
    --}}
    .shell .oase-checklist-table, .shell .oase-finding-table { border: none; }
    .shell .oase-checklist-table thead th, .shell .oase-finding-table thead th {
        background: #eaf5f0; font-size: 13px; text-transform: none; letter-spacing: normal;
        font-weight: 700; color: #1f2937; border: none; padding: .85rem 1rem;
    }
    .shell .oase-finding-table td {
        vertical-align: top; font-size: 13.5px; border: none;
        border-bottom: 1px solid #eef0f2; padding: .75rem .85rem;
    }
    {{--
        Follow-up & Due Date tidak wajib diisi (keputusan user) — disembunyikan
        saja lewat CSS, field-nya tetap ada di DOM supaya data yang sudah
        pernah terisi tidak hilang/batal terkirim saat form disubmit ulang.
    --}}
    .oase-finding-table .oase-col-optional { display: none; }

    .oase-finding-table .form-select-sm, .oase-finding-table .form-control-sm, .oase-finding-table textarea { border-radius: 8px; }
    .oase-finding-table input[type="checkbox"]:checked { background-color: #0f9d78; border-color: #0f9d78; }

    {{--
        Select Risk dibungkus Select2 (lihat window.oaseSelect2 di
        layouts/masterOase.blade.php) — <select> aslinya disembunyikan, jadi
        warna harus ditarget ke .select2-selection--single yang dibikinkan
        Select2, bukan ke <select> itu sendiri. .shell dipakai supaya
        spesifisitasnya pasti menang dari aturan select2 global.
    --}}
    .shell .oase-finding-table .select2-selection--single { font-weight: 700; }
    .shell .oase-finding-table .select2-selection--single.risk-red { background-color: #fde2e2; border-color: #f8c9c9; }
    .shell .oase-finding-table .select2-selection--single.risk-red .select2-selection__rendered { color: #dc2626; }
    .shell .oase-finding-table .select2-selection--single.risk-yellow { background-color: #fef3c7; border-color: #fde79b; }
    .shell .oase-finding-table .select2-selection--single.risk-yellow .select2-selection__rendered { color: #b45309; }
    .shell .oase-finding-table .select2-selection--single.risk-blue { background-color: #dbeafe; border-color: #bfdbfe; }
    .shell .oase-finding-table .select2-selection--single.risk-blue .select2-selection__rendered { color: #2563eb; }
    .shell .oase-finding-table .select2-selection--single.risk-green { background-color: #dcfce7; border-color: #bbf7d0; }
    .shell .oase-finding-table .select2-selection--single.risk-green .select2-selection__rendered { color: #16a34a; }

    {{-- Kesimpulan: banner, baris select+justifikasi, tabel Assesse, legend. --}}
    .oase-conclusion-banner {
        border-radius: 10px; padding: .7rem 1rem; font-weight: 700; font-size: 13.5px; margin-bottom: .6rem;
    }
    .oase-conclusion-banner--danger { background: #fde2e2; color: #b91c1c; }
    .oase-conclusion-banner--info { background: #d9f2e9; color: #0f6b52; }

    .oase-conclusion-row { padding: .85rem 0; border-bottom: 1px solid #eef0f2; }
    .oase-conclusion-row:last-of-type { border-bottom: none; }

    .shell .oase-conclusion-select-wrap .select2-selection--single.risk-red { background-color: #fde2e2; border-color: #f8c9c9; }
    .shell .oase-conclusion-select-wrap .select2-selection--single.risk-red .select2-selection__rendered { color: #dc2626; }
    .shell .oase-conclusion-select-wrap .select2-selection--single.risk-blue { background-color: #dbeafe; border-color: #bfdbfe; }
    .shell .oase-conclusion-select-wrap .select2-selection--single.risk-blue .select2-selection__rendered { color: #2563eb; }
    .shell .oase-conclusion-select-wrap .select2-selection--single.risk-green { background-color: #dcfce7; border-color: #bbf7d0; }
    .shell .oase-conclusion-select-wrap .select2-selection--single.risk-green .select2-selection__rendered { color: #16a34a; }

    .shell .oase-conclusion-table thead th { background: #eaf5f0; font-size: 13px; font-weight: 700; color: #1f2937; border: none; padding: .7rem 1rem; }
    .shell .oase-conclusion-table td { border: none; border-bottom: 1px solid #eef0f2; padding: .6rem 1rem; }
    .oase-conclusion-table .form-control-sm { border-radius: 8px; }

    .shell .oase-checklist-table tbody td {
        font-size: 14px; border: none; border-bottom: 1px solid #eef0f2; padding: .8rem 1rem;
    }
    .shell .oase-checklist-table tbody tr.table-light td {
        background: #e3f2ec; font-size: 14px; font-weight: 700; color: #0f172a;
        border-bottom-color: #cfe7dd; cursor: pointer; user-select: none;
    }
    .oase-category-chevron { display: inline-block; width: 1em; margin-right: .5rem; transition: transform .2s ease; }
    .oase-category-chevron.is-collapsed { transform: rotate(-90deg); }

    .oase-checklist-table .form-select-sm, .oase-checklist-table .form-control-sm { border-radius: 8px; }
    .js-row-hasil2:checked { background-color: #0f9d78; border-color: #0f9d78; }

    .oase-checklist-empty { display: none; text-align: center; padding: 2.5rem 1rem; color: #9ca3af; }
    .oase-checklist-empty svg { width: 30px; height: 30px; opacity: .5; }

    .oase-stepper-nav { display: flex; align-items: center; margin-bottom: 1.5rem; }
    .step-nav-btn {
        display: flex; align-items: center; gap: .65rem;
        background: none; border: none; padding: .35rem .5rem .35rem .25rem; cursor: pointer;
        border-radius: 10px;
    }
    .step-nav-btn:hover { background: rgba(0, 0, 0, .035); }
    .step-nav-btn__circle {
        display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        width: 32px; height: 32px; border-radius: 50%;
        border: 2px solid #d7dbe0; background: #fff; color: #9aa0a6;
        font-weight: 700; font-size: 13.5px; transition: all .15s ease;
    }
    .step-nav-btn__text { display: flex; flex-direction: column; line-height: 1.15; text-align: left; border-bottom: 2px solid transparent; padding-bottom: 6px; }
    .step-nav-btn__title { font-size: 15px; font-weight: 700; color: #9aa0a6; }

    .step-nav-btn.is-active .step-nav-btn__circle { border-color: #0f9d78; background: #0f9d78; color: #fff; }
    .step-nav-btn.is-active .step-nav-btn__title { color: #1f2937; }
    .step-nav-btn.is-active .step-nav-btn__text { border-bottom-color: #0f9d78; }

    .step-nav-btn.is-done .step-nav-btn__circle { border-color: #22c55e; background: #22c55e; color: #fff; }
    .step-nav-btn.is-done .step-nav-btn__title { color: #1f2937; }

    .step-nav-connector { flex: 0 0 48px; height: 2px; background: #d7dbe0; margin: 0 .5rem; transition: background .2s ease; }
    .step-nav-connector.is-done { background: #22c55e; }

    .oase-stepper-nav { padding-bottom: 1.25rem; border-bottom: 1px solid #e5e7eb; }

    .page-header { background: transparent; border: none; box-shadow: none; }
    .page-header h3 { font-size: 30px; font-weight: 800; }
    .page-header .breadcrumb { background: transparent; padding: 0; margin-bottom: 6px; }
    .page-header .breadcrumb-item a { color: #0f9d78; font-weight: 600; }
    .page-header .breadcrumb-item.active { color: var(--oase-ink, #151b1f); font-weight: 600; }

    .oase-pill-btn { border-radius: 999px !important; padding: .55rem 1.25rem; font-weight: 700; }
    .oase-pill-btn--accent { background: #0f9d78; border-color: #0f9d78; color: #fff; }
    .oase-pill-btn--accent:hover { background: #0c8567; border-color: #0c8567; color: #fff; }

    .step-pane .card.panel-card { border-radius: 14px; border-color: #e8ecef; box-shadow: 0 1px 3px rgba(15, 23, 42, .06); }
    .step-pane .card-header h5 { font-size: 20px; font-weight: 800; }
    .step-pane .card-header .text-muted.small { font-size: 12.5px; }
    .oase-checklist-toolbar__select .form-select { border-radius: 10px; padding: .5rem .8rem; }
    {{--
        Select2 membungkus <select> asli jadi widget sendiri (.select2-container),
        jadi override .form-select di atas TIDAK kena ke tampilannya — harus
        menarget class select2 langsung, dengan rantai selector yang sama
        persis dengan aturan global di layouts/masterOase.blade.php supaya
        menang spesifisitas.
    --}}
    .oase-checklist-toolbar__select .select2-container .select2-selection--single {
        height: 40px; border-radius: 10px; border-color: #e2e5e9;
    }
    .oase-checklist-toolbar__select .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 38px; font-size: 14px; font-weight: 600; padding-left: 14px;
    }
    .oase-checklist-toolbar__select .select2-container--default .select2-selection--single .select2-selection__arrow { height: 38px; }
    .oase-checklist-toolbar__select .select2-selection__clear { display: none; }
</style>
@endsection

@section('content')
<div class="page-header">
    <div class="row align-items-center">
        <div class="col-sm-8">
            <ol class="breadcrumb mb-1">
                <li class="breadcrumb-item"><a href="{{ route('oase.dashboard') }}">OASe &middot; Mini CA</a></li>
                <li class="breadcrumb-item"><a href="{{ route('oase.execution.index') }}">Execution Tracker</a></li>
                <li class="breadcrumb-item active">{{ $event->event_code }}</li>
            </ol>
            <h3>{{ $event->event_code }}</h3>
            <p class="text-muted mb-0">{{ $event->theme }} &middot; {{ $event->site }} &middot; {{ $event->company }}</p>
        </div>
        <div class="col-sm-4 d-flex flex-wrap gap-2 justify-content-sm-end mt-3 mt-sm-0">
            <a href="{{ route('oase.execution.index') }}" class="btn btn-outline-secondary oase-pill-btn">&larr; Execution Tracker</a>
            @if($event->actual_date !== null)
            <a href="{{ route('oase.execution.laporan-pdf', $event) }}" target="_blank" rel="noopener" class="btn oase-pill-btn oase-pill-btn--accent">
                <i data-feather="file-text"></i> Unduh PDF
            </a>
            <a href="{{ route('oase.execution.report', $event) }}" class="btn oase-pill-btn oase-pill-btn--accent">
                <i data-feather="download"></i> Unduh Excel
            </a>
            @endif
        </div>
    </div>
</div>

{{--
    Stepper 4 langkah (pilihan user): 1) Checklist, 2) Finding,
    3) Perbaikan Berkelanjutan, 4) Aktualisasi (langkah terakhir, berisi
    Verifikasi Critical Control, Aktualisasi, Ringkasan & Kesimpulan
    Assessment). Tetap SATU <form> & satu kali submit (tidak dipecah jadi
    multi-request) — stepper cuma mengatur pane mana yang terlihat; required
    field di pane yang sedang disembunyikan (display:none) otomatis
    dibebaskan dari constraint validation browser, jadi tidak memblokir
    submit di step lain.
--}}
<div class="oase-stepper-nav">
    <button type="button" class="step-nav-btn" data-step="1">
        <span class="step-nav-btn__circle">1</span>
        <span class="step-nav-btn__text">
            <span class="step-nav-btn__title">Checklist</span>
        </span>
    </button>
    <span class="step-nav-connector" data-connector="1"></span>
    <button type="button" class="step-nav-btn" data-step="2">
        <span class="step-nav-btn__circle">2</span>
        <span class="step-nav-btn__text">
            <span class="step-nav-btn__title">Finding</span>
        </span>
    </button>
    <span class="step-nav-connector" data-connector="2"></span>
    <button type="button" class="step-nav-btn" data-step="3">
        <span class="step-nav-btn__circle">3</span>
        <span class="step-nav-btn__text">
            <span class="step-nav-btn__title">Perbaikan Berkelanjutan</span>
        </span>
    </button>
    <span class="step-nav-connector" data-connector="3"></span>
    <button type="button" class="step-nav-btn" data-step="4">
        <span class="step-nav-btn__circle">4</span>
        <span class="step-nav-btn__text">
            <span class="step-nav-btn__title">Aktualisasi</span>
        </span>
    </button>
</div>

<form method="POST" action="{{ route('oase.execution.update', $event) }}">
    @csrf
    @method('PUT')

    <div class="step-pane" data-step-pane="1">
        <div class="card panel-card mb-3">
            <div class="card-header pb-0">
                <h5>Checklist Assessment</h5>
                <span class="text-muted small">Asesmen operasional dan observasi spesifik.</span>
            </div>
            <div class="card-body">
                <div class="oase-checklist-toolbar">
                    <div class="oase-checklist-toolbar__select">
                        <label class="form-label small mb-1">Master Checklist</label>
                        @php
                            // Event yang belum pernah pilih checklist default ke checklist
                            // aktif pertama, supaya pertanyaan langsung tampil.
                            $defaultChecklistId = $event->master_checklist_id ?? optional($checklists->first())['id'] ?? null;
                        @endphp
                        <select id="checklist-select" name="checklist_id" class="form-select">
                            <option value="">— Tidak pakai checklist —</option>
                            @foreach($checklists as $c)
                            <option value="{{ $c['id'] }}" @selected((int) old('checklist_id', $defaultChecklistId) === $c['id'])>{{ $c['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="oase-checklist-toolbar__meta">
                        <div class="oase-meta-item">
                            <span class="oase-meta-item__label">Asesor</span>
                            <span class="oase-meta-item__value">{{ $event->assessor_name }}</span>
                        </div>
                        <div class="oase-meta-item">
                            <span class="oase-meta-item__label">Tanggal</span>
                            <span class="oase-meta-item__value">{{ optional($event->actual_date)->format('d/m/Y') ?: '—' }}</span>
                        </div>
                        <div class="oase-meta-item">
                            <span class="oase-meta-item__label">Lokasi</span>
                            <span class="oase-meta-item__value">{{ $event->site }} &middot; {{ $event->company }}</span>
                        </div>
                        <div class="oase-meta-item oase-meta-item--stat">
                            <span class="oase-meta-item__label">Hasil</span>
                            <span class="oase-meta-item__value" id="checklist-hasil-pct">&mdash;</span>
                            <div class="oase-progress"><span class="oase-progress__bar" id="checklist-hasil-bar"></span></div>
                        </div>
                        <div class="d-flex gap-2 flex-wrap">
                            <div class="oase-mini-stat oase-mini-stat--red"><span>Red</span> <b id="count-red">0</b></div>
                            <div class="oase-mini-stat oase-mini-stat--yellow"><span>Yellow</span> <b id="count-yellow">0</b></div>
                            <div class="oase-mini-stat oase-mini-stat--blue"><span>Blue</span> <b id="count-blue">0</b></div>
                            <div class="oase-mini-stat oase-mini-stat--green"><span>Green</span> <b id="count-green">0</b></div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive" id="checklist-table-wrap">
                    <table class="table align-middle mb-0 oase-checklist-table">
                        <thead>
                            <tr>
                                <th style="width:48px">No.</th>
                                <th>Pertanyaan</th>
                                <th style="width:100px">Level</th>
                                <th style="width:90px">Relevan</th>
                                <th style="width:80px">Hasil</th>
                                <th style="width:150px">Tindak Lanjut</th>
                                <th style="width:120px" class="text-center">Keterangan / Gap</th>
                            </tr>
                        </thead>
                        <tbody id="checklist-answer-body"></tbody>
                    </table>
                </div>
                <div class="oase-checklist-empty" id="checklist-empty-hint">
                    <i data-feather="clipboard"></i>
                    <p class="mb-0 mt-2 small" id="checklist-empty-hint-text">Pilih Master Checklist untuk menampilkan daftar pertanyaan.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="step-pane" data-step-pane="2" style="display:none">
        <div class="card panel-card mb-3">
            <div class="card-header pb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5>Finding</h5>
                    <span class="text-muted small">Daftarkan semua temuan hasil assessment ini — disimpan bersamaan dengan aktualisasi</span>
                </div>
                <button type="button" class="btn btn-sm oase-pill-btn oase-pill-btn--accent" onclick="addFindingRow()">
                    <i data-feather="plus"></i> Tambah Finding
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle mb-0 oase-finding-table">
                        <thead>
                            <tr>
                                <th style="width:40px">No.</th>
                                <th style="min-width:220px">Deskripsi Temuan</th>
                                <th style="min-width:140px">PEEPO</th>
                                <th style="min-width:110px">Risk</th>
                                <th style="min-width:160px">Kriteria</th>
                                <th style="min-width:180px">Detail Kriteria</th>
                                <th style="min-width:170px">Analisa Sistemik</th>
                                <th style="min-width:150px">Pengendalian</th>
                                <th style="min-width:140px" class="oase-col-optional">Follow-up</th>
                                <th style="min-width:170px">PIC</th>
                                <th style="min-width:140px" class="oase-col-optional">Due Date</th>
                                <th style="width:90px">Critical</th>
                                <th style="width:50px"></th>
                            </tr>
                        </thead>
                        <tbody id="findings-wrap"></tbody>
                    </table>
                </div>
                <p class="text-muted small mb-0 mt-2" id="no-finding-hint">Tidak ada temuan? Biarkan daftar finding kosong — seluruh data tetap disimpan sekaligus.</p>
            </div>
        </div>
    </div>

    <div class="step-pane" data-step-pane="3" style="display:none">
        <div class="card panel-card mb-3">
            <div class="card-header pb-0 d-flex justify-content-between align-items-start flex-wrap gap-2">
                <div>
                    <h5>Perbaikan Berkelanjutan</h5>
                    <span class="text-muted small">Issue perbaikan jangka panjang beserta PIC dan due date</span>
                </div>
                <button type="button" class="btn btn-sm oase-pill-btn oase-pill-btn--accent" onclick="addImprovementRow()">
                    <i data-feather="plus"></i> Tambah Perbaikan
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle mb-0 oase-conclusion-table">
                        <thead>
                            <tr>
                                <th style="width:48px">No.</th>
                                <th style="min-width:200px">Issue</th>
                                <th>Perbaikan</th>
                                <th style="width:170px">Due Date</th>
                                <th style="width:200px">PIC</th>
                                <th style="width:60px"></th>
                            </tr>
                        </thead>
                        <tbody id="improvements-wrap"></tbody>
                    </table>
                </div>
                <p class="text-muted small mb-0 mt-2" id="no-improvement-hint">Belum ada perbaikan berkelanjutan? Biarkan daftar kosong jika memang tidak ada.</p>
            </div>
        </div>
    </div>

    <div class="step-pane" data-step-pane="4" style="display:none">
        @if(!empty($event->critical_controls))
        <div class="card panel-card mb-3">
            <div class="card-header pb-0">
                <h5>Verifikasi Critical Control</h5>
                <span class="text-muted small">Reference: {{ collect($event->references)->filter()->implode(' · ') ?: '—' }}</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle mb-0">
                        <thead>
                            <tr><th style="width:48px">No.</th><th>Critical Control</th><th style="width:200px">Hasil</th></tr>
                        </thead>
                        <tbody>
                            @foreach($event->critical_controls as $i => $control)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>{{ $control }}</td>
                                <td>
                                    @php $currentResult = old("control_results.$i", $event->controlResultFor($control)); @endphp
                                    <select name="control_results[{{ $i }}]" class="form-select form-select-sm">
                                        @foreach(['Pending', 'Comply', 'Non-Comply', 'N/A'] as $option)
                                        <option value="{{ $option }}" @selected($currentResult === $option)>{{ $option }}</option>
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

        <div class="card panel-card mb-3">
            <div class="card-header pb-0">
                <h5>Aktualisasi</h5>
                <span class="text-muted small">Tanggal pelaksanaan sebenarnya, status stop operation, dan catatan eksekusi</span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small">Actual Date</label>
                        <input type="date" name="actual_date" class="form-control" value="{{ old('actual_date', optional($event->actual_date)->format('Y-m-d')) }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small">Stop Operation</label>
                        <select name="stop_operation" id="stop_operation" class="form-select">
                            <option value="">Tidak ada</option>
                            <option value="Ya" @selected(old('stop_operation', $event->stop_operation) === 'Ya')>Ya</option>
                            <option value="Ya (Parsial)" @selected(old('stop_operation', $event->stop_operation) === 'Ya (Parsial)')>Ya (Parsial)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small">Catatan Eksekusi</label>
                        <input type="text" name="notes" class="form-control" value="{{ old('notes', $event->notes) }}" placeholder="Opsional — catatan hasil pelaksanaan">
                    </div>
                </div>
            </div>
        </div>

        <div class="card panel-card mb-3">
            <div class="card-header pb-0">
                <h5>Ringkasan</h5>
                <span class="text-muted small">Rekap Checklist &amp; Finding yang sudah diisi — cek lagi sebelum Simpan</span>
            </div>
            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small d-block mb-1">Master Checklist</label>
                        <span class="fw-semibold" id="summary-checklist-name">&mdash;</span>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small d-block mb-1">Hasil Checklist</label>
                        <span class="fw-semibold" id="summary-checklist-hasil">&mdash;</span>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small d-block mb-1">Sebaran Level</label>
                        <div class="d-flex gap-2 flex-wrap">
                            <span class="badge" style="background:#ef4444" id="summary-count-red">Red: 0</span>
                            <span class="badge" style="background:#f59e0b" id="summary-count-yellow">Yellow: 0</span>
                            <span class="badge" style="background:#3b82f6" id="summary-count-blue">Blue: 0</span>
                            <span class="badge" style="background:#22c55e" id="summary-count-green">Green: 0</span>
                        </div>
                    </div>
                </div>
                <label class="form-label small d-block mb-1">Daftar Finding (<span id="summary-findings-count">0</span>)</label>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle mb-0">
                        <thead>
                            <tr><th style="width:48px">No.</th><th>Deskripsi Temuan</th><th style="width:140px">PEEPO</th><th style="width:140px">Risk</th></tr>
                        </thead>
                        <tbody id="summary-findings-body"></tbody>
                    </table>
                </div>
            </div>
        </div>

        {{--
            "2. Kesimpulan", "3. Catatan Tambahan" & "4. ASSESSE" dari template
            Excel Formulir Operasional Assessment & Spesifik Observation —
            disederhanakan jadi 1 select berwarna + 1 catatan justifikasi per
            baris (bukan tabel warna blok mentah ala Excel), supaya tetap
            "clean" dan konsisten dengan chip pastel yang sudah dipakai di
            Langkah 1 & 2.
        --}}
        @php
            $conclusionRows = [
                [
                    'field' => 'conclusion_system_evaluation',
                    'note_field' => 'conclusion_system_evaluation_note',
                    'label' => 'System & Evaluation',
                    'description' => 'Menilai perencanaan risiko, kesiapan, pengawasan, dan mekanisme tindak lanjut.',
                    'options' => ['Memadai', 'Memadai dengan Catatan', 'Tidak Memadai'],
                ],
                [
                    'field' => 'conclusion_critical_control',
                    'note_field' => 'conclusion_critical_control_note',
                    'label' => 'Critical Control Effectiveness',
                    'description' => 'Memastikan tahapan kerja memadai, kontrol tersedia dan digunakan, serta deviasi dikenali dan direspon.',
                    'options' => ['Direncanakan & Diterapkan', 'Direncanakan & Tidak Diterapkan', 'Tidak Direncanakan'],
                ],
                [
                    'field' => 'conclusion_residual_risk',
                    'note_field' => 'conclusion_residual_risk_note',
                    'label' => 'Significant Residual Risk',
                    'description' => 'Mengevaluasi apakah terdapat risiko sisa (significant) yang belum teridentifikasi.',
                    'options' => ['Tidak Ada', 'Ada - Non Kritis', 'Ada - Kritis'],
                ],
            ];
        @endphp
        <div class="card panel-card mb-3">
            <div class="card-header pb-0">
                <h5>Kesimpulan Assessment</h5>
                <span class="text-muted small">Kesimpulan akhir, catatan tambahan, dan daftar pihak yang mengikuti assessment ini</span>
            </div>
            <div class="card-body">
                <div class="oase-conclusion-banner oase-conclusion-banner--danger">
                    Hentikan pekerjaan jika hasil assessment tidak memadai!
                </div>
                <div class="oase-conclusion-banner oase-conclusion-banner--info">
                    Setiap temuan dalam assessment ini dimasukkan dalam BEATS.
                </div>

                @foreach($conclusionRows as $row)
                <div class="row g-3 align-items-start oase-conclusion-row">
                    <div class="col-md-4">
                        <label class="form-label small mb-1 fw-semibold">{{ $row['label'] }}</label>
                        <p class="text-muted small mb-0">{{ $row['description'] }}</p>
                    </div>
                    <div class="col-md-3 oase-conclusion-select-wrap">
                        <select name="{{ $row['field'] }}" class="form-select js-conclusion-select">
                            <option value="">— Pilih —</option>
                            @foreach($row['options'] as $option)
                            <option value="{{ $option }}" @selected(old($row['field'], $event->{$row['field']}) === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <textarea name="{{ $row['note_field'] }}" class="form-control" rows="2" placeholder="Penjelasan / justifikasi…">{{ old($row['note_field'], $event->{$row['note_field']}) }}</textarea>
                    </div>
                </div>
                @endforeach

                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small mb-1">Catatan Tambahan</label>
                        <textarea name="conclusion_notes" class="form-control" rows="5" placeholder="Opsional">{{ old('conclusion_notes', $event->conclusion_notes) }}</textarea>
                    </div>
                </div>

                <hr class="my-3">

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label small mb-0 fw-semibold">Assesse (pihak yang mengikuti assessment)</label>
                    <button type="button" class="btn btn-sm oase-pill-btn oase-pill-btn--accent" onclick="addAssesseeRow()">
                        <i data-feather="plus"></i> Tambah Assesse
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0 oase-conclusion-table">
                        <thead>
                            <tr>
                                <th style="width:48px">No.</th>
                                <th>Nama</th>
                                <th>Jabatan</th>
                                <th style="width:60px"></th>
                            </tr>
                        </thead>
                        <tbody id="assessees-wrap"></tbody>
                    </table>
                </div>
                <p class="text-muted small mb-0 mt-2" id="no-assessee-hint">Belum ada assesse? Biarkan daftar kosong jika memang tidak ada.</p>
            </div>
        </div>

    </div>

    <div class="d-flex gap-2 mb-4">
        <button type="button" id="btn-step-prev" class="btn btn-outline-secondary" style="display:none">&larr; Sebelumnya</button>
        <button type="button" id="btn-step-next" class="btn btn-primary">Selanjutnya &rarr;</button>
        <button type="submit" id="btn-step-submit" class="btn btn-primary" style="display:none">Simpan Aktualisasi &amp; Semua Finding</button>
        <a href="{{ route('oase.execution.index') }}" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>

{{--
    Dulu kartu bertumpuk (div per field + label), sekarang 1 baris tabel per
    finding supaya ringkas dan tinggal pilih dari dropdown (lihat
    addFindingRow — di-parse lewat context <tbody>, BUKAN <div>, karena <tr>
    mentah dibuang browser kalau di-parse di luar konteks tabel).
--}}
<template id="finding-row-template">
    <tr class="finding-row">
        <td class="text-center">
            <span class="js-finding-no fw-bold">—</span>
            <input type="hidden" name="__NAME__[id]">
            <input type="hidden" name="__NAME__[master_checklist_item_id]">
            <input type="hidden" name="__NAME__[gap_no]">
        </td>
        <td>
            <textarea name="__NAME__[description]" class="form-control form-control-sm" rows="2" required></textarea>
        </td>
        <td>
            <select name="__NAME__[peepo]" class="form-select form-select-sm">
                <option value="">-</option>
                <option>People</option>
                <option>Equipment</option>
                <option>Environment</option>
                <option>Procedure</option>
                <option>Organization</option>
            </select>
        </td>
        <td>
            <select name="__NAME__[risk]" class="form-select form-select-sm js-finding-risk-select" required>
                <option value="Red">Red</option>
                <option value="Yellow" selected>Yellow</option>
                <option value="Blue">Blue</option>
                <option value="Green">Green</option>
            </select>
        </td>
        <td>
            <select name="__NAME__[criteria]" class="form-select form-select-sm" data-options="criteria">
                <option value="">— Pilih —</option>
                <option>0</option>
                <option>Bersifat administratif</option>
                <option>Frekuensi</option>
                <option>Jumlah</option>
                <option>Lingkungan</option>
                <option>Pekerja</option>
                <option>Peralatan</option>
                <option>Peraturan</option>
                <option>Resources</option>
                <option>System</option>
                <option>Tidak memenuhi persyaratan Be GeMS</option>
            </select>
        </td>
        <td>
            <select name="__NAME__[criteria_detail]" class="form-select form-select-sm" data-options="criteriaDetail">
                <option value="">— Pilih —</option>
                <option>14 Hari</option>
                <option>30 Hari</option>
                <option>60 Hari</option>
                <option>Berpotensi FA/MTI/RWI</option>
                <option>Berpotensi LTI/Fatality (incl. pelanggaran GR)</option>
                <option>Berpotensi kerusakan minor pada unit/equipment</option>
                <option>Berpotensi unit/equipment dioperasikan dengan fungsi terbatas</option>
                <option>Berpotensi unit/equipment tidak dapat dioperasikan</option>
                <option>Bersifat administratif</option>
                <option>High</option>
                <option>Lama Penyelesaian</option>
                <option>Low</option>
                <option>Medium</option>
                <option>Pemenuhan sumber daya &gt; 80% s/d &lt; 100% dari perencanaan</option>
                <option>Sistem manajemen tidak konsisten</option>
                <option>Sistem manajemen tidak memadai</option>
                <option>Tidak memenuhi persyaratan Be GeMS</option>
                <option>Tidak memiliki/melaksanakan sistem manajemen</option>
            </select>
        </td>
        <td>
            <select name="__NAME__[analysis]" class="form-select form-select-sm" data-options="analysis">
                <option value="">— Pilih —</option>
                <option>Leadership - Direct</option>
                <option>Leadership - Middle</option>
                <option>Leadership - Top</option>
                <option>People - Awareness</option>
                <option>People - Knowledge</option>
                <option>People - Resource</option>
                <option>People - Understanding</option>
                <option>Process - No System</option>
                <option>Process - System Not Running</option>
                <option>Technology - Not Available</option>
                <option>Technology - Not Running</option>
            </select>
        </td>
        <td>
            <select name="__NAME__[control]" class="form-select form-select-sm" data-options="control">
                <option value="">— Pilih —</option>
                <option>Administrasi</option>
                <option>Alat Pelindung Diri</option>
                <option>Eliminasi</option>
                <option>Praktik Kerja</option>
                <option>Rekayasa</option>
                <option>Substitusi</option>
            </select>
        </td>
        <td class="oase-col-optional">
            <input type="text" name="__NAME__[followup]" class="form-control form-control-sm">
        </td>
        <td class="position-relative">
            <input type="text" class="form-control form-control-sm js-oase-pic-search" autocomplete="off" placeholder="Cari nama/SID&hellip;">
            <input type="hidden" name="__NAME__[owner]" class="js-oase-pic-value">
            <ul class="list-group js-oase-pic-results position-absolute shadow-sm"
                style="z-index: 1000; display: none; max-height: 220px; overflow-y: auto; top: 100%; left: 0; min-width: 220px;"></ul>
        </td>
        <td class="oase-col-optional">
            <input type="date" name="__NAME__[due_date]" class="form-control form-control-sm">
        </td>
        <td class="text-center">
            <input type="checkbox" class="form-check-input" name="__NAME__[critical_flag]" value="1" title="Critical Finding - Stop aktivitas berbahaya">
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="this.closest('.finding-row').remove(); renumberFindings();">Hapus</button>
        </td>
    </tr>
</template>

<template id="assessee-row-template">
    <tr class="assessee-row">
        <td class="text-center js-assessee-no">—</td>
        <td><input type="text" name="__NAME__[name]" class="form-control form-control-sm" placeholder="Nama"></td>
        <td><input type="text" name="__NAME__[position]" class="form-control form-control-sm" placeholder="Jabatan"></td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="this.closest('.assessee-row').remove(); renumberAssessees();">Hapus</button>
        </td>
    </tr>
</template>

<template id="improvement-row-template">
    <tr class="improvement-row">
        <td class="text-center js-improvement-no">—</td>
        <td>
            <input type="hidden" name="__NAME__[id]" class="js-improvement-id">
            <input type="text" name="__NAME__[issue]" class="form-control form-control-sm" placeholder="Judul issue…">
        </td>
        <td>
            <textarea name="__NAME__[perbaikan]" class="form-control form-control-sm" rows="2" placeholder="Perbaikan / tindak lanjut…"></textarea>
        </td>
        <td><input type="date" name="__NAME__[due_date]" class="form-control form-control-sm"></td>
        <td><input type="text" name="__NAME__[pic]" class="form-control form-control-sm" placeholder="PIC"></td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="this.closest('.improvement-row').remove(); renumberImprovements();">Hapus</button>
        </td>
    </tr>
</template>

{{--
    Level SENGAJA bukan input bebas: ikut Master Checklist item (atribut
    tetap per pertanyaan, lihat OaseMasterChecklistController). Relevant
    (Ya/Tidak) menentukan apakah pertanyaan ini ikut dihitung sama sekali —
    "Tidak" = dikecualikan total (Hasil nonaktif, Tindak Lanjut "N/A", tidak
    jadi pembagi persentase). Checkbox Hasil = checklist biasa: dicentang
    berarti TIDAK ADA TEMUAN (aman/sesuai) — default TIDAK dicentang = ada
    temuan, Tindak Lanjut ikut warna Level (lihat recomputeRisk).
--}}
<template id="checklist-answer-row-template">
    <tr class="checklist-answer-row">
        <td class="text-center js-row-no"></td>
        <td class="js-row-pertanyaan"></td>
        <td class="text-center">
            <span class="js-row-level-badge">—</span>
            <input type="hidden" class="js-row-level">
        </td>
        <td class="text-center">
            <select class="form-select form-select-sm js-row-hasil1">
                <option value="1">Ya</option>
                <option value="0">Tidak</option>
            </select>
        </td>
        <td class="text-center">
            <label class="form-check d-inline-flex align-items-center gap-1 justify-content-center mb-0">
                <input type="checkbox" class="form-check-input js-row-hasil2">
                <span class="small text-muted">Aman</span>
            </label>
            <input type="hidden" class="js-row-hasil2-value">
        </td>
        <td class="text-center">
            <span class="js-row-risk-badge">—</span>
            <input type="hidden" class="js-row-risk">
        </td>
        <td class="text-center">
            {{-- Isi gap lewat modal (#gapModal); beberapa gap digabung bernomor ke hidden ini. --}}
            <input type="hidden" class="js-row-keterangan">
            <button type="button" class="btn btn-sm js-row-gap-btn"></button>
        </td>
    </tr>
</template>

{{--
    Modal Keterangan / Gap: 1 pertanyaan bisa punya beberapa gap. Disimpan
    di kolom keterangan_gap yang sama (tanpa migrasi) sebagai daftar bernomor
    "1) …\n2) …" — format yang memang sudah dipakai assessor & tetap rapi di
    laporan Excel. Lihat splitGaps()/joinGaps() di bawah.
--}}
<div class="modal fade" id="gapModal" tabindex="-1" aria-labelledby="gapModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="gapModalTitle">Keterangan / Gap</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3" id="gapModalQuestion"></p>
                <div id="gapModalList" class="d-flex flex-column gap-2"></div>
                <button type="button" class="btn btn-sm btn-outline-primary mt-3" id="gapModalAdd">+ Tambah Gap</button>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="gapModalSave">Simpan Gap</button>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
@php
    // @json() Blade meledak kalau ekspresinya mengandung koma mentah (lihat
    // Illuminate\View\Compilers\Concerns\CompilesJson::compileJson, yang
    // explode(',') tanpa sadar nesting) — array finding dihitung dulu di
    // sini, bukan lewat closure literal array langsung di dalam @json().
    $existingFindingsData = $event->findings->map(fn ($f) => [
        'id' => $f->id,
        'master_checklist_item_id' => $f->master_checklist_item_id,
        'gap_no' => $f->gap_no,
        'description' => $f->description,
        'peepo' => $f->peepo,
        'risk' => $f->risk,
        'criteria' => $f->criteria,
        'criteria_detail' => $f->criteria_detail,
        'analysis' => $f->analysis,
        'control' => $f->control,
        'followup' => $f->followup,
        'owner' => $f->owner,
        'due_date' => optional($f->due_date)->format('Y-m-d'),
        'critical_flag' => $f->critical_flag,
    ]);
    $peepoLabelsData = collect(\App\Enums\OasePeepoCategory::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()]);
@endphp
<script>
    const allChecklists = @json($checklists->values());
    const existingChecklistAnswers = @json($existingAnswers);
    const peepoLabels = @json($peepoLabelsData);
    // Dibaca langsung dari server, BUKAN dari select.value saat load — pada
    // reload (F5) sebagian browser (mis. Chrome) mempertahankan value <select>
    // terakhir dari sebelum reload (form state restoration) alih-alih memakai
    // atribut `selected` yang baru dikirim server, sehingga tampilan Select2
    // bisa menunjukkan satu checklist padahal value asli elemennya kosong.
    // Kalau event ini belum pernah pilih Master Checklist, default ke
    // checklist aktif pertama supaya pertanyaan langsung tampil (tidak perlu
    // pilih manual dulu) — user tetap bisa ganti lewat dropdown. Variabel
    // $defaultChecklistId sama dengan yang dipakai atribut `selected` di atas.
    const initialChecklistId = @json((string) old('checklist_id', $defaultChecklistId ?? ''));

    // Warna Level/Risk pakai chip pastel bulat (.oase-chip) sesuai mockup
    // desain yang diberikan user, dipakai sama untuk kolom Level & Tindak
    // Lanjut supaya konsisten.
    const levelColors = { Red: 'red', Yellow: 'yellow', Blue: 'blue', Green: 'green' };

    function applyLevelBadge(el, level, emptyText) {
        if (level && levelColors[level]) {
            el.className = 'oase-chip oase-chip--' + levelColors[level];
            el.textContent = level;
        } else if (emptyText === 'Aman') {
            el.className = 'oase-chip oase-chip--green';
            el.textContent = emptyText;
        } else {
            el.className = 'oase-chip oase-chip--muted';
            el.textContent = emptyText ?? '—';
        }
    }

    // Hasil % berarti persentase AMAN: pertanyaan yang dicentang (tidak ada
    // temuan) dibagi total Relevant. Sebaran Level di atas tabel = jumlah
    // pertanyaan yang TIDAK dicentang (ada temuan) per warna Level.
    function updateChecklistSummary() {
        const counts = { Red: 0, Yellow: 0, Blue: 0, Green: 0 };
        let relevantSum = 0;
        let amanSum = 0;

        document.querySelectorAll('#checklist-answer-body .checklist-answer-row').forEach((row) => {
            const risk = row.querySelector('.js-row-risk').value;
            if (counts[risk] !== undefined) counts[risk]++;

            relevantSum += parseFloat(row.querySelector('.js-row-hasil1').value) || 0;
            amanSum += row.querySelector('.js-row-hasil2').checked ? 1 : 0;
        });

        document.getElementById('count-red').textContent = counts.Red;
        document.getElementById('count-yellow').textContent = counts.Yellow;
        document.getElementById('count-blue').textContent = counts.Blue;
        document.getElementById('count-green').textContent = counts.Green;

        const pct = relevantSum > 0 ? Math.round((amanSum / relevantSum) * 100) : null;
        document.getElementById('checklist-hasil-pct').textContent = pct === null ? '—' : pct + '%';
        document.getElementById('checklist-hasil-bar').style.width = (pct ?? 0) + '%';
    }

    // ---- Keterangan / Gap (modal #gapModal) -----------------------------
    // Beberapa gap disimpan sebagai daftar bernomor "1) …\n2) …" di kolom
    // keterangan_gap. Teks lama tanpa nomor dibaca sebagai 1 gap utuh.
    const GAP_NUMBER = /^\s*\d+\)\s?/;

    function splitGaps(text) {
        const value = String(text || '').trim();
        if (!value) return [];
        const lines = value.split(/\r?\n/);
        if (!GAP_NUMBER.test(lines[0])) return [value];

        const gaps = [];
        lines.forEach((line) => {
            if (GAP_NUMBER.test(line)) {
                gaps.push(line.replace(GAP_NUMBER, ''));
            } else {
                gaps[gaps.length - 1] += '\n' + line;
            }
        });
        return gaps.map((g) => g.trim()).filter(Boolean);
    }

    function joinGaps(gaps) {
        const clean = gaps.map((g) => String(g || '').trim()).filter(Boolean);
        if (clean.length === 1 && !GAP_NUMBER.test(clean[0])) return clean[0];
        return clean.map((g, i) => `${i + 1}) ${g}`).join('\n');
    }

    function refreshGapButton(btn, text) {
        const count = splitGaps(text).length;
        btn.className = 'btn btn-sm js-row-gap-btn ' + (count ? 'btn-outline-success' : 'btn-outline-secondary');
        btn.textContent = count ? `Gap (${count})` : 'Isi Gap';
        btn.title = count ? splitGaps(text).join('\n') : 'Isi keterangan / gap';
    }

    let gapTarget = null;

    function addGapField(value = '') {
        const list = document.getElementById('gapModalList');
        const wrap = document.createElement('div');
        wrap.className = 'd-flex gap-2 align-items-start js-gap-item';
        wrap.innerHTML = '<span class="small fw-bold pt-2 js-gap-no" style="min-width:22px"></span>'
            + '<textarea class="form-control form-control-sm js-gap-text" rows="2" placeholder="Tulis gap…"></textarea>'
            + '<button type="button" class="btn btn-sm btn-outline-danger js-gap-del" title="Hapus gap">&times;</button>';
        wrap.querySelector('.js-gap-text').value = value;
        wrap.querySelector('.js-gap-del').addEventListener('click', () => {
            wrap.remove();
            if (!list.querySelector('.js-gap-item')) addGapField();
            renumberGapFields();
        });
        list.appendChild(wrap);
        renumberGapFields();
        return wrap.querySelector('.js-gap-text');
    }

    function renumberGapFields() {
        document.querySelectorAll('#gapModalList .js-gap-no').forEach((el, i) => { el.textContent = (i + 1) + '.'; });
    }

    function gapModalInstance() {
        const el = document.getElementById('gapModal');
        return bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el);
    }

    function openGapModal(item, hidden, btn) {
        gapTarget = { hidden, btn };
        document.getElementById('gapModalQuestion').textContent = item.pertanyaan;
        document.getElementById('gapModalList').innerHTML = '';
        const gaps = splitGaps(hidden.value);
        (gaps.length ? gaps : ['']).forEach((g) => addGapField(g));
        gapModalInstance().show();
    }

    document.getElementById('gapModalAdd').addEventListener('click', () => addGapField().focus());
    document.getElementById('gapModalSave').addEventListener('click', () => {
        if (!gapTarget) return;
        const gaps = [...document.querySelectorAll('#gapModalList .js-gap-text')].map((t) => t.value);
        gapTarget.hidden.value = joinGaps(gaps);
        refreshGapButton(gapTarget.btn, gapTarget.hidden.value);
        gapTarget.btn.dispatchEvent(new CustomEvent('gap-saved'));
        gapModalInstance().hide();
        gapTarget = null;
    });

    // ---- 1 gap = 1 Finding ------------------------------------------------
    // Baris Finding hasil gap ditandai data-auto-item-id (pertanyaan) +
    // data-gap-no (gap ke-berapa), disimpan ke master_checklist_item_id/gap_no.
    // Gap yang diubah memperbarui deskripsi baris yang sama; gap yang dihapus
    // TIDAK menghapus Finding-nya (isian Kriteria/PIC dsb. jangan hilang diam-diam).
    function findingDescEl(row) {
        return row.querySelector('textarea[name$="[description]"]');
    }

    function linkFindingToGap(row, itemId, gapNo) {
        row.dataset.autoItemId = String(itemId);
        row.querySelector('input[name$="[master_checklist_item_id]"]').value = itemId;
        if (gapNo) {
            row.dataset.gapNo = String(gapNo);
            row.querySelector('input[name$="[gap_no]"]').value = gapNo;
        }
    }

    function syncGapFindings(item, peepo, gapText) {
        const gaps = splitGaps(gapText);
        const linked = [...document.querySelectorAll(`#findings-wrap .finding-row[data-auto-item-id="${item.id}"]`)];

        // Finding lama (sebelum ada tautan gap) yang deskripsinya persis teks
        // pertanyaan / salah satu gap diadopsi, supaya tidak muncul dobel.
        const known = new Set([item.pertanyaan, ...gaps].map((t) => String(t || '').trim()));
        const legacy = [...document.querySelectorAll('#findings-wrap .finding-row:not([data-auto-item-id])')]
            .filter((row) => known.has(findingDescEl(row).value.trim()));
        const pool = [...linked, ...legacy];

        if (!gaps.length) {
            if (!pool.length) {
                addFindingRow({ description: item.pertanyaan, peepo, risk: item.level, master_checklist_item_id: item.id });
            } else if (!linked.length) {
                linkFindingToGap(pool[0], item.id, null);
            }
            return;
        }

        const used = new Set();
        const take = (fn) => {
            const row = pool.find((r) => !used.has(r) && fn(r));
            if (row) used.add(row);
            return row;
        };

        gaps.forEach((gap, i) => {
            const gapNo = i + 1;
            const row = take((r) => r.dataset.gapNo === String(gapNo))
                || take((r) => findingDescEl(r).value.trim() === gap)
                || take((r) => !r.dataset.gapNo);
            if (row) {
                linkFindingToGap(row, item.id, gapNo);
                findingDescEl(row).value = gap;
                return;
            }
            addFindingRow({ description: gap, peepo, risk: item.level, master_checklist_item_id: item.id, gap_no: gapNo });
        });
    }

    function buildAnswerRow(item, no, peepoValue) {
        const template = document.getElementById('checklist-answer-row-template');
        const frag = template.content.cloneNode(true);
        const row = frag.querySelector('tr');

        row.querySelector('.js-row-no').textContent = no;
        row.querySelector('.js-row-pertanyaan').textContent = item.pertanyaan;

        const levelBadge = row.querySelector('.js-row-level-badge');
        const level = row.querySelector('.js-row-level');
        const hasil1 = row.querySelector('.js-row-hasil1');
        const hasil2 = row.querySelector('.js-row-hasil2');
        const hasil2Value = row.querySelector('.js-row-hasil2-value');
        const riskBadge = row.querySelector('.js-row-risk-badge');
        const risk = row.querySelector('.js-row-risk');
        const keterangan = row.querySelector('.js-row-keterangan');

        level.name = `answers[${item.id}][level]`;
        hasil1.name = `answers[${item.id}][hasil_1]`;
        hasil2Value.name = `answers[${item.id}][hasil_2]`;
        risk.name = `answers[${item.id}][risk]`;
        keterangan.name = `answers[${item.id}][keterangan_gap]`;

        // Level SELALU ikut Master Checklist (item.level), bukan isian manual.
        level.value = item.level ?? '';
        applyLevelBadge(levelBadge, item.level);

        const existing = existingChecklistAnswers[item.id];
        const hasExistingAnswer = existing != null && existing.hasil_2 !== null && existing.hasil_2 !== undefined;
        hasil1.value = existing && existing.hasil_1 !== null && existing.hasil_1 !== undefined
            ? String(Number(existing.hasil_1)) : '1';
        hasil2.checked = hasExistingAnswer ? Number(existing.hasil_2) === 1 : false;
        keterangan.value = existing ? (existing.keterangan_gap ?? '') : '';
        const gapBtn = row.querySelector('.js-row-gap-btn');
        refreshGapButton(gapBtn, keterangan.value);
        gapBtn.addEventListener('click', () => openGapModal(item, keterangan, gapBtn));

        // Relevant = Tidak -> pertanyaan ini dikecualikan TOTAL dari
        // perhitungan (bukan Aman, bukan Temuan): Hasil dinonaktifkan,
        // Tindak Lanjut "N/A", dan tidak ikut jadi pembagi persentase (lihat
        // updateChecklistSummary yang menjumlah .js-row-hasil1).
        //
        // Kalau relevant, checkbox Hasil = checklist biasa: dicentang berarti
        // TIDAK ADA TEMUAN (aman/sesuai). Pertanyaan yang BELUM PERNAH
        // diklik sama sekali dianggap belum dinilai — Tindak Lanjut dibiarkan
        // kosong, bukan langsung merah. Begitu dicentang sekali (lalu boleh
        // di-uncheck lagi), baris itu dianggap sudah dinilai seterusnya:
        // tercentang = Aman, tidak tercentang = ikut warna Level.
        let touched = hasExistingAnswer;

        function recomputeRisk() {
            const isRelevant = hasil1.value !== '0';
            hasil2.disabled = !isRelevant;

            if (!isRelevant) {
                hasil2Value.value = '';
                risk.value = '';
                applyLevelBadge(riskBadge, null, 'N/A');
                return;
            }
            if (!touched) {
                hasil2Value.value = '';
                risk.value = '';
                applyLevelBadge(riskBadge, null, '—');
                return;
            }
            hasil2Value.value = hasil2.checked ? '1' : '0';
            const value = hasil2.checked ? '' : (item.level ?? '');
            // Disimpan tetap '-' (bukan 'Aman') supaya konsisten dengan kolom
            // RISK di laporan Excel — "Aman" cuma label tampilan di badge.
            risk.value = value || '-';
            applyLevelBadge(riskBadge, value, 'Aman');
        }
        recomputeRisk();

        // Begitu assessor menandai pertanyaan ini "ada temuan" (uncheck Hasil),
        // langsung bikinkan 1 baris Finding terisi (Deskripsi/PEEPO/Risk) di
        // Langkah 2 — supaya tidak perlu diketik ulang manual. Dicek dulu
        // via data-auto-item-id supaya toggle bolak-balik tidak menduplikasi
        // baris Finding yang sama; kalau di-Aman-kan lagi, baris yang
        // terlanjur dibuat TIDAK dihapus otomatis (assessor yang hapus
        // manual kalau memang tidak jadi) supaya catatan yang sudah diisi
        // tidak hilang diam-diam.
        // 1 gap = 1 Finding (lihat syncGapFindings): dipicu saat ditandai ada
        // temuan, dan lagi tiap kali gap disimpan dari modal selama masih temuan.
        const isTemuan = () => touched && !hasil2.disabled && !hasil2.checked;
        gapBtn.addEventListener('gap-saved', () => {
            if (isTemuan()) syncGapFindings(item, peepoValue, keterangan.value);
        });
        hasil2.addEventListener('change', () => {
            touched = true;
            recomputeRisk();
            updateChecklistSummary();
            if (isTemuan()) syncGapFindings(item, peepoValue, keterangan.value);
        });
        hasil1.addEventListener('change', () => { recomputeRisk(); updateChecklistSummary(); });

        return row;
    }

    function showChecklistEmptyState(message) {
        document.getElementById('checklist-table-wrap').style.display = 'none';
        // .oase-checklist-empty default-nya display:none lewat CSS (bukan
        // inline style) — style.display='' cuma menghapus inline style dan
        // balik ke aturan CSS itu (tetap none), jadi WAJIB set 'block' eksplisit.
        document.getElementById('checklist-empty-hint').style.display = 'block';
        document.getElementById('checklist-empty-hint-text').textContent = message;
    }

    function renderChecklist(checklistId) {
        const body = document.getElementById('checklist-answer-body');
        body.innerHTML = '';

        const checklist = allChecklists.find((c) => String(c.id) === String(checklistId));
        if (!checklist) {
            showChecklistEmptyState('Pilih Master Checklist untuk menampilkan daftar pertanyaan.');
            updateChecklistSummary();
            return;
        }

        let totalItems = 0;
        Object.keys(peepoLabels).forEach((peepo) => {
            const items = checklist.items[peepo] || [];
            totalItems += items.length;
            if (!items.length) return;

            const headerRow = document.createElement('tr');
            headerRow.className = 'table-light';
            headerRow.innerHTML = `<td colspan="7"><span class="oase-category-chevron">&#9662;</span><strong>${peepoLabels[peepo]}</strong></td>`;
            body.appendChild(headerRow);

            const categoryRows = items.map((item, i) => {
                const row = buildAnswerRow(item, i + 1, peepo);
                body.appendChild(row);
                return row;
            });

            // Klik baris kategori untuk collapse/expand pertanyaan di
            // bawahnya — cuma tampilan, tidak mempengaruhi data tersimpan.
            headerRow.addEventListener('click', () => {
                const chevron = headerRow.querySelector('.oase-category-chevron');
                const collapsed = chevron.classList.toggle('is-collapsed');
                categoryRows.forEach((row) => { row.style.display = collapsed ? 'none' : ''; });
            });
        });

        if (totalItems === 0) {
            showChecklistEmptyState('Master Checklist "' + checklist.name + '" belum punya pertanyaan. Tambahkan dulu di halaman Master Checklist.');
        } else {
            document.getElementById('checklist-table-wrap').style.display = '';
            document.getElementById('checklist-empty-hint').style.display = 'none';
        }

        window.oaseSelect2(body);
        updateChecklistSummary();
    }

    // Select2 memicu event 'change' lewat jQuery saat user memilih opsi di
    // widget-nya — addEventListener('change', ...) biasa tidak selalu
    // menangkap trigger jQuery itu, jadi listener-nya WAJIB lewat jQuery juga.
    jQuery(document).on('change', '#checklist-select', (e) => renderChecklist(e.target.value));
    document.getElementById('checklist-select').value = initialChecklistId;
    renderChecklist(initialChecklistId);

    // Stepper: Checklist -> Finding -> Perbaikan Berkelanjutan -> Aktualisasi.
    // Cuma UI (satu <form>, satu kali submit) — required field di pane yang
    // disembunyikan otomatis tidak ikut constraint validation browser (lihat
    // komentar di atas form).
    const totalSteps = 4;
    let currentStep = 1;
    // Langkah terjauh yang sudah pernah dibuka — dipakai untuk tanda "selesai"
    // (centang hijau) di stepper, supaya progres tetap kelihatan walau user
    // kembali ke langkah sebelumnya (bukan cuma menandai posisi saat ini).
    let maxStepVisited = 1;

    function showStep(step) {
        currentStep = step;
        maxStepVisited = Math.max(maxStepVisited, step);

        document.querySelectorAll('.step-pane').forEach((pane) => {
            const isTarget = Number(pane.dataset.stepPane) === step;
            pane.style.display = isTarget ? '' : 'none';
            // Select2 di dalam pane yang tadinya display:none salah ukur
            // lebar saat init pertama kali (lihat window.oaseSelect2 di
            // masterOase.blade.php) — re-init begitu pane-nya kelihatan.
            if (isTarget) window.oaseSelect2(pane);
        });

        document.querySelectorAll('.step-nav-btn').forEach((btn) => {
            const btnStep = Number(btn.dataset.step);
            const isDone = btnStep < maxStepVisited;
            const isActive = btnStep === step;
            btn.classList.toggle('is-active', isActive);
            btn.classList.toggle('is-done', isDone && !isActive);
            btn.querySelector('.step-nav-btn__circle').innerHTML = (isDone && !isActive)
                ? '<i data-feather="check" style="width:15px;height:15px"></i>'
                : String(btnStep);
        });
        document.querySelectorAll('.step-nav-connector').forEach((line) => {
            line.classList.toggle('is-done', Number(line.dataset.connector) < maxStepVisited);
        });
        if (window.feather) feather.replace();

        document.getElementById('btn-step-prev').style.display = step > 1 ? '' : 'none';
        document.getElementById('btn-step-next').style.display = step < totalSteps ? '' : 'none';
        document.getElementById('btn-step-submit').style.display = step === totalSteps ? '' : 'none';

        if (step === totalSteps) renderSummary();
    }

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value ?? '';
        return div.innerHTML;
    }

    // Ringkasan dihitung ULANG dari isi form saat ini (bukan disimpan
    // terpisah) tiap kali masuk step terakhir (Aktualisasi) — supaya selalu
    // mencerminkan hasil edit terbaru di step Checklist & Finding, termasuk
    // baris yang baru ditambah/dihapus.
    function renderSummary() {
        const checklistSelect = document.getElementById('checklist-select');
        const checklistOption = checklistSelect.selectedOptions[0];
        document.getElementById('summary-checklist-name').textContent = checklistOption && checklistOption.value ? checklistOption.textContent : 'Tidak pakai checklist';
        document.getElementById('summary-checklist-hasil').textContent = document.getElementById('checklist-hasil-pct').textContent;
        document.getElementById('summary-count-red').textContent = document.getElementById('count-red').textContent;
        document.getElementById('summary-count-yellow').textContent = document.getElementById('count-yellow').textContent;
        document.getElementById('summary-count-blue').textContent = document.getElementById('count-blue').textContent;
        document.getElementById('summary-count-green').textContent = document.getElementById('count-green').textContent;

        const findingRows = document.querySelectorAll('#findings-wrap .finding-row');
        document.getElementById('summary-findings-count').textContent = findingRows.length;

        const body = document.getElementById('summary-findings-body');
        body.innerHTML = '';
        if (!findingRows.length) {
            body.innerHTML = '<tr><td colspan="4" class="text-center text-muted">Belum ada finding</td></tr>';
            return;
        }

        findingRows.forEach((row, i) => {
            const description = row.querySelector('textarea[name$="[description]"]')?.value || '—';
            const peepo = row.querySelector('select[name$="[peepo]"]')?.value || '—';
            const risk = row.querySelector('select[name$="[risk]"]')?.value || '—';
            const isCritical = row.querySelector('input[name$="[critical_flag]"]')?.checked;

            const tr = document.createElement('tr');
            tr.innerHTML = `<td>${i + 1}</td><td>${escapeHtml(description)}</td><td>${escapeHtml(peepo)}</td><td>${escapeHtml(risk)}${isCritical ? ' <span class="badge bg-danger">Critical</span>' : ''}</td>`;
            body.appendChild(tr);
        });
    }

    document.querySelectorAll('.step-nav-btn').forEach((btn) => {
        btn.addEventListener('click', () => showStep(Number(btn.dataset.step)));
    });
    document.getElementById('btn-step-prev').addEventListener('click', () => showStep(Math.max(1, currentStep - 1)));
    document.getElementById('btn-step-next').addEventListener('click', () => showStep(Math.min(totalSteps, currentStep + 1)));
    showStep(1);

    let findingIndex = 0;

    const picLookupUrl = @json(route('oase.beats-lookup.pic'));

    // PIC di tiap baris finding dicari dari data karyawan (sumber sama dengan
    // pencarian PIC di panel BEATS findings, lihat OaseBeatsLookupController::pic) —
    // bukan isian bebas lagi, supaya nama PIC konsisten dengan master karyawan.
    function initPicSearch(row) {
        const input = row.querySelector('.js-oase-pic-search');
        const hidden = row.querySelector('.js-oase-pic-value');
        const results = row.querySelector('.js-oase-pic-results');
        if (!input || input.dataset.loaded) return;
        input.dataset.loaded = '1';

        let timer = null;

        function hideResults() {
            results.style.display = 'none';
            results.innerHTML = '';
        }

        function search(query) {
            fetch(picLookupUrl + '?q=' + encodeURIComponent(query), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then((res) => res.json())
                .catch(() => ({ options: [] }))
                .then((data) => {
                    const options = data.options || [];
                    results.innerHTML = '';
                    if (!options.length) { hideResults(); return; }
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
            if (query.length < 2) { hideResults(); return; }
            timer = setTimeout(() => search(query), 300);
        });
        input.addEventListener('blur', () => setTimeout(hideResults, 150));
    }

    function addFindingRow(prefill, autoItemId) {
        const template = document.getElementById('finding-row-template').innerHTML;
        const html = template
            .replaceAll('__NAME__', `findings[${findingIndex}]`)
            .replaceAll('__INDEX__', findingIndex);

        const wrap = document.getElementById('findings-wrap');
        // wrap SEKARANG <tbody> (tabel finding) — <tr> mentah dibuang browser
        // kalau di-parse lewat innerHTML sebuah <div> biasa, jadi parsing-nya
        // WAJIB lewat elemen <tbody> juga supaya konteksnya benar.
        const tempBody = document.createElement('tbody');
        tempBody.innerHTML = html;
        wrap.appendChild(tempBody.firstElementChild);

        const row = wrap.lastElementChild;
        // Dipakai checklist Langkah 1 (lihat buildAnswerRow) supaya 1
        // pertanyaan yang ditandai "ada temuan" cuma bikin 1 baris Finding,
        // tidak dobel kalau checkbox-nya di-toggle bolak-balik.
        const linkedItemId = autoItemId || (prefill && prefill.master_checklist_item_id);
        if (linkedItemId) row.dataset.autoItemId = linkedItemId;
        if (prefill && prefill.gap_no) row.dataset.gapNo = String(prefill.gap_no);

        if (prefill) {
            Object.entries(prefill).forEach(([field, value]) => {
                const el = row.querySelector(`[name="findings[${findingIndex}][${field}]"]`);
                if (!el) return;
                if (el.type === 'checkbox') {
                    el.checked = !!value;
                } else if (el.tagName === 'SELECT' && value && ![...el.options].some(o => o.value === value)) {
                    el.add(new Option(value, value, true, true));
                } else {
                    el.value = value ?? '';
                    if (field === 'owner') {
                        const search = row.querySelector('.js-oase-pic-search');
                        if (search) search.value = value ?? '';
                    }
                }
            });
        }

        initPicSearch(row);
        window.oaseSelect2(row);
        renumberFindings();

        // Warnai select Risk sesuai nilai yang dipilih (merah/kuning/biru/
        // hijau) supaya tabel Finding lebih mudah dipindai sekilas, konsisten
        // dengan chip Level di tabel Checklist. Select2 menyembunyikan
        // <select> aslinya dan menampilkan .select2-selection--single
        // sendiri, jadi class warna dipasang di situ, bukan di <select>.
        const riskSelect = row.querySelector('.js-finding-risk-select');
        const applyRiskColor = () => {
            const box = riskSelect.nextElementSibling ? riskSelect.nextElementSibling.querySelector('.select2-selection--single') : null;
            if (!box) return;
            box.classList.remove('risk-red', 'risk-yellow', 'risk-blue', 'risk-green');
            box.classList.add('risk-' + riskSelect.value.toLowerCase());
        };
        applyRiskColor();
        jQuery(riskSelect).on('change', applyRiskColor);

        findingIndex++;
    }

    function renumberFindings() {
        document.querySelectorAll('#findings-wrap .finding-row').forEach((row, i) => {
            row.querySelector('.js-finding-no').textContent = i + 1;
        });
    }

    let assesseeIndex = 0;

    function addAssesseeRow(prefill) {
        const template = document.getElementById('assessee-row-template').innerHTML
            .replaceAll('__NAME__', `assessees[${assesseeIndex}]`);

        const tempBody = document.createElement('tbody');
        tempBody.innerHTML = template;
        document.getElementById('assessees-wrap').appendChild(tempBody.firstElementChild);

        const row = document.getElementById('assessees-wrap').lastElementChild;
        if (prefill) {
            row.querySelector('input[name$="[name]"]').value = prefill.name ?? '';
            row.querySelector('input[name$="[position]"]').value = prefill.position ?? '';
        }

        renumberAssessees();
        assesseeIndex++;
    }

    function renumberAssessees() {
        document.querySelectorAll('#assessees-wrap .assessee-row').forEach((row, i) => {
            row.querySelector('.js-assessee-no').textContent = i + 1;
        });
    }

    const existingAssessees = @json($event->assessees ?? []);
    existingAssessees.forEach(a => addAssesseeRow(a));

    let improvementIndex = 0;

    function addImprovementRow(prefill) {
        const template = document.getElementById('improvement-row-template').innerHTML
            .replaceAll('__NAME__', `continuous_improvements[${improvementIndex}]`);

        const tempBody = document.createElement('tbody');
        tempBody.innerHTML = template;
        document.getElementById('improvements-wrap').appendChild(tempBody.firstElementChild);

        const row = document.getElementById('improvements-wrap').lastElementChild;
        // id stabil per item — dipakai menu PIC (/oase/improvements) buat
        // update due_date 1 item tanpa tergantung posisi/index-nya di array.
        const randomId = () => (window.crypto && window.crypto.randomUUID)
            ? window.crypto.randomUUID()
            : 'ci-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 10);
        row.querySelector('.js-improvement-id').value = (prefill && prefill.id) ? prefill.id : randomId();
        if (prefill) {
            row.querySelector('input[name$="[issue]"]').value = prefill.issue ?? '';
            row.querySelector('textarea[name$="[perbaikan]"]').value = prefill.perbaikan ?? '';
            row.querySelector('input[name$="[due_date]"]').value = prefill.due_date ?? '';
            row.querySelector('input[name$="[pic]"]').value = prefill.pic ?? '';
        }

        renumberImprovements();
        improvementIndex++;
    }

    function renumberImprovements() {
        document.querySelectorAll('#improvements-wrap .improvement-row').forEach((row, i) => {
            row.querySelector('.js-improvement-no').textContent = i + 1;
        });
    }

    const existingImprovements = @json($event->continuous_improvements ?? []);
    existingImprovements.forEach(item => addImprovementRow(item));

    // Select Kesimpulan juga dibungkus Select2 (sama seperti select Risk di
    // tabel Finding) — urutan opsi SENGAJA konsisten hijau/biru/merah di
    // ketiga baris, jadi warnanya cukup dipetakan dari selectedIndex, bukan
    // dari isi teksnya yang beda-beda per baris.
    document.querySelectorAll('.js-conclusion-select').forEach((select) => {
        const colorByIndex = [null, 'green', 'blue', 'red'];
        const applyConclusionColor = () => {
            const box = select.nextElementSibling ? select.nextElementSibling.querySelector('.select2-selection--single') : null;
            if (!box) return;
            box.classList.remove('risk-green', 'risk-blue', 'risk-red');
            const color = colorByIndex[select.selectedIndex];
            if (color) box.classList.add('risk-' + color);
        };
        applyConclusionColor();
        jQuery(select).on('change', applyConclusionColor);
    });

    const existingFindings = @json($existingFindingsData);

    // Mengikuti flow resmi OASe (public/theme-viho/index.html ->
    // openExecutionModal): tabel finding boleh kosong kalau memang tidak ada
    // temuan — tidak otomatis ditambah 1 baris kosong.
    existingFindings.forEach(f => addFindingRow(f));

    // Finding Critical dicentang -> Stop Operation otomatis "Ya". Dilepas
    // lagi ke kosong hanya kalau tidak ada finding critical lain yang masih
    // tercentang, supaya pilihan manual "Ya (Parsial)" tidak ditimpa diam-diam.
    document.getElementById('findings-wrap').addEventListener('change', (e) => {
        if (!e.target.matches('input[type="checkbox"][name$="[critical_flag]"]')) return;

        const stopOperation = document.getElementById('stop_operation');
        if (!stopOperation) return;

        if (e.target.checked) {
            window.oaseSelectSet(stopOperation, 'Ya');
        } else {
            const stillCritical = document.querySelector('#findings-wrap input[name$="[critical_flag]"]:checked');
            if (!stillCritical && stopOperation.value === 'Ya') {
                window.oaseSelectSet(stopOperation, '');
            }
        }
    });
</script>
@endsection
