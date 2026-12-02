<?php

use App\Http\Controllers\LocaleController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

// The homepage, dashboard ("My listings"), browse pages and posting live in
// the Listings module: app/Modules/Listings/routes/web.php.

require __DIR__.'/settings.php';

// Interface language (header globe menu and the location dialog).
Route::post('language', LocaleController::class)->middleware('throttle:30,1')->name('language');

// Search engines.
Route::get('sitemap.xml', SitemapController::class)->name('sitemap');
