<?php

namespace App\Modules\Geo\Models;

use App\Modules\Geo\Data\AirportData;
use Illuminate\Database\Eloquent\Model;

class Airport extends Model
{
    protected $fillable = ['iata', 'name', 'municipality', 'region_code', 'country_code', 'size', 'latitude', 'longitude'];

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float'];
    }

    public function toData(?float $distanceMiles = null): AirportData
    {
        return new AirportData(
            iata: $this->iata,
            name: $this->name,
            municipality: $this->municipality,
            regionCode: $this->region_code,
            countryCode: $this->country_code,
            isLarge: $this->size === 'large',
            distanceMiles: $distanceMiles,
        );
    }
}
