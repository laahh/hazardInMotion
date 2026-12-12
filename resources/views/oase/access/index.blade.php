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
        <div class="col-sm-4 text-sm-end d-flex gap-2 justify-content-sm-end">
            <button type="button" class="btn btn-outline-primary" onclick="resetRoleForm(); openRoleForm();">+ Role Baru</button>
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

{{--
    Panel kelola role OASe: Super Admin bisa bikin role baru dengan kombinasi
    permission bebas (lihat OasePermissionCatalog), bukan terbatas ke 3 role
    bawaan lagi. Role baru otomatis muncul di dropdown "Role OASe" di bawah
    begitu disimpan (lihat OaseAccessController::storeRole()).
--}}
<div class="card panel-card">
    <div class="card-header pb-0">
        <h5>Role OASe</h5>
        <span class="text-muted small">Daftar role &amp; kombinasi permission-nya &mdash; akses ke tiap halaman OASe benar-benar mengikuti ini</span>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordernone table-hover align-middle table-sm">
                <thead>
                    <tr>
                        <th>Role</th>
                        <th>Permission</th>
                        <th style="width:110px">Dipakai</th>
                        <th style="width:140px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($oaseRoles as $role)
                    @php $userCountForRole = $role->users()->count(); @endphp
                    <tr>
                        <td><strong>{{ $role->name }}</strong><br><span class="text-muted small">{{ $role->slug }}</span></td>
                        <td>
                            @forelse($role->permissions as $permission)
                            <span class="status-pill muted">{{ $permissionCatalog[$permission->slug] ?? $permission->slug }}</span>
                            @empty
                            <span class="text-muted small">&mdash; Tanpa permission &mdash;</span>
                            @endforelse
                        </td>
                        <td>{{ $userCountForRole }} user</td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline-primary js-edit-role"
                                data-id="{{ $role->id }}" data-name="{{ $role->name }}"
                                data-permissions="{{ $role->permissions->pluck('slug')->implode(',') }}">Edit</button>
                            <form method="POST" action="{{ route('oase.access.roles.destroy', $role) }}" class="d-inline js-delete-role-form"
                                data-name="{{ $role->name }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" @disabled($userCountForRole > 0)>Hapus</button>
                            </form>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card panel-card" id="role-form-panel" style="display:none">
    <div class="card-header pb-0">
        <h5 id="role-form-title">Tambah Role OASe</h5>
    </div>
    <div class="card-body">
        <form method="POST" id="role-form" action="{{ route('oase.access.roles.store') }}">
            @csrf
            <input type="hidden" name="_method" id="role-form-method" value="POST">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small">Nama Role</label>
                    <input type="text" name="name" id="role-name" class="form-control" placeholder="mis. Site Supervisor" required>
                </div>
            </div>
            <div class="mt-3">
                <label class="form-label small d-block">Permission</label>
                <div class="row g-2">
                    @foreach($permissionCatalog as $slug => $label)
                    <div class="col-md-6">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input role-permission-checkbox" name="permissions[]" value="{{ $slug }}" id="perm-{{ \Illuminate\Support\Str::slug($slug) }}">
                            <label class="form-check-label small" for="perm-{{ \Illuminate\Support\Str::slug($slug) }}">{{ $label }}</label>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">Simpan Role</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="closeRoleForm()">Batal</button>
            </div>
        </form>
    </div>
</div>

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
                        @foreach($oaseRoles as $role)
                        <option value="{{ $role->slug }}" data-sites-all="{{ $role->permissions->contains('slug', 'oase.sites.all') ? '1' : '0' }}">{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12" id="sites-field">
                    <label class="form-label small d-block">Site (khusus role yang dibatasi per site)</label>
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
                            default => collect([
                                $permSlugs->contains('oase.sites.all')
                                    ? 'All Sites'
                                    : ($userSites->isNotEmpty() ? $userSites->implode(', ') : 'Belum ada site'),
                                $permSlugs->contains('oase.execution.input') && !$permSlugs->contains('oase.events.view-all')
                                    ? 'Assigned Events Only'
                                    : null,
                            ])->filter()->implode(' &middot; '),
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
                        <td>{!! $siteAccessLabel !!}</td>
                        <td class="text-center"><input type="checkbox" class="form-check-input" disabled @checked($permSlugs->contains('oase.events.view-all'))></td>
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
        const select = document.getElementById('role-select');
        const option = select.selectedOptions[0];
        const sitesAll = option ? option.dataset.sitesAll === '1' : false;
        document.getElementById('sites-field').style.display = sitesAll ? 'none' : '';
    }

    function openAccessForm() {
        const panel = document.getElementById('access-form-panel');
        panel.style.display = '';
        // Select2 di-init ulang di sini (bukan cuma sekali saat halaman
        // dimuat) karena panel ini "display:none" saat itu — ukurannya baru
        // benar setelah kontainernya kelihatan.
        window.oaseSelect2(panel);
        panel.scrollIntoView({ behavior: 'smooth' });
    }

    function closeAccessForm() {
        document.getElementById('access-form-panel').style.display = 'none';
    }

    function editAccess(userId, role, sites) {
        document.getElementById('access-user').value = userId;
        document.getElementById('role-select').value = role || document.getElementById('role-select').options[0]?.value || '';
        const siteCodes = sites ? sites.split(',') : [];
        document.querySelectorAll('.access-site-checkbox').forEach(function (cb) {
            cb.checked = siteCodes.includes(cb.value);
        });
        toggleSites();
        openAccessForm();
    }

    function openRoleForm() {
        const panel = document.getElementById('role-form-panel');
        panel.style.display = '';
        panel.scrollIntoView({ behavior: 'smooth' });
    }

    function closeRoleForm() {
        document.getElementById('role-form-panel').style.display = 'none';
    }

    function resetRoleForm() {
        document.getElementById('role-form-title').textContent = 'Tambah Role OASe';
        document.getElementById('role-form').action = @json(route('oase.access.roles.store'));
        document.getElementById('role-form-method').value = 'POST';
        document.getElementById('role-name').value = '';
        document.querySelectorAll('.role-permission-checkbox').forEach((cb) => cb.checked = false);
    }

    const roleStoreUrl = @json(route('oase.access.roles.store'));

    function editRole(id, name, permissions) {
        document.getElementById('role-form-title').textContent = 'Edit Role: ' + name;
        document.getElementById('role-form').action = roleStoreUrl + '/' + id;
        document.getElementById('role-form-method').value = 'PUT';
        document.getElementById('role-name').value = name;
        document.querySelectorAll('.role-permission-checkbox').forEach((cb) => {
            cb.checked = permissions.includes(cb.value);
        });
        openRoleForm();
    }

    document.querySelectorAll('.js-edit-role').forEach((btn) => {
        btn.addEventListener('click', () => {
            const permissions = btn.dataset.permissions ? btn.dataset.permissions.split(',') : [];
            editRole(btn.dataset.id, btn.dataset.name, permissions);
        });
    });

    document.querySelectorAll('.js-delete-role-form').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!confirm('Hapus role ' + form.dataset.name + '? Hanya bisa kalau sudah tidak dipakai user manapun.')) {
                e.preventDefault();
            }
        });
    });

    toggleSites();
</script>
@endsection
