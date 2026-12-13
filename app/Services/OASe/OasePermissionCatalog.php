<?php

declare(strict_types=1);

namespace App\Services\OASe;

/**
 * Satu-satunya sumber kebenaran daftar permission modul OASe — dipakai oleh
 * OaseRolesSeeder (buat Permission rows + default role bawaan) dan
 * OaseAccessController (form buat/edit role kustom), supaya daftarnya tidak
 * didefinisikan dua kali di tempat berbeda.
 *
 * 'oase.events.view-all' dan 'oase.sites.all' bukan permission "fitur" biasa,
 * tapi SCOPE: dipakai OaseAccessScope buat tentukan apakah user dibatasi ke
 * event miliknya sendiri (assessor-like) dan/atau ke site yang ditugaskan
 * (safety-operation-like). Tanpa dua ini, akses defaultnya paling restriktif.
 */
final class OasePermissionCatalog
{
    /** @var array<string, string> slug => label Indonesia untuk UI/seeder */
    public const PERMISSIONS = [
        'oase.analytics.view' => 'Lihat Overview & Analytics',
        'oase.plan.manage' => 'Kelola Event Planner (buat/edit event)',
        'oase.execution.input' => 'Input Aktualisasi & Finding (Execution Tracker)',
        'oase.capa.manage' => 'Update/Tutup CAPA (Findings & CAPA)',
        'oase.improvement.manage' => 'Update Due Date Perbaikan Berkelanjutan (PIC)',
        'oase.beats.manage' => 'Registrasi & Laporkan BEATS',
        'oase.leaderboard.view' => 'Lihat Leaderboard',
        'oase.access.manage' => 'Kelola User, Role & Akses',
        'oase.checklist.manage' => 'Kelola Master Checklist (bank pertanyaan assessment)',
        'oase.events.view-all' => 'Lihat semua event (bukan hanya event miliknya sendiri)',
        'oase.sites.all' => 'Akses semua site (tidak dibatasi per site)',
    ];

    /** Prefix slug role kustom modul OASe — dipakai buat query "role apa saja yang termasuk OASe". */
    public const ROLE_SLUG_PREFIX = 'oase-';
}
