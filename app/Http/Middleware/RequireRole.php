<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        abort_unless($request->user() && in_array($request->user()->role, $roles, true), 403);

        if ($request->user()->role === 'driver') {
            $driver = $request->user()->driver;
            abort_unless($driver && $driver->status === 'active' && ! $driver->archived_at, 403);
        }

        return $next($request);
    }
}
