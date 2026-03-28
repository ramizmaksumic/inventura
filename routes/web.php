<?php

use Illuminate\Support\Facades\Route;
use App\Livewire\Products\Index;
use App\Livewire\Inventory\Create;
use App\Livewire\Inventory\Dashboard;
use App\Livewire\Inventory\Date;
use App\Livewire\Inventory\Show;

Route::get('/', function () {
    return view('landing');
})->name('landing');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');
});

Route::middleware(['auth'])->group(function () {

    Route::get('/products', Index::class)
        ->name('products.index');
});

Route::middleware(['auth'])->group(function () {

    Route::get('/inventories/create', Create::class)
        ->name('inventories.create');
});

Route::middleware(['auth'])->group(function () {

    Route::get('/inventory', Dashboard::class)
        ->name('inventory.dashboard');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/inventories/date', Date::class)->name('inventories.date');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/inventory/{inventory}', Show::class)
        ->name('inventory.show');
});
