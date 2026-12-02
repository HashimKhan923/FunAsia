<?php

namespace App\Modules\Listings\Data;

use Carbon\CarbonImmutable;

/** An event ad, with its dates, for calendars outside the Listings module. */
final readonly class EventSummary
{
    public function __construct(
        public ListingSummary $listing,
        public CarbonImmutable $startsOn,
        public ?CarbonImmutable $endsOn,
        public string $categoryName,
        public ?float $distanceMiles,
    ) {}
}
