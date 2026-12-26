<?php

use App\Http\Middleware\RequireTenant;
use Illuminate\Support\Facades\Route;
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
