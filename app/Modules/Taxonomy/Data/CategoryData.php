<?php

namespace App\Modules\Taxonomy\Data;

use App\Modules\Taxonomy\Enums\ListingType;

final readonly class CategoryData
{
    public function __construct(
        public int $id,
        public ?int $parentId,
        public string $slug,
        public string $path,
        public string $name,
        public ListingType $listingType,
        public bool $isLeaf,
        public bool $isActive,
        public int $expiresAfterDays,
        public ?string $icon = null,
    ) {}

    /** The top-level segment of the path, e.g. "housing" for "housing/rooms-roommates". */
    public function rootSlug(): string
    {
        return explode('/', $this->path)[0];
    }

    /** Listings can only be posted in an active category with no subcategories. */
    public function acceptsListings(): bool
    {
        return $this->isLeaf && $this->isActive;
    }
}
