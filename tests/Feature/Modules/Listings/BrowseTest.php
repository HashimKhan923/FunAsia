<?php

namespace Tests\Feature\Modules\Listings;

use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BrowseTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function liveIn(string $categoryPath, array $attributes = []): Listing
    {
        $category = app(CategorySchema::class)->categoryByPath($categoryPath);

        return Listing::factory()->live()->create([
            'category_id' => $category->id,
            'type' => $category->listingType,
            ...$attributes,
        ]);
    }

    #[Test]
    public function the_homepage_shows_categories_and_fresh_listings(): void
    {
        $this->liveIn('for-sale/furniture', ['title' => 'Teak dining table']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Housing')
            ->assertSee('Events')
            ->assertSee('Teak dining table')
            ->assertDontSee('No listings yet');
    }

    #[Test]
    public function browse_shows_only_live_listings(): void
    {
        $this->liveIn('for-sale/furniture', ['title' => 'Live sofa']);
        $this->liveIn('for-sale/furniture', ['title' => 'Pending sofa'])->forceFill(['status' => ListingStatus::Pending])->save();

        $this->get('/dallas')->assertOk()->assertSee('Live sofa')->assertDontSee('Pending sofa');
    }

    #[Test]
    public function a_top_level_category_includes_its_subcategories(): void
    {
        $this->liveIn('housing/rooms-roommates', ['title' => 'Room in Irving', 'details' => ['move_in_date' => '2027-01-01']]);
        $this->liveIn('housing/apartments', ['title' => 'Two-bed apartment', 'details' => ['bedrooms' => 2, 'bathrooms' => 1, 'move_in_date' => '2027-01-01']]);
        $this->liveIn('for-sale/furniture', ['title' => 'Bookshelf']);

        $this->get('/dallas/housing')
            ->assertOk()
            ->assertSee('Room in Irving')
            ->assertSee('Two-bed apartment')
            ->assertDontSee('Bookshelf')
            ->assertSee('Rooms &amp; roommates', false);
    }

    #[Test]
    public function field_filters_work_inside_a_subcategory(): void
    {
        $this->liveIn('for-sale/furniture', ['title' => 'New recliner', 'details' => ['condition' => 'new']]);
        $this->liveIn('for-sale/furniture', ['title' => 'Old recliner', 'details' => ['condition' => 'fair']]);

        $this->get('/dallas/for-sale/furniture?condition=new')
            ->assertOk()
            ->assertSee('New recliner')
            ->assertDontSee('Old recliner');
    }

    #[Test]
    public function boolean_filters_match_json_true(): void
    {
        $this->liveIn('housing/rooms-roommates', ['title' => 'Furnished room', 'details' => ['move_in_date' => '2027-01-01', 'furnished' => true]]);
        $this->liveIn('housing/rooms-roommates', ['title' => 'Empty room', 'details' => ['move_in_date' => '2027-01-01', 'furnished' => false]]);

        $this->get('/dallas/housing/rooms-roommates?furnished=1')
            ->assertOk()
            ->assertSee('Furnished room')
            ->assertDontSee('Empty room');
    }

    #[Test]
    public function unknown_filter_keys_are_ignored(): void
    {
        $this->liveIn('housing/apartments', ['title' => 'Quiet apartment', 'details' => ['bedrooms' => 1, 'bathrooms' => 1, 'move_in_date' => '2027-01-01']]);

        // gender_preference is not a field of apartments, so it must not filter anything.
        $this->get('/dallas/housing/apartments?gender_preference=male')->assertOk()->assertSee('Quiet apartment');
    }

    #[Test]
    public function keyword_price_and_sort_filters_work(): void
    {
        $this->liveIn('for-sale/furniture', ['title' => 'Leather sofa', 'price_cents' => 40000]);
        $this->liveIn('for-sale/furniture', ['title' => 'Fabric sofa', 'price_cents' => 15000]);
        $this->liveIn('for-sale/furniture', ['title' => 'Oak desk', 'price_cents' => 9000]);

        $this->get('/dallas?q=sofa')->assertSee('Leather sofa')->assertSee('Fabric sofa')->assertDontSee('Oak desk');
        $this->get('/dallas?q=sofa&max_price=200')->assertSee('Fabric sofa')->assertDontSee('Leather sofa');
        $this->get('/dallas?q=sofa&sort=price_asc')->assertSeeInOrder(['Fabric sofa', 'Leather sofa']);
        $this->get('/dallas?q=sofa&sort=price_desc')->assertSeeInOrder(['Leather sofa', 'Fabric sofa']);
    }

    #[Test]
    public function every_search_word_must_match(): void
    {
        $this->liveIn('for-sale/furniture', ['title' => 'Leather armchair']);
        $this->liveIn('for-sale/furniture', ['title' => 'Fabric armchair']);

        $this->get('/dallas?q=armchair+leather')
            ->assertOk()
            ->assertSee('Leather armchair')
            ->assertDontSee('Fabric armchair');
    }

    #[Test]
    public function unknown_places_and_categories_are_not_found(): void
    {
        $this->get('/dallas/not-a-category')->assertNotFound();
        $this->get('/atlantis')->assertNotFound();
    }
}
