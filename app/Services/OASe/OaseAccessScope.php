<?php

declare(strict_types=1);

namespace App\Services\OASe;

use App\Models\OASe\OaseUserSite;
use App\Models\User;

/**
 * Scoping akses berdasar PERMISSION OASe (bukan slug role lagi, sejak role
 * OASe bisa dibuat bebas lewat OaseAccessController::storeRole()):
 * - 'oase.sites.all' ada -> semua site. Tidak ada -> dibatasi ke site yang
 *   ditugaskan lewat oase_user_sites (pola "Safety Operation").
 * - Dibatasi ke event/finding miliknya sendiri hanya kalau role itu PUNYA
 *   'oase.execution.input' (berarti dia benar-benar mengeksekusi event,
 *   bukan cuma mereview CAPA) TAPI TIDAK punya 'oase.events.view-all'
 *   (pola "Assessor"). Role yang tidak execution sama sekali (mis. Safety
 *   Operation) tidak relevan dengan sumbu ini -> tidak dibatasi oleh ownership,
 *   cukup dibatasi oleh site di atas.
 */
final class OaseAccessScope
{
    public function __construct(private readonly User $user)
    {
    }

    public function hasUnrestrictedSites(): bool
    {
        return $this->user->hasPermission('oase.sites.all');
    }

    public function hasUnrestrictedEvents(): bool
    {
        return $this->user->hasPermission('oase.events.view-all');
    }

    /** @return list<string>|null null = semua site (tidak dibatasi). */
    public function allowedSites(): ?array
    {
        if ($this->hasUnrestrictedSites()) {
            return null;
        }

        return OaseUserSite::query()
            ->where('user_id', $this->user->getKey())
            ->pluck('site_code')
            ->all();
    }

    /** True kalau query event/finding harus dibatasi ke assessor_user_id milik user ini. */
    public function restrictedToOwnEvents(): bool
    {
        return $this->user->hasPermission('oase.execution.input') && ! $this->hasUnrestrictedEvents();
    }
}
