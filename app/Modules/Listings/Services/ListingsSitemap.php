<?php

namespace App\Modules\Listings\Services;

use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Support\ListingPresenter;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use App\Support\Sitemap\SitemapSource;

/** Hub pages, hub × category pages, and live ads. */
class ListingsSitemap implements SitemapSource
{
    public function __construct(
        private readonly GeoDirectory $geo,
        private readonly CategorySchema $categories,
        private readonly ListingPresenter $presenter,
    ) {}

    public function urls(): iterable
    {
        $scopes = [...array_map(fn ($m) => $m->slug, $this->geo->metros()), 'us', 'ca'];
        foreach ($scopes as $scope) {
            yield ['loc' => route('listings.browse', $scope)];
            foreach ($this->categories->roots() as $root) {
                yield ['loc' => route('listings.category', [$scope, $root->slug])];
            }
        }

        foreach (Listing::query()->live()->latest('published_at')->limit(40000)->cursor() as $listing) {
            yield ['loc' => $this->presenter->url($listing), 'lastmod' => $listing->updated_at?->toAtomString()];
        }
    }
}
