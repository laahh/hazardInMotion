<?php

declare(strict_types=1);

namespace App\Services\OASe;

use App\Models\OASe\OaseUserSite;
use App\Models\User;

/**
 * Scoping akses berdasar role OASe (PDF hlm. 4):
 * - Super Admin: semua site, semua event.
 * - Assessor: hanya event yang di-assign ke dirinya (bukan site).
 * - Safety Operation: hanya site yang ditugaskan lewat oase_user_sites.
 */
final class OaseAccessScope
{
    public function __construct(private readonly User $user)
    {
    }

    public function isSuperAdmin(): bool
    {
        return $this->user->hasRole('oase-super-admin');
    }

    public function isAssessor(): bool
    {
        return $this->user->hasRole('oase-assessor');
    }

    public function isSafetyOperation(): bool
    {
        return $this->user->hasRole('oase-safety-operation');
    }

    /** @return list<string>|null null = semua site (tidak dibatasi). */
    public function allowedSites(): ?array
    {
        if ($this->isSuperAdmin() || !$this->isSafetyOperation()) {
            return null;
        }

        return OaseUserSite::query()
            ->where('user_id', $this->user->getKey())
            ->pluck('site_code')
            ->all();
    }

    /** True kalau query event harus dibatasi ke assessor_user_id milik user ini. */
    public function restrictedToOwnEvents(): bool
    {
        return $this->isAssessor() && !$this->isSuperAdmin();
    }
}
