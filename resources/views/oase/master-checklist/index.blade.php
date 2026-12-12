@extends('layouts.masterOase')

@section('title', 'Master Checklist')
@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-sm-8">
            <h3>Master Checklist</h3>
            <p class="text-muted mb-0">Bank pertanyaan PEEPO (People/Equipment/Environment/Procedure/Organization) sebagai template, mis. "Mini CA".</p>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('oase.dashboard') }}">OASe &middot; Mini CA</a></li>
                <li class="breadcrumb-item active">Master Checklist</li>
            </ol>
        </div>
        <div class="col-sm-4 text-sm-end">
            <button type="button" class="btn btn-primary" onclick="document.getElementById('create-form-panel').style.display=''; document.getElementById('create-form-panel').scrollIntoView({behavior:'smooth'});">+ Master Checklist Baru</button>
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

<div class="card panel-card" id="create-form-panel" style="display:none">
    <div class="card-header pb-0">
        <h5>Master Checklist Baru</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('oase.master-checklist.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-5">
                    <label class="form-label small">Nama</label>
                    <input type="text" name="name" class="form-control" placeholder="mis. Mini CA" required>
                </div>
                <div class="col-md-7">
                    <label class="form-label small">Deskripsi</label>
                    <input type="text" name="description" class="form-control" placeholder="Opsional">
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">Simpan &amp; Lanjut Isi Pertanyaan</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('create-form-panel').style.display='none';">Batal</button>
            </div>
        </form>
    </div>
</div>

<div class="card panel-card">
    <div class="card-header pb-0">
        <h5>Daftar Master Checklist ({{ $checklists->total() }})</h5>
        <span class="text-muted small">Klik Edit untuk mengisi/mengubah daftar pertanyaan per kategori PEEPO</span>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3 oase-toolbar">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i data-feather="search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Cari nama..." value="{{ request('q') }}">
                </div>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-outline-secondary">Cari</button>
            </div>
            @if(request('q'))
            <div class="col-auto">
                <a href="{{ route('oase.master-checklist.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
            @endif
        </form>
        <div class="table-responsive">
            <table class="table table-bordernone table-hover align-middle table-sm">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Deskripsi</th>
                        <th class="text-center">Jumlah Pertanyaan</th>
                        <th class="text-center">Status</th>
                        <th>Dibuat Oleh</th>
                        <th style="width:140px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($checklists as $checklist)
                    <tr>
                        <td><strong>{{ $checklist->name }}</strong></td>
                        <td class="text-muted small">{{ $checklist->description ?: '—' }}</td>
                        <td class="text-center">{{ $checklist->items_count }}</td>
                        <td class="text-center">
                            @if($checklist->is_active)
                            <span class="status-pill ok">Aktif</span>
                            @else
                            <span class="status-pill muted">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-muted small">{{ $checklist->created_by ?: '—' }}</td>
                        <td>
                            <a href="{{ route('oase.master-checklist.edit', $checklist) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="POST" action="{{ route('oase.master-checklist.destroy', $checklist) }}" class="d-inline js-delete-checklist-form" data-name="{{ $checklist->name }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center text-muted">Belum ada Master Checklist.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $checklists->links() }}
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.querySelectorAll('.js-delete-checklist-form').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!confirm('Hapus Master Checklist "' + form.dataset.name + '" beserta seluruh pertanyaannya?')) {
                e.preventDefault();
            }
        });
    });
</script>
@endsection
