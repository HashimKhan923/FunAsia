<?php

namespace Tests\Feature\Modules\Listings;

use App\Models\User;
use App\Modules\Businesses\Contracts\BusinessPlans;
use App\Modules\Businesses\Enums\BusinessCategory;
use App\Modules\Businesses\Models\Business;
use App\Modules\Geo\Models\City;
use App\Modules\Geo\Services\SessionVisitorLocation;
use App\Modules\Listings\Models\Listing;
use App\Modules\Taxonomy\Contracts\CategorySchema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** The rich homepage: hub photo banner, icon strip and the at-a-glance panels. */
class HomeDesignTest extends TestCase
{
    use RefreshDatabase;

    private function city(string $slug, string $region): City
    {
        return City::query()->where('slug', $slug)->whereHas('region', fn ($r) => $r->where('code', $region))->firstOrFail();
    }

    #[Test]
    public function the_banner_shows_the_visitors_hub_or_a_neutral_photo(): void
    {
        $this->get('/')->assertOk()->assertSee('images/photos/hub-community.webp', false);

        $this->withSession([SessionVisitorLocation::COOKIE => $this->city('plano', 'TX')->id.':25'])
            ->get('/')->assertOk()->assertSee('images/photos/hub-dallas.webp', false);
    }

    #[Test]
    public function every_hub_photo_named_in_config_exists(): void
    {
        foreach ((array) config('funasia.photos.hubs') as $slug) {
            $this->assertFileExists(public_path("images/photos/hub-{$slug}.webp"));
            $this->assertFileExists(public_path("images/photos/hub-{$slug}-sm.webp"));
        }
        $this->assertFileExists(public_path('images/photos/hub-'.config('funasia.photos.default').'.webp'));
    }

    #[Test]
    public function the_panels_show_real_jobs_things_for_sale_and_businesses(): void
    {
        $plano = $this->city('plano', 'TX');
        $schema = app(CategorySchema::class);
        Listing::factory()->live()->create([
            'title' => 'Line cook wanted', 'category_id' => $schema->categoryByPath('jobs/full-part-time')->id,
            'type' => 'job', 'details' => ['employment_type' => 'part_time'],
        ]);
        Listing::factory()->live()->create(['title' => 'Teak coffee table']);

        $premium = Business::query()->create([
            'name' => 'Karachi Kitchen', 'slug' => 'karachi-kitchen', 'category' => BusinessCategory::Restaurant,
            'city_id' => $plano->id, 'metro_id' => $plano->metro_id, 'country_code' => 'US',
            'latitude' => (float) $plano->latitude, 'longitude' => (float) $plano->longitude,
        ]);
        // Plans are guarded (only Billing sets them), as in production.
        app(BusinessPlans::class)->setPlan($premium->id, BusinessPlans::PREMIUM, now()->addMonth());
        $premium->refresh();
        Business::query()->create([
            'name' => 'Dhaka Grocery', 'slug' => 'dhaka-grocery', 'category' => BusinessCategory::Grocery,
            'city_id' => $plano->id, 'metro_id' => $plano->metro_id, 'country_code' => 'US',
            'latitude' => (float) $plano->latitude, 'longitude' => (float) $plano->longitude,
        ]);

        $response = $this->get('/')->assertOk()
            ->assertSee('Latest jobs')->assertSee('Line cook wanted')->assertSee('Part-time')
            ->assertSee('Teak coffee table')
            ->assertSee('Karachi Kitchen')->assertSee('Dhaka Grocery');

        // The paid business comes first and is labelled.
        $html = $response->getContent();
        $this->assertLessThan(strpos($html, 'Dhaka Grocery'), strpos($html, 'Karachi Kitchen'));
        $this->assertStringContainsString('Featured', substr($html, strpos($html, 'Karachi Kitchen'), 2000));
        $this->assertTrue($premium->isPremium());
    }

    #[Test]
    public function members_see_plus_instead_of_the_sign_up_card(): void
    {
        $this->get('/')->assertSee('Join your community');
        $this->actingAs(User::factory()->create())->get('/')->assertDontSee('Join your community')->assertSee('See Plus');
    }
}
