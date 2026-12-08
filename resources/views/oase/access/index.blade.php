@extends('layouts.masterOase')

@section('title', 'User & Access')
@section('content')
<x-oase-page-title title="OASe · Mini CA" pagetitle="User & Access Permission" />

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header pb-0">
                <h5>Tetapkan Role &amp; Site</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('oase.access.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small">User</label>
                        <select name="user_id" class="form-select" required>
                            <option value="">Pilih user</option>
                            @foreach($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Role OASe</label>
                        <select name="role" id="role-select" class="form-select" required onchange="toggleSites()">
                            <option value="oase-super-admin">Super Admin</option>
                            <option value="oase-assessor">Assessor</option>
                            <option value="oase-safety-operation">Safety Operation</option>
                        </select>
                    </div>
                    <div class="mb-2" id="sites-field">
                        <label class="form-label small">Site (khusus Safety Operation)</label>
                        @foreach($sites as $site)
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" name="sites[]" value="{{ $site->code }}" id="site-{{ \Illuminate\Support\Str::slug($site->code) }}">
                            <label class="form-check-label" for="site-{{ \Illuminate\Support\Str::slug($site->code) }}">{{ $site->code }}</label>
                        </div>
                        @endforeach
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Simpan Akses</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header pb-0">
                <h5>Daftar Akses OASe</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle">
                        <thead class="table-light">
                            <tr><th>User</th><th>Role OASe</th><th>Site</th></tr>
                        </thead>
                        <tbody>
                            @forelse($users as $user)
                            @php $oaseRole = $user->roles->first(); @endphp
                            @continue(!$oaseRole)
                            <tr>
                                <td>{{ $user->name }}</td>
                                <td><span class="badge badge-secondary">{{ $oaseRole->name }}</span></td>
                                <td>
                                    @foreach($siteAssignments->get($user->id, collect()) as $userSite)
                                    <span class="badge badge-light border">
                                        {{ $userSite->site_code }}
                                        <form method="POST" action="{{ route('oase.access.destroy', $userSite) }}" class="d-inline" onsubmit="return confirm('Hapus assignment site ini?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-link text-danger p-0 ms-1">&times;</button>
                                        </form>
                                    </span>
                                    @endforeach
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="3" class="text-center text-muted">Belum ada user dengan role OASe.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function toggleSites() {
        const isSafetyOp = document.getElementById('role-select').value === 'oase-safety-operation';
        document.getElementById('sites-field').style.display = isSafetyOp ? '' : 'none';
    }
    toggleSites();
</script>
@endsection
