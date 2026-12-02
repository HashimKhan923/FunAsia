<?php

use App\Modules\Sponsors\Http\Controllers\GoController;
use Illuminate\Support\Facades\Route;

Route::get('go/{placement}', GoController::class)->whereNumber('placement')->middleware('throttle:60,1')->name('sponsors.go');
