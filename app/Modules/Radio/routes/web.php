<?php

use App\Modules\Radio\Http\Controllers\RadioAdController;
use Illuminate\Support\Facades\Route;

Route::get('advertise', [RadioAdController::class, 'info'])->name('radio-ads.info');
Route::get('radio-ads/{campaign}/audio', [RadioAdController::class, 'audio'])->whereNumber('campaign')->name('radio-ads.audio');
Route::post('radio-ads/{campaign}/played', [RadioAdController::class, 'played'])->whereNumber('campaign')->middleware('throttle:10,1')->name('radio-ads.played');

Route::middleware(['auth', 'verified'])->prefix('my/radio-ads')->name('radio-ads.')->group(function () {
    Route::get('/', [RadioAdController::class, 'index'])->name('index');
    Route::get('new', [RadioAdController::class, 'create'])->name('create');
    Route::post('/', [RadioAdController::class, 'store'])->middleware('throttle:10,1')->name('store');
    Route::get('{campaign}/edit', [RadioAdController::class, 'edit'])->whereNumber('campaign')->name('edit');
    Route::put('{campaign}', [RadioAdController::class, 'update'])->whereNumber('campaign')->name('update');
});
