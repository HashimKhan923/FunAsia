<?php

namespace App\Modules\Listings\Support;

use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Geo\Data\CityData;
use App\Modules\Geo\Data\MetroData;
use App\Modules\Geo\Support\Distance;
use App\Modules\Listings\Models\Listing;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use App\Modules\Taxonomy\Data\AttributeData;
use App\Modules\Taxonomy\Data\CategoryData;
use App\Modules\Taxonomy\Enums\AttributeType;
use Illuminate\Support\Carbon;

/**
 * View helpers for listings: URLs, category and place names, readable field values.
 * Lookups go through the Geo and Taxonomy contracts and are cached for the request.
 */
class ListingPresenter
{
    /** @var array<int, CategoryData|null> */
    private array $categories = [];

    /** @var array<int, MetroData|null> */
    private array $metros = [];

    /** @var array<int, CityData|null> */
    private array $cities = [];

    public function __construct(
        private readonly CategorySchema $schema,
        private readonly GeoDirectory $geo,
    ) {}

    public function url(Listing $listing): string
    {
        $category = $this->category($listing->category_id);
        [$root, $child] = explode('/', $category->path ?? 'listing/item') + [1 => 'item'];

        // Listings in a hub live under the hub (/toronto/...); elsewhere under the country (/us/...).
        $scope = $listing->metro_id !== null ? $this->metro($listing->metro_id)?->slug : null;

        return route('listings.show', [
            'metro' => $scope ?? strtolower($listing->country_code ?: 'us'),
            'root' => $root,
            'child' => $child,
            'listing' => $listing->urlKey(),
        ]);
    }

    public function category(int $id): ?CategoryData
    {
        return $this->categories[$id] ??= $this->schema->category($id);
    }

    public function metro(?int $id): ?MetroData
    {
        return $id === null ? null : ($this->metros[$id] ??= $this->geo->metro($id));
    }

    public function city(?int $id): ?CityData
    {
        return $id === null ? null : ($this->cities[$id] ??= $this->geo->city($id));
    }

    /** "Plano, TX", falling back to the metro name. */
    public function placeName(Listing $listing): string
    {
        return $this->city($listing->city_id)?->label() ?? $this->metro($listing->metro_id)->name ?? '';
    }

    /** "4.2 mi away" when the query added a distance; km for Canadian viewers. */
    public function distance(Listing $listing, bool $kilometres = false): ?string
    {
        $miles = $listing->getAttribute('distance_miles');

        return is_numeric($miles) ? Distance::format((float) $miles, $kilometres) : null;
    }

    /**
     * The listing's fields as label => readable value, in the category's order.
     *
     * @return array<string, string>
     */
    public function facts(Listing $listing): array
    {
        $facts = [];

        foreach ($this->schema->attributesFor($listing->category_id) as $attribute) {
            $value = $listing->details[$attribute->key] ?? null;
            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            $facts[$attribute->label] = $this->readable($attribute, $value);
        }

        return $facts;
    }

    private function readable(AttributeData $attribute, mixed $value): string
    {
        $labels = array_column($attribute->options, 'label', 'value');

        return match ($attribute->type) {
            AttributeType::Boolean => $value ? __('Yes') : __('No'),
            AttributeType::Select => (string) ($labels[$value] ?? $value),
            AttributeType::MultiSelect => implode(', ', array_map(fn ($v) => (string) ($labels[$v] ?? $v), (array) $value)),
            AttributeType::Date => Carbon::parse((string) $value)->isoFormat('LL'),
            AttributeType::Number => trim(number_format((float) $value, fmod((float) $value, 1.0) === 0.0 ? 0 : 1).' '.($attribute->unit ?? '')),
            AttributeType::Text => (string) $value,
        };
    }
}
