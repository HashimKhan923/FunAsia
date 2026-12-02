<?php

namespace App\Modules\Geo\Database\Seeders;

use App\Modules\Geo\Actions\AssignCitiesToMetros;
use App\Modules\Geo\Models\City;
use App\Modules\Geo\Models\Country;
use App\Modules\Geo\Models\Metro;
use App\Modules\Geo\Models\Region;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * North America reference geography: every state and province, the metro hubs,
 * and each hub's main city. Every other town comes from `php artisan geo:import-cities`.
 *
 * Hub coordinates are approximate city centres; the GeoNames import refines the cities.
 */
class GeoSeeder extends Seeder
{
    /** @var array<string, string> */
    private const US_STATES = [
        'AL' => 'Alabama', 'AK' => 'Alaska', 'AZ' => 'Arizona', 'AR' => 'Arkansas', 'CA' => 'California',
        'CO' => 'Colorado', 'CT' => 'Connecticut', 'DE' => 'Delaware', 'DC' => 'District of Columbia',
        'FL' => 'Florida', 'GA' => 'Georgia', 'HI' => 'Hawaii', 'ID' => 'Idaho', 'IL' => 'Illinois',
        'IN' => 'Indiana', 'IA' => 'Iowa', 'KS' => 'Kansas', 'KY' => 'Kentucky', 'LA' => 'Louisiana',
        'ME' => 'Maine', 'MD' => 'Maryland', 'MA' => 'Massachusetts', 'MI' => 'Michigan', 'MN' => 'Minnesota',
        'MS' => 'Mississippi', 'MO' => 'Missouri', 'MT' => 'Montana', 'NE' => 'Nebraska', 'NV' => 'Nevada',
        'NH' => 'New Hampshire', 'NJ' => 'New Jersey', 'NM' => 'New Mexico', 'NY' => 'New York',
        'NC' => 'North Carolina', 'ND' => 'North Dakota', 'OH' => 'Ohio', 'OK' => 'Oklahoma', 'OR' => 'Oregon',
        'PA' => 'Pennsylvania', 'RI' => 'Rhode Island', 'SC' => 'South Carolina', 'SD' => 'South Dakota',
        'TN' => 'Tennessee', 'TX' => 'Texas', 'UT' => 'Utah', 'VT' => 'Vermont', 'VA' => 'Virginia',
        'WA' => 'Washington', 'WV' => 'West Virginia', 'WI' => 'Wisconsin', 'WY' => 'Wyoming',
    ];

    /** @var array<string, string> */
    private const CA_PROVINCES = [
        'AB' => 'Alberta', 'BC' => 'British Columbia', 'MB' => 'Manitoba', 'NB' => 'New Brunswick',
        'NL' => 'Newfoundland and Labrador', 'NS' => 'Nova Scotia', 'NT' => 'Northwest Territories',
        'NU' => 'Nunavut', 'ON' => 'Ontario', 'PE' => 'Prince Edward Island', 'QC' => 'Quebec',
        'SK' => 'Saskatchewan', 'YT' => 'Yukon',
    ];

