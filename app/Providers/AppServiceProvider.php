<?php

namespace App\Providers;

use App\Enums\AccessRole;
use App\Models\User;
use App\Tenancy\ResolveTenant;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(ResolveTenant::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('access-platform', function (User $user) {
            $assignment = app(ResolveTenant::class)->assignmentFor($user);

            return ($assignment['role'] ?? null) === AccessRole::SuperAdmin;
        });
    }
}
