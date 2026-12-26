<?php

namespace App\Http\Middleware;

use App\Tenancy\ResolveTenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireApiAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user()?->fresh();
        abort_unless($user?->is_active && ! $user->must_change_password
            && app(ResolveTenant::class)->assignmentFor($user), 403);

        return $next($request);
    }
}
