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
    .oase-meta-item__label { display: block; font-size: 11.5px; text-transform: uppercase; letter-spacing: .03em; color: #6c757d; margin-bottom: 2px; }
    .oase-meta-item__value { display: block; font-weight: 600; font-size: 13.5px; }
    .oase-meta-item--stat .oase-meta-item__value { font-size: 20px; font-weight: 700; line-height: 1; }

    {{--
        Banner & tabel Level/Legend di bawah ini sengaja meniru tampilan
        template Excel resmi ("Formulir Operasional Assessment & Spesifik
        Observation") atas permintaan eksplisit user: judul pita gelap+amber
        di atas, legend Red/Yellow/Blue/Green sebagai mini-tabel berkop warna
        (bukan pill), dan kolom Level/Tindak Lanjut sebagai blok warna penuh
        se-lebar sel (bukan badge kecil di tengah).
    --}}
    .oase-form-banner {
        background: #151b1f; color: #fff; border-radius: 4px;
        padding: .85rem 1.1rem; margin-bottom: 1rem; text-align: center;
    }
    .oase-form-banner__title { font-size: 14.5px; font-weight: 800; letter-spacing: .02em; color: #fff; margin: 0; }
    .oase-form-banner__subtitle { font-size: 11px; font-weight: 600; color: var(--oase-brand2, #f4a313); margin: .2rem 0 0; }

    .oase-level-summary { width: auto; border-collapse: collapse; margin: 0; }
    .oase-level-summary th, .oase-level-summary td {
        border: 1px solid #1f2937; padding: .3rem .9rem; text-align: center; font-size: 12px;
    }
    .oase-level-summary thead th { font-weight: 800; color: #1f2937; }
    .oase-level-summary tbody td { font-weight: 800; font-size: 14px; background: #fff; }
    .oase-level-summary th.red { background: #ef4444; color: #fff; }
    .oase-level-summary th.yellow { background: #f59e0b; color: #1f2937; }
    .oase-level-summary th.blue { background: #3b82f6; color: #fff; }
    .oase-level-summary th.green { background: #22c55e; color: #1f2937; }

    .js-row-level-badge, .js-row-risk-badge {
        display: block; width: 100%; text-align: center; font-size: 12px;
        font-weight: 800; padding: .4rem .3rem; border-radius: 3px; line-height: 1.25;
    }
    .js-row-risk-badge { white-space: normal; }
    .js-row-risk-badge.is-aman { background: #e6f7ef !important; color: #15836d !important; }

    .oase-checklist-table thead th, .oase-finding-table thead th { background: #f8f9fb; font-size: 11.5px; text-transform: uppercase; letter-spacing: .02em; color: #6c757d; }
    .oase-finding-table td { vertical-align: top; padding-top: .6rem; }
    .oase-checklist-table tbody tr.table-light td {
        background: #151b1f; color: #fff; font-size: 12px; font-weight: 800;
        letter-spacing: .03em; padding-top: .5rem; padding-bottom: .5rem;
    }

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
    .step-nav-btn__text { display: flex; flex-direction: column; line-height: 1.15; text-align: left; }
    .step-nav-btn__eyebrow { font-size: 10px; text-transform: uppercase; letter-spacing: .05em; color: #9aa0a6; font-weight: 600; }
    .step-nav-btn__title { font-size: 13.5px; font-weight: 600; color: #9aa0a6; }

    .step-nav-btn.is-active .step-nav-btn__circle { border-color: #d97706; background: #d97706; color: #fff; }
    .step-nav-btn.is-active .step-nav-btn__eyebrow { color: #d97706; }
    .step-nav-btn.is-active .step-nav-btn__title { color: #1f2937; }

    .step-nav-btn.is-done .step-nav-btn__circle { border-color: #22c55e; background: #22c55e; color: #fff; }
    .step-nav-btn.is-done .step-nav-btn__title { color: #1f2937; }

    .step-nav-connector { flex: 0 0 48px; height: 2px; background: #d7dbe0; margin: 0 .5rem; transition: background .2s ease; }
    .step-nav-connector.is-done { background: #22c55e; }
</style>
@endsection

@section('content')
<div class="page-header">
    <div class="row align-items-center">
        <div class="col-sm-8">
            <div class="eyebrow mb-1">Execution Tracker &middot; Aktualisasi</div>
            <h3>{{ $event->event_code }}</h3>
            <p class="text-muted mb-0">{{ $event->theme }} &middot; {{ $event->site }} &middot; {{ $event->company }}</p>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('oase.dashboard') }}">OASe &middot; Mini CA</a></li>
                <li class="breadcrumb-item"><a href="{{ route('oase.execution.index') }}">Execution Tracker</a></li>
                <li class="breadcrumb-item active">{{ $event->event_code }}</li>
            </ol>
        </div>
        <div class="col-sm-4 d-flex flex-wrap gap-2 justify-content-sm-end mt-3 mt-sm-0">
            <a href="{{ route('oase.execution.index') }}" class="btn btn-outline-secondary">&larr; Execution Tracker</a>
            @if($event->actual_date !== null)
            <a href="{{ route('oase.execution.report', $event) }}" class="btn btn-outline-primary">
                <i data-feather="download"></i> Download Laporan (Excel)
            </a>
            @endif
        </div>
    </div>
</div>

{{--
    Stepper 3 langkah (pilihan user): 1) Checklist, 2) Finding, 3) Aktualisasi.
    Tetap SATU <form> & satu kali submit (tidak dipecah jadi multi-request) —
    stepper cuma mengatur pane mana yang terlihat; required field di pane yang
    sedang disembunyikan (display:none) otomatis dibebaskan dari constraint
    validation browser, jadi tidak memblokir submit di step lain.
--}}
<div class="oase-stepper-nav">
    <button type="button" class="step-nav-btn" data-step="1">
        <span class="step-nav-btn__circle">1</span>
        <span class="step-nav-btn__text">
            <span class="step-nav-btn__eyebrow">Langkah 1</span>
            <span class="step-nav-btn__title">Checklist</span>
        </span>
    </button>
    <span class="step-nav-connector" data-connector="1"></span>
    <button type="button" class="step-nav-btn" data-step="2">
        <span class="step-nav-btn__circle">2</span>
        <span class="step-nav-btn__text">
            <span class="step-nav-btn__eyebrow">Langkah 2</span>
            <span class="step-nav-btn__title">Finding</span>
        </span>
    </button>
    <span class="step-nav-connector" data-connector="2"></span>
    <button type="button" class="step-nav-btn" data-step="3">
        <span class="step-nav-btn__circle">3</span>
        <span class="step-nav-btn__text">
            <span class="step-nav-btn__eyebrow">Langkah 3</span>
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
                <span class="text-muted small">Formulir Operasional Assessment &amp; Spesifik Observation — isi dulu sebelum mendaftarkan Finding</span>
            </div>
            <div class="card-body">
                <div class="oase-form-banner">
                    <p class="oase-form-banner__title">FORMULIR OPERASIONAL ASSESSMENT &amp; SPESIFIK OBSERVATION</p>
                    <p class="oase-form-banner__subtitle">Tujuan: Menemukan GAP (bahaya, resiko, langkah kerja) dalam operasional &amp; ditindaklanjuti dengan perbaikan yang memadai &amp; tuntas</p>
                </div>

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
                            <span class="oase-meta-item__label">Assessor</span>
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
                        </div>
                        <div class="oase-meta-item">
                            <table class="oase-level-summary">
                                <thead>
                                    <tr>
                                        <th class="red">Red</th>
                                        <th class="yellow">Yellow</th>
                                        <th class="blue">Blue</th>
                                        <th class="green">Green</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td id="count-red"><b>0</b></td>
                                        <td id="count-yellow"><b>0</b></td>
                                        <td id="count-blue"><b>0</b></td>
                                        <td id="count-green"><b>0</b></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="table-responsive" id="checklist-table-wrap">
                    <table class="table table-bordered table-sm align-middle mb-0 oase-checklist-table">
                        <thead>
                            <tr>
                                <th style="width:48px">No.</th>
                                <th>Pertanyaan</th>
                                <th style="width:100px">Level</th>
                                <th style="width:80px">Relevant</th>
                                <th style="width:70px">Hasil</th>
                                <th style="width:140px">Tindak Lanjut</th>
                                <th>Keterangan/Gap</th>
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
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="addFindingRow()">
                    <i data-feather="plus"></i> Tambah Finding
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle mb-0 oase-finding-table">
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
                                <th style="min-width:140px">Follow-up</th>
                                <th style="min-width:170px">PIC</th>
                                <th style="min-width:140px">Due Date</th>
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
            <select name="__NAME__[risk]" class="form-select form-select-sm" required>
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
        <td>
            <input type="text" name="__NAME__[followup]" class="form-control form-control-sm">
        </td>
        <td class="position-relative">
            <input type="text" class="form-control form-control-sm js-oase-pic-search" autocomplete="off" placeholder="Cari nama/SID&hellip;">
            <input type="hidden" name="__NAME__[owner]" class="js-oase-pic-value">
            <ul class="list-group js-oase-pic-results position-absolute shadow-sm"
                style="z-index: 1000; display: none; max-height: 220px; overflow-y: auto; top: 100%; left: 0; min-width: 220px;"></ul>
        </td>
        <td>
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
            <span class="badge js-row-level-badge">—</span>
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
            <span class="badge js-row-risk-badge">—</span>
            <input type="hidden" class="js-row-risk">
        </td>
        <td><input type="text" class="form-control form-control-sm js-row-keterangan"></td>
    </tr>
</template>

@endsection

@section('scripts')
@php
    // @json() Blade meledak kalau ekspresinya mengandung koma mentah (lihat
    // Illuminate\View\Compilers\Concerns\CompilesJson::compileJson, yang
    // explode(',') tanpa sadar nesting) — array finding dihitung dulu di
    // sini, bukan lewat closure literal array langsung di dalam @json().
    $existingFindingsData = $event->findings->map(fn ($f) => [
        'id' => $f->id,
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

    const levelColors = { Red: '#ef4444', Yellow: '#f59e0b', Blue: '#3b82f6', Green: '#22c55e' };

    function applyLevelBadge(el, level, emptyText) {
        el.classList.remove('is-aman');
        if (level && levelColors[level]) {
            el.textContent = level;
            el.style.background = levelColors[level];
            el.style.color = '#fff';
        } else if (emptyText === 'Aman') {
            el.textContent = emptyText;
            el.classList.add('is-aman');
            el.style.background = '';
            el.style.color = '';
        } else {
            el.textContent = emptyText ?? '—';
            el.style.background = '#e9ecef';
            el.style.color = '#6c757d';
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

        document.querySelector('#count-red b').textContent = counts.Red;
        document.querySelector('#count-yellow b').textContent = counts.Yellow;
        document.querySelector('#count-blue b').textContent = counts.Blue;
        document.querySelector('#count-green b').textContent = counts.Green;

        const pct = relevantSum > 0 ? Math.round((amanSum / relevantSum) * 100) : null;
        document.getElementById('checklist-hasil-pct').textContent = pct === null ? '—' : pct + '%';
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
        hasil2.addEventListener('change', () => {
            touched = true;
            recomputeRisk();
            updateChecklistSummary();
            if (!hasil2.disabled && !hasil2.checked) {
                const already = document.querySelector(`#findings-wrap .finding-row[data-auto-item-id="${item.id}"]`);
                if (!already) {
                    const description = (keterangan.value || '').trim() || item.pertanyaan;
                    addFindingRow({ description, peepo: peepoValue, risk: item.level }, item.id);
                }
            }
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
            headerRow.innerHTML = `<td colspan="7"><strong>${peepoLabels[peepo]}</strong></td>`;
            body.appendChild(headerRow);

            items.forEach((item, i) => body.appendChild(buildAnswerRow(item, i + 1, peepo)));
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

    // Stepper: Checklist -> Finding -> Aktualisasi. Cuma UI (satu <form>,
    // satu kali submit) — required field di pane yang disembunyikan otomatis
    // tidak ikut constraint validation browser (lihat komentar di atas form).
    const totalSteps = 3;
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
    // terpisah) tiap kali masuk step 3 — supaya selalu mencerminkan hasil
    // edit terbaru di step Checklist & Finding, termasuk baris yang baru
    // ditambah/dihapus.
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
        if (autoItemId) row.dataset.autoItemId = autoItemId;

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

        findingIndex++;
    }

    function renumberFindings() {
        document.querySelectorAll('#findings-wrap .finding-row').forEach((row, i) => {
            row.querySelector('.js-finding-no').textContent = i + 1;
        });
    }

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
