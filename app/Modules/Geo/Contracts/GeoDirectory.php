<?php

namespace App\Modules\Geo\Contracts;

use App\Modules\Geo\Data\AirportData;
use App\Modules\Geo\Data\CityData;
use App\Modules\Geo\Data\MetroData;

/**
 * How other modules look up places. They never query Geo tables directly.
 */
interface GeoDirectory
{
    public function metro(int $id): ?MetroData;

    public function metroBySlug(string $slug): ?MetroData;

    /**
     * Active metro hubs, in display order.
     *
     * @return list<MetroData>
     */
    public function metros(): array;

    public function city(int $id): ?CityData;

    /**
     * Cities in a metro hub, by name.
     *
     * @return list<CityData>
     */
    public function citiesIn(int $metroId): array;

    /**
     * Type-ahead city search across the US and Canada, biggest places first.
     * "plano" and "plano, tx" both work.
     *
     * @return list<CityData>
     */
    public function searchCities(string $query, int $limit = 8): array;

    /** The closest known city to a point, e.g. the visitor's GPS position. */
    public function nearestCity(float $latitude, float $longitude): ?CityData;

    /**
     * Airports with scheduled flights, nearest first, within $miles.
     *
     * @return list<AirportData>
     */
    public function nearestAirports(float $latitude, float $longitude, int $miles = 150, int $limit = 3): array;

    /**
     * URL slugs of active metro hubs, cached; used to build routes.
     *
     * @return list<string>
     */
    public function metroSlugs(): array;

    /** How many towns are on file across the US and Canada (cached). */
    public function cityCount(): int;
}
