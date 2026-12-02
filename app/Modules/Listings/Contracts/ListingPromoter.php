<?php

namespace App\Modules\Listings\Contracts;

/** Applies a paid boost to an ad (used by the Billing module after payment). */
interface ListingPromoter
{
    public const BUMP = 'bump';

    public const HIGHLIGHT = 'highlight';

    public const FEATURE = 'feature';

    /** Returns false when the ad no longer exists or is not live. */
    public function promote(int $listingId, string $boost, int $days): bool;

    /** A professional post's fee was paid: send the draft for review. False when it is not a draft. */
    public function submitPaidDraft(int $listingId): bool;

    /** FunAsia Plus: highlight every live ad of a member until the membership ends. */
    public function highlightAllFor(int $userId, \DateTimeInterface $until): int;
}
