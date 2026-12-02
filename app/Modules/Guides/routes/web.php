<?php

use App\Modules\Guides\Http\Controllers\GuideController;
use Illuminate\Support\Facades\Route;

Route::get('settle-in', [GuideController::class, 'settleIn'])->name('guides.settle-in');
Route::get('students', [GuideController::class, 'students'])->name('guides.students');
Route::get('students/{campus}', [GuideController::class, 'campus'])->where('campus', '[a-z0-9-]+')->name('guides.campus');
Route::get('travel', [GuideController::class, 'travel'])->name('guides.travel');
