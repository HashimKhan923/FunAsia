<?php

namespace Tests\Feature\Modules\Listings;

use App\Models\User;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Support\ListingPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ListingPageTest extends TestCase
{
    use RefreshDatabase;

    private function path(Listing $listing): string
    {
        return (string) parse_url(app(ListingPresenter::class)->url($listing), PHP_URL_PATH);
    }

    #[Test]
    public function a_live_listing_has_a_canonical_url(): void
    {
        $listing = Listing::factory()->live()->create([
            'title' => 'Walnut bookshelf',
            'slug' => 'walnut-bookshelf',
            'details' => ['condition' => 'like_new'],
        ]);

        $this->assertSame("/dallas/for-sale/furniture/walnut-bookshelf-{$listing->id}", $this->path($listing));

        $this->get($this->path($listing))
            ->assertOk()
            ->assertSee('Walnut bookshelf')
            ->assertSee('Like new')   // readable field value
            ->assertSee('Log in to message');
    }

    #[Test]
    public function stale_slugs_redirect_to_the_canonical_url(): void
    {
        $listing = Listing::factory()->live()->create(['slug' => 'walnut-bookshelf']);

        $this->get("/dallas/housing/apartments/old-title-{$listing->id}")
            ->assertRedirect("/dallas/for-sale/furniture/walnut-bookshelf-{$listing->id}")
            ->assertStatus(301);
    }

    #[Test]
    public function pending_listings_are_visible_to_their_owner_only(): void
    {
        $listing = Listing::factory()->create(['status' => ListingStatus::Pending]);
        $path = $this->path($listing);

        $this->get($path)->assertNotFound();
        $this->actingAs(User::factory()->create())->get($path)->assertNotFound();
        $this->actingAs($listing->user)->get($path)->assertOk()->assertSee('Waiting for review');
    }

    #[Test]
    public function owners_can_mark_sold_and_others_cannot(): void
    {
        $listing = Listing::factory()->live()->create();

        $this->actingAs(User::factory()->create())
            ->patch(route('listings.status', $listing), ['status' => 'sold'])
            ->assertForbidden();

        $this->actingAs($listing->user)
            ->patch(route('listings.status', $listing), ['status' => 'sold'])
            ->assertRedirect(route('listings.mine'));

        $this->assertSame(ListingStatus::Sold, $listing->refresh()->status);
    }

    #[Test]
    public function owners_cannot_set_arbitrary_statuses(): void
    {
        $listing = Listing::factory()->create(['status' => ListingStatus::Pending]);

        $this->actingAs($listing->user)
            ->patch(route('listings.status', $listing), ['status' => 'live'])
            ->assertSessionHasErrors('status');

        $this->assertSame(ListingStatus::Pending, $listing->refresh()->status);
    }

    #[Test]
    public function the_dashboard_lists_my_ads_only(): void
    {
        $mine = Listing::factory()->live()->create(['title' => 'My rice cooker']);
        Listing::factory()->live()->create(['title' => 'Someone else’s kettle']);

        $this->actingAs($mine->user)
            ->get(route('listings.mine'))
            ->assertOk()
            ->assertSee('My rice cooker')
            ->assertDontSee('Someone else’s kettle');
    }
}
