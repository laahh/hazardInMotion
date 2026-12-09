<?php

declare(strict_types=1);

namespace App\Http\Controllers\OASe;

use App\Enums\OaseSiteCode;
use App\Http\Controllers\Controller;
use App\Models\OASe\OaseUserSite;
use App\Models\Role;
use App\Models\User;
use App\Services\OASe\OasePermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Access & governance (PDF hlm. 4): Super Admin menugaskan role OASe + site
 * (untuk role yang dibatasi per site) ke user yang sudah ada di Admin, dan
 * sejak permission-based access (lihat OaseAccessScope, EnsureOasePermission)
 * juga bisa membuat role OASe baru sendiri dengan kombinasi permission bebas
 * — tidak lagi terbatas ke 3 role bawaan.
 */
class OaseAccessController extends Controller
{
    public function index(Request $request): View
    {
        $oaseRoles = Role::query()
            ->where('slug', 'like', OasePermissionCatalog::ROLE_SLUG_PREFIX.'%')
            ->with('permissions')
            ->orderBy('name')
            ->get();

        $oaseRoleSlugs = $oaseRoles->pluck('slug')->all();

        // Tanpa pencarian: cuma user yang sudah punya role OASe (daftar tidak
        // banjir 684 user). Dengan pencarian: cari ke SEMUA user (termasuk yang
        // belum punya akses sama sekali), supaya Super Admin bisa menemukan &
        // langsung assign role lewat tombol Edit di baris hasil pencarian itu.
        $users = User::query()
            ->with(['roles' => fn ($q) => $q->whereIn('slug', $oaseRoleSlugs)->with('permissions')])
            ->when(
                $request->filled('q'),
                fn ($q) => $q->where(fn ($qq) => $qq
                    ->where('name', 'like', '%'.$request->query('q').'%')
                    ->orWhere('email', 'like', '%'.$request->query('q').'%')),
                fn ($q) => $q->whereHas('roles', fn ($rq) => $rq->whereIn('slug', $oaseRoleSlugs))
            )
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        $siteAssignments = OaseUserSite::query()
            ->whereIn('user_id', $users->pluck('id'))
            ->get()
            ->groupBy('user_id');

        return view('oase.access.index', [
            'users' => $users,
            'allUsers' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
            'siteAssignments' => $siteAssignments,
            'sites' => OaseSiteCode::options(),
            'oaseRoles' => $oaseRoles,
            'permissionCatalog' => OasePermissionCatalog::PERMISSIONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $oaseRoleSlugs = Role::query()
            ->where('slug', 'like', OasePermissionCatalog::ROLE_SLUG_PREFIX.'%')
            ->pluck('slug')
            ->all();

        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role' => ['required', 'string', Rule::in($oaseRoleSlugs)],
            'sites' => ['nullable', 'array'],
            'sites.*' => ['string', 'max:20'],
        ]);

        $user = User::findOrFail($data['user_id']);
        $role = Role::where('slug', $data['role'])->firstOrFail();

        $user->roles()->whereIn('slug', $oaseRoleSlugs)->get()
            ->each(fn ($oldRole) => $user->removeRole($oldRole));
        $user->assignRole($role);

        OaseUserSite::query()->where('user_id', $user->getKey())->delete();

        if (! $role->hasPermission('oase.sites.all')) {
            foreach ($data['sites'] ?? [] as $siteCode) {
                OaseUserSite::query()->create([
                    'user_id' => $user->getKey(),
                    'site_code' => $siteCode,
                    'assigned_by' => $request->user()->name,
                ]);
            }
        }

        return redirect()->route('oase.access.index')->with('success', "Akses OASe untuk {$user->name} berhasil disimpan.");
    }

    public function destroy(OaseUserSite $userSite): RedirectResponse
    {
        $userSite->delete();

        return redirect()->route('oase.access.index')->with('success', 'Site assignment berhasil dihapus.');
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(array_keys(OasePermissionCatalog::PERMISSIONS))],
        ]);

        $slug = OasePermissionCatalog::ROLE_SLUG_PREFIX.Str::slug($data['name']);
        abort_if(Role::where('slug', $slug)->exists(), 422, "Role dengan nama serupa (\"{$slug}\") sudah ada.");

        $role = Role::create([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['name'],
        ]);

        foreach ($data['permissions'] ?? [] as $permissionSlug) {
            $role->assignPermission($permissionSlug);
        }

        return redirect()->route('oase.access.index')->with('success', "Role \"{$role->name}\" berhasil dibuat.");
    }

    public function updateRole(Request $request, Role $role): RedirectResponse
    {
        abort_unless(str_starts_with($role->slug, OasePermissionCatalog::ROLE_SLUG_PREFIX), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(array_keys(OasePermissionCatalog::PERMISSIONS))],
        ]);

        $role->fill(['name' => $data['name'], 'description' => $data['name']])->save();

        $validSlugs = array_keys(OasePermissionCatalog::PERMISSIONS);
        $selected = $data['permissions'] ?? [];

        foreach ($validSlugs as $permissionSlug) {
            in_array($permissionSlug, $selected, true)
                ? $role->assignPermission($permissionSlug)
                : $role->removePermission($permissionSlug);
        }

        return redirect()->route('oase.access.index')->with('success', "Role \"{$role->name}\" berhasil diperbarui.");
    }

    public function destroyRole(Role $role): RedirectResponse
    {
        abort_unless(str_starts_with($role->slug, OasePermissionCatalog::ROLE_SLUG_PREFIX), 404);

        $userCount = $role->users()->count();
        abort_if($userCount > 0, 422, "Role \"{$role->name}\" masih dipakai {$userCount} pengguna — pindahkan mereka ke role lain dulu sebelum menghapus.");

        $role->permissions()->detach();
        $role->delete();

        return redirect()->route('oase.access.index')->with('success', "Role \"{$role->name}\" berhasil dihapus.");
    }
}
