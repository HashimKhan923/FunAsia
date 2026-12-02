<?php

use App\Modules\Messaging\Http\Controllers\ContactController;
use App\Modules\Messaging\Livewire\InboxPage;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('inbox/{conversation?}', InboxPage::class)->whereNumber('conversation')->name('inbox');

    Route::post('listings/{listing}/contact', [ContactController::class, 'store'])
        ->whereNumber('listing')
        ->middleware('throttle:30,1')
        ->name('messaging.contact');
});
