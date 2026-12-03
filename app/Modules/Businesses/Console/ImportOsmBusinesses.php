<?php

namespace App\Modules\Businesses\Console;

use App\Modules\Businesses\Enums\BusinessCategory;
use App\Modules\Businesses\Models\Business;
use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Geo\Data\MetroData;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Seeds the directory from OpenStreetMap (Overpass API, free, ODbL) around each hub: local
 * businesses in the directory's categories (restaurants of every cuisine, groceries,
 * bakeries, caterers, travel agents, lawyers, accountants, estate agents, salons, clothing,
 * doctors, community centres). No places of worship. Owner-claimed places are never overwritten.
 */
class ImportOsmBusinesses extends Command
{
    protected $signature = 'businesses:import-osm
        {--metro=* : Hub slugs (default: every hub)}
        {--rotate : Only tonight\'s hub(s): hubs take turns by day of the month, so each is refreshed monthly}
        {--dry-run}';

    protected $description = 'Import local businesses near each hub from OpenStreetMap';

    /** OSM tag => value pattern => directory category */
    private const RULES = [
        'amenity' => [
            'restaurant|fast_food|cafe|food_court' => BusinessCategory::Restaurant,
            'doctors|dentist|clinic' => BusinessCategory::Health,
            'community_centre|social_centre' => BusinessCategory::Community,
            'driving_school|language_school|music_school' => BusinessCategory::Education,
            'events_venue' => BusinessCategory::Events,
        ],
        'shop' => [
            'supermarket|grocery|greengrocer|butcher|deli' => BusinessCategory::Grocery,
            'bakery|confectionery|pastry' => BusinessCategory::SweetsBakery,
            'travel_agency' => BusinessCategory::Travel,
            'beauty|hairdresser|cosmetics' => BusinessCategory::Beauty,
            'clothes|jewelry|tailor|boutique' => BusinessCategory::Clothing,
        ],
        'office' => [
            'lawyer|notary' => BusinessCategory::Legal,
            'accountant|tax_advisor' => BusinessCategory::Tax,
            'estate_agent' => BusinessCategory::RealEstate,
        ],
        'craft' => [
            'caterer' => BusinessCategory::Catering,
        ],
    ];

    public function handle(GeoDirectory $geo): int
    {
        // A big hub's answer is tens of MB of JSON, more than the 128 MB many hosts give PHP.
        ini_set('memory_limit', '1G');

        $slugs = (array) $this->option('metro');
        $metros = array_filter($geo->metros(), fn (MetroData $m) => $slugs === [] || in_array($m->slug, $slugs, true));
        if ($this->option('rotate')) {
            $metros = self::tonight(array_values($metros), (int) now()->day);
        }

        $total = 0;
        foreach ($metros as $metro) {
            $elements = $this->fetch($metro);
            if ($elements === null) {
                $this->warn("{$metro->name}: no Overpass server answered, skipped.");

                continue;
            }

            $saved = 0;
            foreach ($elements as $element) {
                $saved += $this->save($element, $geo) ? 1 : 0;
            }
            $total += $saved;
            $this->info("{$metro->name}: {$saved} places");
        }

        $this->info("Done: {$total} places imported or refreshed.");

        return self::SUCCESS;
    }

    /**
     * The hubs to refresh on this day of the month. Days 1–28 exist in every month, so hubs are
     * spread over them; with more than 28 hubs a night takes two or more.
     *
     * @param  list<MetroData>  $metros
     * @return list<MetroData>
     */
    public static function tonight(array $metros, int $day): array
    {
        if ($day > 28) {
            return [];
        }

        return array_values(array_filter($metros, fn (MetroData $m, int $i) => $i % 28 === $day - 1, ARRAY_FILTER_USE_BOTH));
    }

    /**
     * One Overpass query per tag group (amenity, shop, office, craft), so a big hub's answer
     * stays small enough for the public servers. Null when every query failed.
     *
     * @return list<array<string, mixed>>|null
     */
    private function fetch(MetroData $metro): ?array
    {
        $around = sprintf('(around:%d,%F,%F)', $metro->radiusMiles * 1609, $metro->latitude, $metro->longitude);
        $elements = [];
        $answered = false;
        foreach (self::RULES as $key => $values) {
            $query = sprintf('[out:json][timeout:180];nwr["%s"~"^(%s)$"]["name"]%s;out center tags;', $key, implode('|', array_keys($values)), $around);
            $part = $this->query($query);
            if ($part === null) {
                $this->warn("{$metro->name}: the {$key} query failed, those places were skipped.");

                continue;
            }
            $answered = true;
            foreach ($part as $element) {
                $elements[($element['type'] ?? '').'/'.($element['id'] ?? '')] = $element; // a place can match two groups
            }
        }

        return $answered ? array_values($elements) : null;
    }

    /** @return list<array<string, mixed>>|null */
    private function query(string $query): ?array
    {
        foreach (config('funasia.businesses.overpass_endpoints') as $endpoint) {
            for ($attempt = 1; $attempt <= 2; $attempt++) {
                try {
                    $response = Http::asForm()->timeout(150)->withUserAgent('FunAsia.net directory importer')
                        ->post($endpoint, ['data' => $query]);
                    if ($response->successful() && is_array($response->json('elements'))) {
                        return array_values($response->json('elements'));
                    }
                } catch (Throwable) {
                    // try again, then the next server
                }
                if (! app()->runningUnitTests()) {
                    sleep(3 * $attempt);
                }
            }
        }

        return null;
    }

    /** @param array<string, mixed> $element */
    private function save(array $element, GeoDirectory $geo): bool
    {
        /** @var array<string, string> $tags */
        $tags = $element['tags'] ?? [];
        $name = trim($tags['name:en'] ?? $tags['name'] ?? '');
        $lat = $element['lat'] ?? $element['center']['lat'] ?? null;
        $lng = $element['lon'] ?? $element['center']['lon'] ?? null;
        if ($name === '' || ! is_numeric($lat) || ! is_numeric($lng)) {
            return false;
        }

        $category = $this->classify($tags);
        if ($category === null) {
            return false;
        }

        $city = $geo->nearestCity((float) $lat, (float) $lng);
        if ($city === null) {
            return false;
        }

        $ref = "osm:{$element['type']}/{$element['id']}";
        $existing = Business::query()->where('source_ref', $ref)->first();
        if ($existing?->isClaimed()) {
            return false; // the owner keeps their details
        }

        $street = trim(($tags['addr:housenumber'] ?? '').' '.($tags['addr:street'] ?? ''));
        $address = implode(', ', array_filter([$street, $tags['addr:city'] ?? $city->name, $tags['addr:state'] ?? $city->regionCode]));
        $website = $tags['website'] ?? $tags['contact:website'] ?? null;

        $attributes = [
            'name' => Str::limit($name, 160, ''),
            'slug' => Str::limit(Str::slug($name), 150, '') ?: 'place',
            'category' => $category,
            'phone' => isset($tags['phone']) || isset($tags['contact:phone']) ? Str::limit($tags['phone'] ?? $tags['contact:phone'], 30, '') : null,
            'website' => $website !== null && Str::startsWith($website, ['http://', 'https://']) ? Str::limit($website, 300, '') : null,
            'address' => Str::limit($address, 300, ''),
            'hours' => isset($tags['opening_hours']) ? Str::limit($tags['opening_hours'], 300, '') : null,
            'city_id' => $city->id,
            'metro_id' => $city->metroId,
            'country_code' => $city->countryCode,
            'latitude' => (float) $lat,
            'longitude' => (float) $lng,
            'source' => 'osm',
        ];

        if ($this->option('dry-run')) {
            $this->line(" · {$attributes['name']} ({$category->value})");

            return true;
        }

        Business::query()->updateOrCreate(['source_ref' => $ref], $attributes);

        return true;
    }

    /** @param array<string, string> $tags */
    private function classify(array $tags): ?BusinessCategory
    {
        foreach (self::RULES as $key => $values) {
            foreach ($values as $pattern => $category) {
                if (isset($tags[$key]) && preg_match('/^('.$pattern.')$/', $tags[$key]) === 1) {
                    return $category;
                }
            }
        }

        return null;
    }
}
