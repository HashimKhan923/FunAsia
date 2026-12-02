<?php

namespace App\Modules\Listings\Contracts;

use App\Models\User;

/**
 * Lets the Trust module act on an ad from a report.
 */
interface ListingModerator
{
    /**
     * Takes a live or pending ad down, logs it and emails the owner.
     *
     * @param  string  $reason  a RejectionReason value: scam, prohibited, discriminatory, duplicate, ...
     * @return bool false when the ad was already down
     */
    public function takeDown(int $listingId, User $moderator, string $reason, ?string $note = null): bool;

    /**
     * Takes down every live or pending ad by one member (when staff ban the account).
     *
     * @return int how many ads came down
     */
    public function takeDownAllBy(int $ownerId, User $moderator, string $reason, ?string $note = null): int;
}
