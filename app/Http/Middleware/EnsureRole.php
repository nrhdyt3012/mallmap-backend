<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Pemakaian: ->middleware('role:admin,superadmin')
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        abort_unless(in_array($request->user()?->role, $roles, true), 403, 'Anda tidak punya akses untuk tindakan ini');

        return $next($request);
    }
}
