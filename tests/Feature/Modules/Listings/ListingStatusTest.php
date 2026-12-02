<?php

namespace Tests\Feature\Modules\Listings;

use App\Models\User;
use App\Modules\Listings\Actions\ChangeListingStatus;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Exceptions\InvalidStatusTransition;
use App\Modules\Listings\Models\Listing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ListingStatusTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function going_live_sets_publish_and_expiry_dates(): void
    {
        Carbon::setTestNow('2027-02-01 10:00:00');
        $moderator = User::factory()->create();
        $listing = Listing::factory()->create();
        $change = app(ChangeListingStatus::class);

        $change->handle($listing, ListingStatus::Pending, $listing->user_id);
        $change->handle($listing, ListingStatus::Live, $moderator->id, 'Looks good');

        $listing->refresh();
        $this->assertSame(ListingStatus::Live, $listing->status);
        $this->assertSame('2027-02-01 10:00:00', $listing->published_at->toDateTimeString());
        // Furniture is a goods category: 30 days.
        $this->assertSame('2027-03-03 10:00:00', $listing->expires_at->toDateTimeString());

        $latest = $listing->statusChanges()->first();
        $this->assertSame(ListingStatus::Pending, $latest->from_status);
        $this->assertSame(ListingStatus::Live, $latest->to_status);
        $this->assertSame($moderator->id, $latest->user_id);
        $this->assertSame('Looks good', $latest->reason);
    }

    #[Test]
    public function a_draft_cannot_skip_moderation(): void
    {
        $listing = Listing::factory()->create();

        $this->expectException(InvalidStatusTransition::class);

        app(ChangeListingStatus::class)->handle($listing, ListingStatus::Live);
    }

    #[Test]
    public function removed_is_final(): void
    {
        $listing = Listing::factory()->live()->create();
        $change = app(ChangeListingStatus::class);

        $change->handle($listing, ListingStatus::Removed, null, 'Scam report confirmed');

        $this->expectException(InvalidStatusTransition::class);
        $change->handle($listing, ListingStatus::Live);
    }

    #[Test]
    public function an_expired_listing_can_be_renewed(): void
    {
        Carbon::setTestNow('2027-05-01 09:00:00');
        $listing = Listing::factory()->live()->create();
        $change = app(ChangeListingStatus::class);

        $change->handle($listing, ListingStatus::Expired);
        $change->handle($listing->refresh(), ListingStatus::Live, $listing->user_id, 'Renewed by owner');

        $this->assertSame('2027-05-31 09:00:00', $listing->refresh()->expires_at->toDateTimeString());
    }
}
