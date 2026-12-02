<?php

namespace Tests\Feature\Modules\Geo;

use App\Modules\Geo\Models\City;
use App\Modules\Geo\Models\Metro;
use App\Modules\Geo\Models\Region;
use App\Modules\Geo\Services\SessionVisitorLocation;
use App\Modules\Listings\Models\Listing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NorthAmericaTest extends TestCase
{
    use RefreshDatabase;

    private function city(string $slug, string $region): City
    {
        return City::query()->where('slug', $slug)->whereHas('region', fn ($r) => $r->where('code', $region))->firstOrFail();
    }

    /** Puts the visitor in a city, as the location picker does. */
    private function visitFrom(City $city, int $radius = 25): static
    {
        return $this->withSession([SessionVisitorLocation::COOKIE => "{$city->id}:{$radius}"]);
    }

    private function liveIn(City $city, string $title): Listing
    {
        $city->loadMissing('region.country');

        return Listing::factory()->live()->create([
            'title' => $title,
            'city_id' => $city->id,
            'metro_id' => $city->metro_id,
            'country_code' => $city->region->country->code,
            'currency' => $city->region->country->currency,
            'latitude' => $city->latitude,
            'longitude' => $city->longitude,
        ]);
    }

    #[Test]
    public function every_state_province_and_hub_is_seeded(): void
    {
        $this->assertSame(51 + 13, Region::query()->count()); // 50 states + DC, 10 provinces + 3 territories
        $this->assertSame(25, Metro::query()->where('is_active', true)->count());
        $this->assertSame('toronto', $this->city('toronto', 'ON')->metro?->slug);
        $this->assertSame('dallas', $this->city('plano', 'TX')->metro?->slug);
    }

    #[Test]
    public function hubs_and_countries_have_pages(): void
    {
        $this->liveIn($this->city('toronto', 'ON'), 'Sofa in Toronto');
        $this->liveIn($this->city('plano', 'TX'), 'Desk in Plano');

        $this->get('/toronto')->assertOk()->assertSee('Sofa in Toronto')->assertDontSee('Desk in Plano');
        $this->get('/ca')->assertOk()->assertSee('Sofa in Toronto')->assertDontSee('Desk in Plano');
        $this->get('/us')->assertOk()->assertSee('Desk in Plano')->assertDontSee('Sofa in Toronto');
        $this->get('/vancouver')->assertOk();
        $this->get('/not-a-hub')->assertNotFound();
    }

    #[Test]
    public function near_me_uses_the_visitors_radius(): void
    {
        $this->liveIn($this->city('plano', 'TX'), 'Desk in Plano');
        $this->liveIn($this->city('fort-worth', 'TX'), 'Bed in Fort Worth'); // about 37 miles from Plano

        $this->visitFrom($this->city('plano', 'TX'), 25)->get('/near-me')
            ->assertOk()
            ->assertSee('Near Plano, TX')
            ->assertSee('Desk in Plano')
            ->assertDontSee('Bed in Fort Worth');

        $this->visitFrom($this->city('plano', 'TX'), 50)->get('/near-me')
            ->assertSee('Bed in Fort Worth');
    }

    #[Test]
    public function without_a_location_near_me_covers_all_of_north_america(): void
    {
        $this->liveIn($this->city('toronto', 'ON'), 'Sofa in Toronto');
        $this->liveIn($this->city('plano', 'TX'), 'Desk in Plano');

        $this->get('/near-me')->assertOk()->assertSee('All of North America')->assertSee('Sofa in Toronto')->assertSee('Desk in Plano');
    }

    #[Test]
    public function an_empty_area_shows_the_closest_listings_instead(): void
    {
        $this->liveIn($this->city('fort-worth', 'TX'), 'Bed in Fort Worth');

        $this->visitFrom($this->city('plano', 'TX'), 10)->get('/near-me')
            ->assertOk()
            ->assertSee('Here are the closest matches instead.')
            ->assertSee('Bed in Fort Worth')
            ->assertSee(' mi'); // distance badge
    }

    #[Test]
    public function the_homepage_follows_the_visitor(): void
    {
        $this->liveIn($this->city('plano', 'TX'), 'Desk in Plano');

        $this->get('/')->assertOk()->assertSee('Fresh across North America');
        $this->visitFrom($this->city('plano', 'TX'))->get('/')->assertOk()->assertSee('Fresh near Plano')->assertSee('Desk in Plano');
    }

    #[Test]
    public function city_search_finds_towns_in_both_countries(): void
    {
        $this->getJson('/location/search?q=toro')->assertOk()->assertJsonFragment(['label' => 'Toronto, ON', 'country' => 'CA']);
        $this->getJson('/location/search?q=plano,%20tx')->assertOk()->assertJsonFragment(['label' => 'Plano, TX']);
        $this->getJson('/location/search?q=p')->assertOk()->assertExactJson([]);
    }

    #[Test]
    public function a_location_can_be_set_by_city_or_by_gps(): void
    {
        $plano = $this->city('plano', 'TX');

        $this->postJson('/location', ['city_id' => $plano->id, 'radius' => 50])
            ->assertOk()->assertJson(['city' => 'Plano, TX'])
            ->assertSessionHas(SessionVisitorLocation::COOKIE, "{$plano->id}:50");

        // GPS just north of Brampton snaps to the nearest known town.
        $this->postJson('/location', ['latitude' => 43.70, 'longitude' => -79.40])
            ->assertOk()->assertJson(['city' => 'Toronto, ON', 'country' => 'CA']);

        // The middle of the Atlantic is not in North America.
        $this->postJson('/location', ['latitude' => 30.0, 'longitude' => -40.0])->assertStatus(422);
        $this->postJson('/location', ['city_id' => $plano->id, 'radius' => 7])->assertJsonValidationErrors('radius');
    }

    #[Test]
    public function the_geonames_import_adds_towns_and_assigns_hubs(): void
    {
        $dir = storage_path('framework/testing/geonames');
        @mkdir($dir, 0755, true);

        // Real GeoNames column layout (19 tab-separated fields); Brampton uses Ontario's numeric admin1 code.
        $row = fn (array $f) => implode("\t", $f);
        file_put_contents("{$dir}/cities1000.txt", implode("\n", [
            $row(['5907364', 'Brampton', 'Brampton', '', '43.68341', '-79.76633', 'P', 'PPLA3', 'CA', '', '08', '', '', '', '656480', '', '218', 'America/Toronto', '2024-01-01']),
            $row(['5586437', 'Boise', 'Boise', '', '43.6135', '-116.20345', 'P', 'PPLA', 'US', '', 'ID', '', '', '', '235684', '', '824', 'America/Boise', '2024-01-01']),
            $row(['1275339', 'Mumbai', 'Mumbai', '', '19.07283', '72.88261', 'P', 'PPLA', 'IN', '', '16', '', '', '', '12691836', '', '8', 'Asia/Kolkata', '2024-01-01']),
            $row(['4719457', 'Plano', 'Plano', '', '33.01984', '-96.69889', 'P', 'PPL', 'US', '', 'TX', '', '', '', '283558', '', '199', 'America/Chicago', '2024-01-01']),
        ]));
        file_put_contents("{$dir}/admin1.txt", "CA.08\tOntario\tOntario\t6093943\nUS.ID\tIdaho\tIdaho\t5596512\nUS.TX\tTexas\tTexas\t4736286\n");

        $this->artisan('geo:import-cities', ['--file' => "{$dir}/cities1000.txt", '--admin1' => "{$dir}/admin1.txt"])->assertSuccessful();

        $brampton = $this->city('brampton', 'ON');
        $this->assertSame(656480, $brampton->population);
        $this->assertSame('toronto', $brampton->metro?->slug);
        $this->assertNull($this->city('boise', 'ID')->metro_id);
        $this->assertSame(0, City::query()->where('name', 'Mumbai')->count());

        // The seeded Plano is updated in place, not duplicated.
        $this->assertSame(1, City::query()->where('slug', 'plano')->whereHas('region', fn ($r) => $r->where('code', 'TX'))->count());
        $this->assertSame(4719457, $this->city('plano', 'TX')->geonames_id);
    }
}
