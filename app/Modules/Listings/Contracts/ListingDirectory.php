<?php

namespace App\Modules\Listings\Contracts;

use App\Modules\Listings\Data\EventSummary;
use App\Modules\Listings\Data\ListingSummary;

interface ListingDirectory
{
    public function summary(int $listingId): ?ListingSummary;

    /**
     * Summaries for many ads at once (for inbox lists), keyed by listing id.
     *
     * @param  list<int>  $listingIds
     * @return array<int, ListingSummary>
     */
    public function summaries(array $listingIds): array;

    /**
     * Live event ads that have not ended, soonest first; within $miles of a point when given.
     *
     * @return list<EventSummary>
     */
    public function upcomingEvents(?float $latitude, ?float $longitude, int $miles = 50, int $limit = 30): array;

    /**
     * Newest live ads within $miles of a point, optionally in one category ("housing" or
     * "housing/rooms-roommates" and its children).
     *
     * @return list<ListingSummary>
     */
    public function latestNear(float $latitude, float $longitude, int $miles, ?string $categoryPath = null, int $limit = 6): array;
}
