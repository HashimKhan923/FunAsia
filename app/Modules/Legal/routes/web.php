<?php

use App\Modules\Legal\Http\Controllers\LegalController;
use App\Modules\Legal\Livewire\PrivacySettings;
use Illuminate\Support\Facades\Route;

Route::get('terms', [LegalController::class, 'show'])->name('legal.terms');
Route::get('privacy', [LegalController::class, 'show'])->name('legal.privacy');
Route::get('community-guidelines', [LegalController::class, 'show'])->name('legal.community-guidelines');
Route::get('copyright', [LegalController::class, 'show'])->name('legal.copyright');
Route::post('copyright', [LegalController::class, 'storeCopyright'])->middleware('throttle:5,10')->name('legal.copyright.store');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('settings/privacy', PrivacySettings::class)->name('privacy.edit');
});
