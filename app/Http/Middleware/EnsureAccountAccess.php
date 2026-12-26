<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Tenancy\ResolveTenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\FailedTwoFactorLoginResponse;
use Laravel\Jetstream\Http\Middleware\AuthenticateSession;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnsureAccountAccess
{
    public function __construct(private AuthenticateSession $sessions, private ResolveTenant $resolver) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('logout')) {
            return $next($request);
        }

        // Check before Fortify consumes a recovery code or establishes a session.
        $guard = Auth::guard('web');
        if ($request->routeIs('two-factor.login.store')) {
            $pending = User::find($request->session()->get('login.id'));
            if (! $pending?->is_active || ! hash_equals(
                $guard->hashPasswordForCookie($pending->getAuthPassword()),
                $request->session()->get('login.fingerprint', '')
            )) {
                $request->session()->forget(['login.id', 'login.remember', 'login.fingerprint']);

                return app(FailedTwoFactorLoginResponse::class)->toResponse($request);
            }
        }

        if (! $guard->check()) {
            return $next($request);
        }

        $user = $guard->user()->fresh();
        if (! $user?->is_active) {
            $guard->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->noContent(403);
        }

        $guard->setUser($user);

        return $this->sessions->handle($request, function (Request $request) use ($user, $next) {
            if ($user->must_change_password) {
                return $request->routeIs('access.password', 'access.password.update')
                    ? $next($request)
                    : $this->refuse($request, 'access.password');
            }

            if (! $request->routeIs('dashboard', 'access.unavailable', 'landing')
                && ! $this->resolver->resolve()) {
                return $this->refuse($request, 'access.unavailable');
            }

            return $next($request);
        });
    }

    private function refuse(Request $request, string $route): Response
    {
        if ($request->expectsJson() || $request->hasHeader('X-Livewire')) {
            return response()->json(['redirect' => route($route)], 403);
        }

        return redirect()->route($route);
    }
}
