<?php

namespace App\Modules\Listings\Actions;

use App\Models\User;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\RejectionReason;
use App\Modules\Listings\Exceptions\InvalidStatusTransition;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Notifications\ListingApproved;
use App\Modules\Listings\Notifications\ListingRejected;
use App\Modules\Listings\Support\ListingPresenter;

/**
 * Moderator decisions on an ad. Every decision is logged with the moderator and
 * reason (master plan, section 8: Trust) and the owner is told by email.
 */
class ModerateListing
{
    public function __construct(
        private readonly ChangeListingStatus $changeStatus,
        private readonly ListingPresenter $presenter,
    ) {}

    /**
     * @throws InvalidStatusTransition
     */
    public function approve(Listing $listing, User $moderator): Listing
    {
        $this->changeStatus->handle($listing, ListingStatus::Live, $moderator->id, 'Approved by moderator');

        $listing->user->notify(new ListingApproved($listing, $this->presenter->url($listing)));

        return $listing;
    }

    /**
     * Rejects a pending ad, or takes down a live one.
     *
     * @throws InvalidStatusTransition
     */
    public function reject(Listing $listing, User $moderator, RejectionReason $reason, ?string $note = null): Listing
    {
        $note = $note !== null ? trim($note) : null;

        $this->changeStatus->handle($listing, ListingStatus::Removed, $moderator->id, $note ?: null, $reason);

        $listing->user->notify(new ListingRejected($listing, $reason, $note ?: null));

        return $listing;
    }
}
