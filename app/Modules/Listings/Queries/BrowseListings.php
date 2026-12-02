<?php

namespace App\Modules\Listings\Queries;

use App\Modules\Listings\Data\BrowseFilters;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Support\BrowseScope;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Live listings in a browse scope (hub, country or radius), filtered for a browse or search page.
 *
 * Keyword search uses simple LIKE matching, which is fine at pilot scale.
 * Meilisearch via Laravel Scout (master plan, section 7) replaces it later.
 */
class BrowseListings
{
    /**
     * @param  list<int>|null  $categoryIds  null = all categories
     * @return LengthAwarePaginator<int, Listing>
     */
    public function paginate(BrowseScope $scope, ?array $categoryIds, BrowseFilters $filters): LengthAwarePaginator
    {
        return $this->query($scope, $categoryIds, $filters)
            ->with('coverPhoto')
            ->paginate(config('funasia.listings.per_page'))
            ->withQueryString();
    }

    /**
     * The closest matching listings anywhere, for an area that has none yet
     * (research doc: "No empty pages").
     *
     * @param  list<int>|null  $categoryIds
     * @return Collection<int, Listing>
     */
    public function closest(BrowseScope $scope, ?array $categoryIds, BrowseFilters $filters, int $limit = 12): Collection
    {
        if (! $scope->hasCentre()) {
            return new Collection;
        }

        $query = Listing::query()->live()->closestTo((float) $scope->latitude, (float) $scope->longitude);
        $this->applyFilters($query, $categoryIds, new BrowseFilters(q: $filters->q, details: $filters->details));

        return $query->with('coverPhoto')->limit($limit)->get();
    }

    /**
     * @param  list<int>|null  $categoryIds
     * @return Builder<Listing>
     */
    public function query(BrowseScope $scope, ?array $categoryIds, BrowseFilters $filters): Builder
    {
        $query = Listing::query()->live();

        match ($scope->type) {
            'metro' => $query->where('metro_id', $scope->metro?->id),
            'country' => $query->where('country_code', $scope->countryCode),
            'nearby' => $query->nearby((float) $scope->latitude, (float) $scope->longitude, (float) $scope->radiusMiles, nearestFirst: false),
            default => null,
        };

        $this->applyFilters($query, $categoryIds, $filters);

        return match ($filters->sort) {
            'price_asc' => $query->orderByRaw('price_cents IS NULL')->orderBy('price_cents')->orderByDesc('id'),
            'price_desc' => $query->orderByRaw('price_cents IS NULL')->orderByDesc('price_cents')->orderByDesc('id'),
            'nearest' => $scope->type === 'nearby'
                ? $query->orderBy('distance_miles')->orderByDesc('id')
                : $query->orderByDesc('published_at')->orderByDesc('id'),
            // Newest first, bumped ads counted from their bump, and at most N paid features pinned on top.
            default => $this->pinFeatured($query)
                ->orderByRaw('COALESCE(bumped_at, published_at) DESC')
                ->orderByDesc('id'),
        };
    }

    /**
     * Pin up to `featured_per_page` featured ads above the rest so paid ads never crowd
     * out free ones. With more featured ads than slots, they take turns (reshuffled hourly).
     *
     * @param  Builder<Listing>  $query
     * @return Builder<Listing>
     */
    private function pinFeatured(Builder $query): Builder
    {
        $pinned = (clone $query)
            ->where('featured_until', '>', now())
            ->reorder()
            ->inRandomOrder((int) now()->format('YmdH'))
            ->limit((int) config('funasia.listings.featured_per_page', 3))
            ->pluck('listings.id')
            ->all();

        return $pinned === []
            ? $query
            : $query->orderByRaw('listings.id IN ('.implode(',', array_fill(0, count($pinned), '?')).') DESC', array_map('intval', $pinned));
    }

    /**
     * @param  Builder<Listing>  $query
     * @param  list<int>|null  $categoryIds
     */
    private function applyFilters(Builder $query, ?array $categoryIds, BrowseFilters $filters): void
    {
        if ($categoryIds !== null) {
            $query->whereIn('category_id', $categoryIds);
        }

        foreach ($this->terms($filters->q) as $term) {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $query->where(fn (Builder $q) => $q->where('title', 'like', $like)->orWhere('description', 'like', $like));
        }

        $query
            ->when($filters->cityId, fn (Builder $q, int $cityId) => $q->where('city_id', $cityId))
            ->when($filters->minPrice, fn (Builder $q, int $min) => $q->where('price_cents', '>=', $min * 100))
            ->when($filters->maxPrice, fn (Builder $q, int $max) => $q->where('price_cents', '<=', $max * 100));

        // Keys come from the category schema (BrowseFilters::fromRequest), never raw input.
        foreach ($filters->details as $key => $value) {
            $query->where("details->{$key}", $value);
        }
    }

    /**
     * Up to six words of two or more letters or digits.
     *
     * @return list<string>
     */
    private function terms(?string $q): array
    {
        if ($q === null) {
            return [];
        }

        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($q), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_slice(array_values(array_unique(array_filter($words, fn (string $w) => mb_strlen($w) >= 2))), 0, 6);
    }
}
