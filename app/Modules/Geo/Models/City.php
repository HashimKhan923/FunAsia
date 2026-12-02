<?php

namespace App\Modules\Geo\Models;

use App\Modules\Geo\Data\CityData;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property float $latitude
 * @property float $longitude
 */
class City extends Model
{
    protected $fillable = ['region_id', 'metro_id', 'slug', 'name', 'latitude', 'longitude', 'population', 'geonames_id', 'timezone'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'population' => 'integer',
        ];
    }

    /** @return BelongsTo<Region, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /** @return BelongsTo<Metro, $this> */
    public function metro(): BelongsTo
    {
        return $this->belongsTo(Metro::class);
    }

    /** @return HasMany<Neighbourhood, $this> */
    public function neighbourhoods(): HasMany
    {
        return $this->hasMany(Neighbourhood::class);
    }

    public function toData(): CityData
    {
        $this->loadMissing('region.country');

        return new CityData(
            id: $this->id,
            metroId: $this->metro_id,
            slug: $this->slug,
            name: $this->name,
            latitude: $this->latitude,
            longitude: $this->longitude,
            regionCode: $this->region->code ?? '',
            regionName: $this->region->name ?? '',
            countryCode: $this->region->country->code ?? 'US',
            population: $this->population,
            timezone: $this->timezone,
        );
    }
}
