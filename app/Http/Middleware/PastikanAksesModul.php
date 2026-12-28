<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Akses\AksesModul;
use App\Support\Audit\JejakAudit;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Penjaga terpusat di grup `web`: rute yang tercantum di config/akses_modul.php wajib
 * login dan punya role modulnya, walau berkas rutenya lupa memasang middleware auth.
 *
 * Yang dicocokkan URI rute hasil routing (bukan path mentah), jadi tidak bisa diakali
 * dengan variasi penulisan URL.
 */
final class PastikanAksesModul
{
    public function handle(Request $request, Closure $next): Response
    {
        $uri = (string) $request->route()?->uri();
        $modul = AksesModul::modulUntuk($uri, $request->method());
        if ($modul === null) {
            return $next($request);
        }

        $user = $request->user();
        if ($user === null) {
            throw new AuthenticationException(redirectTo: route('login'));
        }

        if (! AksesModul::boleh($user, $modul)) {
            JejakAudit::catat('akses.ditolak', ['modul' => $modul, 'metode' => $request->method(), 'uri' => $uri]);
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
