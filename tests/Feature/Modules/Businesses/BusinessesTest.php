<?php

namespace Tests\Feature\Modules\Businesses;

use App\Models\User;
use App\Modules\Businesses\Console\ImportOsmBusinesses;
use App\Modules\Businesses\Enums\BusinessCategory;
use App\Modules\Businesses\Filament\Resources\BusinessClaimResource\Pages\ListBusinessClaims;
use App\Modules\Businesses\Models\Business;
use App\Modules\Businesses\Models\BusinessClaim;
use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Geo\Models\City;
use App\Modules\Geo\Services\SessionVisitorLocation;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BusinessesTest extends TestCase
{
    use RefreshDatabase;

    private function city(string $slug, string $region = 'TX'): City
    {
        return City::query()->where('slug', $slug)->whereHas('region', fn ($r) => $r->where('code', $region))->firstOrFail();
    }

    /** @param array<string, mixed> $overrides */
    private function business(array $overrides = []): Business
    {
        $city = $this->city('plano');

        return Business::query()->create([
            'name' => 'Spice Garden',
            'slug' => 'spice-garden',
            'category' => BusinessCategory::Restaurant,
            'city_id' => $city->id,
            'metro_id' => $city->metro_id,
            'country_code' => 'US',
            'latitude' => (float) $city->latitude,
            'longitude' => (float) $city->longitude,
            'languages' => ['spanish', 'english'],
            'source' => 'osm',
            ...$overrides,
        ]);
    }

    #[Test]
    public function the_directory_lists_places_near_the_visitor_with_filters(): void
    {
        $this->business();
        $this->business(['name' => 'Plano Legal Aid', 'slug' => 'pla', 'category' => BusinessCategory::Legal, 'languages' => ['english']]);
        $this->business(['name' => 'Fresh Grocers', 'slug' => 'fresh-grocers', 'category' => BusinessCategory::Grocery]);
        $far = $this->city('toronto', 'ON');
        $this->business(['name' => 'Toronto Sweets', 'slug' => 'toronto-sweets', 'latitude' => (float) $far->latitude, 'longitude' => (float) $far->longitude]);
        $this->business(['name' => 'Hidden Place', 'slug' => 'hidden', 'is_hidden' => true]);

        // Without a location: everywhere.
        $this->get('/businesses')->assertOk()->assertSee('Toronto Sweets');

        $near = $this->withSession([SessionVisitorLocation::COOKIE => $this->city('plano')->id.':25']);

        $near->get('/businesses')->assertOk()
            ->assertSee('Spice Garden')->assertSee('Plano Legal Aid')->assertSee('Fresh Grocers')
            ->assertDontSee('Toronto Sweets')->assertDontSee('Hidden Place');

        $near->get('/businesses?category=legal')->assertOk()
            ->assertSee('Plano Legal Aid')->assertDontSee('Fresh Grocers')->assertDontSee('Spice Garden');

        $near->get('/businesses?language=spanish&q=spice')->assertOk()->assertSee('Spice Garden')->assertDontSee('Plano Legal Aid');
        $near->get('/businesses?category=worship')->assertSessionHasErrors('category'); // no such category any more
    }

    #[Test]
    public function a_business_page_redirects_to_its_canonical_url(): void
    {
        $business = $this->business();

        $this->get($business->url())->assertOk()->assertSee('Spice Garden')->assertSee('Is this your business?');
        $this->get('/businesses/wrong-slug-'.$business->id)->assertRedirect($business->url());
        $this->get('/businesses/x-999999')->assertNotFound();
    }

    #[Test]
    public function an_owner_can_add_and_edit_their_business(): void
    {
        $user = User::factory()->create();
        $city = $this->city('toronto', 'ON');

        $this->actingAs($user)->post('/businesses', [
            'name' => 'Dhaka Grocery',
            'category' => 'grocery',
            'city_id' => $city->id,
            'languages' => ['french', 'english'],
            'website' => 'https://dhaka.example',
        ])->assertRedirect();

        $business = Business::query()->where('name', 'Dhaka Grocery')->firstOrFail();
        $this->assertSame($user->id, $business->owner_id);
        $this->assertSame('CA', $business->country_code);
        $this->assertSame(['french', 'english'], $business->languages);

        $this->put(route('businesses.update', $business), [
            'name' => 'Dhaka Fresh Grocery', 'category' => 'grocery', 'city_id' => $city->id,
        ])->assertRedirect();
        $this->assertSame('Dhaka Fresh Grocery', $business->fresh()?->name);

        $this->actingAs(User::factory()->create())->get(route('businesses.edit', $business))->assertForbidden();
    }

    #[Test]
    public function places_of_worship_cannot_be_listed(): void
    {
        $this->actingAs(User::factory()->create())->post('/businesses', [
            'name' => 'Some Temple', 'category' => 'worship', 'city_id' => $this->city('plano')->id,
        ])->assertSessionHasErrors('category');

        $this->assertFalse(Business::query()->where('name', 'Some Temple')->exists());
    }

    #[Test]
    public function claims_are_reviewed_by_moderators(): void
    {
        $business = $this->business();
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $this->actingAs($alice)->post(route('businesses.claim', $business), ['role' => 'Owner', 'evidence' => 'Call the shop and ask for Alice.'])->assertRedirect();
        $this->actingAs($bob)->post(route('businesses.claim', $business), ['role' => 'Manager', 'evidence' => 'I can send a utility bill.'])->assertRedirect();

        Filament::setCurrentPanel('admin');
        $moderator = User::factory()->create()->assignRole(User::ROLE_MODERATOR);
        $claim = BusinessClaim::query()->where('user_id', $alice->id)->firstOrFail();

        Livewire::actingAs($moderator)->test(ListBusinessClaims::class)
            ->assertCanSeeTableRecords([$claim])
            ->callTableAction('approve', $claim);

        $this->assertSame($alice->id, $business->fresh()?->owner_id);
        $this->assertSame(BusinessClaim::REJECTED, BusinessClaim::query()->where('user_id', $bob->id)->value('status'));

        // Claimed now: no more claims.
        $this->actingAs($bob)->post(route('businesses.claim', $business), ['role' => 'x', 'evidence' => 'Trying again later'])->assertStatus(422);
    }

    #[Test]
    public function the_osm_import_adds_places_and_keeps_claimed_ones(): void
    {
        $plano = $this->city('plano');
        Http::fake(['*' => Http::response(['elements' => [
            ['type' => 'node', 'id' => 1, 'lat' => (float) $plano->latitude, 'lon' => (float) $plano->longitude,
                'tags' => ['shop' => 'bakery', 'name' => 'Plano Bakehouse', 'addr:street' => 'Main St']],
            ['type' => 'way', 'id' => 2, 'center' => ['lat' => (float) $plano->latitude, 'lon' => (float) $plano->longitude],
                'tags' => ['amenity' => 'restaurant', 'cuisine' => 'pakistani', 'name' => 'Karachi Grill', 'website' => 'https://karachi.example']],
            ['type' => 'node', 'id' => 3, 'lat' => (float) $plano->latitude, 'lon' => (float) $plano->longitude,
                'tags' => ['amenity' => 'place_of_worship', 'religion' => 'hindu', 'name' => 'Not imported']],
            ['type' => 'node', 'id' => 4, 'lat' => 1, 'lon' => 1, 'tags' => ['shop' => 'supermarket']], // no name
        ]])]);

        $owned = $this->business(['name' => 'Owner Edited', 'source_ref' => 'osm:way/2', 'owner_id' => User::factory()->create()->id]);

        $this->artisan('businesses:import-osm', ['--metro' => ['dallas']])->assertSuccessful();

        $bakery = Business::query()->where('source_ref', 'osm:node/1')->firstOrFail();
        $this->assertSame(BusinessCategory::SweetsBakery, $bakery->category);
        $this->assertSame('Owner Edited', $owned->fresh()?->name);
        $this->assertFalse(Business::query()->where('name', 'Not imported')->exists());

        // Running again does not duplicate.
        $this->artisan('businesses:import-osm', ['--metro' => ['dallas']])->assertSuccessful();
        $this->assertSame(1, Business::query()->where('source_ref', 'osm:node/1')->count());
    }

    #[Test]
    public function every_hub_is_refreshed_once_a_month_one_night_at_a_time(): void
    {
        $metros = app(GeoDirectory::class)->metros();
        $seen = [];
        foreach (range(1, 31) as $day) {
            $tonight = ImportOsmBusinesses::tonight($metros, $day);
            $this->assertLessThanOrEqual(1, count($tonight), "day {$day} has more than one hub");
            foreach ($tonight as $metro) {
                $seen[] = $metro->slug;
            }
        }
        sort($seen);
        $all = array_map(fn ($m) => $m->slug, $metros);
        sort($all);
        $this->assertSame($all, $seen); // each hub exactly once a month

        // Nights 29–31 are free, so a short month never skips a hub.
        $this->assertSame([], ImportOsmBusinesses::tonight($metros, 30));
    }

    #[Test]
    public function the_import_skips_a_hub_when_no_server_answers(): void
    {
        Http::fake(['*' => Http::response('busy', 502)]);

        $this->artisan('businesses:import-osm', ['--metro' => ['dallas']])
            ->expectsOutputToContain('no Overpass server answered')
            ->assertSuccessful();
    }
}
