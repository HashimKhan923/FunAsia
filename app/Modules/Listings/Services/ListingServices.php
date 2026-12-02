<?php

namespace App\Modules\Listings\Services;

use App\Models\User;
use App\Modules\Listings\Actions\ChangeListingStatus;
use App\Modules\Listings\Actions\ModerateListing;
use App\Modules\Listings\Contracts\ListingDirectory;
use App\Modules\Listings\Contracts\ListingModerator;
use App\Modules\Listings\Contracts\ListingPromoter;
use App\Modules\Listings\Data\EventSummary;
use App\Modules\Listings\Data\ListingSummary;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\RejectionReason;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Support\ListingPresenter;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use App\Modules\Taxonomy\Enums\ListingType;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Throwable;

class ListingServices implements ListingDirectory, ListingModerator, ListingPromoter
{
    public function __construct(
        private readonly ListingPresenter $presenter,
        private readonly ModerateListing $moderate,
        private readonly CategorySchema $schema,
    ) {}

    public function summary(int $listingId): ?ListingSummary
    {
        return $this->summaries([$listingId])[$listingId] ?? null;
    }

    public function summaries(array $listingIds): array
    {
        if ($listingIds === []) {
            return [];
        }

        $summaries = [];
        foreach (Listing::query()->withTrashed()->with('coverPhoto')->whereIn('id', $listingIds)->get() as $listing) {
            $summaries[$listing->id] = $this->toSummary($listing);
        }

        return $summaries;
    }

    public function upcomingEvents(?float $latitude, ?float $longitude, int $miles = 50, int $limit = 30): array
    {
        $today = now()->toDateString();
        $starts = "JSON_UNQUOTE(JSON_EXTRACT(details, '$.starts_at'))";
        $ends = "JSON_UNQUOTE(JSON_EXTRACT(details, '$.ends_at'))";

        $query = Listing::query()->live()->with('coverPhoto')
            ->where('type', ListingType::Event)
            ->whereRaw("{$starts} IS NOT NULL")
            ->whereRaw("COALESCE(NULLIF({$ends}, 'null'), {$starts}) >= ?", [$today]);

        if ($latitude !== null && $longitude !== null) {
            $query->nearby($latitude, $longitude, $miles, nearestFirst: false);
        }

        $events = [];
        foreach ($query->orderByRaw("{$starts} ASC")->limit($limit)->get() as $listing) {
            $details = $listing->details ?? [];
            try {
                $startsOn = CarbonImmutable::parse((string) $details['starts_at'])->startOfDay();
                $endsOn = empty($details['ends_at']) ? null : CarbonImmutable::parse((string) $details['ends_at'])->startOfDay();
            } catch (Throwable) {
                continue; // an unreadable date: leave it out of calendars
            }

            $distance = $listing->getAttribute('distance_miles');
            $events[] = new EventSummary(
                listing: $this->toSummary($listing),
                startsOn: $startsOn,
                endsOn: $endsOn,
                categoryName: $this->presenter->category($listing->category_id)->name ?? '',
                distanceMiles: is_numeric($distance) ? (float) $distance : null,
            );
        }

        return $events;
    }

    public function latestNear(float $latitude, float $longitude, int $miles, ?string $categoryPath = null, int $limit = 6): array
    {
        $query = Listing::query()->live()->with('coverPhoto')->nearby($latitude, $longitude, $miles, nearestFirst: false);

        if ($categoryPath !== null) {
            $category = $this->schema->categoryByPath($categoryPath);
            if ($category === null) {
                return [];
            }
            $ids = [$category->id, ...array_map(fn ($child) => $child->id, $this->schema->children($category->id))];
            $query->whereIn('category_id', $ids);
        }

        return array_values(array_map(
            fn (Listing $listing) => $this->toSummary($listing),
            $query->latest('published_at')->limit($limit)->get()->all(),
        ));
    }

    public function promote(int $listingId, string $boost, int $days): bool
    {
        $listing = Listing::query()->find($listingId);
        if ($listing === null || $listing->status !== ListingStatus::Live) {
            return false;
        }

        // Boosts bought while one is running extend it rather than overlap.
        $from = fn (?CarbonInterface $until) => $until !== null && $until->isFuture() ? $until : now();
        // A new Featured run (not an extension) starts the lift comparison.
        if ($boost === ListingPromoter::FEATURE && ! $listing->isFeatured()) {
            $listing->featured_from = now();
        }

        match ($boost) {
            ListingPromoter::BUMP => $listing->bumped_at = now(),
            ListingPromoter::HIGHLIGHT => $listing->highlighted_until = $from($listing->highlighted_until)->copy()->addDays($days),
            ListingPromoter::FEATURE => $listing->featured_until = $from($listing->featured_until)->copy()->addDays($days),
            default => throw new \InvalidArgumentException("Unknown boost [{$boost}]"),
        };
        $listing->save();

        return true;
    }

    public function submitPaidDraft(int $listingId): bool
    {
        $listing = Listing::query()->find($listingId);
        if ($listing === null || $listing->status !== ListingStatus::Draft) {
            return false;
        }

        $change = app(ChangeListingStatus::class);
        $change->handle($listing, ListingStatus::Pending, $listing->user_id, 'Posting fee paid');
        if (config('funasia.listings.auto_publish')) {
            $change->handle($listing, ListingStatus::Live, null, 'Auto-approved (LISTINGS_AUTO_PUBLISH)');
        }

        return true;
    }

    public function highlightAllFor(int $userId, \DateTimeInterface $until): int
    {
        return Listing::query()->live()->where('user_id', $userId)
            ->where(fn ($q) => $q->whereNull('highlighted_until')->orWhere('highlighted_until', '<', $until))
            ->update(['highlighted_until' => $until]);
    }

    private function toSummary(Listing $listing): ListingSummary
    {
        return new ListingSummary(
            id: $listing->id,
            title: $listing->title,
            ownerId: $listing->user_id,
            isLive: $listing->status === ListingStatus::Live && ! $listing->trashed(),
            url: $this->presenter->url($listing),
            thumbUrl: $listing->coverPhoto?->thumbUrl(),
            priceLabel: $listing->formattedPrice(),
            priceCents: $listing->price_cents,
            currency: $listing->currency,
            place: $this->presenter->placeName($listing),
            isDraft: $listing->status === ListingStatus::Draft,
            categoryPath: $this->presenter->category($listing->category_id)?->path,
        );
    }

    public function takeDown(int $listingId, User $moderator, string $reason, ?string $note = null): bool
    {
        $listing = Listing::query()->find($listingId);
        if ($listing === null || ! in_array($listing->status, [ListingStatus::Live, ListingStatus::Pending], true)) {
            return false;
        }

        $this->moderate->reject($listing, $moderator, RejectionReason::tryFrom($reason) ?? RejectionReason::Other, $note);

        return true;
    }

    public function takeDownAllBy(int $ownerId, User $moderator, string $reason, ?string $note = null): int
    {
        $ids = Listing::query()->where('user_id', $ownerId)
            ->whereIn('status', [ListingStatus::Live, ListingStatus::Pending])
            ->pluck('id');

        $count = 0;
        foreach ($ids as $id) {
            $count += $this->takeDown((int) $id, $moderator, $reason, $note) ? 1 : 0;
        }

        return $count;
    }
}
