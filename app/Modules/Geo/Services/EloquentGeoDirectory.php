<?php

namespace App\Modules\Geo\Services;

use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Geo\Data\CityData;
use App\Modules\Geo\Data\MetroData;
use App\Modules\Geo\Models\Airport;
use App\Modules\Geo\Models\City;
use App\Modules\Geo\Models\Metro;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class EloquentGeoDirectory implements GeoDirectory
{
    public function metro(int $id): ?MetroData
    {
        return Metro::query()->with('region.country')->find($id)?->toData();
    }

    public function metroBySlug(string $slug): ?MetroData
    {
        return Metro::query()->with('region.country')->where('slug', $slug)->first()?->toData();
    }

    public function metros(): array
    {
        return array_values(Metro::query()->with('region.country')->active()->orderBy('sort_order')->get()
            ->map(fn (Metro $metro) => $metro->toData())
            ->all());
    }

    public function city(int $id): ?CityData
    {
        return City::query()->with('region.country')->find($id)?->toData();
    }

    public function citiesIn(int $metroId): array
    {
        return $this->listOf(City::query()->with('region.country')->where('metro_id', $metroId)->orderBy('name')->get());
    }

    public function searchCities(string $query, int $limit = 8): array
    {
        $parts = array_map('trim', explode(',', $query, 2));
        $name = $parts[0];
        $region = strtoupper($parts[1] ?? '');

        if (mb_strlen($name) < 2) {
            return [];
        }

        $cities = City::query()
            ->with('region.country')
            ->where('name', 'like', addcslashes($name, '%_\\').'%')
            ->when($region !== '', fn ($q) => $q->whereHas('region', fn ($r) => $r->where('code', 'like', $region.'%')))
            ->orderByDesc('population')
            ->orderBy('name')
            ->limit($limit)
            ->get();

        return $this->listOf($cities);
    }

    public function nearestCity(float $latitude, float $longitude): ?CityData
    {
        // Look nearby first (cheap, uses the lat/lng index), then widen for remote places.
        foreach ([0.75, 3.0, 12.0] as $degrees) {
            $city = City::query()
                ->with('region.country')
                ->whereBetween('latitude', [$latitude - $degrees, $latitude + $degrees])
                ->whereBetween('longitude', [$longitude - $degrees * 1.5, $longitude + $degrees * 1.5])
                ->orderByRaw('ST_Distance_Sphere(POINT(longitude, latitude), POINT(?, ?))', [$longitude, $latitude])
                ->first();

            if ($city !== null) {
                return $city->toData();
            }
        }

        return null;
    }

    public function nearestAirports(float $latitude, float $longitude, int $miles = 150, int $limit = 3): array
    {
        $degrees = $miles / 69.0;
        $airports = Airport::query()
            ->select('airports.*')
            ->selectRaw('ST_Distance_Sphere(POINT(longitude, latitude), POINT(?, ?)) / 1609.344 AS distance_miles', [$longitude, $latitude])
            ->whereBetween('latitude', [$latitude - $degrees, $latitude + $degrees])
            ->whereBetween('longitude', [$longitude - $degrees * 1.6, $longitude + $degrees * 1.6])
            // Big airports have the most flights home, so they win ties of a few miles.
            ->orderByRaw("distance_miles - CASE WHEN size = 'large' THEN 25 ELSE 0 END")
            ->limit($limit)
            ->get();

        $list = [];
        foreach ($airports as $airport) {
            $distance = (float) $airport->getAttribute('distance_miles');
            if ($distance <= $miles) {
                $list[] = $airport->toData($distance);
            }
        }

        return $list;
    }

    public const SLUG_CACHE_KEY = 'geo.metro-slugs';

    public function metroSlugs(): array
    {
        /** @var list<string> */
        return Cache::rememberForever(self::SLUG_CACHE_KEY, fn () => array_values(
            Metro::query()->active()->orderBy('sort_order')->pluck('slug')->all(),
        ));
    }

    public function cityCount(): int
    {
        return (int) Cache::remember('geo.city-count', now()->addHour(), fn () => City::query()->count());
    }

    /**
     * @param  Collection<int, City>  $cities
     * @return list<CityData>
     */
    private function listOf(Collection $cities): array
    {
        return array_values($cities->map(fn (City $city) => $city->toData())->all());
    }
}
