<?php

namespace Tests\Feature;

use App\Modules\Businesses\Console\ImportOvertureBusinesses;
use App\Modules\Businesses\Enums\BusinessCategory;
use App\Modules\Businesses\Models\Business;
use App\Modules\Businesses\Support\OvertureClassifier;
use App\Modules\Community\Models\Festival;
use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Geo\Models\City;
use App\Modules\Geo\Services\SessionVisitorLocation;
use App\Modules\Guides\Services\TravelAdvisories;
use App\Modules\Hub\Services\Weather;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Free, keyless data: Overture places, airports, travel advisories, Canada weather, public holidays. */
class FreeDataTest extends TestCase
{
    use RefreshDatabase;

    private function city(string $slug, string $region): City
    {
        return City::query()->where('slug', $slug)->whereHas('region', fn ($r) => $r->where('code', $region))->firstOrFail();
    }

    // ---------------------------------------------------------------- Overture

    #[Test]
    public function the_classifier_takes_every_local_business_but_no_places_of_worship(): void
    {
        $this->assertSame(BusinessCategory::Restaurant, OvertureClassifier::classify('italian_restaurant', 'food_and_drink/restaurant'));
        $this->assertSame(BusinessCategory::Travel, OvertureClassifier::classify('travel_agents', 'travel/travel_agents'));
        $this->assertSame(BusinessCategory::Grocery, OvertureClassifier::classify('grocery_store', 'retail/food/grocery_store'));

        // No religious content, and categories we don't list stay out.
        $this->assertNull(OvertureClassifier::classify('mosque', 'religious_organization/mosque'));
        $this->assertNull(OvertureClassifier::classify('church', 'religious_organization/church'));
        $this->assertNull(OvertureClassifier::classify('hindu_temple', 'religious_organization/hindu_temple'));
        $this->assertNull(OvertureClassifier::classify('gas_station', 'automotive/gas_station'));
    }

    #[Test]
    public function overture_places_are_imported_and_merged_with_existing_ones(): void
    {
        $plano = $this->city('plano', 'TX');
        // Already in the directory from OpenStreetMap, without a phone.
        $osm = Business::query()->create([
            'name' => 'Karachi Grill', 'slug' => 'karachi-grill', 'category' => BusinessCategory::Restaurant,
            'city_id' => $plano->id, 'metro_id' => $plano->metro_id, 'country_code' => 'US',
            'latitude' => 33.0200, 'longitude' => -96.7000, 'source' => 'osm', 'source_ref' => 'osm:node/1',
        ]);

        $csv = tempnam(sys_get_temp_dir(), 'ov');
        file_put_contents($csv, implode("\n", [
            'id,name,category,hierarchy,lat,lng,street,locality,region,country,phone,website,confidence',
            'a1,KARACHI GRILL LLC,pakistani_restaurant,food_and_drink/restaurant,33.0201,-96.7001,1 Main St,Plano,TX,US,+19725550100,https://karachigrill.example,0.9',
            'a2,Madina Travels,travel_agents,travel/travel_agents,33.0300,-96.7100,2 Oak Ave,Plano,TX,US,,,0.8',
            'a3,Sunshine Vacations,travel_agents,travel/travel_agents,33.0400,-96.7200,3 Elm St,Plano,TX,US,,,0.9',
            'a4,First Baptist Church,church,religious_organization/church,33.0500,-96.7300,4 Pine Rd,Plano,TX,US,,,0.9',
        ]));

        $this->artisan('businesses:import-overture', ['--metro' => ['dallas'], '--file' => $csv])->assertSuccessful();

        // Merged: the OSM place keeps its row and gains the phone; no duplicate.
        $this->assertSame('+19725550100', $osm->fresh()?->phone);
        $this->assertSame(1, Business::query()->where('name', 'like', 'Karachi Grill%')->count());

        $this->assertTrue(Business::query()->where(['source_ref' => 'overture:a2', 'category' => BusinessCategory::Travel->value])->exists());
        $this->assertTrue(Business::query()->where('name', 'Sunshine Vacations')->exists());
        $this->assertFalse(Business::query()->where('source_ref', 'overture:a4')->exists()); // no places of worship

        $this->get(Business::query()->where('source_ref', 'overture:a2')->firstOrFail()->url())->assertOk()->assertSee('Overture Maps Foundation');
        @unlink($csv);
    }

