<?php

use App\Http\Middleware\RequireTenant;
use Illuminate\Support\Facades\Route;
use App\Livewire\Dev\UiPreview;
use App\Livewire\Products\Index;
use App\Livewire\Inventory\Create;
use App\Livewire\Inventory\Dashboard;
use App\Livewire\Inventory\Date;
use App\Livewire\Inventory\Show;
use Laravel\Jetstream\Http\Controllers\Livewire\UserProfileController;

Route::get('/user/profile', [UserProfileController::class, 'show'])
    ->middleware(['auth', config('jetstream.auth_session')])
    ->name('profile.show');

Route::get('/', function () {
    return view('landing');
})->name('landing');

require __DIR__.'/access.php';

// Phase 01.8 Foundation Finalization — local-only design system preview.
// Guarded three ways, same as /admin: environment check prevents the route
// from ever registering outside local (so it cannot exist even if deployed
// by mistake); 'auth' requires a session; 'can:access-platform' reuses the
// existing Super Admin Gate (app/Providers/AppServiceProvider.php) — no new
// authorization mechanism. Account status/session/must_change_password are
// enforced globally by RejectInactiveAccount on the web middleware group
// (bootstrap/app.php), same as every other route here.
if (app()->environment('local')) {
    Route::get('/_dev/ui-preview', UiPreview::class)
        ->middleware(['auth', 'can:access-platform'])
        ->name('dev.ui-preview');
}

Route::middleware(['auth', RequireTenant::class])->group(function () {

    Route::get('/products', Index::class)
        ->name('products.index');

    Route::get('/inventories/create', Create::class)
        ->name('inventories.create');

    Route::get('/inventory', Dashboard::class)
        ->name('inventory.dashboard');
    Route::get('/inventories/date', Date::class)->name('inventories.date');
    Route::get('/inventory/{inventory}', Show::class)
        ->name('inventory.show');
});
