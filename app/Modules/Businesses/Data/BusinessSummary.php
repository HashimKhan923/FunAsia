<?php

namespace App\Modules\Businesses\Data;

/** What other modules may know about a directory listing. */
final readonly class BusinessSummary
{
    public function __construct(
        public int $id,
        public string $name,
        public string $typeLabel,
        public string $icon,
        public ?string $address,
        public string $url,
        public bool $isVerified,
        public ?float $distanceMiles,
        public bool $isFeatured = false,   // a paid Premium plan: always shown with a "Featured" label
    ) {}
}