    /**
     * slug => [hub name, country, region, main city, latitude, longitude, timezone, radius miles]
     *
     * @var array<string, array{string, string, string, string, float, float, string, int}>
     */
    private const HUBS = [
        'new-york' => ['New York – New Jersey', 'US', 'NY', 'New York City', 40.7128, -74.0060, 'America/New_York', 50],
        'bay-area' => ['SF Bay Area', 'US', 'CA', 'San Jose', 37.3382, -121.8863, 'America/Los_Angeles', 55],
        'toronto' => ['Toronto GTA', 'CA', 'ON', 'Toronto', 43.6532, -79.3832, 'America/Toronto', 50],
        'dallas' => ['Dallas – Fort Worth', 'US', 'TX', 'Dallas', 32.7767, -96.7970, 'America/Chicago', 60],
        'chicago' => ['Chicago', 'US', 'IL', 'Chicago', 41.8781, -87.6298, 'America/Chicago', 50],
        'houston' => ['Houston', 'US', 'TX', 'Houston', 29.7604, -95.3698, 'America/Chicago', 50],
        'washington-dc' => ['Washington DC area', 'US', 'DC', 'Washington', 38.9072, -77.0369, 'America/New_York', 45],
        'vancouver' => ['Greater Vancouver', 'CA', 'BC', 'Vancouver', 49.2827, -123.1207, 'America/Vancouver', 40],
        'atlanta' => ['Atlanta', 'US', 'GA', 'Atlanta', 33.7490, -84.3880, 'America/New_York', 50],
        'los-angeles' => ['Los Angeles', 'US', 'CA', 'Los Angeles', 34.0522, -118.2437, 'America/Los_Angeles', 50],
        'seattle' => ['Seattle', 'US', 'WA', 'Seattle', 47.6062, -122.3321, 'America/Los_Angeles', 45],
        'boston' => ['Boston', 'US', 'MA', 'Boston', 42.3601, -71.0589, 'America/New_York', 45],
        'philadelphia' => ['Philadelphia', 'US', 'PA', 'Philadelphia', 39.9526, -75.1652, 'America/New_York', 35],
        'detroit' => ['Detroit', 'US', 'MI', 'Detroit', 42.3314, -83.0458, 'America/Detroit', 45],
        'phoenix' => ['Phoenix', 'US', 'AZ', 'Phoenix', 33.4484, -112.0740, 'America/Phoenix', 50],
        'austin' => ['Austin', 'US', 'TX', 'Austin', 30.2672, -97.7431, 'America/Chicago', 40],
        'charlotte' => ['Charlotte', 'US', 'NC', 'Charlotte', 35.2271, -80.8431, 'America/New_York', 40],
        'raleigh-durham' => ['Raleigh – Durham', 'US', 'NC', 'Raleigh', 35.7796, -78.6382, 'America/New_York', 35],
        'minneapolis' => ['Minneapolis – St Paul', 'US', 'MN', 'Minneapolis', 44.9778, -93.2650, 'America/Chicago', 40],
        'denver' => ['Denver', 'US', 'CO', 'Denver', 39.7392, -104.9903, 'America/Denver', 40],
        'calgary' => ['Calgary', 'CA', 'AB', 'Calgary', 51.0447, -114.0719, 'America/Edmonton', 30],
        'edmonton' => ['Edmonton', 'CA', 'AB', 'Edmonton', 53.5461, -113.4938, 'America/Edmonton', 30],
        'montreal' => ['Montreal', 'CA', 'QC', 'Montreal', 45.5019, -73.5674, 'America/Toronto', 35],
        'ottawa' => ['Ottawa – Gatineau', 'CA', 'ON', 'Ottawa', 45.4215, -75.6972, 'America/Toronto', 30],
        'winnipeg' => ['Winnipeg', 'CA', 'MB', 'Winnipeg', 49.8951, -97.1384, 'America/Winnipeg', 25],
    ];

    /** Towns around Dallas, kept so tests and a fresh install have real places to post in. */
    private const DFW_TOWNS = [
        'Allen' => [33.1032, -96.6706], 'Arlington' => [32.7357, -97.1081], 'Carrollton' => [32.9537, -96.8903],
        'Coppell' => [32.9546, -97.0150], 'Denton' => [33.2148, -97.1331], 'Fort Worth' => [32.7555, -97.3308],
        'Frisco' => [33.1507, -96.8236], 'Garland' => [32.9126, -96.6389], 'Grand Prairie' => [32.7459, -96.9978],
        'Irving' => [32.8140, -96.9489], 'Lewisville' => [33.0462, -96.9942], 'McKinney' => [33.1972, -96.6398],
        'Plano' => [33.0198, -96.6989], 'Richardson' => [32.9483, -96.7299],
    ];

    public function run(): void
    {
        $us = Country::query()->updateOrCreate(['code' => 'US'], ['name' => 'United States', 'currency' => 'USD']);
        $ca = Country::query()->updateOrCreate(['code' => 'CA'], ['name' => 'Canada', 'currency' => 'CAD']);

        $regions = [];
        foreach ([[$us, self::US_STATES], [$ca, self::CA_PROVINCES]] as [$country, $list]) {
            foreach ($list as $code => $name) {
                $regions[$country->code.'.'.$code] = Region::query()->updateOrCreate(
                    ['country_id' => $country->id, 'code' => $code],
                    ['name' => $name],
                );
            }
        }

        $order = 0;
        foreach (self::HUBS as $slug => [$name, $country, $region, $cityName, $lat, $lng, $tz, $radius]) {
            $regionModel = $regions["{$country}.{$region}"];

            Metro::query()->updateOrCreate(['slug' => $slug], [
                'region_id' => $regionModel->id,
                'name' => $name,
                'timezone' => $tz,
                'latitude' => $lat,
                'longitude' => $lng,
                'radius_miles' => $radius,
                'is_active' => true,
                'sort_order' => $order++,
            ]);

            $this->city($regionModel, $cityName, $lat, $lng, $tz);
        }

        foreach (self::DFW_TOWNS as $name => [$lat, $lng]) {
            $this->city($regions['US.TX'], $name, $lat, $lng, 'America/Chicago');
        }

        app(AssignCitiesToMetros::class)->handle();
    }

    private function city(Region $region, string $name, float $lat, float $lng, string $tz): void
    {
        City::query()->updateOrCreate(
            ['region_id' => $region->id, 'slug' => Str::slug($name)],
            ['name' => $name, 'latitude' => $lat, 'longitude' => $lng, 'timezone' => $tz],
        );
    }
}
