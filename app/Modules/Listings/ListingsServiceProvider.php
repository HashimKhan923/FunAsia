<?php

namespace App\Modules\Listings;

use App\Models\User;
use App\Modules\Listings\Console\CheckSellerVolume;
use App\Modules\Listings\Console\ExpireListings;
use App\Modules\Listings\Console\SendAlerts;
use App\Modules\Listings\Contracts\ListingDirectory;
use App\Modules\Listings\Contracts\ListingModerator;
use App\Modules\Listings\Contracts\ListingPromoter;
use App\Modules\Listings\Livewire\PostListing;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Policies\ListingPolicy;
use App\Modules\Listings\Services\ListingServices;
use App\Modules\Listings\Services\ListingsPersonalData;
use App\Modules\Listings\Services\ListingsSitemap;
use App\Modules\Listings\Support\ListingPresenter;
use App\Modules\ModuleServiceProvider;
use App\Support\Privacy\PersonalData;
use App\Support\Sitemap\SitemapSource;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

class ListingsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->tag([ListingsPersonalData::class], PersonalData::TAG);
        $this->app->tag([ListingsSitemap::class], SitemapSource::TAG);
        // One presenter per request, so its lookups are cached across a page.
        $this->app->scoped(ListingPresenter::class);

        $this->app->bind(ListingDirectory::class, ListingServices::class);
        $this->app->bind(ListingModerator::class, ListingServices::class);
        $this->app->bind(ListingPromoter::class, ListingServices::class);
    }

    protected function bootModule(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([CheckSellerVolume::class, ExpireListings::class, SendAlerts::class]);
        }

        // Account deletion cascades in the database, which skips ListingPhoto's file cleanup.
        User::deleting(function (User $user) {
            Listing::query()->withTrashed()->where('user_id', $user->id)->with('photos')->get()
                ->each(fn (Listing $listing) => $listing->photos->each->delete());
        });

        Gate::policy(Listing::class, ListingPolicy::class);

        Livewire::component('listings.post-listing', PostListing::class);
    }
}
