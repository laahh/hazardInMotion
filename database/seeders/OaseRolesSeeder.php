<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Services\OASe\OasePermissionCatalog;
use Illuminate\Database\Seeder;

/**
 * Role & permission modul OASe (PDF hlm. 4 "Role and access control").
 * Idempotent: aman dijalankan ulang (updateOrCreate).
 *
 * Sejak akses OASe jadi permission-based (lihat OaseAccessScope,
 * EnsureOasePermission), 3 role bawaan ini cuma "preset" — Super Admin bisa
 * menambah role OASe baru lewat /oase/access dengan kombinasi permission
 * bebas lewat OaseAccessController::storeRole().
 */
class OaseRolesSeeder extends Seeder
{
    /** @var array<string, list<string>> */
    private const ROLE_PERMISSIONS = [
        'oase-super-admin' => [
            'oase.plan.manage',
            'oase.execution.input',
            'oase.beats.manage',
            'oase.capa.manage',
            'oase.improvement.manage',
            'oase.analytics.view',
            'oase.leaderboard.view',
            'oase.access.manage',
            'oase.checklist.manage',
            'oase.events.view-all',
            'oase.sites.all',
        ],
        'oase-assessor' => [
            'oase.execution.input',
            'oase.beats.manage',
            'oase.analytics.view',
            'oase.leaderboard.view',
            // Sites tidak dibatasi, tapi TANPA 'oase.events.view-all' —
            // dikombinasikan dengan 'oase.execution.input' di OaseAccessScope,
            // ini berarti dibatasi ke event yang assessor_user_id-nya dirinya sendiri.
            'oase.sites.all',
        ],
        'oase-safety-operation' => [
            'oase.capa.manage',
            'oase.improvement.manage',
            'oase.analytics.view',
            'oase.leaderboard.view',
            // Sengaja TANPA 'oase.sites.all' -> dibatasi ke site yang
            // ditugaskan lewat oase_user_sites (lihat OaseAccessScope::allowedSites()).
        ],
    ];

    private const ROLE_NAMES = [
        'oase-super-admin' => 'OASe Super Admin',
        'oase-assessor' => 'OASe Assessor',
        'oase-safety-operation' => 'OASe Safety Operation',
    ];

    public function run(): void
    {
        foreach (OasePermissionCatalog::PERMISSIONS as $slug => $label) {
            Permission::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $label, 'description' => $label]
            );
        }

        foreach (self::ROLE_PERMISSIONS as $roleSlug => $permissionSlugs) {
            $role = Role::query()->updateOrCreate(
                ['slug' => $roleSlug],
                ['name' => self::ROLE_NAMES[$roleSlug], 'description' => self::ROLE_NAMES[$roleSlug]]
            );

            foreach ($permissionSlugs as $permissionSlug) {
                $role->assignPermission($permissionSlug);
            }
        }
    }
}
