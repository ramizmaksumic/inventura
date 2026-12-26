<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RejectInactiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        // Until the flags migration is deployed, legacy rows have no is_active attribute.
        if (! $request->routeIs('logout', 'landing') && $request->user()?->is_active === false) {
            abort(403);
        }

        return $next($request);
    }
}