    #[Test]
    public function names_match_across_spellings(): void
    {
        $this->assertTrue(ImportOvertureBusinesses::sameName('Karachi Grill', 'KARACHI GRILL LLC'));
        $this->assertTrue(ImportOvertureBusinesses::sameName('The Spice Bazaar', 'Spice Bazaar & Sweets'));
        $this->assertFalse(ImportOvertureBusinesses::sameName('Karachi Grill', 'Lahore Grill'));
    }

    // ---------------------------------------------------------------- Airports

    #[Test]
    public function airports_with_scheduled_flights_are_imported_and_found_nearby(): void
    {
        $csv = tempnam(sys_get_temp_dir(), 'ap');
        file_put_contents($csv, implode("\n", [
            '"id","ident","type","name","latitude_deg","longitude_deg","elevation_ft","continent","iso_country","iso_region","municipality","scheduled_service","icao_code","iata_code","gps_code","local_code","home_link","wikipedia_link","keywords"',
            '1,"KDFW","large_airport","Dallas Fort Worth International Airport",32.896801,-97.038002,607,"NA","US","US-TX","Dallas-Fort Worth","yes","KDFW","DFW","KDFW","DFW","","",""',
            '2,"KDAL","large_airport","Dallas Love Field",32.847099,-96.851799,487,"NA","US","US-TX","Dallas","yes","KDAL","DAL","KDAL","DAL","","",""',
            '3,"KADS","small_airport","Addison Airport",32.9686,-96.8364,644,"NA","US","US-TX","Dallas","no","KADS","ADS","KADS","ADS","","",""',
            '4,"OPLA","large_airport","Allama Iqbal International Airport",31.5216,74.4036,712,"AS","PK","PK-PB","Lahore","yes","OPLA","LHE","OPLA","","","",""',
        ]));

        $this->artisan('geo:import-airports', ['--file' => $csv])->assertSuccessful();
        $codes = array_map(fn ($a) => $a->iata, app(GeoDirectory::class)->nearestAirports(33.02, -96.70));

        $this->assertSame(['DAL', 'DFW'], $codes); // small, unscheduled and foreign airports are left out
        @unlink($csv);
    }

    // ---------------------------------------------------------------- Travel advisories

    #[Test]
    public function the_travel_page_shows_both_governments_advisories(): void
    {
        Http::fake([
            'cadataapi.state.gov/*' => Http::response([
                ['Title' => 'Mexico - Level 2: Exercise Increased Caution', 'Link' => 'https://travel.state.gov/mex', 'Category' => ['MX']],
                ['Title' => "Cote D'Ivoire - Level 1: Exercise Normal Precautions", 'Link' => 'https://travel.state.gov/civ', 'Category' => ['IV']],
            ]),
            'data.international.gc.ca/*' => Http::response(['data' => [
                'MX' => ['country-iso' => 'MX', 'advisory-state' => 1, 'eng' => ['name' => 'Mexico', 'url-slug' => 'mexico']],
                'CI' => ['country-iso' => 'CI', 'advisory-state' => 0, 'eng' => ['name' => "Côte d'Ivoire", 'url-slug' => 'cote-d-ivoire']],
            ]]),
        ]);

        $this->artisan('guides:advisories')->assertSuccessful();
        $advice = collect(app(TravelAdvisories::class)->all())->keyBy('key');
        $this->assertSame(2, $advice['mexico']['us']['level']);
        $this->assertSame('Exercise a high degree of caution', $advice['mexico']['ca']['label']);
        // Different spellings of one country become one row.
        $this->assertSame(1, $advice['cote-divoire']['us']['level']);
        $this->assertSame(0, $advice['cote-divoire']['ca']['level']);
        $this->assertCount(2, $advice);

        $this->get('/travel')->assertOk()->assertSee('Official travel advice')->assertSee('Exercise Increased Caution')->assertSee('https://travel.gc.ca/destinations/mexico', false);
    }

