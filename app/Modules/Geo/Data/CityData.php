<?php

namespace App\Modules\Geo\Data;

final readonly class CityData
{
    public function __construct(
        public int $id,
        public ?int $metroId,
        public string $slug,
        public string $name,
        public float $latitude,
        public float $longitude,
        public string $regionCode = '',
        public string $regionName = '',
        public string $countryCode = 'US',
        public int $population = 0,
        public ?string $timezone = null,
    ) {}

    /** "Plano, TX" */
    public function label(): string
    {
        return $this->regionCode !== '' ? "{$this->name}, {$this->regionCode}" : $this->name;
    }

    public function currency(): string
    {
        return $this->countryCode === 'CA' ? 'CAD' : 'USD';
    }

    /** Canada measures distance in kilometres. */
    public function usesKilometres(): bool
    {
        return $this->countryCode === 'CA';
    }
}
