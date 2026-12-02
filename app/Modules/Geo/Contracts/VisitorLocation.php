<?php

namespace App\Modules\Geo\Contracts;

use App\Modules\Geo\Data\CityData;

/**
 * Where the current visitor is browsing from: chosen once, remembered (research doc,
 * "Location in one tap"). Null until they share a location or pick a city.
 */
interface VisitorLocation
{
    public function city(): ?CityData;

    /** Search radius in miles (Canada shows it in km). */
    public function radiusMiles(): int;

    public function set(CityData $city, ?int $radiusMiles = null): void;

    public function forget(): void;
}
