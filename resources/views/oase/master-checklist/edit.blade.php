@extends('layouts.masterOase')

@section('title', 'Master Checklist - ' . $checklist->name)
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
    {{ $errors->first() }}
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
                <label class="form-label small d-block mb-1">No.</label>
                <span class="js-item-no fw-bold">—</span>
            </div>
            <div class="col-md-4">
                <label class="form-label small">Pertanyaan</label>
                <textarea name="__NAME__[pertanyaan]" class="form-control form-control-sm" rows="2" required></textarea>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Level</label>
                <select name="__NAME__[level]" class="form-select form-select-sm">
                    @foreach($levels as $level)
                    <option value="{{ $level->value }}">{{ $level->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label small">Hasil 1</label>
                <input type="number" step="0.01" name="__NAME__[bobot_hasil_1]" class="form-control form-control-sm" value="1">
            </div>
            <div class="col-md-1">
                <label class="form-label small">Hasil 2</label>
                <input type="number" step="0.01" name="__NAME__[bobot_hasil_2]" class="form-control form-control-sm" value="1">
            </div>
            <div class="col-md-1">
                <label class="form-label small">Risk</label>
                <input type="text" name="__NAME__[risk_default]" class="form-control form-control-sm" value="-">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Keterangan/Gap</label>
                <input type="text" name="__NAME__[keterangan_default]" class="form-control form-control-sm">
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
        'bobot_hasil_1' => (string) $i->bobot_hasil_1,
        'bobot_hasil_2' => (string) $i->bobot_hasil_2,
        'risk_default' => $i->risk_default,
        'keterangan_default' => $i->keterangan_default,
    ])->values());
    $peepoOrderData = collect($peepoCategories)->pluck('value');
@endphp
<script>
    let itemIndex = 0;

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
