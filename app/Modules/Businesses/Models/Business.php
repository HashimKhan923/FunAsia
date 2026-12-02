<?php

namespace App\Modules\Businesses\Models;

use App\Models\User;
use App\Modules\Businesses\Enums\BusinessCategory;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * @property BusinessCategory $category
 * @property list<string>|null $languages
 * @property float $latitude
 * @property float $longitude
 * @property CarbonInterface|null $claimed_at
 * @property CarbonInterface|null $verified_at
 * @property CarbonInterface|null $plan_until
 */
class Business extends Model
{
    public const METRES_PER_MILE = 1609.344;

    protected $fillable = [
        'owner_id', 'name', 'slug', 'category', 'description', 'phone', 'website', 'address', 'hours',
        'languages', 'city_id', 'metro_id', 'country_code', 'latitude', 'longitude', 'source', 'source_ref',
        'claimed_at', 'verified_at', 'is_hidden', 'offer',
    ];

    protected function casts(): array
    {
        return [
            'category' => BusinessCategory::class,
            'languages' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
            'claimed_at' => 'datetime',
            'verified_at' => 'datetime',
            'is_hidden' => 'boolean',
            'plan_until' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return HasMany<BusinessClaim, $this> */
    public function claims(): HasMany
    {
        return $this->hasMany(BusinessClaim::class);
    }

    /** @param Builder<Business> $query */
    public function scopeVisible(Builder $query): void
    {
        $query->where('is_hidden', false);
    }

    /**
     * Within $miles of a point, with a `distance_miles` column.
     *
     * @param  Builder<Business>  $query
     */
    public function scopeNearby(Builder $query, float $latitude, float $longitude, float $miles): void
    {
        $lat = $miles / 69.0;
        $lng = $miles / (69.0 * max(cos(deg2rad($latitude)), 0.01));

        $query
            ->select($query->getModel()->getTable().'.*')
            ->selectRaw('ST_Distance_Sphere(POINT(longitude, latitude), POINT(?, ?)) / ? AS distance_miles', [$longitude, $latitude, self::METRES_PER_MILE])
            ->whereBetween('latitude', [$latitude - $lat, $latitude + $lat])
            ->whereBetween('longitude', [$longitude - $lng, $longitude + $lng])
            ->whereRaw('ST_Distance_Sphere(POINT(longitude, latitude), POINT(?, ?)) <= ?', [$longitude, $latitude, $miles * self::METRES_PER_MILE]);
    }

    public function url(): string
    {
        return route('businesses.show', $this->slug.'-'.$this->id);
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    public function isClaimed(): bool
    {
        return $this->owner_id !== null;
    }

    /** The paid plan in force: 'free', 'pro' or 'premium'. */
    public function activePlan(): string
    {
        return $this->plan_until?->isFuture() ? (string) $this->plan : 'free';
    }

    public function isPremium(): bool
    {
        return $this->activePlan() === 'premium';
    }

    /** Pro and Premium show a special offer. */
    public function activeOffer(): ?string
    {
        return $this->activePlan() !== 'free' && filled($this->offer) ? $this->offer : null;
    }

    /** Count a page view for the owner's insights (one row per business per day). */
    public function recordView(): void
    {
        DB::table('business_views')->upsert(
            [['business_id' => $this->id, 'day' => now()->toDateString(), 'views' => 1]],
            ['business_id', 'day'],
            ['views' => DB::raw('views + 1')],
        );
    }

    /** @return array{week: int, month: int} */
    public function viewCounts(): array
    {
        $rows = DB::table('business_views')->where('business_id', $this->id);

        return [
            'week' => (int) (clone $rows)->where('day', '>=', now()->subDays(6)->toDateString())->sum('views'),
            'month' => (int) (clone $rows)->where('day', '>=', now()->subDays(29)->toDateString())->sum('views'),
        ];
    }

    public function typeLabel(): string
    {
        return $this->category->label();
    }
}
