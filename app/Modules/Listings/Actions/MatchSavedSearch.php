<?php

namespace App\Modules\Listings\Actions;

use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Listings\Data\BrowseFilters;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\SavedSearch;
use App\Modules\Listings\Queries\BrowseListings;
use App\Modules\Listings\Support\BrowseScope;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use App\Modules\Taxonomy\Data\CategoryData;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

/** New live ads for a saved search, using exactly the browse page's filters. */
class MatchSavedSearch
{
    public function __construct(
        private readonly BrowseListings $browse,
        private readonly CategorySchema $categories,
        private readonly GeoDirectory $geo,
    ) {}

    /** @return Collection<int, Listing> */
    public function newSince(SavedSearch $search, int $limit = 10): Collection
    {
        $scope = BrowseScope::forSavedSearch($search->scope, $search->latitude, $search->longitude, $search->radius_miles, $this->geo);
        if ($scope === null) {
            return new Collection;
        }

        $categoryIds = null;
        $attributes = [];
        if ($search->category_path !== null) {
            $category = $this->categories->categoryByPath($search->category_path);
            if ($category === null) {
                return new Collection;
            }
            $categoryIds = $category->isLeaf
                ? [$category->id]
                : array_map(fn (CategoryData $c) => $c->id, $this->categories->children($category->id));
            $attributes = $category->isLeaf ? $this->categories->attributesFor($category->id) : [];
        }

        // Re-read the saved query string through the same validation as the browse page.
        $filters = BrowseFilters::fromRequest(Request::create('/', 'GET', $search->params ?? []), $attributes);

        return $this->browse->query($scope, $categoryIds, $filters)
            ->where('published_at', '>', $search->checked_until ?? $search->created_at)
            ->with('coverPhoto')
            ->limit($limit)
            ->get();
    }
}
