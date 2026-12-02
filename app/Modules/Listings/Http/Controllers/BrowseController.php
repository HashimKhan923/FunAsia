<?php

namespace App\Modules\Listings\Http\Controllers;

use App\Modules\Businesses\Contracts\BusinessDirectory;
use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Geo\Contracts\VisitorLocation;
use App\Modules\Geo\Data\MetroData;
use App\Modules\Listings\Contracts\ListingDirectory;
use App\Modules\Listings\Data\BrowseFilters;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Queries\BrowseListings;
use App\Modules\Listings\Support\BrowseScope;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use App\Modules\Taxonomy\Data\AttributeData;
use App\Modules\Taxonomy\Data\CategoryData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BrowseController
{
    public function __construct(
        private readonly GeoDirectory $geo,
        private readonly CategorySchema $categories,
        private readonly BrowseListings $listings,
    ) {}

    /** Homepage: what is new near the visitor, the categories, and every hub in North America. */
    public function home(): View
    {
        $scope = $this->scope(BrowseScope::NEAR_ME);
        $filters = new BrowseFilters;

        $fresh = $this->listings->query($scope, null, $filters)->with('coverPhoto')->limit(8)->get();
        $freshIsNearby = $fresh->isNotEmpty() || ! $scope->hasCentre();
        if ($fresh->isEmpty()) {
            $fresh = $scope->hasCentre()
                ? $this->listings->closest($scope, null, $filters, 8)
                : $this->listings->query($this->scope('us'), null, $filters)->with('coverPhoto')->limit(8)->get();
        }

        $hubs = $this->geo->metros();

        // The homepage panels: newest jobs and things for sale near the visitor (anywhere in the
        // US when there is nothing nearby yet), upcoming events, and local businesses.
        $latest = function (string $rootPath, int $limit) use ($scope, $filters) {
            $root = $this->categories->categoryByPath($rootPath);
            $ids = $root ? array_map(fn (CategoryData $c) => $c->id, $this->categories->children($root->id)) : [];
            $rows = $this->listings->query($scope, $ids, $filters)->with('coverPhoto')->limit($limit)->get();

            return $rows->isEmpty() && $scope->type === 'nearby'
                ? $this->listings->query($this->scope('us'), $ids, $filters)->with('coverPhoto')->limit($limit)->get()
                : $rows;
        };
        $lat = $scope->hasCentre() ? (float) $scope->latitude : null;
        $lng = $scope->hasCentre() ? (float) $scope->longitude : null;

        // The hub's own photo for the banner, when we have one.
        $metroSlug = null;
        foreach ($hubs as $hub) {
            if ($hub->id === $scope->city?->metroId) {
                $metroSlug = $hub->slug;
            }
        }
        $photoHubs = (array) config('funasia.photos.hubs', []);

        return view('listings::home', [
            'heroPhoto' => 'hub-'.(in_array($metroSlug, $photoHubs, true) ? $metroSlug : config('funasia.photos.default', 'community')),
            'photoHubs' => $photoHubs,
            'jobs' => $latest('jobs', 4),
            'forSale' => $latest('for-sale', 3),
            'events' => app(ListingDirectory::class)->upcomingEvents($lat, $lng, 60, 3),
            'businesses' => app(BusinessDirectory::class)->featured($lat, $lng, 25, 3),
            'scope' => $scope,
            'stats' => [
                'towns' => $this->geo->cityCount(),
                'hubs' => count($hubs),
                'live' => Listing::query()->live()->count(),
            ],
            'city' => $scope->city,
            'roots' => $this->categories->roots(),
            'fresh' => $fresh,
            'freshIsNearby' => $freshIsNearby,
            'hubsByCountry' => [
                'US' => array_values(array_filter($hubs, fn (MetroData $m) => $m->countryCode === 'US')),
                'CA' => array_values(array_filter($hubs, fn (MetroData $m) => $m->countryCode === 'CA')),
            ],
        ]);
    }

    /** /{scope}: every category, or keyword search results. */
    public function metro(Request $request, string $metro): View
    {
        $scope = $this->scope($metro);

        return $this->browse($request, $scope, null, null, $this->categories->roots(), []);
    }

    /** /{scope}/{root} and /{scope}/{root}/{child}. */
    public function category(Request $request, string $metro, string $root, ?string $child = null): View
    {
        $scope = $this->scope($metro);
        $category = $this->categories->categoryByPath($child === null ? $root : "{$root}/{$child}");
        abort_if($category === null || ! $category->isActive, 404);

        $parent = $category->parentId !== null ? $this->categories->category($category->parentId) : null;
        $children = $category->isLeaf ? [] : $this->categories->children($category->id);

        // Field filters only make sense inside a single subcategory.
        $attributes = $category->isLeaf
            ? array_values(array_filter($this->categories->attributesFor($category->id), fn (AttributeData $a) => $a->filterable))
            : [];

        return $this->browse(
            $request,
            $scope,
            $category,
            $parent,
            $children !== [] ? $children : ($parent ? $this->categories->children($parent->id) : []),
            $attributes,
            $category->isLeaf ? [$category->id] : array_map(fn (CategoryData $c) => $c->id, $children),
        );
    }

    /**
     * @param  list<CategoryData>  $subcategories
     * @param  list<AttributeData>  $attributes
     * @param  list<int>|null  $categoryIds
     */
    private function browse(
        Request $request,
        BrowseScope $scope,
        ?CategoryData $category,
        ?CategoryData $parent,
        array $subcategories,
        array $attributes,
        ?array $categoryIds = null,
    ): View {
        $filters = BrowseFilters::fromRequest($request, $attributes);
        $listings = $this->listings->paginate($scope, $categoryIds, $filters);

        return view('listings::browse', [
            'scope' => $scope,
            'category' => $category,
            'parent' => $parent,
            'subcategories' => $subcategories,
            'attributes' => $attributes,
            'filters' => $filters,
            'cities' => $scope->metro ? $this->geo->citiesIn($scope->metro->id) : [],
            'listings' => $listings,
            // Never an empty page: show the closest matches anywhere instead.
            'closest' => $listings->total() === 0 ? $this->listings->closest($scope, $categoryIds, $filters) : null,
        ]);
    }

    private function scope(string $slug): BrowseScope
    {
        // Resolved per request: controllers are cached on their route, so nothing request-specific lives in the constructor.
        $scope = BrowseScope::resolve($slug, $this->geo, app(VisitorLocation::class));
        abort_if($scope === null, 404);

        return $scope;
    }
}
