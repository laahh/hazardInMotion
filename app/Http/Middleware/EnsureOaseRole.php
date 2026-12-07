<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOaseRole
{
    /**
     * Usage: ->middleware('oase.role:oase-super-admin,oase-assessor')
     * Allows access if the user has ANY of the given role slugs.
     */
    public function handle(Request $request, Closure $next, string ...$roleSlugs): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403, 'Anda harus login untuk mengakses modul OASe.');
        }

        if ($roleSlugs === []) {
            return $next($request);
        }

        foreach ($roleSlugs as $slug) {
            if ($user->hasRole($slug)) {
                return $next($request);
            }
        }

        abort(403, 'Anda tidak memiliki akses ke halaman OASe ini.');
    }
}
