<?php

use App\Http\Middleware\RequireApiAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', fn (Request $request) => $request->user()->only(['id', 'name']))
    ->middleware(['auth:sanctum', RequireApiAccess::class]);
