@extends('layouts.masterOase')

@section('title', 'Findings - ' . $event->event_code)

@section('css')
<style>
    /* Metrics/table/badge/btn mengikuti skin global modul OASe (.shell di
       layouts/masterOase.blade.php, diambil dari #oase-workspace-identity
       pada public/theme-viho/index.html) — tidak perlu diulang di sini.
       Satu pengecualian: setiap finding di tabel ini memakai 3 <tr> (data +
       panel CAPA + panel BEATS, 2 panel disembunyikan via padding:0 saat
       collapsed), jadi selang-seling baris jatuh di posisi 6n+1, bukan 2n+1
       seperti tabel biasa — ini khusus halaman ini. */
    .data-table tbody tr:nth-child(6n+1) { background: #f7f8f9; }

    .beats-toggle-icon { transition: transform .2s ease; width: 14px; height: 14px; }
    .beats-toggle:not(.collapsed) .beats-toggle-icon { transform: rotate(180deg); }
    tr.beats-panel-row > td, tr.capa-panel-row > td { padding: 0 !important; border-top: none; }
    .beats-panel-body { background: #f8f9fa; border-top: 1px solid #e9ecef; border-bottom: 1px solid #e9ecef; }
    .beats-panel-body .table td { color: var(--oase-ink, #151b1f) !important; }
    .capa-panel-body { background: #fff; border-top: 1px solid #e9ecef; border-bottom: 1px solid #e9ecef; }
    .capa-form-card { border: 1px solid #cbd6da; background: #f8f9fa; padding: 16px; border-radius: 4px; }
    .capa-form-card .form-label { font-weight: 600; color: #344953; }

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
    .beats-pic-block { grid-column: 1 / -1; border: 1px solid #d7e3e7; border-radius: 6px; background: #f7fafb; padding: 9px 10px; }
    .beats-pic-head { display: flex; flex-wrap: wrap; align-items: baseline; gap: 8px; margin-bottom: 7px; font-size: 12px; color: #344953; }
    .beats-pic-head span, .beats-pic-hint { font-size: 11px; color: #64748b; }
    .beats-pic-hint { margin-top: 6px; }
    .beats-pic-grid { display: grid; grid-template-columns: 2fr repeat(4, minmax(110px, 1fr)); gap: 9px; }
    .beats-form-foot { display: flex; align-items: center; justify-content: space-between; margin-top: 10px; padding-top: 8px; border-top: 1px solid #e9ecef; }
    @media (max-width: 900px) {
        .beats-form-grid { grid-template-columns: repeat(2, minmax(130px, 1fr)); }
        .beats-form-grid .beats-wide { grid-column: span 2; }
        .beats-pic-grid { grid-template-columns: repeat(2, minmax(130px, 1fr)); }
        .beats-pic-grid > label:first-child { grid-column: 1 / -1; }
    }

    {{-- Modal Edit BEATS dibuat lebih lega daripada panel Tambah yang sempit (collapse di dalam tabel). --}}
    .modal .beats-form-card { border: none; background: transparent; padding: 0; }
    .modal .beats-form-grid { gap: 1rem 1.25rem; }
    .modal .beats-form-grid label { font-size: 13px; }
    .modal .beats-form-grid input, .modal .beats-form-grid select, .modal .beats-form-grid textarea { font-size: 13.5px; padding: 8px 10px; }
    .modal .beats-form-grid textarea { min-height: 80px; }
</style>
@endsection

@section('content')
<div class="page-header">
    <div class="row align-items-start">
        <div class="col-sm-8">
            <div class="eyebrow mb-1">Findings &amp; CAPA &middot; Daftar Finding</div>
            <h3>{{ $event->event_code }}</h3>
            <p class="text-muted mb-0">{{ $event->theme }} &middot; {{ $event->site }} &middot; {{ $event->company }} &middot; Assessor: {{ $event->assessor_name }}</p>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('oase.dashboard') }}">OASe &middot; Mini CA</a></li>
                <li class="breadcrumb-item"><a href="{{ route('oase.findings.index') }}">Findings &amp; CAPA</a></li>
                <li class="breadcrumb-item active">{{ $event->event_code }}</li>
            </ol>
        </div>
        <div class="col-sm-4 text-sm-end">
            <a href="{{ route('oase.findings.index') }}" class="btn btn-outline-secondary">&larr; Findings &amp; CAPA</a>
            <a href="{{ route('oase.execution.edit', $event) }}" class="btn btn-outline-primary">Execution Tracker</a>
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

<div class="card panel-card">
    <div class="card-header pb-0">
        <h5>Daftar Finding ({{ $findings->count() }})</h5>
        <span class="text-muted small">Urutan prioritas: Risk Red &rarr; Overdue &rarr; Open</span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordernone table-hover align-middle data-table">
                <thead>
                    <tr>
                        <th>Finding ID</th>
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
                        <th>BEATS</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($findings as $finding)
                    @php
                        $draftCount = $finding->beatsReports->where('status', 'draft')->count();
                        $reportedCount = $finding->beatsReports->where('status', 'reported')->count();
                    @endphp
                    <tr id="row-finding-{{ $finding->id }}">
                        <td><a href="{{ route('oase.findings.show', $finding) }}"><code>{{ $finding->finding_code }}</code></a></td>
                        <td>{{ \Illuminate\Support\Str::limit($finding->description, 50) }}</td>
                        <td>{!! $finding->critical_flag ? '<span class="badge bg-danger">CRITICAL</span>' : '—' !!}</td>
                        <td>{{ $finding->peepo ?: '-' }}</td>
                        <td><span class="risk {{ strtolower($finding->risk) }}">{{ $finding->risk }}</span></td>
                        <td>{{ $finding->criteria ?: '-' }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($finding->criteria_detail ?: '-', 40) }}</td>
                        <td>{{ $finding->analysis ?: '-' }}</td>
                        <td>{{ $finding->control ?: '-' }}</td>
                        <td>{{ $finding->owner ?: '-' }}</td>
                        <td>{{ optional($finding->due_date)->format('d M Y') ?: '-' }} @if($finding->isOverdue()) <i data-feather="alert-triangle" class="text-danger" style="width:14px;height:14px"></i> @endif</td>
                        <td><span class="status-pill {{ $finding->status }}">{{ $finding->statusEnum()->label() }}</span></td>
                        <td>
                            <div class="d-flex flex-nowrap gap-1">
                                <button type="button" class="btn btn-sm btn-outline-secondary beats-toggle collapsed d-inline-flex align-items-center gap-1 text-nowrap" data-bs-toggle="collapse" data-bs-target="#beatsPanel{{ $finding->id }}" aria-expanded="false" aria-controls="beatsPanel{{ $finding->id }}">
                                    BEATS ({{ $finding->beatsReports->count() }})
                                    <i data-feather="chevron-down" class="beats-toggle-icon"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-primary text-nowrap" data-bs-toggle="collapse" data-bs-target="#capaPanel{{ $finding->id }}">
                                    Edit CAPA
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr class="capa-panel-row">
                        <td colspan="13">
                            <div class="collapse" id="capaPanel{{ $finding->id }}">
                                <div class="p-3 capa-panel-body">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <h6 class="mb-0">Edit CAPA</h6>
                                            <span class="text-muted small">{{ $finding->finding_code }} &middot; {{ \Illuminate\Support\Str::limit($finding->description, 70) }}</span>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-link text-decoration-none" data-bs-toggle="collapse" data-bs-target="#capaPanel{{ $finding->id }}">Tutup &uarr;</button>
                                    </div>
                                    <div class="capa-form-card">
                                        <form method="POST" action="{{ route('oase.findings.update', $finding) }}" class="row g-3">
                                            @csrf
                                            @method('PUT')
                                            <div class="col-md-3">
                                                <label class="form-label small mb-1">PIC</label>
                                                <input type="text" name="owner" class="form-control" value="{{ $finding->owner }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label small mb-1">Due Date</label>
                                                <input type="date" name="due_date" class="form-control" value="{{ optional($finding->due_date)->format('Y-m-d') }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label small mb-1">Status</label>
                                                <select name="status" class="form-select">
                                                    <option value="open" @selected($finding->status === 'open')>Open</option>
                                                    <option value="in_progress" @selected($finding->status === 'in_progress')>In Progress</option>
                                                    <option value="closed" @selected($finding->status === 'closed')>Closed</option>
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label small mb-1">Evidence</label>
                                                <input type="text" name="evidence" class="form-control" value="{{ $finding->evidence }}" placeholder="Nama file / catatan bukti">
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label small mb-1">Follow-up</label>
                                                <textarea name="followup" class="form-control" rows="3">{{ $finding->followup }}</textarea>
                                            </div>
                                            <div class="col-12 d-flex justify-content-between align-items-center pt-2 mt-1 border-top">
                                                <span class="small text-muted">
                                                    @if($finding->closed_date)
                                                    Tanggal closed: {{ $finding->closed_date->format('d M Y') }} (dihitung otomatis)
                                                    @endif
                                                </span>
                                                <button type="submit" class="btn btn-primary">Simpan CAPA</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr class="beats-panel-row">
                        <td colspan="13">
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
                                                    <th>PIC Penerima</th>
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
                                                    <td>
                                                        {{ $beats->pic_nama ?: '-' }}
                                                        @if($beats->pic_sid)
                                                        <div class="small text-muted">{{ $beats->pic_sid }}{{ $beats->pic_jabatan ? ' · '.$beats->pic_jabatan : '' }}</div>
                                                        @endif
                                                    </td>
                                                    <td>{{ $beats->lokasi ?: '-' }}</td>
                                                    <td>{{ \Illuminate\Support\Str::limit($beats->deskripsi_temuan ?: '-', 60) }}</td>
                                                    <td><span class="status-pill {{ $beats->isLocked() ? 'closed' : 'in_progress' }}">{{ $beats->isLocked() ? 'Dilaporkan' : 'Draft' }}</span></td>
                                                    <td class="text-nowrap">
                                                        @if(!$beats->isLocked())
                                                        <form method="POST" action="{{ route('oase.beats.report', $beats) }}" class="d-inline" onsubmit="return confirm('Laporkan {{ $beats->report_code }} sekarang? Setelah dilaporkan tidak bisa diedit lagi.');">
                                                            @csrf
                                                            <button type="submit" class="btn btn-sm btn-success">Laporkan</button>
                                                        </form>
                                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editBeats{{ $beats->id }}">Edit</button>
                                                        <form method="POST" action="{{ route('oase.beats.destroy', $beats) }}" class="d-inline" onsubmit="return confirm('Hapus draft {{ $beats->report_code }}? Tindakan ini tidak bisa dibatalkan.');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                                        </form>
                                                        @else
                                                        <a href="{{ route('oase.findings.show', $finding) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                                                        @endif
                                                    </td>
                                                </tr>
                                                @empty
                                                <tr><td colspan="8" class="text-center text-muted py-3">Belum ada laporan</td></tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>

                                    @include('oase.findings._beats-add-form', ['finding' => $finding, 'type' => 'hazard'])
                                    @include('oase.findings._beats-add-form', ['finding' => $finding, 'type' => 'inspeksi'])

                                    @foreach($finding->beatsReports->where('status', '!=', 'reported') as $beats)
                                        @include('oase.findings._beats-edit-modal', ['beats' => $beats])
                                    @endforeach
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="13" class="text-center text-muted">Belum ada finding untuk event ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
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
        picIdentity: @json(route('oase.beats-lookup.pic-identity')),
        pelapor: @json(route('oase.beats-lookup.pelapor')),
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
        // Select2 (lihat layouts.masterOase) nge-cache label yang ditampilkan —
        // tanpa trigger ini, tampilannya tidak ikut berubah walau opsi di
        // <select> aslinya sudah diganti AJAX.
        if (window.jQuery) jQuery(select).trigger('change');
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

        function loadDetail(id) {
            detailSelect.disabled = true;
            fillSelect(detailSelect, [], '— Pilih Lokasi dulu —');
            if (!id) return;
            fillSelect(detailSelect, [], 'Memuat…');
            fetchJson(urls.detailLokasi + '?lokasi_id=' + encodeURIComponent(id)).then((data) => {
                detailSelect.disabled = false;
                fillSelect(detailSelect, data.options, '— Pilih —');
            });
        }

        fetchJson(urls.lokasi + '?site=' + encodeURIComponent(lokasiSelect.dataset.site || ''))
            .then((data) => {
                fillSelect(lokasiSelect, data.options, '— Pilih —');
                // Modal Edit: Lokasi sudah terisi dari data tersimpan — begitu
                // opsi aslinya termuat & ter-restore, langsung muat Detail
                // Lokasi-nya juga (bukan nunggu user ganti pilihan Lokasi),
                // supaya tidak kelihatan kosong padahal datanya ada.
                const opt = lokasiSelect.selectedOptions[0];
                if (lokasiSelect.value && opt) loadDetail(opt.dataset.id);
            });

        lokasiSelect.addEventListener('change', () => {
            const opt = lokasiSelect.selectedOptions[0];
            loadDetail(opt ? opt.dataset.id : '');
        });
    }

    function initKetidaksesuaian(panel) {
        const select = panel.querySelector('.js-oase-ketidaksesuaian');
        const subSelect = panel.querySelector('.js-oase-sub-ketidaksesuaian');
        if (!select || select.dataset.loaded) return;
        select.dataset.loaded = '1';

        function loadSub(id) {
            subSelect.disabled = true;
            fillSelect(subSelect, [], '— Pilih Ketidaksesuaian dulu —');
            if (!id) return;
            fillSelect(subSelect, [], 'Memuat…');
            fetchJson(urls.subKetidaksesuaian + '?ketidaksesuaian_id=' + encodeURIComponent(id)).then((data) => {
                subSelect.disabled = false;
                fillSelect(subSelect, data.options, '— Pilih —');
            });
        }

        fetchJson(urls.ketidaksesuaian).then((data) => {
            fillSelect(select, data.options, '— Pilih —');
            // Sama seperti Lokasi/Detail Lokasi: di modal Edit, langsung muat
            // Sub Ketidaksesuaian begitu nilai Ketidaksesuaian ter-restore.
            const opt = select.selectedOptions[0];
            if (select.value && opt) loadSub(opt.dataset.id);
        });

        select.addEventListener('change', () => {
            const opt = select.selectedOptions[0];
            loadSub(opt ? opt.dataset.id : '');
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

    // Dipakai bersama oleh pencarian PIC dan Pelapor BEATS (SID) — satu-satunya
    // beda antar keduanya adalah URL lookup dan selector class-nya.
    function initAutocomplete(panel, { inputClass, hiddenClass, resultsClass, url, displayField = 'value', onPick = null, onType = null }) {
        const input = panel.querySelector('.' + inputClass);
        const hidden = panel.querySelector('.' + hiddenClass);
        const results = panel.querySelector('.' + resultsClass);
        if (!input || input.dataset.loaded) return;
        input.dataset.loaded = '1';

        let timer = null;

        function hideResults() {
            results.style.display = 'none';
            results.innerHTML = '';
        }

        function search(query) {
            fetch(url + '?q=' + encodeURIComponent(query), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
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
                            input.value = opt[displayField];
                            hidden.value = opt.value;
                            if (onPick) onPick(opt);
                            hideResults();
                        });
                        results.appendChild(item);
                    });
                    results.style.display = 'block';
                });
        }

        input.addEventListener('input', () => {
            if (onType) {
                onType();
            } else {
                hidden.value = input.value;
            }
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

    // PIC khusus form BEATS: value SID (bukan nama bebas seperti PIC CAPA di
    // Execution Tracker), supaya bisa di-resolve server-side ke
    // pic_sid/pic_npk/pic_nama/pic_jabatan (lihat OaseBeatsController::resolvePic()).
    // Seperti /isc/maps: SID PIC hanya terisi kalau dipilih dari daftar;
    // begitu diketik ulang, SID/NPK/Nama/Jabatan dikosongkan lagi.
    function initPicIdentitySearch(panel) {
        const block = panel.querySelector('.js-oase-pic-block');
        if (!block) return;
        const hidden = block.querySelector('.js-oase-pic-identity-value');
        const fields = {
            sid: block.querySelector('.js-oase-pic-sid'),
            npk: block.querySelector('.js-oase-pic-npk'),
            nama: block.querySelector('.js-oase-pic-nama'),
            jabatan: block.querySelector('.js-oase-pic-jabatan'),
        };
        function setPic(pic) {
            hidden.value = pic.sid || '';
            Object.keys(fields).forEach((key) => {
                if (fields[key]) fields[key].value = pic[key] || '';
            });
        }

        initAutocomplete(block, {
            inputClass: 'js-oase-pic-identity-search',
            hiddenClass: 'js-oase-pic-identity-value',
            resultsClass: 'js-oase-pic-identity-results',
            url: urls.picIdentity,
            displayField: 'label',
            onPick: (opt) => setPic({ sid: opt.value, npk: opt.npk, nama: opt.nama, jabatan: opt.jabatan }),
            onType: () => setPic({}),
        });
    }

    function initPelaporSearch(panel) {
        initAutocomplete(panel, {
            inputClass: 'js-oase-pelapor-search',
            hiddenClass: 'js-oase-pelapor-value',
            resultsClass: 'js-oase-pelapor-results',
            url: urls.pelapor,
            displayField: 'label',
        });
    }

    function initAllLookups(panel) {
        initToolsPengamatan(panel);
        initLokasi(panel);
        initKetidaksesuaian(panel);
        initQuickAction(panel);
        initPicIdentitySearch(panel);
        initPelaporSearch(panel);
        initAreaPjaBc(panel);
        initAreaPjaMitra(panel);
    }

    document.querySelectorAll('[id^="addHazard"], [id^="addInspeksi"]').forEach((panel) => {
        panel.addEventListener('shown.bs.collapse', () => initAllLookups(panel));
    });

    // Modal Edit BEATS: dropdown lookup-nya baru dimuat saat modal dibuka
    // (bukan semua modal sekaligus saat halaman load), sama seperti form
    // Tambah di atas.
    document.querySelectorAll('[id^="editBeats"].modal').forEach((modal) => {
        modal.addEventListener('shown.bs.modal', () => {
            const panel = modal.querySelector('.js-beats-edit-panel');
            if (panel) initAllLookups(panel);
        });
    });
})();
</script>
@endsection
@endsection
