<?php

use App\Modules\Trust\Http\Controllers\ReportController;
use App\Modules\Trust\Livewire\PhoneSettings;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('settings/phone', PhoneSettings::class)->name('phone.edit');

    Route::post('listings/{listing}/report', [ReportController::class, 'storeListing'])
        ->whereNumber('listing')
        ->middleware('throttle:10,1')
        ->name('reports.listing');
});
