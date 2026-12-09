@extends('layouts.masterOase')

@section('title', 'User & Access')
@section('content')
<div class="page-header">
    <div class="row">
        <div class="col-sm-8">
            <h3>User &amp; Access Permission</h3>
            <p class="text-muted mb-0">Kelola role dan site akses OASe per pengguna.</p>
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('oase.dashboard') }}">OASe &middot; Mini CA</a></li>
                <li class="breadcrumb-item active">User &amp; Access Permission</li>
            </ol>
        </div>
        <div class="col-sm-4 text-sm-end">
            <button type="button" class="btn btn-primary" onclick="editAccess('', '', '')">+ Tambah / Edit Akses</button>
        </div>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    {{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<div class="card panel-card" id="access-form-panel" style="display:none">
    <div class="card-header pb-0">
        <h5>Tetapkan Role &amp; Site</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('oase.access.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small">User</label>
                    <select name="user_id" id="access-user" class="form-select" required>
                        <option value="">Pilih user</option>
                        @foreach($allUsers as $user)
                        <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small">Role OASe</label>
                    <select name="role" id="role-select" class="form-select" required onchange="toggleSites()">
                        <option value="oase-super-admin">Super Admin</option>
                        <option value="oase-assessor">Assessor</option>
                        <option value="oase-safety-operation">Safety Operation</option>
                    </select>
                </div>
                <div class="col-12" id="sites-field">
                    <label class="form-label small d-block">Site (khusus Safety Operation)</label>
                    @foreach($sites as $site)
                    <div class="form-check form-check-inline">
                        <input type="checkbox" class="form-check-input access-site-checkbox" name="sites[]" value="{{ $site->code }}" id="site-{{ \Illuminate\Support\Str::slug($site->code) }}">
                        <label class="form-check-label" for="site-{{ \Illuminate\Support\Str::slug($site->code) }}">{{ $site->code }}</label>
                    </div>
                    @endforeach
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">Simpan Akses</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="closeAccessForm()">Batal</button>
            </div>
        </form>
    </div>
</div>

<div class="card panel-card">
    <div class="card-header pb-0">
        <h5>Daftar Pengguna ({{ $users->total() }})</h5>
        <span class="text-muted small">Role, site access, dan ringkasan izin tiap pengguna di modul OASe</span>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3 oase-toolbar">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text"><i data-feather="search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Cari nama/email..." value="{{ request('q') }}">
                </div>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-outline-secondary">Cari</button>
            </div>
            @if(request('q'))
            <div class="col-auto">
                <a href="{{ route('oase.access.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
            @endif
        </form>
        <div class="table-responsive">
            <table class="table table-bordernone table-hover align-middle table-sm">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama</th>
                        <th>Role</th>
                        <th>Site Access</th>
                        <th class="text-center">All Events</th>
                        <th class="text-center">Edit Plan</th>
                        <th class="text-center">Input Actual</th>
                        <th class="text-center">Edit CAPA</th>
                        <th class="text-center">Report BEATS</th>
                        <th class="text-center">Export Data</th>
                        <th class="text-center">View Leaderboard</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                    @php
                        $oaseRole = $user->roles->first();
                        $permSlugs = $oaseRole?->permissions->pluck('slug') ?? collect();
                        $isSuperAdmin = $oaseRole?->slug === 'oase-super-admin';
                        $userSites = $siteAssignments->get($user->id, collect())->pluck('site_code');
                        $siteAccessLabel = match(true) {
                            $oaseRole === null => '-',
                            $isSuperAdmin => 'All Sites',
                            $oaseRole->slug === 'oase-assessor' => 'Assigned Events',
                            default => $userSites->isNotEmpty() ? $userSites->implode(', ') : '-',
                        };
                    @endphp
                    <tr>
                        <td>{{ $user->id }}</td>
                        <td>{{ $user->name }}</td>
                        <td>
                            @if($oaseRole)
                            <span class="status-pill muted">{{ $oaseRole->name }}</span>
                            @else
                            <span class="text-muted small">Belum ada akses</span>
                            @endif
                        </td>
                        <td>{{ $siteAccessLabel }}</td>
                        <td class="text-center"><input type="checkbox" class="form-check-input" disabled @checked($isSuperAdmin)></td>
                        <td class="text-center"><input type="checkbox" class="form-check-input" disabled @checked($permSlugs->contains('oase.plan.manage'))></td>
                        <td class="text-center"><input type="checkbox" class="form-check-input" disabled @checked($permSlugs->contains('oase.execution.input'))></td>
                        <td class="text-center"><input type="checkbox" class="form-check-input" disabled @checked($permSlugs->contains('oase.capa.manage'))></td>
                        <td class="text-center"><input type="checkbox" class="form-check-input" disabled @checked($permSlugs->contains('oase.beats.manage'))></td>
                        <td class="text-center"><input type="checkbox" class="form-check-input" disabled @checked($isSuperAdmin)></td>
                        <td class="text-center"><input type="checkbox" class="form-check-input" disabled @checked($permSlugs->contains('oase.leaderboard.view'))></td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline-primary"
                                onclick="editAccess('{{ $user->id }}', '{{ $oaseRole->slug ?? '' }}', '{{ $userSites->implode(',') }}')">Edit</button>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="12" class="text-center text-muted">Belum ada pengguna.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    </div>
</div>
@endsection

@section('scripts')
<script>
    function toggleSites() {
        const isSafetyOp = document.getElementById('role-select').value === 'oase-safety-operation';
        document.getElementById('sites-field').style.display = isSafetyOp ? '' : 'none';
    }

    function openAccessForm() {
        const panel = document.getElementById('access-form-panel');
        panel.style.display = '';
        panel.scrollIntoView({ behavior: 'smooth' });
    }

    function closeAccessForm() {
        document.getElementById('access-form-panel').style.display = 'none';
    }

    function editAccess(userId, role, sites) {
        document.getElementById('access-user').value = userId;
        document.getElementById('role-select').value = role || 'oase-super-admin';
        const siteCodes = sites ? sites.split(',') : [];
        document.querySelectorAll('.access-site-checkbox').forEach(function (cb) {
            cb.checked = siteCodes.includes(cb.value);
        });
        toggleSites();
        openAccessForm();
    }

    toggleSites();
</script>
@endsection
