<?php

namespace App\Providers;

use App\Http\Middleware\EnsureAccountAccess;
use App\Http\Middleware\RejectInactiveAccount;
use App\Http\Middleware\RequireTenant;
use App\Http\Responses\AuthenticatedRedirect;
use App\Http\Responses\ResetLinkResponse;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetResponse as FailedReset;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Laravel\Fortify\Http\Responses\FailedPasswordResetResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Laravel\Fortify\Fortify;
use Livewire\Livewire;

final class AccessControlServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RejectInactiveAccount::class, EnsureAccountAccess::class);
        $this->app->bind(FailedReset::class, static fn () => new FailedPasswordResetResponse('passwords.token'));
        $this->app->bind(LoginResponse::class, AuthenticatedRedirect::class);
        $this->app->bind(TwoFactorLoginResponse::class, AuthenticatedRedirect::class);
        $this->app->bind(SuccessfulPasswordResetLinkRequestResponse::class, ResetLinkResponse::class);
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, ResetLinkResponse::class);
    }

    public function boot(): void
    {
        Fortify::authenticateUsing(static function (Request $request) {
            $provider = Auth::guard('web')->getProvider();
            $credentials = $request->only(Fortify::username(), 'password');
            $user = $provider->retrieveByCredentials($credentials);
            if (! $user || ! $provider->validateCredentials($user, $credentials) || ! $user->is_active) {
                return null;
            }

            if (config('hashing.rehash_on_login', true)) {
                $provider->rehashPasswordIfRequired($user, $credentials);
            }

            return $user;
        });

        Event::listen(TwoFactorAuthenticationChallenged::class, static function ($event) {
            session()->put('login.fingerprint', Auth::guard('web')->hashPasswordForCookie($event->user->getAuthPassword()));
        });

        Event::listen(PasswordReset::class, static function (PasswordReset $event) {
            $event->user->tokens()->delete();
        });

        Livewire::addPersistentMiddleware([RequireTenant::class]);
        RequireTenant::protectLivewire();
    }
}
