<?php

namespace Tests\Feature\Modules\Listings;

use App\Models\User;
use App\Modules\Listings\Actions\ChangeListingStatus;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\RejectionReason;
use App\Modules\Listings\Enums\ScreeningFlag;
use App\Modules\Listings\Filament\Resources\ListingResource\Pages\ListListings;
use App\Modules\Listings\Filament\Resources\ListingResource\Pages\ViewListing;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Notifications\ListingApproved;
use App\Modules\Listings\Notifications\ListingRejected;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ModerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        Filament::setCurrentPanel('admin');
    }

    private function moderator(): User
    {
        return User::factory()->create()->assignRole(User::ROLE_MODERATOR);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function submitted(array $attributes = []): Listing
    {
        $listing = Listing::factory()->create($attributes);

        return app(ChangeListingStatus::class)->handle($listing, ListingStatus::Pending, $listing->user_id);
    }

    #[Test]
    public function submitting_starts_the_clock_and_pre_screens(): void
    {
        Carbon::setTestNow('2027-03-01 09:00:00');

        $listing = $this->submitted(['description' => 'Pay the deposit by Zelle first, then I ship it to you.']);

        $this->assertSame('2027-03-01 09:00:00', $listing->submitted_at?->toDateTimeString());
        $this->assertContains(ScreeningFlag::Scam, $listing->flags());
    }

    #[Test]
    public function only_staff_reach_the_admin_panel(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs($this->moderator())->get('/admin')->assertOk();
        $this->actingAs($this->moderator())->get('/admin/listings')->assertOk();
    }

    #[Test]
    public function the_queue_shows_pending_ads_and_flagged_ones_first(): void
    {
        $clean = $this->submitted(['title' => 'Clean ad']);
        $this->travel(5)->minutes();
        $flagged = $this->submitted(['title' => 'Flagged ad', 'description' => 'Send the deposit via gift card before viewing please.']);
        $live = Listing::factory()->live()->create();

        Livewire::actingAs($this->moderator())
            ->test(ListListings::class)
            ->assertCanSeeTableRecords([$flagged, $clean], inOrder: true)
            ->assertCanNotSeeTableRecords([$live]);
    }

    #[Test]
    public function a_moderator_approves_an_ad(): void
    {
        $listing = $this->submitted();
        $moderator = $this->moderator();

        Livewire::actingAs($moderator)
            ->test(ListListings::class)
            ->callTableAction('approve', $listing)
            ->assertHasNoTableActionErrors();

        $listing->refresh();
        $this->assertSame(ListingStatus::Live, $listing->status);
        $this->assertNotNull($listing->expires_at);
        $this->assertSame($moderator->id, $listing->statusChanges()->first()?->user_id);
        Notification::assertSentTo($listing->user, ListingApproved::class);
    }

    #[Test]
    public function a_moderator_rejects_an_ad_with_a_reason_the_owner_sees(): void
    {
        $listing = $this->submitted(['title' => 'Room, Indians only']);

        Livewire::actingAs($this->moderator())
            ->test(ListListings::class)
            ->callTableAction('reject', $listing, data: ['reason' => RejectionReason::Discriminatory->value, 'note' => 'Please remove the preference.'])
            ->assertHasNoTableActionErrors();

        $listing->refresh();
        $this->assertSame(ListingStatus::Removed, $listing->status);
        $change = $listing->statusChanges()->first();
        $this->assertSame(RejectionReason::Discriminatory, $change?->reason_code);
        $this->assertSame('Please remove the preference.', $change?->reason);

        Notification::assertSentTo($listing->user, ListingRejected::class,
            fn (ListingRejected $n) => $n->reason === RejectionReason::Discriminatory);

        $this->actingAs($listing->user)
            ->get(route('listings.mine'))
            ->assertSee('Not approved')
            ->assertSee('Please remove the preference.');
    }

    #[Test]
    public function rejecting_requires_a_reason(): void
    {
        $listing = $this->submitted();

        Livewire::actingAs($this->moderator())
            ->test(ListListings::class)
            ->callTableAction('reject', $listing, data: ['reason' => null])
            ->assertHasTableActionErrors(['reason' => 'required']);

        $this->assertSame(ListingStatus::Pending, $listing->refresh()->status);
    }

    #[Test]
    public function a_live_ad_can_be_taken_down(): void
    {
        $listing = Listing::factory()->live()->create();

        Livewire::actingAs($this->moderator())
            ->test(ListListings::class)
            ->set('activeTab', 'live')
            ->callTableAction('reject', $listing, data: ['reason' => RejectionReason::Scam->value]);

        $this->assertSame(ListingStatus::Removed, $listing->refresh()->status);
    }

    #[Test]
    public function bulk_approve_skips_ads_that_are_not_pending(): void
    {
        $pending = $this->submitted();
        $removed = Listing::factory()->create(['status' => ListingStatus::Removed]);

        Livewire::actingAs($this->moderator())
            ->test(ListListings::class)
            ->set('activeTab', 'all')
            ->callTableBulkAction('approveSelected', [$pending, $removed]);

        $this->assertSame(ListingStatus::Live, $pending->refresh()->status);
        $this->assertSame(ListingStatus::Removed, $removed->refresh()->status);
    }

    #[Test]
    public function the_review_page_shows_flags_and_owner_history(): void
    {
        $listing = $this->submitted(['description' => 'Call 214-555-0199 to see it. Pickup in Irving any evening.']);

        Livewire::actingAs($this->moderator())
            ->test(ViewListing::class, ['record' => $listing->getRouteKey()])
            ->assertOk()
            ->assertSee(ScreeningFlag::ContactInText->label())
            ->assertSee('1 total, 0 rejected or taken down');
    }

    #[Test]
    public function regular_users_cannot_moderate(): void
    {
        $listing = $this->submitted();

        $this->assertFalse($listing->user->can('moderate', $listing));
        $this->assertTrue($this->moderator()->can('moderate', $listing));
    }

    #[Test]
    public function the_grant_role_command_makes_staff(): void
    {
        $user = User::factory()->create(['email' => 'mod@example.com']);

        $this->artisan('funasia:grant-role', ['email' => 'mod@example.com', 'role' => 'moderator'])->assertSuccessful();
        $this->assertTrue($user->fresh()?->hasRole(User::ROLE_MODERATOR));

        $this->artisan('funasia:grant-role', ['email' => 'mod@example.com', 'role' => 'superuser'])->assertFailed();
        $this->artisan('funasia:grant-role', ['email' => 'mod@example.com', 'role' => 'moderator', '--revoke' => true])->assertSuccessful();
        $this->assertFalse($user->fresh()?->hasRole(User::ROLE_MODERATOR));
    }
}
