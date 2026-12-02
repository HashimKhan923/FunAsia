<?php

namespace App\Modules\Listings\Data;

final readonly class NewListingData
{
    /**
     * @param  int  $cityId  any US or Canadian city; the metro hub, country and currency follow from it
     * @param  array<string, mixed>  $details  category-specific fields
     */
    public function __construct(
        public int $userId,
        public int $categoryId,
        public int $cityId,
        public string $title,
        public string $description,
        public array $details = [],
        public ?int $priceCents = null,
        public ?float $latitude = null,
        public ?float $longitude = null,
    ) {}
}
