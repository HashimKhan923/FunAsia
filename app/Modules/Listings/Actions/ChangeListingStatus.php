<?php

namespace App\Modules\Listings\Actions;

use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\RejectionReason;
use App\Modules\Listings\Enums\ScreeningFlag;
use App\Modules\Listings\Events\ListingWentLive;
use App\Modules\Listings\Exceptions\InvalidStatusTransition;
use App\Modules\Listings\Models\Listing;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use Illuminate\Support\Facades\DB;

/**
 * Moves a listing through its lifecycle and records who did it and why.
 */
class ChangeListingStatus
{
    public function __construct(
        private readonly CategorySchema $categories,
        private readonly ScreenListing $screen,
    ) {}

    /**
     * @param  int|null  $actorId  the user making the change; null for the system (e.g. auto-expiry)
     * @param  string|null  $reason  free-text note
     * @param  RejectionReason|null  $reasonCode  structured reason when a moderator takes an ad down
     *
     * @throws InvalidStatusTransition
     */
    public function handle(
        Listing $listing,
        ListingStatus $to,
        ?int $actorId = null,
        ?string $reason = null,
        ?RejectionReason $reasonCode = null,
    ): Listing {
        $from = $listing->status;

        if (! $from->canTransitionTo($to)) {
            throw InvalidStatusTransition::between($from, $to);
        }

        return DB::transaction(function () use ($listing, $from, $to, $actorId, $reason, $reasonCode) {
            if ($to === ListingStatus::Pending) {
                // Entering the moderation queue: start the review clock and pre-screen.
                $listing->submitted_at = now();
                $listing->moderation_flags = array_map(fn (ScreeningFlag $flag) => $flag->value, $this->screen->handle($listing));
            }

            if ($to === ListingStatus::Live) {
                $expiryDays = $this->categories->category($listing->category_id)->expiresAfterDays
                    ?? $listing->type->defaultExpiryDays();

                // FunAsia Plus: ads last twice as long and stay highlighted while the membership runs.
                $owner = $listing->user;
                if ($owner?->isPlus()) {
                    $expiryDays *= 2;
                    if ($listing->highlighted_until === null || $listing->highlighted_until->lt($owner->plus_until)) {
                        $listing->highlighted_until = $owner->plus_until;
                    }
                }

                // Going live (first time or a renewal) restarts the clock.
                $firstTime = $listing->published_at === null;
                // An approved edit keeps the post's place and end date (it must not work as a free bump).
                $edited = $from === ListingStatus::Pending && ! $firstTime && $listing->expires_at?->isFuture();
                if (! $edited) {
                    $listing->published_at = now();
                    $listing->expires_at = now()->addDays($expiryDays);
                }

                DB::afterCommit(fn () => ListingWentLive::dispatch($listing->id, $listing->user_id, $firstTime, $listing->metro_id));
            }

            $listing->status = $to;
            $listing->save();

            $listing->statusChanges()->create([
                'from_status' => $from,
                'to_status' => $to,
                'user_id' => $actorId,
                'reason' => $reason,
                'reason_code' => $reasonCode,
            ]);

            return $listing;
        });
    }
}
