<?php

namespace Tests\Feature\Modules\Listings;

use App\Modules\Listings\Models\Listing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NearbySearchTest extends TestCase
{
    use RefreshDatabase;

    private const DOWNTOWN_DALLAS = [32.7767, -96.7970];

    #[Test]
    public function it_finds_listings_within_the_radius_nearest_first(): void
    {
        $dallas = Listing::factory()->live()->at(32.7800, -96.8000)->create(['title' => 'Dallas sofa']);
        $irving = Listing::factory()->live()->at(32.8140, -96.9489)->create(['title' => 'Irving desk']);   // ~9.2 mi
        Listing::factory()->live()->at(32.7555, -97.3308)->create(['title' => 'Fort Worth bed']);         // ~31 mi

        $results = Listing::query()->live()->nearby(...self::DOWNTOWN_DALLAS, radiusMiles: 10)->get();

        $this->assertSame([$dallas->id, $irving->id], $results->pluck('id')->all());
        $this->assertEqualsWithDelta(9.2, (float) $results[1]->distance_miles, 0.2);
    }

    #[Test]
    public function a_wider_radius_includes_fort_worth(): void
    {
        Listing::factory()->live()->at(32.7555, -97.3308)->create();

        $this->assertCount(0, Listing::query()->nearby(...self::DOWNTOWN_DALLAS, radiusMiles: 25)->get());
        $this->assertCount(1, Listing::query()->nearby(...self::DOWNTOWN_DALLAS, radiusMiles: 35)->get());
    }

    #[Test]
    public function moving_a_listing_moves_its_point(): void
    {
        $listing = Listing::factory()->live()->at(32.7555, -97.3308)->create();
        $this->assertCount(0, Listing::query()->nearby(...self::DOWNTOWN_DALLAS, radiusMiles: 5)->get());

        $listing->update(['latitude' => 32.7790, 'longitude' => -96.8010]);

        $this->assertCount(1, Listing::query()->nearby(...self::DOWNTOWN_DALLAS, radiusMiles: 5)->get());
    }

    #[Test]
    public function the_raw_point_is_never_serialised(): void
    {
        $listing = Listing::factory()->create();

        $this->assertArrayNotHasKey('location', $listing->fresh()->toArray());
    }
}
