<?php

namespace App\Modules\Listings\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** An ad became public (first approval or a renewal). Other modules may react, e.g. referral rewards. */
final class ListingWentLive
{
    use Dispatchable;

    public function __construct(
        public readonly int $listingId,
        public readonly int $ownerId,
        public readonly bool $firstTime,
        public readonly ?int $metroId = null,   // the ad's hub (Dallas, Toronto…), for per-city offers
    ) {}
}
