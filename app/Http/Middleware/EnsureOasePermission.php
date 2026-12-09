<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOasePermission
{
    /**
     * Usage: ->middleware('oase.permission:oase.plan.manage,oase.capa.manage')
     * Allows access if the user has ANY of the given permission slugs.
     * Tanpa argumen: cukup punya permission OASe apa saja (gerbang modul).
     */
    public function handle(Request $request, Closure $next, string ...$permissionSlugs): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403, 'Anda harus login untuk mengakses modul OASe.');
        }

        if ($permissionSlugs === []) {
            $hasAnyOasePermission = $user->roles()
                ->whereHas('permissions', fn ($q) => $q->where('slug', 'like', 'oase.%'))
                ->exists();

            abort_unless($hasAnyOasePermission, 403, 'Anda tidak memiliki akses ke modul OASe.');

            return $next($request);
        }

        foreach ($permissionSlugs as $slug) {
            if ($user->hasPermission($slug)) {
                return $next($request);
            }
        }

        abort(403, 'Anda tidak memiliki akses ke halaman OASe ini.');
    }
}
