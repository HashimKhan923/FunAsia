<?php

namespace Tests\Feature\Modules\Listings;

use App\Models\User;
use App\Modules\Geo\Models\City;
use App\Modules\Geo\Models\Region;
use App\Modules\Listings\Actions\CreateListing;
use App\Modules\Listings\Data\NewListingData;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Support\ListingPresenter;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use App\Modules\Taxonomy\Enums\ListingType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CreateListingTest extends TestCase
{
    use RefreshDatabase;

    private function categoryId(string $path): int
    {
        return app(CategorySchema::class)->categoryByPath($path)->id;
    }

    private function cityId(string $slug, string $region = 'TX'): int
    {
        return (int) City::query()->where('slug', $slug)->whereHas('region', fn ($r) => $r->where('code', $region))->value('id');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function data(array $overrides = []): NewListingData
    {
        return new NewListingData(...array_merge([
            'userId' => User::factory()->create()->id,
            'categoryId' => $this->categoryId('housing/rooms-roommates'),
            'cityId' => $this->cityId('richardson'),
            'title' => 'Private room near UT Dallas',
            'description' => 'Furnished private room in a 3-bedroom house, 5 minutes from campus.',
            'details' => ['move_in_date' => '2027-01-10', 'bathroom' => 'shared', 'vegetarian_kitchen' => true],
            'priceCents' => 65000,
        ], $overrides));
    }

    private function expectValidationError(string $field, callable $callback): void
    {
        try {
            $callback();
            $this->fail("Expected a validation error on [{$field}].");
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors());
        }
    }

    #[Test]
    public function it_creates_a_draft_in_the_citys_hub_and_logs_it(): void
    {
        $richardson = City::query()->with('metro')->findOrFail($this->cityId('richardson'));

        $listing = app(CreateListing::class)->handle($this->data());

        $this->assertSame(ListingStatus::Draft, $listing->status);
        $this->assertSame(ListingType::Housing, $listing->type);
        $this->assertSame('private-room-near-ut-dallas', $listing->slug);
        $this->assertSame('USD', $listing->currency);
        $this->assertSame('US', $listing->country_code);
        $this->assertSame($richardson->metro_id, $listing->metro_id);
        $this->assertSame('dallas', $richardson->metro?->slug);

        // No exact point given: the city centre is used, and only an approximate area is shown.
        $this->assertEqualsWithDelta($richardson->latitude, $listing->latitude, 0.00001);
        $this->assertFalse($listing->show_exact_location);

        $change = $listing->statusChanges()->sole();
        $this->assertNull($change->from_status);
        $this->assertSame(ListingStatus::Draft, $change->to_status);
    }

    #[Test]
    public function a_town_outside_every_hub_still_works(): void
    {
        $idaho = Region::query()->where('code', 'ID')->firstOrFail();
        $boise = City::query()->create(['region_id' => $idaho->id, 'slug' => 'boise', 'name' => 'Boise', 'latitude' => 43.6150, 'longitude' => -116.2023]);

        $listing = app(CreateListing::class)->handle($this->data(['cityId' => $boise->id]));

        $this->assertNull($listing->metro_id);
        $this->assertSame('US', $listing->country_code);
        $this->assertStringContainsString('/us/housing/rooms-roommates/', app(ListingPresenter::class)->url($listing));
    }

    #[Test]
    public function a_canadian_town_is_priced_in_canadian_dollars(): void
    {
        $listing = app(CreateListing::class)->handle($this->data(['cityId' => $this->cityId('toronto', 'ON')]));

        $this->assertSame('CAD', $listing->currency);
        $this->assertSame('CA', $listing->country_code);
        $this->assertStringContainsString('/toronto/', app(ListingPresenter::class)->url($listing));
    }

    #[Test]
    public function housing_never_shows_an_exact_point(): void
    {
        $listing = app(CreateListing::class)->handle($this->data(['latitude' => 32.9857, 'longitude' => -96.7502]));

        $this->assertEqualsWithDelta(32.9857, $listing->latitude, 0.00001);
        $this->assertFalse($listing->show_exact_location);
    }

    #[Test]
    public function an_event_with_a_point_shows_it(): void
    {
        $listing = app(CreateListing::class)->handle($this->data([
            'categoryId' => $this->categoryId('events/festivals'),
            'title' => 'Eid Mela in Irving',
            'description' => 'Food stalls, music and fireworks for the whole family.',
            'details' => ['starts_at' => '2027-10-30'],
            'priceCents' => null,
            'latitude' => 32.8140,
            'longitude' => -96.9489,
        ]));

        $this->assertTrue($listing->show_exact_location);
    }

    #[Test]
    public function it_rejects_a_parent_category(): void
    {
        $this->expectValidationError('category_id', fn () => app(CreateListing::class)->handle(
            $this->data(['categoryId' => $this->categoryId('housing')]),
        ));
    }

    #[Test]
    public function it_rejects_an_unknown_city(): void
    {
        $this->expectValidationError('city_id', fn () => app(CreateListing::class)->handle(
            $this->data(['cityId' => 999_999]),
        ));
    }

    #[Test]
    public function it_validates_category_fields(): void
    {
        $this->expectValidationError('details.move_in_date', fn () => app(CreateListing::class)->handle(
            $this->data(['details' => ['bathroom' => 'shared']]),
        ));
    }

    #[Test]
    public function it_validates_the_basics(): void
    {
        $this->expectValidationError('title', fn () => app(CreateListing::class)->handle(
            $this->data(['title' => 'Room']),
        ));
    }
}
