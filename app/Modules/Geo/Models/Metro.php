<?php

namespace App\Modules\Geo\Models;

use App\Modules\Geo\Data\MetroData;
use App\Modules\Geo\Services\EloquentGeoDirectory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Metro extends Model
{
    protected $fillable = ['region_id', 'slug', 'name', 'timezone', 'latitude', 'longitude', 'radius_miles', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_active' => 'boolean',
            'radius_miles' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Hub slugs feed the router; refresh them whenever a hub changes.
        $forget = fn () => Cache::forget(EloquentGeoDirectory::SLUG_CACHE_KEY);
        static::saved($forget);
        static::deleted($forget);
    }

    /** @return BelongsTo<Region, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /** @return HasMany<City, $this> */
    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }

    /** @param Builder<Metro> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function toData(): MetroData
    {
        $this->loadMissing('region.country');

        return new MetroData(
            id: $this->id,
            slug: $this->slug,
            name: $this->name,
            regionCode: $this->region->code,
            countryCode: $this->region->country->code,
            currency: $this->region->country->currency,
            timezone: $this->timezone,
            latitude: $this->latitude,
            longitude: $this->longitude,
            isActive: $this->is_active,
            radiusMiles: $this->radius_miles,
        );
    }
}
