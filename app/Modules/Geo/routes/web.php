<?php

use App\Modules\Geo\Http\Controllers\LocationController;
use Illuminate\Support\Facades\Route;

Route::get('location/search', [LocationController::class, 'search'])
    ->middleware('throttle:60,1')
    ->name('location.search');

Route::post('location', [LocationController::class, 'store'])
    ->middleware('throttle:30,1')
    ->name('location.store');

Route::delete('location', [LocationController::class, 'destroy'])->name('location.destroy');
