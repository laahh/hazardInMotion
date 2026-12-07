<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Role & permission modul OASe (PDF hlm. 4 "Role and access control").
 * Idempotent: aman dijalankan ulang (updateOrCreate).
 */
class OaseRolesSeeder extends Seeder
{
    private const PERMISSIONS = [
        'oase.plan.manage' => 'Create/edit Event Planner (OASe)',
        'oase.execution.input' => 'Input actual & finding (OASe)',
        'oase.beats.manage' => 'Register & report BEATS (OASe)',
        'oase.capa.manage' => 'Update/close CAPA (OASe)',
        'oase.analytics.view' => 'View Overview & Analytics (OASe)',
        'oase.leaderboard.view' => 'View Leaderboard (OASe)',
        'oase.access.manage' => 'Manage user/role/site assignment (OASe)',
    ];

    /** @var array<string, list<string>> */
    private const ROLE_PERMISSIONS = [
        'oase-super-admin' => [
            'oase.plan.manage',
            'oase.execution.input',
            'oase.beats.manage',
            'oase.capa.manage',
            'oase.analytics.view',
            'oase.leaderboard.view',
            'oase.access.manage',
        ],
        'oase-assessor' => [
            'oase.execution.input',
            'oase.beats.manage',
            'oase.analytics.view',
            'oase.leaderboard.view',
        ],
        'oase-safety-operation' => [
            'oase.capa.manage',
            'oase.analytics.view',
            'oase.leaderboard.view',
        ],
    ];

    private const ROLE_NAMES = [
        'oase-super-admin' => 'OASe Super Admin',
        'oase-assessor' => 'OASe Assessor',
        'oase-safety-operation' => 'OASe Safety Operation',
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as $slug => $description) {
            Permission::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $description, 'description' => $description]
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