    #[Test]
    public function a_failed_refresh_keeps_the_last_good_advice(): void
    {
        Cache::forever('guides.advisories.us', ['mexico' => ['name' => 'Mexico', 'level' => 2, 'label' => 'Exercise Increased Caution', 'url' => 'https://travel.state.gov/mex']]);
        Http::fake(['*' => Http::response('down', 503)]);

        $this->artisan('guides:advisories')->assertSuccessful();
        $this->assertSame(2, app(TravelAdvisories::class)->all()[0]['us']['level'] ?? null);
    }

    // ---------------------------------------------------------------- Canada weather

    #[Test]
    public function canadian_cities_get_environment_canada_forecasts(): void
    {
        $forecast = fn (string $name, int $temp, string $class, string $summary) => [
            'period' => ['textForecastName' => ['en' => $name, 'fr' => $name]],
            'temperatures' => ['temperature' => [['class' => ['en' => $class], 'value' => ['en' => $temp, 'fr' => $temp]]]],
            'abbreviatedForecast' => ['icon' => ['url' => 'https://weather.gc.ca/weathericons/02.gif'], 'textSummary' => ['en' => $summary, 'fr' => $summary]],
        ];
        Http::fake(['api.weather.gc.ca/*' => Http::response(['features' => [
            ['geometry' => ['coordinates' => [-79.0, 44.5]], 'properties' => ['forecastGroup' => ['forecasts' => [$forecast('Today', 99, 'high', 'Far away')]]]],
            ['geometry' => ['coordinates' => [-79.38, 43.65]], 'properties' => ['forecastGroup' => ['forecasts' => [$forecast('Today', 4, 'high', 'A mix of sun and cloud'), $forecast('Tonight', -1, 'low', 'Partly cloudy')]]]],
        ]])]);

        $periods = app(Weather::class)->forecast(43.65, -79.38, 'CA');

        $this->assertSame('Today', $periods[0]['name']);
        $this->assertSame(4, $periods[0]['temperature']); // the nearest city page, not the first one
        $this->assertSame('C', $periods[0]['unit']);
        $this->assertFalse($periods[1]['daytime']);

        $toronto = $this->city('toronto', 'ON');
        $this->withSession([SessionVisitorLocation::COOKIE => $toronto->id.':25'])->get('/')->assertOk()
            ->assertSee('Environment and Climate Change Canada');
    }

    // ---------------------------------------------------------------- Public holidays

    #[Test]
    public function us_and_canadian_public_holidays_are_imported_without_religious_days(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-02'));
        Festival::query()->delete();
        $day = fn (string $date, string $name, bool $global = true, array $types = ['Public']) => ['date' => $date, 'name' => $name, 'global' => $global, 'types' => $types];
        Http::fake([
            'date.nager.at/api/v3/PublicHolidays/2027/US' => Http::response([
                $day('2027-01-01', "New Year's Day"),
                $day('2027-07-04', 'Independence Day'),
                $day('2027-09-06', 'Labour Day'),
                $day('2027-12-25', 'Christmas Day'),
                $day('2027-03-02', 'Texas Independence Day', false),
            ]),
            'date.nager.at/api/v3/PublicHolidays/2027/CA' => Http::response([
                $day('2027-01-01', "New Year's Day"),
                $day('2027-07-01', 'Canada Day'),
                $day('2027-03-26', 'Good Friday'),
            ]),
            '*' => Http::response([]),
        ]);

        $this->artisan('holidays:import', ['--years' => 0])->assertSuccessful();

        $names = Festival::query()->orderBy('starts_on')->pluck('name')->all();
        $this->assertSame(["New Year's Day", 'Canada Day', 'Independence Day', 'Labor Day'], $names);
        $this->assertSame(['us', 'ca'], Festival::query()->where('name', "New Year's Day")->firstOrFail()->communities);

        // Running again adds nothing.
        $this->artisan('holidays:import', ['--years' => 0])->assertSuccessful();
        $this->assertSame(4, Festival::query()->count());

        $this->get('/holidays?country=ca')->assertOk()->assertSee('Canada Day')->assertDontSee('Independence Day');
        $this->get('/festivals')->assertRedirect('/holidays');
    }
}
