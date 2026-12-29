<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Batasi akses route berdasarkan kolom users.role ('Admin'/'Petugas').
 * Role di luar daftar parameter (atau tanpa role) ditolak 403.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $role = $request->user()?->role;

        abort_unless($role !== null && in_array($role, $roles, true), 403);

        return $next($request);
    }
}
