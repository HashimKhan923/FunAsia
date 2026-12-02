<?php

namespace App\Modules\Listings\Data;

use App\Modules\Taxonomy\Data\AttributeData;
use App\Modules\Taxonomy\Enums\AttributeType;
use Illuminate\Http\Request;

/**
 * Filters for a browse or search page, read from the query string.
 */
final readonly class BrowseFilters
{
    public const SORTS = ['newest', 'nearest', 'price_asc', 'price_desc'];

    /**
     * @param  array<string, string|bool>  $details  only keys of filterable attributes
     */
    public function __construct(
        public ?string $q = null,
        public ?int $cityId = null,
        public ?int $minPrice = null,
        public ?int $maxPrice = null,
        public array $details = [],
        public string $sort = 'newest',
    ) {}

    /**
     * @param  list<AttributeData>  $attributes  the category's attributes; only filterable ones are read
     */
    public static function fromRequest(Request $request, array $attributes = []): self
    {
        $details = [];
        foreach ($attributes as $attribute) {
            $value = $request->query($attribute->key);
            if (! $attribute->filterable || ! is_string($value) || $value === '') {
                continue;
            }

            if ($attribute->type === AttributeType::Select && in_array($value, $attribute->optionValues(), true)) {
                $details[$attribute->key] = $value;
            } elseif ($attribute->type === AttributeType::Boolean && $value === '1') {
                $details[$attribute->key] = true;
            }
        }

        $sort = $request->query('sort');

        return new self(
            q: self::text($request->query('q')),
            cityId: self::positiveInt($request->query('city')),
            minPrice: self::positiveInt($request->query('min_price')),
            maxPrice: self::positiveInt($request->query('max_price')),
            details: $details,
            sort: is_string($sort) && in_array($sort, self::SORTS, true) ? $sort : 'newest',
        );
    }

    public function isFiltered(): bool
    {
        return $this->q !== null || $this->cityId !== null || $this->minPrice !== null
            || $this->maxPrice !== null || $this->details !== [];
    }

    private static function text(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim(mb_substr($value, 0, 100));

        return $value === '' ? null : $value;
    }

    private static function positiveInt(mixed $value): ?int
    {
        return is_string($value) && ctype_digit($value) && (int) $value > 0 ? (int) $value : null;
    }
}
