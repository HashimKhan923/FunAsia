<?php

namespace App\Modules\Listings\Models;

use App\Models\User;
use App\Modules\Listings\Database\Factories\ListingFactory;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Enums\ScreeningFlag;
use App\Modules\Listings\Support\SpatialPoint;
use App\Modules\Taxonomy\Enums\ListingType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Number;

/**
 * Enum casts are declared here because Larastan reads column types from the migrations.
 *
 * @property ListingType $type
 * @property ListingStatus $status
 * @property array<string, mixed>|null $details
 * @property float $latitude
 * @property float $longitude
 * @property SpatialPoint|string $location binary POINT; written by the model, never read directly
 * @property list<string>|null $moderation_flags ScreeningFlag values from the last pre-screen
 * @property CarbonInterface|null $submitted_at
 * @property CarbonInterface|null $published_at
 * @property CarbonInterface|null $bumped_at
 * @property CarbonInterface|null $highlighted_until
 * @property CarbonInterface|null $featured_from
 * @property CarbonInterface|null $featured_until
 * @property CarbonInterface|null $expires_at
 */
#[UseFactory(ListingFactory::class)]
class Listing extends Model
{
    /** @use HasFactory<ListingFactory> */
    use HasFactory, SoftDeletes;

    /** Metres in one mile, for radius searches given in miles. */
    public const METRES_PER_MILE = 1609.344;

    protected $fillable = [
        'user_id', 'category_id', 'type', 'title', 'slug', 'description',
        'price_cents', 'currency', 'country_code', 'details', 'metro_id', 'city_id',
        'latitude', 'longitude', 'show_exact_location', 'quality_score',
    ];

    /** The raw POINT is binary; never serialise it. */
    protected $hidden = ['location'];

    protected function casts(): array
    {
        return [
            'type' => ListingType::class,
            'status' => ListingStatus::class,
            'details' => 'array',
            'price_cents' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'show_exact_location' => 'boolean',
            'published_at' => 'datetime',
            'bumped_at' => 'datetime',
            'highlighted_until' => 'datetime',
            'featured_until' => 'datetime',
            'featured_from' => 'datetime',
            'expires_at' => 'datetime',
            'submitted_at' => 'datetime',
            'moderation_flags' => 'array',
        ];
    }

    /**
     * Pre-screen flags, most severe first.
     *
     * @return list<ScreeningFlag>
     */
    public function flags(): array
    {
        return array_values(array_filter(array_map(
            fn (string $value) => ScreeningFlag::tryFrom($value),
            $this->moderation_flags ?? [],
        )));
    }

    /** Waiting in the moderation queue longer than the review target (master plan, section 9: 4 hours). */
    public function isOverdueForReview(): bool
    {
        return $this->status === ListingStatus::Pending
            && $this->submitted_at !== null
            && $this->submitted_at->lt(now()->subHours(config('funasia.listings.review_sla_hours')));
    }

    protected static function booted(): void
    {
        // Keep the spatial column in step with latitude/longitude.
        static::saving(function (Listing $listing) {
            if ($listing->isDirty(['latitude', 'longitude']) || ! $listing->exists) {
                $listing->location = new SpatialPoint($listing->longitude, $listing->latitude);
            }
        });
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<ListingStatusChange, $this> */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(ListingStatusChange::class)->latest('id');
    }

    /** @return HasOne<ListingStatusChange, $this> */
    public function latestStatusChange(): HasOne
    {
        return $this->hasOne(ListingStatusChange::class)->latestOfMany();
    }

    /** @return HasMany<ListingPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(ListingPhoto::class)->orderBy('sort_order');
    }

    /** @return HasOne<ListingPhoto, $this> */
    public function coverPhoto(): HasOne
    {
        return $this->hasOne(ListingPhoto::class)->oldestOfMany('sort_order');
    }

    /** "$650", or null when the listing has no price (jobs, many events). */
    /** Paid 7-day feature: shown first and labelled "Featured". */
    public function isFeatured(): bool
    {
        return $this->featured_until?->isFuture() ?? false;
    }

    public function isHighlighted(): bool
    {
        return $this->highlighted_until?->isFuture() ?? false;
    }

    public function formattedPrice(): ?string
    {
        if ($this->price_cents === null) {
            return null;
        }

        if ($this->price_cents === 0) {
            return __('Free');
        }

        $amount = $this->price_cents / 100;

        return Number::currency($amount, in: $this->currency, precision: fmod($amount, 1.0) === 0.0 ? 0 : 2) ?: null;
    }

    /** @param Builder<Listing> $query */
    public function scopeLive(Builder $query): void
    {
        $query->where('status', ListingStatus::Live);
    }

    /**
     * Listings within $radiusMiles of a point, nearest first, with a `distance_miles` column.
     *
     * A bounding box (which can use the spatial index) narrows the rows first;
     * ST_Distance_Sphere then gives the exact great-circle distance.
     *
     * @param  Builder<Listing>  $query
     */
    public function scopeNearby(Builder $query, float $latitude, float $longitude, float $radiusMiles, bool $nearestFirst = true): void
    {
        $radiusMetres = $radiusMiles * self::METRES_PER_MILE;
        $latDelta = $radiusMetres / 111_320;
        $lngDelta = $radiusMetres / (111_320 * max(cos(deg2rad($latitude)), 0.01));

        $point = sprintf('POINT(%F %F)', $longitude, $latitude);
        $box = sprintf(
            'POLYGON((%1$F %3$F, %2$F %3$F, %2$F %4$F, %1$F %4$F, %1$F %3$F))',
            $longitude - $lngDelta, $longitude + $lngDelta, $latitude - $latDelta, $latitude + $latDelta,
        );

        $query
            ->select($query->getModel()->getTable().'.*')
            ->selectRaw('ST_Distance_Sphere(location, ST_PointFromText(?)) / ? AS distance_miles', [$point, self::METRES_PER_MILE])
            ->whereRaw('MBRContains(ST_GeomFromText(?), location)', [$box])
            ->whereRaw('ST_Distance_Sphere(location, ST_PointFromText(?)) <= ?', [$point, $radiusMetres])
            ->when($nearestFirst, fn (Builder $q) => $q->orderBy('distance_miles'));
    }

    /**
     * Every listing with its distance from a point, nearest first, no radius.
     * Used to fill an empty area with the closest results anywhere.
     *
     * @param  Builder<Listing>  $query
     */
    public function scopeClosestTo(Builder $query, float $latitude, float $longitude): void
    {
        $query
            ->select($query->getModel()->getTable().'.*')
            ->selectRaw('ST_Distance_Sphere(location, ST_PointFromText(?)) / ? AS distance_miles', [sprintf('POINT(%F %F)', $longitude, $latitude), self::METRES_PER_MILE])
            ->orderBy('distance_miles');
    }

    /** Public URL path segment: "{slug}-{id}" (master plan, section 8). */
    public function urlKey(): string
    {
        return "{$this->slug}-{$this->id}";
    }
}
