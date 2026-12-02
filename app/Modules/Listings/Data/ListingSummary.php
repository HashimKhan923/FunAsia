<?php

namespace App\Modules\Listings\Data;

/**
 * What other modules may know about an ad.
 */
final readonly class ListingSummary
{
    public function __construct(
        public int $id,
        public string $title,
        public int $ownerId,
        public bool $isLive,
        public string $url,
        public ?string $thumbUrl,
        public ?string $priceLabel,
        public ?int $priceCents,
        public string $currency,
        public string $place,
        public bool $isDraft = false,
        public ?string $categoryPath = null,   // 'jobs/full-part-time'
    ) {}
}
