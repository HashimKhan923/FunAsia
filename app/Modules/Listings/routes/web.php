<?php

use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Listings\Http\Controllers\BrowseController;
use App\Modules\Listings\Http\Controllers\DashboardController;
use App\Modules\Listings\Http\Controllers\ListingController;
use App\Modules\Listings\Http\Controllers\ProProfileController;
use App\Modules\Listings\Http\Controllers\SavedListingController;
use App\Modules\Listings\Http\Controllers\SavedSearchController;
use App\Modules\Listings\Livewire\PostListing;
use App\Modules\Listings\Support\BrowseScope;
use Illuminate\Support\Facades\Route;

// The first URL segment is a browse scope: a metro hub (/toronto), a country (/us, /ca)
// or /near-me. The explicit list keeps these patterns from matching app paths like /settings.
try {
    $hubs = app(GeoDirectory::class)->metroSlugs();
} catch (Throwable) {
    $hubs = config('funasia.metros'); // database not reachable yet (fresh install, package discovery)
}
$scopes = implode('|', array_map(
    fn (string $slug) => preg_quote($slug, '/'),
    [...$hubs, ...array_keys(BrowseScope::COUNTRIES), BrowseScope::NEAR_ME],
));
$slug = '[a-z0-9]+(?:-[a-z0-9]+)*';

Route::get('/', [BrowseController::class, 'home'])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('my/posts', [DashboardController::class, 'posts'])->name('listings.mine');
    Route::get('post', PostListing::class)->name('listings.create');
    Route::get('my/posts/{listing}/edit', PostListing::class)->whereNumber('listing')->name('listings.edit');
    Route::patch('listings/{listing}/status', [ListingController::class, 'updateStatus'])->name('listings.status');

    // Company, landlord and dealer page editor (pro packs).
    Route::get('pro-profile', [ProProfileController::class, 'edit'])->name('pro.edit');
    Route::put('pro-profile', [ProProfileController::class, 'update'])->name('pro.update');

    // Saved ads (the heart on an ad page).
    Route::get('saved', [SavedListingController::class, 'index'])->name('saved.index');
    Route::post('listings/{listing}/save', [SavedListingController::class, 'toggle'])->whereNumber('listing')->middleware('throttle:60,1')->name('listings.save');

    // Saved searches with daily email alerts (job alerts, room alerts…).
    Route::get('alerts', [SavedSearchController::class, 'index'])->name('alerts.index');
    Route::post('alerts', [SavedSearchController::class, 'store'])->middleware('throttle:10,1')->name('alerts.store');
    Route::post('alerts/{savedSearch}/toggle', [SavedSearchController::class, 'toggle'])->name('alerts.toggle');
    Route::delete('alerts/{savedSearch}', [SavedSearchController::class, 'destroy'])->name('alerts.destroy');
});

Route::get('pro/{slug}', [ProProfileController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('pro.show');

Route::get('alerts/{savedSearch}/unsubscribe', [SavedSearchController::class, 'unsubscribe'])
    ->middleware('signed')
    ->name('alerts.unsubscribe');

Route::get('{metro}', [BrowseController::class, 'metro'])
    ->where('metro', $scopes)
    ->name('listings.browse');

Route::get('{metro}/{root}/{child}/{listing}', [ListingController::class, 'show'])
    ->where(['metro' => $scopes, 'root' => $slug, 'child' => $slug, 'listing' => '[a-z0-9-]*-[0-9]+'])
    ->name('listings.show');

Route::get('{metro}/{root}/{child?}', [BrowseController::class, 'category'])
    ->where(['metro' => $scopes, 'root' => $slug, 'child' => $slug])
    ->name('listings.category');
