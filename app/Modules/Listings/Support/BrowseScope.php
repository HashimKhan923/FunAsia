<?php

namespace App\Modules\Listings\Support;

use App\Modules\Geo\Contracts\GeoDirectory;
use App\Modules\Geo\Contracts\VisitorLocation;
use App\Modules\Geo\Data\CityData;
use App\Modules\Geo\Data\MetroData;
use App\Modules\Geo\Support\Distance;

/**
 * The area a browse page covers, from the first URL segment:
 *
 *   /toronto   a metro hub
 *   /us, /ca   a whole country
 *   /near-me   a radius around the visitor's chosen city (all of North America until they pick one)
 */
final readonly class BrowseScope
{
    public const NEAR_ME = 'near-me';

    public const COUNTRIES = ['us' => 'United States', 'ca' => 'Canada'];

    private function __construct(
        public string $type,          // metro | country | nearby | all
        public string $slug,          // URL segment
        public string $name,          // "Toronto GTA", "Canada", "Near Plano, TX"
        public ?MetroData $metro = null,
        public ?string $countryCode = null,
        public ?CityData $city = null,
        public ?float $latitude = null,
        public ?float $longitude = null,
        public ?int $radiusMiles = null,
    ) {}

    public static function resolve(string $slug, GeoDirectory $geo, VisitorLocation $location): ?self
    {
        $visitorCity = $location->city();

        if ($slug === self::NEAR_ME) {
            if ($visitorCity === null) {
                return new self('all', $slug, __('All of North America'));
            }

            return new self(
                'nearby', $slug, __('Near :place', ['place' => $visitorCity->label()]),
                city: $visitorCity, countryCode: $visitorCity->countryCode,
                latitude: $visitorCity->latitude, longitude: $visitorCity->longitude,
                radiusMiles: $location->radiusMiles(),
            );
        }

        if (isset(self::COUNTRIES[$slug])) {
            $code = strtoupper($slug);
            $inCountry = $visitorCity?->countryCode === $code ? $visitorCity : null;

            return new self(
                'country', $slug, __(self::COUNTRIES[$slug]), countryCode: $code, city: $inCountry,
                latitude: $inCountry?->latitude, longitude: $inCountry?->longitude,
            );
        }

        $metro = $geo->metroBySlug($slug);
        if ($metro === null || ! $metro->isActive) {
            return null;
        }

        return new self(
            'metro', $slug, $metro->name, metro: $metro, countryCode: $metro->countryCode,
            latitude: $metro->latitude, longitude: $metro->longitude, radiusMiles: $metro->radiusMiles,
        );
    }

    /**
     * The scope of a saved search, without a visitor: near-me uses the point saved
     * with the alert, so alerts keep matching the place the member chose.
     */
    public static function forSavedSearch(string $slug, ?float $latitude, ?float $longitude, ?int $radiusMiles, GeoDirectory $geo): ?self
    {
        if ($slug === self::NEAR_ME) {
            if ($latitude === null || $longitude === null) {
                return new self('all', $slug, __('All of North America'));
            }
            $city = $geo->nearestCity($latitude, $longitude);

            return new self(
                'nearby', $slug, $city ? __('Near :place', ['place' => $city->label()]) : __('Near me'),
                city: $city, countryCode: $city?->countryCode,
                latitude: $latitude, longitude: $longitude, radiusMiles: $radiusMiles ?? 25,
            );
        }

        if (isset(self::COUNTRIES[$slug])) {
            return new self('country', $slug, __(self::COUNTRIES[$slug]), countryCode: strtoupper($slug));
        }

        $metro = $geo->metroBySlug($slug);

        return $metro === null ? null : new self(
            'metro', $slug, $metro->name, metro: $metro, countryCode: $metro->countryCode,
            latitude: $metro->latitude, longitude: $metro->longitude, radiusMiles: $metro->radiusMiles,
        );
    }

    public function hasCentre(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function usesKilometres(): bool
    {
        return $this->countryCode === 'CA';
    }

    public function radiusLabel(): ?string
    {
        return $this->radiusMiles !== null ? Distance::format($this->radiusMiles, $this->usesKilometres()) : null;
    }
}
