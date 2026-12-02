<?php

namespace Tests\Feature\Phase6;

use App\Modules\Businesses\Enums\BusinessCategory;
use App\Modules\Businesses\Models\Business;
use App\Modules\Geo\Models\City;
use App\Modules\Geo\Services\SessionVisitorLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GuidesTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_settle_in_guide_follows_the_visitors_country(): void
    {
        $this->get('/settle-in')->assertOk()->assertSee('Social Security number')->assertSee('Get help in your language');
        $this->get('/settle-in?country=ca')->assertOk()->assertSee('Social Insurance Number');

        $toronto = City::query()->where('slug', 'toronto')->firstOrFail();
        $this->withSession([SessionVisitorLocation::COOKIE => "{$toronto->id}:25"])->get('/settle-in')->assertSee('Social Insurance Number');
    }

    #[Test]
    public function a_campus_page_shows_food_rooms_and_jobs_nearby(): void
    {
        $plano = City::query()->where('slug', 'richardson')->firstOrFail();
        // UT Dallas is in Richardson.
        foreach ([['Campus Noodle Bar', BusinessCategory::Restaurant], ['Comet Market', BusinessCategory::Grocery]] as [$name, $category]) {
            Business::query()->create([
                'name' => $name, 'slug' => str()->slug($name), 'category' => $category,
                'city_id' => $plano->id, 'metro_id' => $plano->metro_id, 'country_code' => 'US',
                'latitude' => 32.99, 'longitude' => -96.75, 'source' => 'owner',
            ]);
        }

        $this->get('/students')->assertOk()->assertSee('UT Dallas')->assertSee('University of Toronto');
        $this->get('/students/ut-dallas')->assertOk()->assertSee('Campus Noodle Bar')->assertSee('Comet Market')->assertSee('Rooms near campus')->assertDontSee('mosque');
        $this->get('/students/nowhere')->assertNotFound();
    }

    #[Test]
    public function the_travel_page_is_general_with_a_world_clock(): void
    {
        $this->get('/travel')->assertOk()
            ->assertSee('World clock')->assertSee('London')->assertSee('Tokyo')->assertSee('Mexico City')
            ->assertSee('travel.state.gov')
            ->assertDontSee('Karachi')->assertDontSee('passportindia.gov.in')->assertDontSee('Call home clock');
    }
}
