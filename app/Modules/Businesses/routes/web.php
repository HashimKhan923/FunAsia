<?php

use App\Modules\Businesses\Http\Controllers\BusinessController;
use App\Modules\Businesses\Http\Controllers\QuoteController;
use Illuminate\Support\Facades\Route;

Route::get('businesses', [BusinessController::class, 'index'])->name('businesses.index');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('my/business', [BusinessController::class, 'mine'])->name('businesses.mine');
    Route::get('businesses/new', [BusinessController::class, 'create'])->name('businesses.create');
    Route::post('businesses', [BusinessController::class, 'store'])->middleware('throttle:10,1')->name('businesses.store');
    Route::get('businesses/{business}/edit', [BusinessController::class, 'edit'])->whereNumber('business')->name('businesses.edit');
    Route::put('businesses/{business}', [BusinessController::class, 'update'])->whereNumber('business')->name('businesses.update');
    Route::post('businesses/{business}/claim', [BusinessController::class, 'claim'])->whereNumber('business')->middleware('throttle:10,1')->name('businesses.claim');

    // Request a quote (members) and leads (verified business owners).
    Route::get('quotes/new', [QuoteController::class, 'create'])->name('quotes.create');
    Route::post('quotes', [QuoteController::class, 'store'])->middleware('throttle:10,1')->name('quotes.store');
    Route::get('quotes/{quote}', [QuoteController::class, 'show'])->whereNumber('quote')->name('quotes.show');
    Route::post('quotes/{quote}/close', [QuoteController::class, 'close'])->whereNumber('quote')->name('quotes.close');
    Route::get('leads', [QuoteController::class, 'leads'])->name('leads.index');
    Route::post('leads/{quote}/unlock', [QuoteController::class, 'unlockWithCredit'])->whereNumber('quote')->middleware('throttle:20,1')->name('leads.unlock');
    Route::post('leads/unlocks/{unlock}/spam', [QuoteController::class, 'reportSpam'])->whereNumber('unlock')->name('leads.spam');
});

Route::get('businesses/{business}', [BusinessController::class, 'show'])
    ->where('business', '[a-z0-9-]*-[0-9]+')
    ->name('businesses.show');
