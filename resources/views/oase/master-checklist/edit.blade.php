@extends('layouts.masterOase')

@section('title', 'Master Checklist - ' . $checklist->name)

@section('css')
<style>
    .oase-level-pill { display: inline-flex; align-items: center; gap: .35rem; padding: .35rem .75rem; border-radius: 999px; color: #fff; font-size: 12.5px; font-weight: 600; }
    .oase-level-pill--red { background: #ef4444; }
    .oase-level-pill--yellow { background: #f59e0b; }
    .oase-level-pill--blue { background: #3b82f6; }
    .oase-level-pill--green { background: #22c55e; }
    .js-item-level-indicator { width: 10px; height: 10px; border-radius: 50%; display: inline-block; flex: 0 0 auto; }
</style>
@endsection

@section('content')
<div class="page-header">
    <div class="row align-items-start">
        <div class="col-sm-8">
            <div class="eyebrow mb-1">Master Checklist</div>
            <h3>{{ $checklist->name }}</h3>
            <p class="text-muted mb-0">{{ $checklist->description ?: 'Tanpa deskripsi' }}</p>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('oase.dashboard') }}">OASe &middot; Mini CA</a></li>
                <li class="breadcrumb-item"><a href="{{ route('oase.master-checklist.index') }}">Master Checklist</a></li>
                <li class="breadcrumb-item active">{{ $checklist->name }}</li>
            </ol>
        </div>
        <div class="col-sm-4 text-sm-end">
            <a href="{{ route('oase.master-checklist.index') }}" class="btn btn-outline-secondary">&larr; Master Checklist</a>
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
    <strong class="d-block mb-1">Periksa kembali isian berikut:</strong>
    <ul class="mb-0 ps-3">
        @foreach($errors->all() as $message)
        <li>{{ $message }}</li>
        @endforeach
    </ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<form method="POST" action="{{ route('oase.master-checklist.update', $checklist) }}">
    @csrf
    @method('PUT')

    <div class="card panel-card mb-3">
        <div class="card-header pb-0">
            <h5>Informasi Checklist</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label small">Nama</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $checklist->name) }}" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label small">Deskripsi</label>
                    <input type="text" name="description" class="form-control" value="{{ old('description', $checklist->description) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small d-block">Status</label>
                    <div class="form-check form-switch mt-2">
                        <input type="checkbox" class="form-check-input" name="is_active" id="is_active" value="1" @checked(old('is_active', $checklist->is_active))>
                        <label class="form-check-label" for="is_active">Aktif</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card panel-card mb-3">
        <div class="card-header pb-0">
            <h5>Keterangan Level</h5>
            <span class="text-muted small">Level tiap pertanyaan menentukan RISK hasil assessment: RISK = Level kalau Hasil assessor "Tidak", "-" kalau "Ya"</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle mb-0">
                    <thead>
                        <tr><th style="width:110px">Level</th><th style="width:260px">Tindakan</th><th>Arti</th></tr>
                    </thead>
                    <tbody>
                        <tr><td><span class="oase-level-pill oase-level-pill--red">Red</span></td><td>STOP &amp; Eskalasi ke PJO</td><td class="small text-muted">Critical Control tidak tersedia, tidak berfungsi, atau tidak dapat dipastikan efektif sehingga pekerjaan berpotensi menyebabkan Major/Fatality.</td></tr>
                        <tr><td><span class="oase-level-pill oase-level-pill--yellow">Yellow</span></td><td>STOP dan Eskalasi ke Supt/Kabag</td><td class="small text-muted">Terdapat kelemahan signifikan yang dapat menyebabkan Critical Control gagal atau tidak dijalankan dengan benar.</td></tr>
                        <tr><td><span class="oase-level-pill oase-level-pill--blue">Blue</span></td><td>STOP Sementara hingga perbaikan selesai</td><td class="small text-muted">Terdapat kelemahan sistem pendukung yang memengaruhi keandalan pengendalian, tetapi tidak secara langsung membuktikan kegagalan Critical Control.</td></tr>
                        <tr><td><span class="oase-level-pill oase-level-pill--green">Green</span></td><td>Jadwalkan tindakan perbaikan</td><td class="small text-muted">Terdapat kelemahan administratif atau peluang peningkatan sistem tanpa mengurangi efektivitas Critical Control yang sedang digunakan.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @foreach($peepoCategories as $category)
    <div class="card panel-card mb-3">
        <div class="card-header pb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h5>{{ $category->label() }}</h5>
                <span class="text-muted small">Daftar pertanyaan kategori {{ $category->value }}</span>
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addItemRow('{{ $category->value }}')">
                <i data-feather="plus"></i> Tambah Pertanyaan
            </button>
        </div>
        <div class="card-body">
            <div class="row g-2 small text-muted mb-1 d-none d-md-flex">
                <div class="col-md-1 text-center">No.</div>
                <div class="col-md-9">Pertanyaan</div>
                <div class="col-md-2">Level</div>
            </div>
            <div id="group-{{ $category->value }}" class="d-flex flex-column gap-2"></div>
            <p class="text-muted small mb-0 mt-2 js-empty-hint-{{ $category->value }}">Belum ada pertanyaan di kategori ini.</p>
        </div>
    </div>
    @endforeach

    <div class="d-flex gap-2 mb-4">
        <button type="submit" class="btn btn-primary">Simpan Master Checklist</button>
        <a href="{{ route('oase.master-checklist.index') }}" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>

<template id="checklist-item-row-template">
    <div class="checklist-item-row border rounded-3 p-3 position-relative">
        <input type="hidden" name="__NAME__[id]">
        <input type="hidden" name="__NAME__[peepo]" value="__PEEPO__">
        <div class="row g-2 align-items-start">
            <div class="col-md-1 text-center">
                <label class="form-label small d-block mb-1 d-md-none">No.</label>
                <span class="js-item-no fw-bold">—</span>
            </div>
            <div class="col-md-9">
                <label class="form-label small d-md-none">Pertanyaan</label>
                <textarea name="__NAME__[pertanyaan]" class="form-control form-control-sm" rows="2" required></textarea>
            </div>
            <div class="col-md-2">
                <label class="form-label small d-md-none">Level</label>
                <div class="d-flex align-items-center gap-2">
                    <span class="js-item-level-indicator" style="background:#dee2e6"></span>
                    <select name="__NAME__[level]" class="form-select form-select-sm js-item-level" required onchange="updateLevelIndicator(this)">
                        <option value="">— Pilih —</option>
                        <option value="Red">Red</option>
                        <option value="Yellow">Yellow</option>
                        <option value="Blue">Blue</option>
                        <option value="Green">Green</option>
                    </select>
                </div>
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-link text-danger position-absolute top-0 end-0" onclick="this.closest('.checklist-item-row').remove(); renumberGroup('__PEEPO__');">Hapus</button>
    </div>
</template>

@endsection

@section('scripts')
@php
    // @json() Blade meledak kalau ekspresinya mengandung koma mentah (lihat
    // finding-row-template) — data existing items dihitung dulu di sini.
    $existingItemsData = $itemsByPeepo->map(fn ($items) => $items->map(fn ($i) => [
        'id' => $i->id,
        'pertanyaan' => $i->pertanyaan,
        'level' => $i->level,
    ])->values());
    $peepoOrderData = collect($peepoCategories)->pluck('value');
@endphp
<script>
    let itemIndex = 0;

    const levelColors = { Red: '#ef4444', Yellow: '#f59e0b', Blue: '#3b82f6', Green: '#22c55e' };

    function updateLevelIndicator(selectEl) {
        const dot = selectEl.closest('.d-flex').querySelector('.js-item-level-indicator');
        dot.style.background = levelColors[selectEl.value] || '#dee2e6';
    }

    function addItemRow(peepo, prefill) {
        const template = document.getElementById('checklist-item-row-template').innerHTML;
        const html = template.replaceAll('__NAME__', `items[${itemIndex}]`).replaceAll('__PEEPO__', peepo);

        const wrap = document.getElementById('group-' + peepo);
        const div = document.createElement('div');
        div.innerHTML = html;
        wrap.appendChild(div.firstElementChild);

        const row = wrap.lastElementChild;

        if (prefill) {
            Object.entries(prefill).forEach(([field, value]) => {
                const el = row.querySelector(`[name="items[${itemIndex}][${field}]"]`);
                if (!el) return;
                el.value = value ?? '';
                if (el.tagName === 'SELECT') el.dispatchEvent(new Event('change'));
            });
        }

        window.oaseSelect2(row);
        renumberGroup(peepo);
        itemIndex++;
    }

    function renumberGroup(peepo) {
        const wrap = document.getElementById('group-' + peepo);
        const hint = document.querySelector('.js-empty-hint-' + peepo);
        const rows = wrap.querySelectorAll('.checklist-item-row');
        rows.forEach((row, i) => {
            row.querySelector('.js-item-no').textContent = i + 1;
        });
        if (hint) hint.style.display = rows.length ? 'none' : '';
    }

    const existingItemsByPeepo = @json($existingItemsData);
    const peepoOrder = @json($peepoOrderData);

    // Mirip execution/form.blade.php: render seluruh item existing lewat
    // addItemRow() yang sama dipakai untuk baris baru, supaya 1 jalur kode.
    peepoOrder.forEach((peepo) => {
        (existingItemsByPeepo[peepo] || []).forEach((item) => addItemRow(peepo, item));
        renumberGroup(peepo);
    });
</script>
@endsection
