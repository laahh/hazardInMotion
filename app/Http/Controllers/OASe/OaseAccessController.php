<?php

declare(strict_types=1);

namespace App\Http\Controllers\OASe;

use App\Http\Controllers\Controller;
use App\Models\OASe\OaseSite;
use App\Models\OASe\OaseUserSite;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Access & governance (PDF hlm. 4): Super Admin menugaskan role OASe +
 * site (untuk Safety Operation) ke user yang sudah ada di Admin.
 */
class OaseAccessController extends Controller
{
    private const OASE_ROLE_SLUGS = ['oase-super-admin', 'oase-assessor', 'oase-safety-operation'];

    public function index(): View
    {
        $users = User::query()
            ->with(['roles' => fn ($q) => $q->whereIn('slug', self::OASE_ROLE_SLUGS)])
            ->orderBy('name')
            ->get();

        $siteAssignments = OaseUserSite::query()->get()->groupBy('user_id');

        return view('oase.access.index', [
            'users' => $users,
            'siteAssignments' => $siteAssignments,
            'sites' => OaseSite::query()->where('is_active', true)->orderBy('name')->get(),
            'oaseRoles' => Role::query()->whereIn('slug', self::OASE_ROLE_SLUGS)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role' => ['required', 'string', 'in:oase-super-admin,oase-assessor,oase-safety-operation'],
            'sites' => ['nullable', 'array'],
            'sites.*' => ['string', 'max:20'],
        ]);

        $user = User::findOrFail($data['user_id']);

        $user->roles()->whereIn('slug', self::OASE_ROLE_SLUGS)->get()
            ->each(fn ($role) => $user->removeRole($role));
        $user->assignRole($data['role']);

        OaseUserSite::query()->where('user_id', $user->getKey())->delete();

        if ($data['role'] === 'oase-safety-operation') {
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
}
