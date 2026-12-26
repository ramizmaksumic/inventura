<?php

use App\Http\Controllers\AccessController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [AccessController::class, 'dashboard'])->name('dashboard');
    Route::view('/admin', 'platform.home')->middleware('can:access-platform')->name('platform.home');
    Route::view('/access-unavailable', 'auth.access-unavailable')->name('access.unavailable');
    Route::get('/change-password', [AccessController::class, 'password'])->name('access.password');
    Route::post('/change-password', [AccessController::class, 'update'])
        ->middleware('throttle:6,1')->name('access.password.update');
});
