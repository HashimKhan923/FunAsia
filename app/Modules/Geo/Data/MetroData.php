<?php

namespace App\Modules\Geo\Data;

final readonly class MetroData
{
    public function __construct(
        public int $id,
        public string $slug,
        public string $name,
        public string $regionCode,
        public string $countryCode,
        public string $currency,
        public string $timezone,
        public float $latitude,
        public float $longitude,
        public bool $isActive,
        public int $radiusMiles = 60,
    ) {}
}
