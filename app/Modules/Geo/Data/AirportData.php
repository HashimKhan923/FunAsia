<?php

namespace App\Modules\Geo\Data;

/** An airport with scheduled flights, for "fly home from your nearest airport". */
final readonly class AirportData
{
    public function __construct(
        public string $iata,            // "DFW"
        public string $name,            // "Dallas Fort Worth International Airport"
        public ?string $municipality,   // "Dallas-Fort Worth"
        public string $regionCode,      // "TX"
        public string $countryCode,     // "US"
        public bool $isLarge,
        public ?float $distanceMiles = null,
    ) {}
}
