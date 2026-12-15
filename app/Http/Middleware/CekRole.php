<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi halaman berdasarkan role pengguna (SRS 5.1.3 b).
 * Pemakaian di route: ->middleware('role:admin') atau ->middleware('role:admin,kasir')
 */
class CekRole
{
    public function handle(Request $request, Closure $next, string ...$role): Response
    {
        if (! in_array($request->user()?->role, $role, true)) {
            abort(403);
        }

        return $next($request);
    }
}
