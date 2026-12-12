@extends('layouts.masterOase')

@section('title', $finding->finding_code)
@section('content')
<div class="page-header">
    <div class="row align-items-start">
        <div class="col-sm-8">
            <div class="eyebrow mb-1">Findings &amp; CAPA &middot; Detail Temuan</div>
            <h3 class="d-flex align-items-center flex-wrap gap-2">
                {{ $finding->finding_code }}
                <span class="status-pill {{ $finding->status }}">{{ $finding->statusEnum()->label() }}</span>
                <span class="risk {{ strtolower($finding->risk) }}">{{ $finding->risk }}</span>
                @if($finding->critical_flag)
                <span class="status-pill open">CRITICAL</span>
                @endif
            </h3>
            <p class="text-muted mb-0">{{ $finding->theme }} &middot; {{ $finding->site }} &middot; {{ $finding->company }}</p>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('oase.dashboard') }}">OASe &middot; Mini CA</a></li>
                <li class="breadcrumb-item"><a href="{{ route('oase.findings.index') }}">Findings &amp; CAPA</a></li>
                <li class="breadcrumb-item active">{{ $finding->finding_code }}</li>
            </ol>
        </div>
        <div class="col-sm-4 text-sm-end">
            <a href="{{ route('oase.findings.index') }}" class="btn btn-outline-secondary">&larr; Findings &amp; CAPA</a>
        </div>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card panel-card mb-3">
            <div class="card-header pb-0">
                <h5>Detail Temuan</h5>
                <span class="text-muted small">Ringkasan hasil assessment dan klasifikasi temuan</span>
            </div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-sm-4">Event</dt><dd class="col-sm-8"><code>{{ $finding->event->event_code }}</code> &middot; {{ $finding->theme }}</dd>
                    <dt class="col-sm-4">Site / Perusahaan</dt><dd class="col-sm-8">{{ $finding->site }} &middot; {{ $finding->company }}</dd>
                    <dt class="col-sm-4">Assessor</dt><dd class="col-sm-8">{{ $finding->assessor_name }}</dd>
                    <dt class="col-sm-4">Deskripsi Temuan</dt><dd class="col-sm-8">{{ $finding->description }}</dd>
                    <dt class="col-sm-4">PEEPO</dt><dd class="col-sm-8">{{ $finding->peepo ?: '-' }}</dd>
                    <dt class="col-sm-4">Kriteria</dt><dd class="col-sm-8">{{ $finding->criteria ?: '-' }} &middot; {{ $finding->criteria_detail ?: '-' }}</dd>
                    <dt class="col-sm-4">Tingkat Risiko</dt><dd class="col-sm-8"><span class="risk {{ strtolower($finding->risk) }}">{{ $finding->risk }}</span></dd>
                    <dt class="col-sm-4">Temuan Kritikal</dt><dd class="col-sm-8">
                        @if($finding->critical_flag)
                        <span class="status-pill open">CRITICAL &middot; perlu intervensi segera</span>
                        @else
                        <span class="status-pill closed">Tidak</span>
                        @endif
                    </dd>
                    <dt class="col-sm-4">Analisa Sistemik</dt><dd class="col-sm-8">{{ $finding->analysis ?: '-' }}</dd>
                    <dt class="col-sm-4">Rekomendasi Pengendalian</dt><dd class="col-sm-8">{{ $finding->control ?: '-' }}</dd>
                </dl>
            </div>
        </div>

        <div class="card panel-card">
            <div class="card-header pb-0">
                <h5>Corrective Action (CAPA)</h5>
                <span class="text-muted small">PIC, due date, evidence, dan status penyelesaian tindak lanjut</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('oase.findings.update', $finding) }}">
                    @csrf
                    @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label small">PIC</label>
                            <input type="text" name="owner" class="form-control" value="{{ $finding->owner }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Due Date</label>
                            <input type="date" name="due_date" class="form-control" value="{{ optional($finding->due_date)->format('Y-m-d') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Status</label>
                            <select name="status" class="form-select">
                                <option value="open" @selected($finding->status === 'open')>Open</option>
                                <option value="in_progress" @selected($finding->status === 'in_progress')>In Progress</option>
                                <option value="closed" @selected($finding->status === 'closed')>Closed</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Evidence</label>
                            <input type="text" name="evidence" class="form-control" value="{{ $finding->evidence }}" placeholder="Nama file / catatan bukti">
                        </div>
                        <div class="col-12">
                            <label class="form-label small">Follow-up</label>
                            <textarea name="followup" class="form-control" rows="2">{{ $finding->followup }}</textarea>
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary btn-sm">Simpan CAPA</button>
                        @if($finding->closed_date)
                        <span class="text-muted small ms-2">Tanggal closed: {{ $finding->closed_date->format('d M Y') }} (dihitung otomatis)</span>
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card panel-card">
            <div class="card-header pb-0 d-flex justify-content-between align-items-start flex-wrap gap-2">
                <div>
                    <h5>Laporan BEATS</h5>
                    <span class="text-muted small">Hazard &amp; inspeksi yang dihasilkan dari temuan ini</span>
                </div>
                @if($finding->beatsReports->where('status', 'draft')->count() > 0)
                <form method="POST" action="{{ route('oase.beats.report-all', $finding) }}" onsubmit="return confirm('Laporkan semua draft BEATS finding ini?');">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-success">Laporkan Semua BEATS</button>
                </form>
                @endif
            </div>
            <div class="card-body">
                @forelse($finding->beatsReports as $beats)
                <div class="border rounded-3 p-2 mb-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <strong><code>{{ $beats->report_code }}</code> &middot; {{ $beats->report_type === 'hazard' ? 'Hazard' : 'Inspeksi' }}</strong>
                        <span class="status-pill {{ $beats->isLocked() ? 'closed' : 'in_progress' }}">
                            {{ $beats->isLocked() ? 'Dilaporkan' : 'Draft' }}
                        </span>
                    </div>
                    @if($beats->isLocked())
                        <p class="small mb-0 mt-1">{{ $beats->deskripsi_temuan }}</p>
                        <p class="text-muted small mb-0 mt-1">
                            PIC: {{ $beats->pic_nama ?: '—' }}{{ $beats->pic_sid ? " ({$beats->pic_sid})" : '' }}
                            &middot; Pelapor: {{ $beats->sid_pelapor ?: '—' }}
                            &middot; Auto-input BEATS:
                            <span class="status-pill {{ match($beats->auto_input_status) { 'success' => 'closed', 'failed' => 'open', default => 'in_progress' } }}">
                                {{ match($beats->auto_input_status) { 'success' => 'Berhasil', 'failed' => 'Gagal', default => 'Menunggu' } }}
                            </span>
                        </p>
                    @else
                        <form method="POST" action="{{ route('oase.beats.update', $beats) }}" class="mt-2">
                            @csrf
                            @method('PUT')
                            <div class="row g-2">
                                <div class="col-12">
                                    <label class="form-label small mb-1">Deskripsi Temuan</label>
                                    <textarea name="deskripsi_temuan" class="form-control form-control-sm" rows="2">{{ $beats->deskripsi_temuan }}</textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small mb-1">Klasifikasi</label>
                                    <input type="text" name="klasifikasi" class="form-control form-control-sm" value="{{ $beats->klasifikasi }}" placeholder="Klasifikasi">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small mb-1">Lokasi</label>
                                    <input type="text" name="lokasi" class="form-control form-control-sm" value="{{ $beats->lokasi }}" placeholder="Lokasi">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small mb-1">SID PIC{{ $beats->pic_nama ? " ({$beats->pic_nama})" : '' }}</label>
                                    <input type="text" name="pic_sid" class="form-control form-control-sm" value="{{ $beats->pic_sid }}" placeholder="SID PIC">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small mb-1">SID Pelapor BEATS</label>
                                    <input type="text" name="sid_pelapor" class="form-control form-control-sm" value="{{ $beats->sid_pelapor }}" placeholder="Wajib sebelum Laporkan">
                                </div>
                            </div>
                            <div class="d-flex gap-2 mt-2">
                                <button type="submit" class="btn btn-sm btn-outline-primary">Simpan Draft</button>
                                <button type="submit" formaction="{{ route('oase.beats.report', $beats) }}" class="btn btn-sm btn-success">Laporkan</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('oase.beats.destroy', $beats) }}" class="mt-2" onsubmit="return confirm('Hapus draft {{ $beats->report_code }}? Tindakan ini tidak bisa dibatalkan.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus Draft</button>
                        </form>
                    @endif
                </div>
                @empty
                <p class="text-muted small mb-0">Belum ada laporan BEATS untuk temuan ini.</p>
                @endforelse

                <form method="POST" action="{{ route('oase.beats.store', $finding) }}" class="mt-3 border-top pt-3 d-flex align-items-end gap-2">
                    @csrf
                    <div class="flex-grow-1">
                        <label class="form-label small fw-bold">Draft BEATS Baru</label>
                        <select name="report_type" class="form-select form-select-sm" required>
                            <option value="hazard">Hazard</option>
                            <option value="inspeksi">Inspeksi</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm btn-outline-primary">+ Tambah Draft</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
