<?php

namespace App\Http\Responses;

use App\Enums\AccessRole;
use App\Tenancy\ResolveTenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;

final readonly class AuthenticatedRedirect implements LoginResponse, TwoFactorLoginResponse
{
    public function __construct(private ResolveTenant $resolver) {}

    public function toResponse($request)
    {
        $guard = Auth::guard('web');
        $user = $guard->user()?->fresh();
        if (! $user?->is_active) {
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages(['email' => trans('auth.failed')]);
        }

        $guard->setUser($user);
        $request->session()->put('password_hash_web', $guard->hashPasswordForCookie($user->getAuthPassword()));
        $request->session()->forget(['login.id', 'login.remember', 'login.fingerprint']);
        $url = $this->destination($request);

        if ($request->wantsJson()) {
            return $request->routeIs('two-factor.login.store')
                ? response()->noContent()->header('Location', $url)
                : response()->json(['two_factor' => false, 'redirect' => $url]);
        }

        return redirect()->to($url);
    }

    public function destination(Request $request): string
    {
        $request->session()->forget('url.intended');
        if ($request->user()->must_change_password) {
            return route('access.password');
        }

        return route(match ($this->resolver->resolve()?->role) {
            AccessRole::Owner, AccessRole::Employee => 'inventory.dashboard',
            AccessRole::SuperAdmin => 'platform.home',
            null => 'access.unavailable',
        });
    }
}
